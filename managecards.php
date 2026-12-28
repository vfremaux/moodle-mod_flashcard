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
 * Manage cards screen
 *
 * @package mod_flashcard
 * @author Valery Fremaux
 * @author Tomasz Muras
 * @copyright (C) 2026 Valery Fremaux (https://www.activeprolearn.com)
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License
 */

defined('MOODLE_INTERNAL') || die ();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

use mod_flashcard\manageview_controller;

if ($action == 'delete' && !optional_param('confirm', 0, PARAM_BOOL)) {
    // Deletion cannot be undone : ask first. Only cards of this flashcard are concerned.
    $todelete = [];
    if ($items = optional_param_array('items', [], PARAM_INT)) {
        [$insql, $inparams] = $DB->get_in_or_equal($items);
        $inparams[] = $flashcard->id;
        $todelete = $DB->get_records_select('flashcard_deckdata', "id $insql AND flashcardid = ?", $inparams, 'id', 'id');
    }

    if ($todelete) {
        $cancelurl = new moodle_url('/mod/flashcard/view.php', ['id' => $cm->id, 'view' => 'manage']);
        $confirmurl = new moodle_url($cancelurl, ['what' => 'delete', 'confirm' => 1]);
        foreach (array_keys($todelete) as $ix => $cardid) {
            $confirmurl->param("items[$ix]", $cardid);
        }

        echo $out;
        echo $OUTPUT->confirm(get_string('confirmdeletecards', 'flashcard', count($todelete)), $confirmurl, $cancelurl);
        return;
    }

    // Nothing to delete.
    $action = '';
}

if ($action) {
    $controller = new manageview_controller($flashcard, $cm, $url);
    $controller->receive($action);
    $controller->process();
}

$pagesize = 20;
$allcards = $DB->count_records('flashcard_deckdata', ['flashcardid' => $flashcard->id]);

$page = optional_param('page', 0, PARAM_INT);
$from = $page * $pagesize;

// Deferred header output.

echo $out;

$params = ['flashcardid' => $flashcard->id];
$cards = $DB->get_records('flashcard_deckdata', $params, 'id', '*', $from, $pagesize);

$backstr = get_string('backside', 'flashcard');
$frontstr = get_string('frontside', 'flashcard');

$table = new html_table();
$table->head = ['', "<b>$backstr</b>", "<b>$frontstr</b>", ''];
$table->size = ['10%', '40%', '40%', '10%'];
$table->width = '100%';
$table->align = ['center', 'center', 'center', 'center'];

$i = 0;
if ($cards) {
    foreach ($cards as $card) {
        $check = "<input type=\"checkbox\" name=\"items[]\" value=\"{$card->id}\" />";

        if ($flashcard->questionsmediatype == FLASHCARD_MEDIA_IMAGE) {
            $back = $renderer->print_image($flashcard, "questionimagefile/{$card->id}", true);
        } else if ($flashcard->questionsmediatype == FLASHCARD_MEDIA_SOUND) {
            $back = $renderer->play_sound($flashcard, "questionsoundfile/{$card->id}", 'false', true, "bell_b$i");
        } else if ($flashcard->questionsmediatype == FLASHCARD_MEDIA_VIDEO) {
            $back = $renderer->play_video($flashcard, "questionvideofile/{$card->id}", 'false', true, "bell_b$i", true);
        } else if ($flashcard->questionsmediatype == FLASHCARD_MEDIA_IMAGE_AND_SOUND) {
            $back = $renderer->print_image($flashcard, "questionimagefile/{$card->id}", true);
            $back .= "<br/>";
            $back = $renderer->play_sound($flashcard, "questionsoundfile/{$card->id}", 'false', true, "bell_b$i");
        } else {
            $back = format_text($card->questiontext, FORMAT_MOODLE);
        }

        if ($flashcard->answersmediatype == FLASHCARD_MEDIA_IMAGE) {
            $front = $renderer->print_image($flashcard, "answerimagefile/{$card->id}", true);
        } else if ($flashcard->answersmediatype == FLASHCARD_MEDIA_SOUND) {
            $front = $renderer->play_sound($flashcard, "answersoundfile/{$card->id}", 'false', true, "bell_f$i");
        } else if ($flashcard->answersmediatype == FLASHCARD_MEDIA_VIDEO) {
            $front = $renderer->play_video($flashcard, "answervideofile/{$card->id}", 'false', true, "bell_f$i", true);
        } else if ($flashcard->answersmediatype == FLASHCARD_MEDIA_IMAGE_AND_SOUND) {
            $front = $renderer->print_image($flashcard, "answerimagefile/{$card->id}", true);
            $front .= "<br/>";
            $front = $renderer->play_sound($flashcard, "answersoundfile/{$card->id}", 'false', true, "bell_f$i");
        } else {
            $front = format_text($card->answertext, FORMAT_MOODLE);
        }

        $pix = '<img class="icon" src="'.$OUTPUT->image_url('t/edit').'" />';
        $params = ['id' => $id, 'view' => 'edit', 'what' => 'update', 'cardid' => $card->id];
        $editurl = new moodle_url('/mod/flashcard/view.php', $params);
        $command = '<a href="'.$editurl.'">'.$pix.'</a>';

        $pix = '<img class="icon" src="'.$OUTPUT->image_url('t/delete').'" />';
        $params = ['id' => $id, 'view' => 'manage', 'what' => 'delete', 'items[]' => $card->id, 'sesskey' => sesskey()];
        $deleteurl = new moodle_url('/mod/flashcard/view.php', $params);
        $command .= ' <a href="'.$deleteurl.'">'.$pix.'</a>';
        $table->data[] = [$check, $back, $front, $command];
        $i++;
    }

    // The page url may hold the delete command.
    $url = new moodle_url('/mod/flashcard/view.php', ['id' => $id, 'view' => 'manage']);
    echo '<center>';
    echo $OUTPUT->paging_bar($allcards, $page, $pagesize, $url, 'page');
    echo '</center>';
    echo '<form name="deletecards" action="'.$url->out_omit_querystring().'" method="get">';
    echo '<input type="hidden" name="sesskey" value="'.sesskey().'" />';
    echo '<input type="hidden" name="view" value="manage" />';
    echo '<input type="hidden" name="what" value="delete" />';
    echo '<input type="hidden" name="id" value="'.$id.'" />';
    echo html_writer::table($table);
    echo '</form>';
    echo '<center>';
    echo $OUTPUT->paging_bar($allcards, $page, $pagesize, $url, 'page');
    echo '</center>';
} else {
    echo $OUTPUT->box(get_string('nocards', 'flashcard'));
    echo '<br/>';
}

$addone = get_string('addone', 'flashcard');
$addthree = get_string('addthree', 'flashcard');
$deleteselectionstr = get_string('deleteselection', 'flashcard');
$sesskey = sesskey();
echo '<div class="rightlinks">';
if ($cards) {
    $jshandler = 'javascript:document.forms[\'deletecards\'].submit();';
    echo '<a href="'.$jshandler.'">'.$deleteselectionstr.'</a> - ';
}

$params = ['id' => $id, 'view' => 'edit', 'what' => 'addone', 'sesskey' => sesskey()];
$addurl = new moodle_url('/mod/flashcard/view.php', $params);
echo '<a href="'.$addurl.'">'.$addone.'</a> - ';

$params = ['id' => $id, 'view' => 'edit', 'what' => 'addthree', 'sesskey' => sesskey()];
$addthreeurl = new moodle_url('/mod/flashcard/view.php', $params);
echo '<a href="'.$addthreeurl.'">'.$addthree.'</a></div>';
