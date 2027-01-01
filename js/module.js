/**
 *
 *
 */
// jshint undef:false, unused:false

var cards = new Array(maxitems);
for (i = 0; i < maxitems; i++) {
    cards[i] = true;
}

// Shows a card side, and plays its sound if the activity starts sounds automatically.

function show_side(id) {
    var side = document.getElementById(id);
    side.style.display = "table-cell";
    start_sound(side);
}

// Hides a card side, and stops its sound.

function hide_side(id) {
    var side = document.getElementById(id);
    var sound = side.querySelector('audio');
    side.style.display = "none";
    if (sound) {
        sound.pause();
    }
}

function start_sound(side) {
    var sound = side.querySelector('audio[data-autostart]');
    var playing;
    if (!sound) {
        return;
    }
    if (sound.readyState > 0) {
        sound.currentTime = 0;
    }
    playing = sound.play();
    if (playing) {
        // The browser may refuse to play before the first user action : the controls remain available.
        playing.catch(function() {
            return;
        });
    }
}

// Plays the sound of the side that is visible when the page loads.

function start_first_sound() {
    var side = document.getElementById('questiondiv') || document.getElementById('f0');
    if (side) {
        start_sound(side);
    }
}

function clicked(type, item) {
    hide_side(type + item);
    if (type === 'f') {
        oldtype = 'b';
    } else {
        oldtype = 'f';
    }

    show_side(oldtype + item);

    if (type === 'f') {
        if (atype === 4) {
            api = flowplayer(1);
            api.play();
        }
    }
    if (type === 'b') {
        if (qtype === 4) {
            api = flowplayer();
            api.play();
        }
    }
}

// Free play only.

function next_card() {
    hide_side('f' + currentitem);
    hide_side('b' + currentitem);
    do {
        currentitem++;
        if (currentitem >= maxitems) {
            currentitem = 0;
        }
    } while (cards[currentitem] !== true);

    show_side('f' + currentitem);
}

function previous_card() {
    hide_side('f' + currentitem);
    hide_side('b' + currentitem);
    do {
        currentitem--;
        if (currentitem < 0) {
            currentitem = maxitems - 1;
        }
    } while (cards[currentitem] !== true);
    show_side('f' + currentitem);
}

function remove_card() {
    remaining--;
    document.getElementById('remain').innerHTML = remaining;
    if (remaining === 0) {
        hide_side('f' + currentitem);
        hide_side('b' + currentitem);
        document.getElementById('finished').style.display = "table-cell";
        document.getElementById('next').disabled = true;
        document.getElementById('previous').disabled = true;
        document.getElementById('remove').disabled = true;
    } else {
        cards[currentitem] = false;
        next_card();
    }
}

// Leitner play only.

function togglecard() {
    var questionobj = document.getElementById("questiondiv");
    var api;
    if (questionobj.style.display === "none") {
        hide_side('answerdiv');
        show_side('questiondiv');

        // Controls the video player switching.
        if (atype === 4) {
            api = $('#bell_a_player').data('flowplayer');
            api.stop();
            api.unload();
        }
        if (qtype === 4) {
            api = $('#bell_q_player').data('flowplayer');
            api.bind("error", function(e, api) {
                 alert(e.code + ' ' + e.message);
            });
            api.play();
        }
    } else {
        hide_side('questiondiv');
        show_side('answerdiv');

        // Controls the video player switching.
        if (atype === 4) {
            api = $('#bell_a_player').data('flowplayer');
            api.bind("error", function(e, api) {
                 alert(e.code + ' ' + e.message);
            });
            api.play();
        }
        if (qtype === 4) {
            api = $('#bell_q_player').data('flowplayer');
            api.stop();
            api.unload();
        }
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start_first_sound);
} else {
    start_first_sound();
}
