Reviewed version for over 2.0.
Valery Fremaux 2008
With additions of Tomaz Murasz till 2013

USING THE Flashcard Activity
-----------------------------

1. Unzip the archive and read this file  ;-)

2. Make a new directory called flashcard in your
   modules directory. Put the files from this zip 
   into that directory.

3. Visit the admin page and your module should be 
   noticed and registered as a new entry in the 
   table "modules". This will also update the 
   tables for the matching questions.

4. Go into the quiz module and make some matching 
   questions.

5. Create a new flashcard activity. Select the 
   matching quiz question you want to use for importing.
   Force import when creating.

Major features
--------------

Now flashcard is completely autonomous module, except when importing a first set
of questions. As the flashcard module do provide in this version a complete editor for 
questions/answer couples, there is no absolute need to use a matching question.

The flashcard implements two play modes : 

- Freeplay mode : 

The users can use a single deck and rotate into cards for helping getting answers in memory.
This mode is similar to the old version (Gustav Delius') of flashcard. There is no instance 
memory of what is done in the deck.

The freeplay can be disabled by configuration.

- Leitner play mode

The users may use 2, 3 or 4 decks with a schedule for review that is calculated automatically.
The cards will propagate from most difficult decks to easier decks, as good answers are checked 
in by the users. The cards may backpropagate if "autodowngrade" mode is enabled and the review is not
performed in required time.

-- Summaries

Teachers now can access a summary of the game, to check user's assiduity and lateness.

Card management and multimedia aspects
-------------------------------------

Cards are edited as a set of quesion/answer couples. Question and answers can be flipped so
that questions are used as answers and answers as questions.

Any question or answer can be set a media mode. This flashcard version supports text cards, 
but also image cards and sound cards. For using images or sounds, just upload necessary files
where the file chooser will suggest it (you'll find a file chooser for each non text media 
input in the card editor). Then let the file name as it returns from the file chooser.

Handling manually file names could files be shared in the same course scope.

The flashcard can thus be used to construct :

Text -> Text
Text -> Image
Image -> Text
Image -> Image
Sound -> Image
Image -> Sound
Text -> Sound
Sound -> Text
Sound -> Sound

quizzes.

Adds-on to the new design : flashcard "by instance" customization
------------------------------------------------------------------

Flashcard instance can have card backgrounds and faces customized by uploading
some images in the settings of your instance. Additionaly you have provision 
to add additional CSS rules to adjust the layout of the card presentation.

This version maturity (2013101100)
----------------------

This version disontinues the previous way of handling media files and customisation
images, with more strict use of the Moodle file system. We DO NOT plan at the moment to provide
any cross upgrading script from the previous published version as a standard uprader, specially
handling diverging work about using media files.

In addition, this version now fully handles course completion requirements, and completes
properly summary and course overviews.

----------------------

2017022000 : Add models per instance selection.

2019011000 : Normailse the flashcard tasks.

=============== 2025090200 (X.X.0006) :

Coding style: the PSR12 operator spacing rules are now disabled at the top of the PHP files, as string concatenations are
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

=============== 2025090200 (X.X.0007) :

Coding style: phpcs and phpmd fixes (docblocks, short arrays, language strings order, unused variables...). No
functional change.

=============== 2025090200 (X.X.0008) :

Coding style: multi-line calls, class braces, control structures and switch cases now follow the PSR12 rules. No
functional change.

=============== 2025090200 (X.X.0009) :

The renderer now lives in classes/output/renderer.php, with the matching namespace, and loads the core classes and the plugin
library it needs. All its HTML sequences are moved to mustache templates (playview, cardside, cardimage, cardsound, deck, filepicker).
Fix: size of the question side when only one side is a video, style of the "I got it" button, unclosed tags in the play view,
missing separators between decks in the users summary. All sounds, mp3 included,
now use the standard HTML audio player instead of Flash, and follow the automatic start setting when a card side is shown.
Fix: names of the players and size of the videos in the free play view, image of the cards with image and sound in the management
page, delays of the decks in the users summary (shifted by one deck), review delay of deck 4 (was counted in seconds).
Fix: flipped decks in the free play view: the texts were not exchanged, and the media types were exchanged on every other card.
