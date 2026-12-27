moodle-mod_flashcard
====================

A module providing a memoizing helper activity using Leitner model

2017022000 : Add models per instance selection.

2019011000 : Normailse the flashcard tasks.

2019121100 : Fix the completion rules

2025090200 (X.X.0006) : Coding style: the PSR12 operator spacing rules are now disabled at the top of the PHP files, as string concatenations are
written without spaces.

Fix: PHP parse error in classes/playview_controller.php (wrong separator after a case), that broke the play view.
The answers to the cards are processed again: the controller received no data, and could not find some core classes.
Failed cards are now set aside until the deck is played again (the page and the controller did not use the same session data),
and the reset command moves the right cards.
Cards can be deleted again from the management page, with their media files. The session key is now required to do it.
A confirmation is asked before deleting cards.
Coding style: the header docblock of the PHP files is now followed by a single blank line.
