// eigen knoppen voor de film, groot genoeg voor een vinger
// (de gewone knoppen van de browser zijn te klein voor een touchscreen)
// film komt uit script.js

const speelKnop = document.getElementById('speel');
const tijdlijn = document.getElementById('tijdlijn');
const tijdTekst = document.getElementById('tijd');

function speelOfPauze() {
    if (film.paused) {
        film.play();
    } else {
        film.pause();
    }
}

speelKnop.addEventListener('click', speelOfPauze);
film.addEventListener('click', speelOfPauze); // ook op de film zelf tikken

// het teken op de knop: ▶ als de film stilstaat, ❚❚ als hij speelt
film.addEventListener('play', () => {
    speelKnop.textContent = '❚❚';
});
film.addEventListener('pause', () => {
    speelKnop.textContent = '▶';
});

// 75 seconden -> "1:15"
function alsMinuten(seconden) {
    const min = Math.floor(seconden / 60);
    const sec = Math.floor(seconden % 60);
    return min + ':' + String(sec).padStart(2, '0');
}

// de tijdlijn is net zo lang als de film
film.addEventListener('loadedmetadata', () => {
    tijdlijn.max = film.duration;
});

// de tijdlijn loopt mee met de film
film.addEventListener('timeupdate', () => {
    tijdlijn.value = film.currentTime;
    tijdTekst.textContent = alsMinuten(film.currentTime);
});

// de tijdlijn verschuiven = door de film spoelen
tijdlijn.addEventListener('input', () => {
    film.currentTime = tijdlijn.value;
});
