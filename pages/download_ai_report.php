<?php
require('../../../config.php');
require_login();

$context = context_system::instance();
require_capability('moodle/site:config', $context);

$userid = required_param('userid', PARAM_INT);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="ai_tracking_report_user' . $userid . '.csv"');

$output = fopen('php://output', 'w');

// Column headers
fputcsv($output, [
    'User ID', 'Username', 'Event Type', 'Hint Question', 'AI Hint', 'Other Description', 'Time'
]);

// ✅ Fetch logs for this user
$logs = $DB->get_records('local_learnohub_logs', ['userid' => $userid], 'timecreated DESC');

if ($logs) {
    foreach ($logs as $log) {
        $desc = $log->description;
        $hintQ = '';
        $hintA = '';
        $otherDesc = '';

        if ($log->eventtype === 'hint_request') {
            if (preg_match('/Student question: (.*?) \| AI hint: (.*)/', $desc, $matches)) {
                $hintQ = $matches[1];
                $hintA = $matches[2];
            } else {
                $otherDesc = $desc;
            }
        } else {
            $otherDesc = $desc;
        }

        fputcsv($output, [
            $log->userid,
            fullname(core_user::get_user($log->userid)),
            $log->eventtype,
            $hintQ,
            $hintA,
            $otherDesc,
            userdate($log->timecreated)
        ]);
    }
} else {
    fputcsv($output, ['No logs available for this user.']);
}

fclose($output);
exit;
