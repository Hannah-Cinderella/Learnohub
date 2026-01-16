<?php
require('../../../config.php');
require_login();

$context = context_system::instance();
require_capability('moodle/site:config', $context);

global $DB;

// Set CSV headers
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="final_cumulative_report.csv"');

$output = fopen('php://output', 'w');

// CSV Column Headers
fputcsv($output, [
    'User ID',
    'Name',
    'Assignment Submitted',
    'Submitted Time',
    'Deadline',
    'Submitted Late?',
    'Total Grade',
    'AI Integrity Score',
    'Formatting & Clarity',
    'Content Quality',
    'Tab Switches',
    'Copy/Paste Events',
    'Hints Asked'
]);

// Fetch all user IDs with logs or submissions
$log_users = $DB->get_records('local_learnohub_logs');
$assignment_users = $DB->get_records('local_learnohub_assignments');
$all_user_ids = array_unique(array_merge(
    array_column((array)$log_users, 'userid'),
    array_column((array)$assignment_users, 'userid')
));

if (empty($all_user_ids)) {
    fputcsv($output, ['No data available']);
    fclose($output);
    exit;
}

// Fetch relevant data
list($insql, $params) = $DB->get_in_or_equal($all_user_ids, SQL_PARAMS_NAMED);
$users = $DB->get_records_list('user', 'id', $all_user_ids);
$assignments = $DB->get_records_sql("SELECT * FROM {local_learnohub_assignments} WHERE userid $insql ORDER BY timemodified DESC", $params);
$rubrics = $DB->get_records_sql("SELECT * FROM {local_learnohub_rubricscores} WHERE userid $insql", $params);
$logs = $DB->get_records_sql("SELECT * FROM {local_learnohub_logs} WHERE userid $insql", $params);
$question = $DB->get_records('local_learnohub_questions', [], 'timemodified DESC', '*', 0, 1);
$deadline = $question ? reset($question)->deadline : 0;

// Process each student
foreach ($all_user_ids as $uid) {
    $user = $users[$uid] ?? null;
    $username = $user ? fullname($user) : 'Unknown';

    $assignment = null;
    foreach ($assignments as $a) {
        if ($a->userid == $uid) {
            $assignment = $a;
            break;
        }
    }

    $logs_user = array_filter($logs, fn($log) => $log->userid == $uid);
    $rubric_items = array_filter($rubrics, fn($r) => $r->userid == $uid);

    // Tab switch, copy/paste, hint usage
    $tabSwitchCount = count(array_filter($logs_user, fn($log) => $log->eventtype === 'tab_switch'));
    $copyPasteCount = count(array_filter($logs_user, fn($log) =>
        in_array($log->eventtype, ['blocked_copy', 'blocked_paste', 'blocked_copy_paste'])));
    $aiHintCount = count(array_filter($logs_user, fn($log) =>
        strpos($log->eventtype, 'hint') !== false || strpos($log->description, 'hint') !== false));

    // AI Integrity Score
    $totalViolations = $tabSwitchCount + $copyPasteCount + $aiHintCount;
    if ($totalViolations <= 2) $aiIntegrity = 2;
    elseif ($totalViolations <= 5) $aiIntegrity = 1;
    else $aiIntegrity = 0;

    // Content Quality & Clarity from rubric
    $content = $clarity = 0;
    foreach ($rubric_items as $item) {
        if (strtolower($item->criterion) === 'content quality') $content = $item->pointsawarded;
        if (strtolower($item->criterion) === 'formatting & clarity') $clarity = $item->pointsawarded;
    }

    $submitted = $assignment && $assignment->submitted ? 'Yes' : 'No';
    $submitTime = $assignment && $assignment->timemodified ? userdate($assignment->timemodified) : '-';
    $isLate = ($assignment && $assignment->submitted && $assignment->timemodified > $deadline) ? 'Yes' : 'No';

    $totalGrade = $aiIntegrity + $clarity + $content;

    fputcsv($output, [
        $uid,
        $username,
        $submitted,
        $submitTime,
        $deadline ? userdate($deadline) : 'Not Set',
        $isLate,
        $totalGrade,
        $aiIntegrity,
        $clarity,
        $content,
        $tabSwitchCount,
        $copyPasteCount,
        $aiHintCount
    ]);
}

fclose($output);
exit;
