<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_badgecelebration;
defined('MOODLE_INTERNAL') || die();

final class awards {
    /** Only the authenticated recipient's own awards may be read. */
    public static function pending(int $userid): array {
        global $DB;
        $baseline = get_config('local_badgecelebration', 'baseline');
        if ($baseline === false) {
            return []; // Fail closed if installation was incomplete.
        }
        $sql = 'SELECT bi.id, bi.badgeid, bi.uniquehash, b.name, b.type, b.courseid
                  FROM {badge_issued} bi
                  JOIN {badge} b ON b.id = bi.badgeid
             LEFT JOIN {local_badgecelebration_seen} s ON s.issuedid = bi.id AND s.userid = bi.userid
                 WHERE bi.userid = :userid AND bi.id > :baseline AND s.id IS NULL
                   AND (bi.dateexpire IS NULL OR bi.dateexpire = 0 OR bi.dateexpire > :now)
              ORDER BY bi.id ASC';
        $rows = $DB->get_records_sql($sql, ['userid' => $userid, 'baseline' => (int)$baseline, 'now' => time()], 0, 10);
        $result = [];
        foreach ($rows as $row) {
            $context = $row->courseid ? \context_course::instance($row->courseid, IGNORE_MISSING)
                : \context_system::instance();
            if (!$context) {
                continue;
            }
            $result[] = [
                'id' => (int)$row->id,
                'name' => html_entity_decode(strip_tags(format_string($row->name, true,
                    ['context' => $context])), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'image' => \moodle_url::make_pluginfile_url($context->id, 'badges', 'badgeimage',
                    $row->badgeid, '/', 'f1', false)->out(false),
                'url' => (new \moodle_url('/badges/badge.php', ['hash' => $row->uniquehash]))->out(false),
            ];
        }
        return $result;
    }

    public static function acknowledge(int $userid, int $issuedid): void {
        global $DB;
        // A client cannot mark another user's award or a nonexistent award.
        $DB->get_record('badge_issued', ['id' => $issuedid, 'userid' => $userid], '*', MUST_EXIST);
        $params = ['userid' => $userid, 'issuedid' => $issuedid];
        $factory = \core\lock\lock_config::get_lock_factory('local_badgecelebration');
        $lock = $factory->get_lock('ack-' . $userid . '-' . $issuedid, 5);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            if (!$DB->record_exists('local_badgecelebration_seen', $params)) {
                $DB->insert_record('local_badgecelebration_seen', $params + ['timecreated' => time()]);
            }
        } finally {
            $lock->release();
        }
    }
}
