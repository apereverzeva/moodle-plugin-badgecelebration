<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
function xmldb_local_badgecelebration_install(): void {
    global $DB;
    // Use an ID boundary rather than a clock: pre-install awards never flood users.
    set_config('baseline', (int)$DB->get_field_sql('SELECT MAX(id) FROM {badge_issued}'), 'local_badgecelebration');
}
