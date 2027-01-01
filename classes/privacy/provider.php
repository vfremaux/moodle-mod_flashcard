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
 * Privacy provider of the flashcard module.
 *
 * @package     mod_flashcard
 * @author      Valery Fremaux <valery.fremaux@gmail.com>
 * @copyright   (C) 2026 Valery Fremaux (https://www.activeprolearn.com)
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_flashcard\privacy;

// Abusive PSR12 rule : adds useless spaces in string concatenation.
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceBefore
// phpcs:disable PSR12.Operators.OperatorSpacing.NoSpaceAfter
// phpcs:disable moodle.Commenting.ValidTags.Invalid

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\deletion_criteria;
use core_privacy\local\request\helper;
use core_privacy\local\request\writer;

/**
 * Describes, exports and deletes the user data stored by the module.
 *
 * @SuppressWarnings(PHPMD.BooleanArgumentFlag)
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describes the user data stored by the module.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {

        $fields = [
            'userid' => 'privacy:metadata:flashcard_card:userid',
            'flashcardid' => 'privacy:metadata:flashcard_card:flashcardid',
            'entryid' => 'privacy:metadata:flashcard_card:entryid',
            'deck' => 'privacy:metadata:flashcard_card:deck',
            'lastaccessed' => 'privacy:metadata:flashcard_card:lastaccessed',
        ];

        $collection->add_database_table('flashcard_card', $fields, 'privacy:metadata:flashcard_card');

        $fields = [
            'userid' => 'privacy:metadata:flashcard_userdeck_state:userid',
            'flashcardid' => 'privacy:metadata:flashcard_userdeck_state:flashcardid',
            'deck' => 'privacy:metadata:flashcard_userdeck_state:deck',
            'state' => 'privacy:metadata:flashcard_userdeck_state:state',
        ];

        $collection->add_database_table('flashcard_userdeck_state', $fields, 'privacy:metadata:flashcard_userdeck_state');

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param   int           $userid       The user to search.
     * @return  contextlist   $contextlist  The list of contexts used in this plugin.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        // Fetching flashcard_cards context should be sufficiant to get contexts where user is involved in.
        // It may have NO states if it has no deck cards.

        $sql = "
            SELECT
                c.id
            FROM
                {context} c
            INNER JOIN
                {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
            INNER JOIN
                {modules} m ON m.id = cm.module AND m.name = :modname
            INNER JOIN
                {flashcard} f ON f.id = cm.instance
            LEFT JOIN
                {flashcard_card} fc ON fc.flashcardid = f.id
            WHERE fc.userid = :userid
        ";

        $params = [
            'modname'           => 'flashcard',
            'contextlevel'      => CONTEXT_MODULE,
            'userid'  => $userid,
        ];

        $contextlist->add_from_sql($sql, $params);
        return $contextlist;
    }

    /**
     * Export all user data for the specified user, in the specified contexts, using the supplied exporter instance.
     *
     * @param   approved_contextlist    $contextlist    The approved contexts to export information for.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $user = $contextlist->get_user();

        foreach ($contextlist->get_contexts() as $ctx) {
            if ($ctx->contextlevel != CONTEXT_MODULE) {
                continue;
            }
            if (!$cm = get_coursemodule_from_id('flashcard', $ctx->instanceid)) {
                continue;
            }

            $data = new \stdClass();

            $params = ['flashcardid' => $cm->instance, 'userid' => $user->id];
            $cards = $DB->get_records('flashcard_card', $params);

            foreach ($cards as $card) {
                $data->decks[$card->deck][] = $card;
            }

            $states = $DB->get_records('flashcard_userdeck_state', $params);

            foreach ($states as $state) {
                $data->states[$state->deck][] = $state;
            }

            writer::with_context($ctx)->export_data([], $data);
        }
    }

    /**
     * Deletes the data of all users in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;

        if (empty($context)) {
            return;
        }

        $cm = $DB->get_record('course_modules', ['id' => $context->instanceid]);

        $DB->delete_records('flashcard_card', ['flashcardid' => $cm->instance]);
        $DB->delete_records('flashcard_userdeck_state', ['flashcardid' => $cm->instance]);
    }

    /**
     * Deletes the data of a user in several contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $ctx) {
            $cm = $DB->get_record('course_modules', ['id' => $ctx->instanceid]);
            $DB->delete_records('flashcard_card', ['flashcardid' => $cm->instance, 'userid' => $userid]);
            $DB->delete_records('flashcard_userdeck_state', ['flashcardid' => $cm->instance, 'userid' => $userid]);
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param   approved_userlist    $userlist The approved context and user information to delete information for.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $context = $userlist->get_context();

        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $cm = $DB->get_record('course_modules', ['id' => $context->instanceid]);

        foreach ($userlist->get_userids() as $uid) {
            $DB->delete_records('flashcard_card', ['flashcardid' => $cm->instance, 'userid' => $uid]);
            $DB->delete_records('flashcard_userdeck_state', ['flashcardid' => $cm->instance, 'userid' => $uid]);
        }
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param   userlist    $userlist   The userlist containing the list of users who have data in this context/plugin combination.
     *
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();

        if (!is_a($context, \context_module::class)) {
            return;
        }

        // Find users in cards.
        $sql = "
            SELECT
                fc.userid
            FROM
                  {course_modules} cm,
                  {modules} m,
                  {flashcard} f,
                  {flashcard_card} fc
            WHERE
                cm.module = m.id AND
                m.name = :modname AND
                cm.instance = f.id AND
                f.id = fc.flashcardid AND
                cm.id = :contextid
        ";

        $params = [
            'contextid'     => $context->instanceid,
            'modname'     => 'flashcard',
        ];

        $userlist->add_from_sql('userid', $sql, $params);

        // Find users with ratings.
        $sql = "
            SELECT
                fuds.userid
            FROM
                  {course_modules} cm,
                  {modules} m,
                  {flashcard} f,
                  {flashcard_userdeck_state} fuds
            WHERE
                cm.module = m.id AND
                m.name = :modname AND
                cm.instance = f.id AND
                f.id = fuds.flashcardid AND
                cm.id = :contextid
        ";

        $params = [
            'contextid'     => $context->instanceid,
            'modname'     => 'flashcard',
        ];
        $userlist->add_from_sql('userid', $sql, $params);
    }
}
