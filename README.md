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
Coding style: clear the Moodle phpcs and phpmd findings on the whole plugin (headers, docblocks, long lines, unused variables,
order of the language strings).
Fix: undefined variables and objects: custom completion rules now use the real user and return a valid completion state, privacy
deletion for a user, card summary view, question import, user activity outline, link to hidden instances in the index page,
sound and video autostart and cards counter in the free play view.
Fix: missing accented letters in the French help texts.
Coding style: mustache templates now have an example context and valid HTML (obsolete attributes moved to styles.css, free play
layout without nested table rows).
Fix: titles of the decks in the play view, decks 3 and 4 in the card summary, templates of the review reminder mails, export of the
user data and search of the users in a context (privacy API), label of the "all cards known" completion rule.

2025090200 (X.X.0007) : Coding style: phpcs and phpmd fixes (docblocks, short arrays, language strings order, unused
variables...). No functional change.

2025090200 (X.X.0008) : Coding style: multi-line calls, class braces, control structures and switch cases now follow the
PSR12 rules. No functional change.

2025090200 (X.X.0009) : The renderer now lives in classes/output/renderer.php, with the matching namespace, and loads the
core classes and the plugin library it needs. All its HTML sequences are moved to mustache templates (playview, cardside, cardimage, cardsound, deck, filepicker).
Fix: size of the question side when only one side is a video, style of the "I got it" button, unclosed tags in the play view,
missing separators between decks in the users summary. All sounds, mp3 included,
now use the standard HTML audio player instead of Flash, and follow the automatic start setting when a card side is shown.
Fix: names of the players and size of the videos in the free play view, image of the cards with image and sound in the management
page, delays of the decks in the users summary (shifted by one deck), review delay of deck 4 (was counted in seconds).
Fix: flipped decks in the free play view: the texts were not exchanged, and the media types were exchanged on every other card.
