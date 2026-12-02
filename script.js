// de punten in de film
// punten komt uit de database (zie index.php)

const film = document.getElementById('film');
const lijst = document.getElementById('punten');
const titel = document.getElementById('titel');
const tekst = document.getElementById('tekst');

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
function toon(punt) {
    titel.textContent = punt.titel;
    tekst.textContent = punt.tekst_kort;

    punten.forEach((p) => p.knop.classList.remove('actief'));
    punt.knop.classList.add('actief');
}

// bij een punt in de film: tekst veranderen
film.addEventListener('timeupdate', () => {
    autostop();

    const t = film.currentTime;
    const punt = punten.filter((p) => p.tijd <= t).pop();

    if (punt && titel.textContent !== punt.titel) toon(punt);

    // terug naar het begin: welkomsttekst weer laten zien
    if (!punt && titel.textContent !== 'Welkom aan boord') {
        titel.textContent = 'Welkom aan boord';
        tekst.textContent = 'Druk op play of kies een punt.';
        punten.forEach((p) => p.knop.classList.remove('actief'));
    }
});
