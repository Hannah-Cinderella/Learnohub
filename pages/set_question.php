<?php
require('../../../config.php');
require_login();

$context = context_system::instance();
require_capability('moodle/course:update', $context);

$PAGE->set_url(new moodle_url('/local/learnohub/pages/set_question.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('set_question', 'local_learnohub'));
$PAGE->set_heading('This feature allows you to set questions for the assignment.' );

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('set_question', 'local_learnohub'));

global $DB;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()) {
    $questiontext = required_param('questiontext', PARAM_TEXT);
    $deadlineinput = optional_param('deadline', '', PARAM_TEXT);
    $deadline = strtotime($deadlineinput) ?: 0;

    $existing = $DB->get_records('local_learnohub_questions', [], 'timemodified DESC', '*', 0, 1);
    if ($existing) {
        $question = reset($existing);
        $question->questiontext = $questiontext;
        $question->deadline = $deadline;
        $question->timemodified = time();
        $DB->update_record('local_learnohub_questions', $question);
    } else {
        $question = new stdClass();
        $question->questiontext = $questiontext;
        $question->deadline = $deadline;
        $question->timecreated = time();
        $question->timemodified = time();
        $DB->insert_record('local_learnohub_questions', $question);
    }

    echo $OUTPUT->notification('Question saved!', 'notifysuccess');
}

// Get current question text to prefill the textarea
$existing = $DB->get_records('local_learnohub_questions', [], 'timemodified DESC', '*', 0, 1);
$currenttext = $existing ? reset($existing)->questiontext : '';

// Render form
echo '<form method="POST">';
echo '<div>';
echo '<label for="questiontext">' . get_string('questiontext', 'local_learnohub') . '</label><br>';
echo '<textarea id="questiontext" name="questiontext" rows="6" cols="80" required>' . s($currenttext) . '</textarea><br>';
echo '<label for="deadline">Set Deadline (YYYY-MM-DD HH:MM)</label><br>';

$deadlinedefault = '';
if ($existing && !empty($existing->deadline)) {
    $deadlinedefault = date('Y-m-d\TH:i', $existing->deadline);
}

echo '<input type="datetime-local" name="deadline" value="' . s($deadlinedefault) . '"><br>';
echo '</div>';
echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
echo '<br>';
echo '<button type="submit">' . get_string('savequestion', 'local_learnohub') . '</button>';
echo '</form>';

echo $OUTPUT->footer();
