<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_badgecelebration;
defined('MOODLE_INTERNAL') || die();

/** @covers \local_badgecelebration\awards */
final class awards_test extends \advanced_testcase {
    private function issue(int $userid, int $expiry = 0): int {
        global $DB;
        $badge = $this->getDataGenerator()->get_plugin_generator('core_badges')->create_badge([]);
        return $DB->insert_record('badge_issued', (object)[
            'badgeid' => $badge->id, 'userid' => $userid,
            'uniquehash' => random_string(40), 'dateissued' => time(), 'dateexpire' => $expiry,
        ]);
    }
    public function test_pending_excludes_old_other_users_expired_and_acknowledged(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $alice = $this->getDataGenerator()->create_user();
        $bob = $this->getDataGenerator()->create_user();
        $old = $this->issue($alice->id);
        set_config('baseline', $old, 'local_badgecelebration');
        $this->issue($bob->id);
        $this->issue($alice->id, time() - 60);
        $new = $this->issue($alice->id);
        $this->assertSame([$new], array_column(awards::pending($alice->id), 'id'));
        awards::acknowledge($alice->id, $new);
        awards::acknowledge($alice->id, $new);
        $this->assertSame([], awards::pending($alice->id));
    }
    public function test_cannot_acknowledge_someone_elses_badge(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $alice = $this->getDataGenerator()->create_user();
        $bob = $this->getDataGenerator()->create_user();
        $award = $this->issue($bob->id);
        $this->expectException(\dml_missing_record_exception::class);
        awards::acknowledge($alice->id, $award);
    }
    public function test_missing_install_boundary_fails_closed(): void {
        $this->resetAfterTest();
        unset_config('baseline', 'local_badgecelebration');
        $this->assertSame([], awards::pending(1));
    }
}
