<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Import questions screen
 *
 * @package     mod_flashcard
 * @author      Gustav Delius (original)
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   (C) 2026 Valery Fremaux (https://www.activeprolearn.com)
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License
 */

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

require('../../config.php');

use mod_flashcard\forms\import_form;

$id = optional_param('id', '', PARAM_INT);    // Course Module ID, or.
$f = optional_param('f', '', PARAM_INT);     // Flashcard ID.

$url = new moodle_url('/mod/flashcard/import.php');

$PAGE->set_url($url);
if ($id) {
    $cm = $DB->get_record('course_modules', ['id' => $id], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
    $flashcard = $DB->get_record('flashcard', ['id' => $cm->instance], '*', MUST_EXIST);
} else {
    $flashcard = $DB->get_record('flashcard', ['id' => $f], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $flashcard->course], '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('flashcard', $flashcard->id, $course->id, MUST_EXIST);
}

$PAGE->set_cm($cm);
$PAGE->set_activity_record($flashcard);

// Security.
require_course_login($course->id, true, $cm);
$context = context_module::instance($cm->id);

$strflashcards = get_string('modulenameplural', 'flashcard');
$strflashcard  = get_string('modulename', 'flashcard');
$PAGE->set_title("$course->shortname: $flashcard->name");
$PAGE->set_heading("$course->fullname");
$PAGE->navbar->add($flashcard->name, new moodle_url('/mod/flashcard/view.php', ['id' => $cm->id]));
$PAGE->navbar->add(get_string('import', 'flashcard'));
$PAGE->set_focuscontrol('');
$PAGE->set_cacheable(true);

$mform = new import_form();

$fieldseppatterns[0] = ',';
$fieldseppatterns[1] = ':';
$fieldseppatterns[2] = ';';

if ($mform->is_cancelled()) {
    $returnurl = new moodle_url('/mod/flashcard/view.php', $params);
    redirect($returnurl);
}

if ($data = $mform->get_data()) {

    if (!empty($data->confirm)) {

        $fieldsep = $fieldseppatterns[$data->fieldsep];

        // Filters comments and non significant lines.
        $data->import = preg_replace("/^#.*\$/m", '', $data->import);
        $data->import = preg_replace("/^\\/.*\$/m", '', $data->import);
        $data->import = preg_replace('/^\\s+$/m', '', $data->import);
        $data->import = preg_replace("/(\\r?\\n)\\r?\\n/", '$1', $data->import);
        $data->import = trim($data->import);

        $pairs = preg_split("/\r?\n/", $data->import);

        if (!empty($pairs)) {
            // First integrity check.
            $report = new StdClass;
            $report->cards = count($pairs);
            $report->badcards = 0;
            $report->goodcards = 0;
            $inputs = [];
            foreach ($pairs as $pair) {
                if (strstr($pair, $fieldsep) === false) {
                    $report->badcards++;
                } else {
                    $input = new StdClass;
                    list($input->question, $input->answer) = explode($fieldsep, $pair);
                    if (empty($input->question) || empty($input->answer)) {
                        $report->badcards++;
                    } else {
                        $inputs[] = $input;
                        $report->goodcards++;
                    }
                }
            }

            if ($report->badcards == 0) {
                // Everything ok.
                // Reset all data.
                $DB->delete_records('flashcard_card', ['flashcardid' => $flashcard->id]);
                $DB->delete_records('flashcard_deckdata', ['flashcardid' => $flashcard->id]);

                // Insert new cards.
                foreach ($inputs as $input) {
                    $deckcard = new StdClass;
                    $deckcard->flashcardid = $flashcard->id;
                    $deckcard->questiontext = $input->question;
                    $deckcard->answertext = $input->answer;
                    $DB->insert_record('flashcard_deckdata', $deckcard);
                }

                // Reset questionid in flashcard instance.
                $DB->set_field('flashcard', 'questionid', 0, ['id' => $flashcard->id]);
            }

            $reportstr = get_string('importreport', 'flashcard').'<br/>';
            $reportstr = get_string('cardsread', 'flashcard').$report->cards.'<br/>';
            if ($report->badcards) {
                $reportstr .= get_string('goodcards', 'flashcard').$report->goodcards.'<br/>';
                $reportstr .= get_string('badcards', 'flashcard').$report->badcards.'<br/>';
            }

            echo $OUTPUT->header();
            echo $OUTPUT->heading(get_string('importingcards', 'flashcard'));
            echo '<center>';
            echo $OUTPUT->box($reportstr, 'reportbox');
            echo '</center>';
            $params = ['id' => $cm->id, 'view' => 'manage'];
            $returnurl = new moodle_url('/mod/flashcard/view.php', $params);
            echo $OUTPUT->continue_button($returnurl);
            exit(0);
        }
    }
}

echo $OUTPUT->header();

echo $OUTPUT->heading(get_string('importingcards', 'flashcard') . $OUTPUT->help_icon('import', 'flashcard'));

$formdata = new StdClass;
$formdata->id = $cm->id;
$mform->set_data($formdata);
$mform->display();
echo $OUTPUT->footer($COURSE);


