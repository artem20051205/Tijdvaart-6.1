// de punten in de film
// punten komt uit de database (zie index.php)

const film = document.getElementById('film');
const lijst = document.getElementById('punten');
const titel = document.getElementById('titel');
const tekst = document.getElementById('tekst');

// het punt waar de boot nu is (null = nog voor het eerste punt)
let huidigPunt = null;

// een knop voor elk punt
punten.forEach((punt) => {
    const knop = document.createElement('button');
    knop.textContent = punt.nummer;
    knop.title = punt.titel;
    knop.addEventListener('click', () => gaNaar(punt));
    punt.knop = knop;
    lijst.appendChild(knop);
});

// de film naar een punt spoelen (voor de knoppen en de kaart)
function gaNaar(punt) {
    film.currentTime = punt.tijd;
    film.pause();
    toon(punt);
    toonVergelijk(punt); // uit vergelijk.js
}

// automatisch pauzeren als de film bij een punt komt
let laatsteTijd = 0;

function autostop() {
    if (film.seeking) return;
    const t = film.currentTime;
    const bereikt = punten.find((p) => laatsteTijd < p.tijd && p.tijd <= t);
    if (bereikt) {
        film.pause();
        toonVergelijk(bereikt); // 1929 en nu vergelijken
    }
    laatsteTijd = t;
}

// bij spoelen of klikken op een knop: opnieuw tellen vanaf de nieuwe plek
film.addEventListener('seeking', () => {
    laatsteTijd = film.currentTime;
});

// tekst van het punt laten zien en de knop oplichten
// titelVan(), tekstVan() en woorden komen uit taal.js
function toon(punt) {
    huidigPunt = punt;
    punten.forEach((p) => p.knop.classList.toggle('actief', p === punt));
    zetMeerKnop(punt); // uit archief.js

    // nog geen punt: de welkomsttekst
    if (!punt) {
        titel.textContent = woorden[taal].welkom;
        tekst.textContent = woorden[taal].uitleg;
        return;
    }

    titel.textContent = titelVan(punt);
    tekst.textContent = tekstVan(punt);
}

// bij een nieuw punt in de film: tekst veranderen
film.addEventListener('timeupdate', () => {
    autostop();

    const punt = punten.filter((p) => p.tijd <= film.currentTime).pop() || null;
    if (punt !== huidigPunt) toon(punt);
});
