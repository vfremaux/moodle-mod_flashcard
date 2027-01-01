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
 * This view allows free playing with a deck
 *
 * @package mod_flashcard
 * @author Gustav Delius
 * @author Valery Fremaux
 * @copyright (C) 2026 Valery Fremaux (https://www.activeprolearn.com)
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License
 */

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter

$subquestions = $DB->get_records('flashcard_deckdata', ['flashcardid' => $flashcard->id]);

if (empty($subquestions)) {
    echo $out;
    echo $OUTPUT->notification(get_string('nosubquestions', 'flashcard'));
    echo $OUTPUT->footer();
    die;
}
$subquestions = draw_rand_array($subquestions, count($subquestions));

// Print deferred header.

echo $out;

// Print summary.

if (!empty($flashcard->summary)) {
    echo $OUTPUT->box_start();
    echo format_text($flashcard->summary, $flashcard->summaryformat, null, $course->id);
    echo $OUTPUT->box_end();
}

echo '
<script language="javascript">
//<![CDATA[
currentitem = 0;
maxitems = '.count($subquestions).';
remaining = maxitems;

var qtype = "'.$flashcard->questionsmediatype.'";
var atype = "'.$flashcard->answersmediatype.'";
//]]>
</script>
<script src="'.$CFG->wwwroot.'/mod/flashcard/js/module.js"></script>

<p>
'.get_string('freeplayinstructions', 'flashcard').'.</p>
';

$autoplay = ($flashcard->audiostart) ? 'true' : 'false';

$template = new StdClass();

$i = 0;

if ($flashcard->flipdeck) {
    // Flip media types once.
    $tmp = $flashcard->answersmediatype;
    $flashcard->answersmediatype = $flashcard->questionsmediatype;
    $flashcard->questionsmediatype = $tmp;
}

foreach ($subquestions as $subquestion) {
    $qtpl = new StdClass();
    $qtpl->i = $i;
    $qtpl->divid = "f$i";
    $qtpl->divstyle = ($i > 0) ? 'display:none' : '';
    $qtpl->qimageurl = $renderer->print_custom_url($flashcard, 'customback', 0);

    $back = 'question';
    $front = 'answer';

    if ($flashcard->flipdeck) {
        // Flip card side values.
        $tmp = $subquestion->answertext;
        $subquestion->answertext = $subquestion->questiontext;
        $subquestion->questiontext = $tmp;
        $back = 'answer';
        $front = 'question';
        // Flip media types.
        $tmp = $flashcard->answersmediatype;
        $flashcard->answersmediatype = $flashcard->questionsmediatype;
        $flashcard->questionsmediatype = $tmp;
    }

    if ($flashcard->flipdeck) {
        // Flip card side values.
        $tmp = $subquestion->answertext;
        $subquestion->answertext = $subquestion->questiontext;
        $subquestion->questiontext = $tmp;
    }

    if ($flashcard->questionsmediatype == FLASHCARD_MEDIA_IMAGE) {
        $qtpl->questioncontent = $renderer->print_image($flashcard, "{$back}imagefile/{$subquestion->id}");
    } else if ($flashcard->questionsmediatype == FLASHCARD_MEDIA_SOUND) {
        $fileref = "{$back}soundfile/{$subquestion->id}";
        $qtpl->questioncontent = $renderer->play_sound($flashcard, $fileref, 'false', false, "bell_b$i");
    } else if ($flashcard->questionsmediatype == FLASHCARD_MEDIA_VIDEO) {
        $fileref = "{$back}videofile/{$subquestion->id}";
        $qtpl->questioncontent = $renderer->play_video($flashcard, $fileref, $autoplay, false, "bell_b$i");
    } else if ($flashcard->questionsmediatype == FLASHCARD_MEDIA_IMAGE_AND_SOUND) {
        $qtpl->questioncontent = $renderer->print_image($flashcard, "{$back}imagefile/{$subquestion->id}");
        $qtpl->questioncontent .= "<br/>";
        $fileref = "{$back}soundfile/{$subquestion->id}";
        $qtpl->questioncontent .= $renderer->play_sound($flashcard, $fileref, $autoplay, false, "bell_b$i");
    } else {
        $qtpl->questioncontent = format_text($subquestion->questiontext, FORMAT_HTML);
    }

    $qtpl->aimageurl = $renderer->print_custom_url($flashcard, 'customfront', 0);

    if ($flashcard->answersmediatype == FLASHCARD_MEDIA_IMAGE) {
        $qtpl->answercontent = $renderer->print_image($flashcard, "{$front}imagefile/{$subquestion->id}");
    } else if ($flashcard->answersmediatype == FLASHCARD_MEDIA_SOUND) {
        $fileref = "{$front}soundfile/{$subquestion->id}";
        $qtpl->answercontent = $renderer->play_sound($flashcard, $fileref, 'false', false, "bell_f$i");
    } else if ($flashcard->answersmediatype == FLASHCARD_MEDIA_VIDEO) {
        $fileref = "{$front}videofile/{$subquestion->id}";
        $qtpl->answercontent = $renderer->play_video($flashcard, $fileref, $autoplay, false, "bell_f$i");
    } else if ($flashcard->answersmediatype == FLASHCARD_MEDIA_IMAGE_AND_SOUND) {
        $qtpl->answercontent = $renderer->print_image($flashcard, "{$front}imagefile/{$subquestion->id}");
        $qtpl->answercontent .= "<br/>";
        $fileref = "{$front}soundfile/{$subquestion->id}";
        $qtpl->answercontent .= $renderer->play_sound($flashcard, $fileref, $autoplay, false, "bell_f$i");
    } else {
        $qtpl->answercontent = format_text($subquestion->answertext, FORMAT_HTML);
    }

    $template->subquestions[] = $qtpl;
    $i++;
}

$template->finishtable = $renderer->finishtable();

$template->freebuttons = $renderer->freebuttons(count($subquestions));

echo $OUTPUT->render_from_template('mod_flashcard/freeplayview', $template);
