<?php
// SPDX-License-Identifier: GPL-3.0-or-later
define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../config.php');
require_login(null, false);
require_sesskey();
if (isguestuser() || !empty($USER->realuser) || !get_config('local_badgecelebration', 'enabled')) {
    throw new moodle_exception('nopermissions', 'error', '', 'badge celebration');
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    throw new moodle_exception('invalidrequest');
}
$action = required_param('action', PARAM_ALPHA);
$userid = (int)$USER->id;
// Release the PHP session: polling must not block other portal tabs.
\core\session\manager::write_close();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($action === 'pending') {
    echo json_encode(['awards' => \local_badgecelebration\awards::pending($userid)]);
} else if ($action === 'ack') {
    \local_badgecelebration\awards::acknowledge($userid, required_param('id', PARAM_INT));
    echo json_encode(['ok' => true]);
} else {
    throw new moodle_exception('invalidrequest');
}
