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
 * A controller for the play view. Use cases: initialize, reset, igotit, ifailed.
 *
 * @package     mod_flashcard
 * @author      Gustav Delius (<1.8), Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   Valery Fremaux (https://www.activeprolearn.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License
 */

namespace mod_flashcard;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

use completion_info;

/**
 * MVC controller for playview page.
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class playview_controller extends base_controller {
    /**
     * Receives commands
     * @param string $cmd
     * @param object $data data from form.
     */
    public function receive($cmd, $data = null) {

        if (parent::receive($cmd, $data)) {
            return true;
        }

        switch ($cmd) {
            case 'initialize':
            case 'reset': {
                $this->data->deck = optional_param('deck', 1, PARAM_INT);
                break;
            }

            case 'ifailed':
            case 'igotit': {
                $this->data->cardid = required_param('cardid', PARAM_INT);
                break;
            }

            case 'deck': {
                $this->data->deck = required_param('deck', PARAM_INT);
                break;
            }
        }

        $this->received = true;
        return false;
    }

    /**
     * Get the played card, that must be a card of the current user in this flashcard.
     * @return object
     */
    protected function get_user_card() {
        global $DB, $USER;

        $params = [
            'id' => $this->data->cardid,
            'flashcardid' => $this->flashcard->id,
            'userid' => $USER->id,
        ];
        return $DB->get_record('flashcard_card', $params, '*', MUST_EXIST);
    }

    /**
     * Process the command
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     */
    public function process() {
        global $DB, $COURSE, $USER, $SESSION;

        parent::process();

        switch ($this->cmd) {

            /* ********************************** initialize a deck *************************************** */

            case 'initialize': {
                $select = "flashcardid = ? AND userid = ? AND deck = ? ";
                $params = [$this->flashcard->id, $USER->id, $this->data->deck];
                // Forget the cards of a previous play, maybe in another flashcard.
                unset($SESSION->flashcard_initials);
                if ($initials = $DB->get_records_select('flashcard_card', $select, $params)) {
                    $SESSION->flashcard_initials = implode(',', array_keys($initials));
                }
                unset($SESSION->flashcard_consumed);
                break;
            }

            /* ********************************** reset a deck *************************************** */

            case 'reset': {
                if (!empty($SESSION->flashcard_initials)) {
                    $initials = explode(',', $SESSION->flashcard_initials);
                    [$usql, $params] = $DB->get_in_or_equal($initials);
                    $select = "id $usql AND flashcardid = ? AND userid = ?";
                    $params[] = $this->flashcard->id;
                    $params[] = $USER->id;
                    $DB->set_field_select('flashcard_card', 'deck', $this->data->deck, $select, $params);
                }
                unset($SESSION->flashcard_consumed);
                break;
            }

            /* ********************************* a card was declared right ************************ */

            case 'igotit': {
                $card = $this->get_user_card();
                $olddeck = $card->deck;
                if ($card->deck < $this->flashcard->decks) {
                    // Push in upper deck.
                    $card->deck++;
                } else {
                    // If in last deck, consume it !!
                    if (!empty($SESSION->flashcard_consumed)) {
                        $SESSION->flashcard_consumed .= ','.$card->id;
                    } else {
                        $SESSION->flashcard_consumed = $card->id;
                    }
                }
                $card->lastaccessed = time();
                $card->accesscount++;
                $DB->update_record('flashcard_card', $card);

                /*
                 * If pre-last deck, we need check the completion condition for "all good",
                 * that is this is the last card that is passing to the last deck
                 * note we will also confirm in checkview.php
                 */

                $completion = new completion_info($COURSE);
                if ($completion->is_enabled($this->cm)) {

                    // All cards in flashcard.
                    $params = [
                        'flashcardid' => $this->flashcard->id,
                    ];
                    $allcards = $DB->count_records('flashcard_deckdata', $params);

                    if ($this->flashcard->completionallgood) {

                        if ($olddeck == $this->flashcard->decks - 1) {

                            // Note : decks are numbered from 1 to flashcards->decks value.
                            $params = [
                                'userid' => $USER->id,
                                'flashcardid' => $this->flashcard->id,
                                'deck' => $this->flashcard->decks,
                            ];
                            $lastdeckcards = $DB->count_records('flashcard_card', $params);

                            if ($lastdeckcards == $allcards) {
                                // Whatever the status of the last deck, we have brought all the cards there.
                                // Update completion state.
                                $completion->update_state($this->cm, COMPLETION_COMPLETE);
                            }
                        }
                    } else if ($this->flashcard->completionallviewed) {
                        // Allgood superseedes allviewed.
                        // Deck does not matter here, all viewed cards in all decks... usually the first one.
                        $params = [
                            'userid' => $USER->id,
                            'flashcardid' => $this->flashcard->id,
                        ];
                        $allseencards = $DB->count_records('flashcard_card', $params);
                        if ($allseencards >= min($allcards, $this->flashcard->completionallviewed)) {
                            // Update completion state.
                            $completion->update_state($this->cm, COMPLETION_COMPLETE);
                        }
                    }
                }
                break;
            }

            /* **************************** a card was declared wrong **************************** */

            case 'ifailed': {
                $card = $this->get_user_card();
                $card->lastaccessed = time();
                $card->accesscount++;

                $DB->update_record('flashcard_card', $card);

                if (!empty($SESSION->flashcard_consumed)) {
                    $SESSION->flashcard_consumed .= ','.$card->id;
                } else {
                    $SESSION->flashcard_consumed = $card->id;
                }

                // Note allgood cannot win with a failed card as card do not move.
                $completion = new completion_info($COURSE);
                if ($completion->is_enabled($this->cm)) {

                    // All cards in flashcard.
                    $params = [
                        'flashcardid' => $this->flashcard->id,
                    ];
                    $allcards = $DB->count_records('flashcard_deckdata', $params);

                    if ($this->flashcard->completionallviewed) {
                        // Deck does not matter here, all viewed cards in all decks... usually the first one.
                        $params = [
                            'userid' => $USER->id,
                            'flashcardid' => $this->flashcard->id,
                        ];
                        $allseencards = $DB->count_records('flashcard_card', $params);
                        if ($allseencards >= min($allcards, $this->flashcard->completionallviewed)) {
                            // Update completion state.
                            $completion->update_state($this->cm, COMPLETION_COMPLETE);
                        }
                    }
                }
                break;
            }
        }
    }
}
