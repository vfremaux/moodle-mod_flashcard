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
 * Master renderer.
 *
 * @package     mod_flashcard
 * @author      Gustav Delius
 * @author      Tomas Muraz
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   (C) 2026 Valery Fremaux (https://www.activeprolearn.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License
 */

namespace mod_flashcard\output;

defined('MOODLE_INTERNAL') || die();

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

use context_module;
use file_picker;
use moodle_url;
use plugin_renderer_base;
use stdClass;

// The class may be autoloaded out of the global scope.
global $CFG;
require_once($CFG->dirroot.'/repository/lib.php');
require_once($CFG->dirroot.'/mod/flashcard/locallib.php');

/**
 * Main plugin renderer.
 *
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity)
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class renderer extends plugin_renderer_base {
    /**
     * Prints a standalone file picker.
     *
     * @param string $elname
     * @param int $value the current value, if any
     * @param int $contextid
     * @param string $filearea
     * @param int $cardid
     * @param int $maxbytes
     * @param string|array $acceptedtypes
     * @return string
     */
    public function filepicker($elname, $value, $contextid, $filearea, $cardid, $maxbytes, $acceptedtypes = '*') {
        // No existing area info provided - let's use fresh new draft area.
        if ($value) {
            $draftitemid = file_get_submitted_draft_itemid($filearea);
            $maxbytes = 100000;
            $options = ['subdirs' => 0, 'maxbytes' => $maxbytes, 'maxfiles' => 1];
            file_prepare_draft_area($draftitemid, $contextid, 'mod_flashcard', $filearea, $cardid, $options);
        } else {
            $draftitemid = file_get_unused_draft_itemid();
        }

        $args = new stdClass();
        // Need these three to filter repositories list.
        $args->accepted_types = $acceptedtypes;
        $args->return_types = FILE_INTERNAL;
        $args->itemid = $draftitemid;
        $args->maxbytes = $maxbytes;
        $args->buttonname = $elname.'choose';
        $args->elementname = $elname;

        $fp = new file_picker($args);
        $options = $fp->options;
        $options->context = $this->page->context;

        $template = new stdClass();
        $template->picker = $this->output->render($fp);
        $template->name = $elname;
        $template->draftitemid = $draftitemid;

        $module = [
            'name' => 'form_filepicker',
            'fullpath' => '/lib/form/filepicker.js',
            'requires' => ['core_filepicker', 'node', 'node-event-simulate'],
        ];

        $this->page->requires->js_init_call('M.form_filepicker.init', [$fp->options], true, $module);

        $params = [
            'env' => 'filepicker',
            'action' => 'browse',
            'itemid' => $draftitemid,
            'subdirs' => 0,
            'maxbytes' => $options->maxbytes,
            'maxfiles' => 1,
            'ctx_id' => $this->page->context->id,
            'course' => $this->page->course->id,
            'sesskey' => sesskey(),
        ];
        $nonjsurl = new moodle_url('/repository/draftfiles_manager.php', $params);
        $template->nonjsurl = $nonjsurl->out(false);

        return $this->output->render_from_template('mod_flashcard/filepicker', $template);
    }

    /**
     * Prints a deck depending on deck status.
     *
     * @param object $flashcard the flashcard object
     * @param object $cm the course module
     * @param int $deck the deck number : 0 for an empty deck, negative for a deck that is already reviewed
     * @return string
     */
    public function print_deck($flashcard, $cm, $deck) {
        if ($deck == 0) {
            $image = 'emptydeck';
            $customfileid = $flashcard->customreviewemptyfileid ?? 0;
        } else if ($deck > 0) {
            $image = 'enableddeck';
            $customfileid = $flashcard->customreviewfileid ?? 0;
        } else {
            $image = 'disableddeck';
            $customfileid = $flashcard->customreviewedfileid ?? 0;
        }

        $template = new stdClass();
        if (!empty($customfileid)) {
            $template->imageurl = flashcard_get_file_url($customfileid);
        } else {
            $template->imageurl = $this->output->image_url($image, 'flashcard')->out(false);
        }

        if ($deck != 0) {
            $params = ['view' => 'play', 'id' => $cm->id, 'deck' => abs($deck), 'what' => 'initialize'];
            $playurl = new moodle_url('/mod/flashcard/view.php', $params);
            $template->playurl = $playurl->out(false);
            $template->title = get_string(($deck > 0) ? 'playwithme' : 'reinforce', 'flashcard');
        }

        return $this->output->render_from_template('mod_flashcard/deck', $template);
    }

    /**
     * prints the deck status for use in teacher's overview
     * @param object $flashcard the flashcard object
     * @param int $userid the user for which printing status
     * @param object $status the status of the decks, see flashcard_get_deck_status()
     * @return string
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    public function print_deck_status($flashcard, $userid, $status) {
        $template = new stdClass();

        for ($i = 0; $i < $flashcard->decks; $i++) {
            $cardsettpl = new stdClass();
            $cardsettpl->notfirst = ($i > 0);
            if ($status->decks[$i]->count) {
                $cardsettpl->hascards = true;
                $image = ($status->decks[$i]->reactivate) ? 'topenabled' : 'topdisabled';
                $cardsettpl->height = $status->decks[$i]->count * 3;
                $title = get_string('cardsindeck', 'flashcard', $status->decks[$i]->count);
                $cardsettpl->icon = $this->output->pix_icon($image, $title, 'flashcard');

                $dayslateness = floor((time() - $status->decks[$i]->lastaccess) / DAYSECS);

                // Decks are numbered from 1 in the instance settings.
                $delaykey = 'deck'.($i + 1).'_delay';
                if (empty($flashcard->$delaykey)) {
                    $flashcard->$delaykey = 0;
                }
                $reviewtime = $status->decks[$i]->lastaccess + ($flashcard->$delaykey * HOURSECS);
                $timetoreview = round(max(0, ($reviewtime - time()) / DAYSECS));
                $iconattrs = ['valign' => 'bottom'];
                $strtimetoreview = get_string('timetoreview', 'flashcard', $timetoreview);
                for ($j = 0; $j < min($dayslateness, floor($flashcard->$delaykey / 24)); $j++) {
                    $clocktpl = new stdClass();
                    $clocktpl->latemark = $this->output->pix_icon('clock', $strtimetoreview, 'flashcard', $iconattrs);
                    $cardsettpl->clocks[] = $clocktpl;
                }
                if ($dayslateness < $flashcard->$delaykey / 24) {
                    for (; $j < $flashcard->$delaykey / 24; $j++) {
                        $clocktpl = new stdClass();
                        $clocktpl->latemark = $this->output->pix_icon('shadowclock', $strtimetoreview, 'flashcard', $iconattrs);
                        $cardsettpl->clocks[] = $clocktpl;
                    }
                } else if ($dayslateness > $flashcard->$delaykey / 24) {
                    // Deck 1 has no release limit as cards can stay here as long as not viewed.
                    for ($j = 0; $j < min($dayslateness - floor($flashcard->$delaykey / 24), 4); $j++) {
                        $clocktpl = new stdClass();
                        $clocktpl->latemark = $this->output->pix_icon('overtime', $strtimetoreview, 'flashcard', $iconattrs);
                        $cardsettpl->clocks[] = $clocktpl;
                    }
                }
            } else {
                $cardsettpl->hascards = false;
            }
            $template->cardset[] = $cardsettpl;
        }

        $options = ['id' => $flashcard->cm->id, 'view' => 'summary', 'what' => 'reset', 'userid' => $userid];
        $reseturl = new moodle_url('/mod/flashcard/view.php', $options);
        $template->resetbutton = $this->output->single_button($reseturl, get_string('reset'));

        return $this->output->render_from_template('mod_flashcard/cardstatus', $template);
    }

    /**
     * prints some statistic counters about decks
     * @param object $flashcard
     * @param int $userid
     * @return string
     */
    public function print_deckcounts($flashcard, $userid = 0) {
        global $USER, $DB;

        if ($userid == 0) {
            $userid = $USER->id;
        }

        $sql = "
            SELECT
                MIN(accesscount) AS minaccess,
                MAX(accesscount) AS maxaccess,
                AVG(accesscount) AS avgaccess,
                SUM(accesscount) AS sumaccess
            FROM
                {flashcard_card}
            WHERE
                flashcardid = ? AND
                userid = ?
        ";

        $template = $DB->get_record_sql($sql, [$flashcard->id, $userid]);

        return $this->output->render_from_template('mod_flashcard/deckcounts', $template);
    }

    /**
     * Gets a file stored in the module context.
     *
     * @param object $flashcard the flashcard object
     * @param string $filearea
     * @param int $itemid
     * @return \stored_file|null null if there is no file.
     */
    protected function get_module_file($flashcard, $filearea, $itemid) {
        $cm = get_coursemodule_from_instance('flashcard', $flashcard->id);
        $context = context_module::instance($cm->id);
        $sort = 'itemid, filepath, filename';
        $files = get_file_storage()->get_area_files($context->id, 'mod_flashcard', $filearea, $itemid, $sort, false);

        return array_pop($files);
    }

    /**
     * Gets the url of a file stored in the module context.
     *
     * @param \stored_file $file
     * @param int $itemid
     * @return string
     */
    protected function get_module_file_url($file, $itemid) {
        $url = moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            'mod_flashcard',
            $file->get_filearea(),
            $itemid,
            '/',
            $file->get_filename()
        );
        return $url->out(false);
    }

    /**
     * Prints an image on card side.
     *
     * @param object $flashcard the flashcard object
     * @param string $imagefileid the file area and the item id, separated by a slash
     * @return string
     */
    public function print_image($flashcard, $imagefileid) {
        [$filearea, $itemid] = explode('/', $imagefileid);
        $imagefile = $this->get_module_file($flashcard, $filearea, $itemid);

        $template = new stdClass();
        if ($imagefile) {
            $template->imageurl = $this->get_module_file_url($imagefile, $itemid);
        } else {
            $template->imageurl = $this->output->image_url('notfound', 'flashcard')->out(false);
        }

        return $this->output->render_from_template('mod_flashcard/cardimage', $template);
    }

    /**
     * Plays a sound card.
     *
     * @param object $flashcard
     * @param string $soundfileid the file area and the item id, separated by a slash
     * @param string $autostart if 'true', the sound starts as soon as its card side is shown
     * @param string $htmlname base name of the player id
     * @return string
     */
    public function play_sound($flashcard, $soundfileid, $autostart = 'false', $htmlname = '') {
        [$filearea, $itemid] = explode('/', $soundfileid);
        $soundfile = $this->get_module_file($flashcard, $filearea, $itemid);

        if (!$soundfile) {
            return $this->output->pix_icon('notfound', '', 'flashcard');
        }

        if ($htmlname == '') {
            $htmlname = 'bell_'.rand(0, 100000);
        }

        $template = new stdClass();
        $template->id = $htmlname;
        $template->soundurl = $this->get_module_file_url($soundfile, $itemid);
        $template->autostart = ($autostart === 'true');

        return $this->output->render_from_template('mod_flashcard/cardsound', $template);
    }

    /**
     * Plays a video card.
     *
     * @param object $flashcard
     * @param string $videofileid the file area and the item id, separated by a slash
     * @param string $autostart not used by the player
     * @param string $htmlname base name of the player id
     * @param bool $thumb true for a thumbnail sized player
     * @return string
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function play_video($flashcard, $videofileid, $autostart = 'false', $htmlname = '', $thumb = false) {
        [$filearea, $itemid] = explode('/', $videofileid);
        $videofile = $this->get_module_file($flashcard, $filearea, $itemid);

        if (!$videofile) {
            return $this->output->pix_icon('notfound', '', 'flashcard');
        }

        if ($htmlname == '') {
            $htmlname = 'bell_'.rand(0, 100000);
        }

        $videofileurl = $this->get_module_file_url($videofile, $itemid);
        $videotype = pathinfo($videofile->get_filename(), PATHINFO_EXTENSION);

        return flashcard_flowplayer($flashcard, $videofileurl, $videotype, $htmlname, $thumb);
    }

    /**
     * Gets the url of a customisation file.
     *
     * @param object $flashcard
     * @param string $filearea
     * @param int $itemid
     * @return string|null null if there is no custom file.
     */
    public function print_custom_url($flashcard, $filearea, $itemid) {
        // Customisation files are always stored with a null item id.
        $customfile = $this->get_module_file($flashcard, $filearea, 0);

        return ($customfile) ? $this->get_module_file_url($customfile, $itemid) : null;
    }

    /**
     * Prints a graphical representation of decks, proportionally to card count.
     *
     * @param object $flashcard
     * @param object $card
     * @return string
     */
    public function print_cardcounts($flashcard, $card) {
        $template = new stdClass();
        $template->width0 = 1 + ($card->deck[0] ?? 0);
        $template->width1 = 1 + ($card->deck[1] ?? 0);

        if ($flashcard->decks >= 3) {
            $template->morethan3decks = true;
            $template->width2 = 1 + ($card->deck[2] ?? 0);
        }
        if ($flashcard->decks >= 4) {
            $template->morethan4decks = true;
            $template->width3 = 1 + ($card->deck[3] ?? 0);
        }

        return $this->output->render_from_template('mod_flashcard/cardcounts', $template);
    }

    /**
     * Builds the template data of a card side, for the play view.
     *
     * @param object $flashcard
     * @param int $mediatype one of the FLASHCARD_MEDIA_xxx constants
     * @param string $side side of the stored files : question or answer
     * @param int $cardid
     * @param string $text content of a text card
     * @param string $htmlname base name of the player id
     * @return stdClass
     */
    protected function card_side($flashcard, $mediatype, $side, $cardid, $text, $htmlname) {
        $autoplay = ($flashcard->audiostart) ? 'true' : 'false';

        $template = new stdClass();
        // All set, as a partial also looks for the missing variables in the parent context.
        $template->image = '';
        $template->sound = '';
        $template->video = '';
        $template->text = '';
        $template->imageandsound = ($mediatype == FLASHCARD_MEDIA_IMAGE_AND_SOUND);

        switch ($mediatype) {
            case FLASHCARD_MEDIA_IMAGE:
                $template->image = $this->print_image($flashcard, "{$side}imagefile/{$cardid}");
                break;

            case FLASHCARD_MEDIA_SOUND:
                $template->sound = $this->play_sound($flashcard, "{$side}soundfile/{$cardid}", $autoplay, $htmlname);
                break;

            case FLASHCARD_MEDIA_VIDEO:
                $template->video = $this->play_video($flashcard, "{$side}videofile/{$cardid}", $autoplay, $htmlname);
                break;

            case FLASHCARD_MEDIA_IMAGE_AND_SOUND:
                $template->image = $this->print_image($flashcard, "{$side}imagefile/{$cardid}");
                $template->sound = $this->play_sound($flashcard, "{$side}soundfile/{$cardid}", $autoplay, $htmlname);
                break;

            default:
                $template->text = format_text($text, FORMAT_HTML);
        }

        return $template;
    }

    /**
     * Prints the common play view, with a random card of the deck.
     *
     * @param object $flashcard
     * @param object $cm
     * @param array $cards
     * @param array $subquestions
     * @return string
     */
    public function playview($flashcard, $cm, $cards, $subquestions) {
        global $DB;

        // Same default value as in playview.php.
        $deck = optional_param('deck', 1, PARAM_INT);

        $random = rand(0, count($subquestions) - 1);
        $subquestion = $DB->get_record('flashcard_deckdata', ['id' => $subquestions[$random]->entryid]);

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

        $qtype = $flashcard->questionsmediatype;
        $atype = $flashcard->answersmediatype;

        $template = new stdClass();
        $template->questionsmediatype = $qtype;
        $template->answersmediatype = $atype;
        $template->maxitems = count($cards);
        $template->heading = $this->output->heading(format_string($flashcard->name));

        $question = $this->card_side($flashcard, $qtype, $back, $subquestion->id, $subquestion->questiontext, 'bell_q');
        $question->id = 'questiondiv';
        $question->class = ($qtype == FLASHCARD_MEDIA_VIDEO) ? 'flashcard-question-video' : 'flashcard-question';
        $question->hidden = false;
        $question->backgroundurl = $this->print_custom_url($flashcard, 'customback', 0);
        $template->question = $question;

        $answer = $this->card_side($flashcard, $atype, $front, $subquestion->id, $subquestion->answertext, 'bell_a');
        $answer->id = 'answerdiv';
        $answer->class = ($atype == FLASHCARD_MEDIA_VIDEO) ? 'flashcard-answer-video' : 'flashcard-answer';
        $answer->hidden = true;
        $answer->backgroundurl = $this->print_custom_url($flashcard, 'customfront', 0);
        $template->answer = $answer;

        $template->remaining = count($subquestions);

        $attrs = ['class' => 'flashcard-playbutton'];
        foreach (['igotit', 'ifailed'] as $command) {
            $params = [
                'id' => $cm->id,
                'what' => $command,
                'view' => 'play',
                'deck' => $deck,
                'cardid' => $subquestions[$random]->cardid,
            ];
            $url = new moodle_url('/mod/flashcard/view.php', $params);
            $button = $this->output->single_button($url, get_string($command, 'flashcard'), 'post', $attrs);
            $template->{$command.'button'} = $button;
        }

        $decksurl = new moodle_url('/mod/flashcard/view.php', ['id' => $cm->id, 'view' => 'checkdecks']);
        $template->decksurl = $decksurl->out(false);

        return $this->output->render_from_template('mod_flashcard/playview', $template);
    }

    /**
     * Prints result table
     *
     * @return string
     */
    public function finishtable() {
        $template = new stdClass();
        return $this->output->render_from_template('mod_flashcard/finished', $template);
    }

    /**
     * Print free action buttons
     * @param int $subquestionscount
     * @return string
     */
    public function freebuttons($subquestionscount) {
        global $COURSE;

        $template = new stdClass();
        $template->subquestionscount = $subquestionscount;
        $template->courseurl = new moodle_url('/course/view.php', ['id' => $COURSE->id]);

        return $this->output->render_from_template('mod_flashcard/freebuttons', $template);
    }

    /**
     * Prints the deck table, with the number of cards and the state of each deck.
     *
     * @param object $flashcard
     * @param object $cm
     * @param object $decks the status of the decks, see flashcard_get_deck_status()
     * @return string
     */
    public function check_decks($flashcard, $cm, $decks) {
        $titles = ['difficultcards', 'mediumeffortcards', 'easycards', 'trivialcards'];
        if ($flashcard->decks < 3) {
            $titles[1] = 'easycards';
        }

        // There are always two decks at least.
        $deckcount = min(max($flashcard->decks, 2), 4);

        $template = new stdClass();
        $template->boostrapdivider = 12 / $deckcount;

        for ($i = 0; $i < $deckcount; $i++) {
            $count = $decks->decks[$i]->count ?? 0;

            $decknum = 0;
            if ($count > 0) {
                // A negative number tells the deck has no card to review yet.
                $decknum = ($decks->decks[$i]->reactivate) ? $i + 1 : -($i + 1);
            }

            $decktpl = new stdClass();
            $decktpl->header = $this->output->heading(get_string($titles[$i], 'flashcard'));
            $decktpl->strdeck = get_string('cardsindeck', 'flashcard', $count);
            $decktpl->deck = $this->print_deck($flashcard, $cm, $decknum);
            $template->decks[] = $decktpl;
        }

        return $this->output->render_from_template('mod_flashcard/decks', $template);
    }
}
