// prototype 2: punten in de film

const punten = [
    { nr: '1', titel: 'Gaardbrug', tijd: 47, lat: 52.089199, lng: 5.121168, tekst: 'De Gaardbrug is genoemd naar de tuin van de bisschop: de "gaard".' },
    //{ nr: '1a', titel: 'Werven en werfkelders', tijd: 59, lat: 52.089492, lng: 5.120977, tekst: 'Handelaren bewaarden hun spullen in de kelders onder de straat.' },
    { nr: '2', titel: 'Maartensbrug', tijd: 96, lat: 52.090393, lng: 5.120388, tekst: 'De oudste brug over de Oudegracht. De eerste stenen brug is uit 1404.' },
    //{ nr: '2a', titel: 'Vismarkt', tijd: 107, lat: 52.090726, lng: 5.120283, tekst: 'De oudste markt van Utrecht. Hier wordt al eeuwen vis verkocht.' },
    { nr: '3', titel: 'Kalisbrug', tijd: 112, lat: 52.090878, lng: 5.120236, tekst: 'Op deze brug werd vroeger vis verkocht.' },
    { nr: '4', titel: 'Stadhuisbrug', tijd: 142, lat: 52.09156, lng: 5.119613, tekst: 'Het stadhuis staat direct aan deze brug.' },
];

const film = document.getElementById('film');
const lijst = document.getElementById('punten');
const titel = document.getElementById('titel');
const tekst = document.getElementById('tekst');

// een knop voor elk punt
punten.forEach((punt) => {
    const knop = document.createElement('button');
    knop.textContent = punt.nr;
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
}

// automatisch pauzeren als de film bij een punt komt
let laatsteTijd = 0;

function autostop() {
    if (film.seeking) return;
    const t = film.currentTime;
    const bereikt = punten.some((p) => laatsteTijd < p.tijd && p.tijd <= t);
    if (bereikt) film.pause();
    laatsteTijd = t;
}

// bij spoelen of klikken op een knop: opnieuw tellen vanaf de nieuwe plek
film.addEventListener('seeking', () => {
    laatsteTijd = film.currentTime;
});

// tekst van het punt laten zien en de knop oplichten
function toon(punt) {
    titel.textContent = punt.titel;
    tekst.textContent = punt.tekst;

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
