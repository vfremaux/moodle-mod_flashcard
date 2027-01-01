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
 * A common base class for all flashcard controllers.
 *
 * @package     mod_flashcard
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   Valery Fremaux (https://www.activeprolearn.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_flashcard;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

use Stdclass;
use Exception;

/**
 * Base controller for all controllers.
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class base_controller {
    /** @var object $cmd command */
    protected $cmd;

    /** @var object $data form data */
    protected $data;

    /** @var bool $received Tells if controller is loaded with data. */
    protected $received;

    /** @var object $flashcard The flashcard instance */
    protected $flashcard;

    /** @var object $cm The course module instance */
    protected $cm;

    /** @var mixed $url return url for error sideways. */
    protected $url;

    /** @var string $out If controller needs to produce some output, put it in this var */
    public $out;

    /**
     * Constructor.
     * @param object $flashcard
     * @param object $cm course module
     * @param string $url
     */
    public function __construct($flashcard, $cm, $url = '') {
        $this->flashcard = $flashcard;
        $this->cm = $cm;
        $this->url = $url;
        $this->received = false;
        $this->out = '';
    }

    /**
     * Receives command and parameters.
     * @param string $cmd
     * @param object $data
     */
    public function receive($cmd, $data = null) {

        $this->cmd = $cmd;

        if (!empty($data)) {
            $this->data = $data;
            $this->received = true;
            return true; // Tells child class we are loaded.
        } else {
            $this->data = new StdClass();
        }

        return false; // Tells child class to load it's part.
    }

    /**
     * Processes the command.
     */
    public function process() {
        if (!$this->received) {
            throw new Exception("Controller invoked without data.");
        }

        return false; // Base controller does not process any command.
    }
}
