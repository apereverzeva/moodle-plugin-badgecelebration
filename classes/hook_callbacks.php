<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace local_badgecelebration;
defined('MOODLE_INTERNAL') || die();

final class hook_callbacks {
    public static function before_footer(\core\hook\output\before_footer_html_generation $hook): void {
        global $PAGE, $USER;
        if (!isloggedin() || isguestuser() || !empty($USER->realuser)
                || !get_config('local_badgecelebration', 'enabled')
                || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)
                || (defined('WS_SERVER') && WS_SERVER)) {
            return;
        }
        // Do not interrupt quizzes, login, installation, or embedded Moodle windows.
        if (in_array($PAGE->pagelayout, ['embedded', 'popup', 'maintenance', 'secure', 'print', 'redirect'])
                || strpos($PAGE->pagetype, 'mod-quiz-attempt') === 0
                || strpos($PAGE->pagetype, 'mod-quiz-summary') === 0) {
            return;
        }
        $strings = [];
        foreach (['congratulations', 'earned', 'continue', 'viewbadge', 'retry', 'later'] as $key) {
            $strings[$key] = get_string($key, 'local_badgecelebration');
        }
        $PAGE->requires->js(new \moodle_url('/local/badgecelebration/celebrate.js'));
        $PAGE->requires->js_init_call('M.local_badgecelebration.init', [[
            'url' => (new \moodle_url('/local/badgecelebration/ajax.php'))->out(false),
            'sesskey' => sesskey(),
            'lockname' => 'badgecelebration-' . $USER->id,
            'strings' => $strings,
        ]]);
    }
}
