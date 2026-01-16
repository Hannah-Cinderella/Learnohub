<?php
namespace local_learnohub\form;

defined('MOODLE_INTERNAL') || die();

require_once("$CFG->libdir/formslib.php");

class assignment_editor_form extends \moodleform {
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('editor', 'assignmenttext', get_string('assignmenttext', 'local_learnohub'), null, ['rows' => 20]);
        $mform->setType('assignmenttext', PARAM_RAW);
        $mform->addRule('assignmenttext', null, 'required', null, 'client');

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $buttonarray = [];
        $buttonarray[] = $mform->createElement('submit', 'savebutton', get_string('savechanges'));
        $buttonarray[] = $mform->createElement('submit', 'submitbutton', get_string('submitassignment', 'local_learnohub'));
        $buttonarray[] = $mform->createElement('cancel');
        $mform->addGroup($buttonarray, 'buttonar', '', [' '], false);
    }
}
