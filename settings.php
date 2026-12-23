<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
if ($hassiteconfig) {
    $settings = new admin_settingpage('local_badgecelebration', get_string('pluginname', 'local_badgecelebration'));
    $ADMIN->add('localplugins', $settings);
    $settings->add(new admin_setting_configcheckbox('local_badgecelebration/enabled',
        get_string('enabled', 'local_badgecelebration'), get_string('enabled_desc', 'local_badgecelebration'), 1));
}
