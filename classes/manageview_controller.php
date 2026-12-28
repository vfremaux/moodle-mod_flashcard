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
 * A controller for the cards management view. Use case: delete.
 *
 * @package mod_flashcard
 * @author Valery Fremaux
 * @author Tomasz Muras
 * @copyright (C) 2026 Valery Fremaux (https://www.activeprolearn.com)
 * @license http://www.gnu.org/copyleft/gpl.html GNU Public License
 */

namespace mod_flashcard;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

/**
 * MVC for view management
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class manageview_controller extends base_controller {
    /**
     * Receives commands and data
     * @param string $cmd
     * @param object $data
     */
    public function receive($cmd, $data = null) {

        if (parent::receive($cmd, $data)) {
            // Parent succedded to proceed.
            return true;
        }

        switch ($cmd) {
            case 'delete': {
                $this->data->items = optional_param_array('items', [], PARAM_INT);
                break;
            }
        }

        $this->received = true;
        return false;
    }

    /**
     * Process the command.
     */
    public function process() {
        global $DB;

        parent::process();

        switch ($this->cmd) {

            /* ******************************* Delete a set of records **************************** */

            case 'delete': {

                if (empty($this->data->items)) {
                    // Nothing was selected.
                    break;
                }

                require_sesskey();

                // Only cards of this flashcard can be deleted.
                [$insql, $params] = $DB->get_in_or_equal($this->data->items);
                $params[] = $this->flashcard->id;
                $cardstodelete = $DB->get_records_select('flashcard_deckdata', "id $insql AND flashcardid = ?", $params);

                foreach ($cardstodelete as $card) {
                    flashcard_delete_attached_files($this->cm, $this->flashcard, $card);
                    $DB->delete_records('flashcard_deckdata', ['id' => $card->id]);
                    $DB->delete_records('flashcard_card', ['entryid' => $card->id]);
                }
                break;
            }
        }
    }
}
