<?php
require('../../../config.php');
require_login();

$context = context_system::instance();
if (!has_capability('moodle/site:config', $context)) {
    throw new moodle_exception('nopermission', 'error');
}

$PAGE->set_url(new moodle_url('/local/learnohub/pages/teacher_dashboard.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('teacher_dashboard', 'local_learnohub'));
$PAGE->set_heading('View Student Activity & Submissions');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('teacher_dashboard', 'local_learnohub'));

echo html_writer::link(new moodle_url('/local/learnohub/pages/download_final_report.php'), '⬇️ Download Final Cumulative Report', [
    'class' => 'btn btn-primary',
    'style' => 'margin-bottom: 20px; display:inline-block;'
]);

global $DB;

$logs = $DB->get_records('local_learnohub_logs', [], 'timecreated ASC');
if (!$logs) {
    echo $OUTPUT->notification('No student activity logs found yet.', 'info');
    echo $OUTPUT->footer();
    exit;
}

$userids = array_unique(array_filter(array_map(fn($log) => $log->userid, $logs)));
if (empty($userids)) {
    echo $OUTPUT->notification('No student activity recorded yet.', 'info');
    echo $OUTPUT->footer();
    exit;
}

$users = $DB->get_records_list('user', 'id', $userids);

$assignments = [];
list($insql, $params) = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
$sql = "SELECT * FROM {local_learnohub_assignments} WHERE userid $insql ORDER BY timemodified DESC";
$records = $DB->get_records_sql($sql, $params);
foreach ($records as $rec) {
    if (!isset($assignments[$rec->userid])) {
        $assignments[$rec->userid] = $rec;
    }
}

$logs_by_user = [];
foreach ($logs as $log) {
    $logs_by_user[$log->userid][] = $log;
}

foreach ($userids as $uid) {
    $user = $users[$uid] ?? null;
    $studentname = $user ? fullname($user) : get_string('unknownuser', 'local_learnohub');

    echo $OUTPUT->box_start('generalbox');
    echo html_writer::tag('h3', '👤 ' . $studentname);

    $submitted = (!empty($assignments[$uid]->submitted)) ? '✅ Yes' : '❌ No';
    echo html_writer::tag('p', '📌 Submitted: ' . $submitted, [
        'style' => 'font-weight:bold; color:' . ($submitted === '✅ Yes' ? 'green' : 'red')
    ]);

    if (!empty($assignments[$uid]->submitted)) {
        echo html_writer::tag('h4', '📝 Submitted Answer:');
        echo html_writer::tag('div', format_text($assignments[$uid]->assignmenttext, FORMAT_HTML), [
            'style' => 'background:#f9f9f9;padding:10px;'
        ]);
    }

    echo html_writer::tag('h4', '📊 AI Tracking Log');

    if (!empty($logs_by_user[$uid])) {
        $reporturl = new moodle_url('/local/learnohub/pages/download_ai_report.php', ['userid' => $uid]);
        echo html_writer::link($reporturl, '⬇️ Download AI Tracking Report', [
            'class' => 'btn btn-secondary',
            'style' => 'margin: 10px 0; display:inline-block;'
        ]);
    } else {
        echo html_writer::tag('p', '❌ No AI logs yet.');
    }

    echo html_writer::tag('h4', '📋 Rubric Evaluation');

    $userlogs = $logs_by_user[$uid] ?? [];

    $tabSwitchCount = count(array_filter($userlogs, fn($log) => $log->eventtype === 'tab_switch'));
    $copyPasteCount = count(array_filter($userlogs, fn($log) => in_array($log->eventtype, ['blocked_copy', 'blocked_paste', 'blocked_copy_paste'])));

    $totalViolations = $tabSwitchCount + $copyPasteCount;

    if ($totalViolations <= 1) {
        $aiIntegrityScore = 3;
    } elseif ($totalViolations <= 3) {
        $aiIntegrityScore = 2;
    } elseif ($totalViolations <= 6) {
        $aiIntegrityScore = 1;
    } else {
        $aiIntegrityScore = 0;
    }

    echo html_writer::tag('p', "🧭 Auto-calculated AI Integrity Suggestion: <strong>{$aiIntegrityScore} / 3</strong>");

    if (!empty($assignments[$uid]->submitted)) {
    echo html_writer::tag('h4', '📝 Submitted Answer:');
    echo html_writer::tag('div', format_text($assignments[$uid]->assignmenttext, FORMAT_HTML), [
        'style' => 'background:#f9f9f9;padding:10px;'
    ]);

    // --- Display plagiarism score and grade ---
    $plagscore = isset($assignments[$uid]->plagiarism_score) ? floatval($assignments[$uid]->plagiarism_score) : null;

    if ($plagscore > 60) {
        $plagGrade = 0;
    } elseif ($plagscore > 30) {
        $plagGrade = 1;
    } else {
        $plagGrade = 2;
    }

    echo html_writer::tag('p', "📄 Plagiarism Check Score: <strong>{$plagscore}%</strong>");
    echo html_writer::tag('p', "🧾 Auto-set Originality Grade: <strong>{$plagGrade} / 2</strong>");
} else {
    echo html_writer::tag('p', "📄 Plagiarism Check Score: <em>Pending</em>");
    $plagGrade = 0;
}


    $savedrubric = $DB->get_records('local_learnohub_rubricscores', ['userid' => $uid]);
    if ($savedrubric) {
        echo html_writer::tag('h5', '✅ Existing Rubric Scores:');
        echo html_writer::start_tag('table', ['class' => 'generaltable']);
        echo html_writer::start_tag('tr');
        echo html_writer::tag('th', 'Criterion');
        echo html_writer::tag('th', 'Points');
        echo html_writer::tag('th', 'Max');
        echo html_writer::tag('th', 'Notes');
        echo html_writer::end_tag('tr');
        foreach ($savedrubric as $item) {
            echo html_writer::start_tag('tr');
            echo html_writer::tag('td', s($item->criterion));
            echo html_writer::tag('td', $item->pointsawarded);
            echo html_writer::tag('td', $item->maxpoints);
            echo html_writer::tag('td', format_text($item->notes, FORMAT_HTML));
            echo html_writer::end_tag('tr');
        }
        echo html_writer::end_tag('table');

        $totalPoints = 0;
        $totalMax = 0;
        foreach ($savedrubric as $item) {
            $totalPoints += $item->pointsawarded;
            $totalMax += $item->maxpoints;
        }

        echo html_writer::tag('p', "<strong>📊 Total Score: {$totalPoints} / {$totalMax}</strong>", [
            'style' => 'font-size: 16px; color: #333; margin-top: 10px;'
        ]);
    } else {
        echo html_writer::tag('p', '❌ No rubric scores saved yet.');
    }

    // --- Rubric input form ---
    echo html_writer::start_tag('form', [
        'method' => 'post',
        'action' => new moodle_url('/local/learnohub/pages/save_rubric.php')
    ]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'userid', 'value' => $uid]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'assignmentid', 'value' => $assignments[$uid]->id ?? 0]);

    echo html_writer::start_tag('fieldset', ['style' => 'margin-bottom:10px;']);
    echo html_writer::tag('legend', 'Content Quality (Max: 5)');
    echo html_writer::label('Points Awarded:', 'points_content_quality');
    echo html_writer::empty_tag('input', [
        'type' => 'number',
        'name' => "rubric[content_quality][points]",
        'max' => '5',
        'min' => '0',
        'required' => 'required'
    ]);
    echo html_writer::tag('br', '');
    echo html_writer::label('Notes:', 'notes_content_quality');
    echo html_writer::tag('textarea', '', [
        'name' => "rubric[content_quality][notes]",
        'rows' => '2',
        'cols' => '50'
    ]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[content_quality][criterion]", 'value' => 'Content Quality']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[content_quality][max]", 'value' => '5']);
    echo html_writer::end_tag('fieldset');

    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[ai_integrity][points]", 'value' => $aiIntegrityScore]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[ai_integrity][criterion]", 'value' => 'AI Integrity']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[ai_integrity][max]", 'value' => '3']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[ai_integrity][notes]", 'value' => 'Auto-calculated from logs']);

    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[clarity][points]", 'value' => $plagGrade]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[clarity][criterion]", 'value' => 'Formatting & Clarity']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[clarity][max]", 'value' => '2']);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => "rubric[clarity][notes]", 'value' => 'Derived from plagiarism %']);

    echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => '💾 Save Rubric', 'class' => 'btn btn-success']);
    echo html_writer::end_tag('form');

    echo $OUTPUT->box_end();
}

echo $OUTPUT->footer();
