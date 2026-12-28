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
 * This view allows playing with a deck
 *
 * @package     mod_flashcard
 * @author      Gustav Delius (original)
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   (C) 2026 Valery Fremaux (https://www.activeprolearn.com)
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

require_once($CFG->libdir.'/completionlib.php');

$PAGE->requires->js('/mod/flashcard/players/flowplayer/flowplayer.js');

use mod_flashcard\playview_controller;

// Invoke controller.

// We need it in controller. Deck is the deck number on a Leitner play.
// Defaults to 1 when coming in.
$deck = optional_param('deck', 1, PARAM_INT);

$allcards = $DB->get_records('flashcard_deckdata', ['flashcardid' => $flashcard->id]);

if (empty($allcards)) {
    // Empty flashcard.
    echo $out;
    echo $OUTPUT->box_start();
    echo get_string('undefinedquestionset', 'flashcard');
    echo $OUTPUT->box_end();
    echo $OUTPUT->footer($course);
    return;
}

if ($action != '') {
    $controller = new playview_controller($flashcard, $cm, $url);
    $controller->receive($action);
    $controller->process();
}

// Unmark state for this deck.
$params = ['userid' => $USER->id, 'flashcardid' => $flashcard->id, 'deck' => $deck];
$DB->delete_records('flashcard_userdeck_state', $params);

if (!isset($SESSION->flashcard_consumed)) {
    $consumed = [];
} else {
    $consumed = explode(',', $SESSION->flashcard_consumed);
}

if (!empty($consumed)) {
    list($usql, $inparams) = $DB->get_in_or_equal($consumed, SQL_PARAMS_QM, 'param0000', false); // Negative IN.
    $select = "
        flashcardid = ? AND
        userid = ? AND
        deck = ? AND
        id $usql
    ";
} else {
    $select = "
        flashcardid = ? AND
        userid = ? AND
        deck = ?
    ";
}

$params = [$flashcard->id, $USER->id, $deck];
if (!empty($inparams)) {
    foreach ($inparams as $p) {
        if (empty($p)) {
            // Fixes PostGreSQL behaviour (see https://github.com/vfremaux/moodle-mod_flashcard/issues/14#issuecomment-527197394).
            $p = 0;
        }
        $params[] = $p;
    }
}

if ($cards = $DB->get_records_select('flashcard_card', $select, $params)) {
    foreach ($cards as $card) {
        $obj = new stdClass();
        $obj->entryid = $card->entryid;
        $obj->cardid = $card->id;
        $subquestions[] = $obj;
    }
} else {
    echo $out;
    echo $OUTPUT->box(get_string('nomorecards', 'flashcard'), 'notify');
    echo $OUTPUT->continue_button($thisurl."?view=checkdecks&amp;id={$cm->id}");
    echo $OUTPUT->footer($course);
    die;
}

// Print deferred header.

echo $out;

// Randomize and get a question (obviously it is not a consumed question).
echo $renderer->playview($flashcard, $cm, $cards, $subquestions);
