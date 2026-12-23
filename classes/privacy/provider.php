<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_badgecelebration\privacy;
defined('MOODLE_INTERNAL') || die();

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

final class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider,
        \core_privacy\local\request\core_userlist_provider {
    public static function get_metadata(collection $collection): collection {
        return $collection->add_database_table('local_badgecelebration_seen', [
            'userid' => 'privacy:metadata:userid',
            'issuedid' => 'privacy:metadata:issuedid',
            'timecreated' => 'privacy:metadata:timecreated',
        ], 'privacy:metadata:seen');
    }
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $list = new contextlist();
        if ($DB->record_exists('local_badgecelebration_seen', ['userid' => $userid])) {
            $list->add_system_context();
        }
        return $list;
    }
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $context = \context_system::instance();
        if (!in_array($context->id, $contextlist->get_contextids())) {
            return;
        }
        $rows = $DB->get_records('local_badgecelebration_seen', ['userid' => $contextlist->get_user()->id],
            'id ASC', 'issuedid,timecreated');
        writer::with_context($context)->export_data([get_string('pluginname', 'local_badgecelebration')],
            (object)['acknowledged' => array_values($rows)]);
    }
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records('local_badgecelebration_seen');
        }
    }
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        if (in_array(\context_system::instance()->id, $contextlist->get_contextids())) {
            $DB->delete_records('local_badgecelebration_seen', ['userid' => $contextlist->get_user()->id]);
        }
    }
    public static function get_users_in_context(userlist $userlist): void {
        if ($userlist->get_context()->contextlevel === CONTEXT_SYSTEM) {
            $userlist->add_from_sql('userid', 'SELECT DISTINCT userid FROM {local_badgecelebration_seen}', []);
        }
    }
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        if ($userlist->get_context()->contextlevel === CONTEXT_SYSTEM && $userlist->get_userids()) {
            $DB->delete_records_list('local_badgecelebration_seen', 'userid', $userlist->get_userids());
        }
    }
}
