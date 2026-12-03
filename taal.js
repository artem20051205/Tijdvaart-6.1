// Nederlands en Engels
// de teksten van de punten komen uit de database (titel_en, tekst_kort_en)
// de vaste woorden op het scherm staan hier

let taal = 'nl';

const woorden = {
    nl: {
        ondertitel: 'Vaar mee over de Oudegracht in 1929',
        welkom: 'Welkom aan boord',
        uitleg: 'Druk op play of kies een punt.',
        verder: 'Verder varen ▶',
        nu: 'Nu',
        knop: 'English',
        meer: 'Meer uit het archief',
        sluiten: 'Sluiten ✕',
        colofon: 'Over Tijdvaart',
        overArchief: "Het Utrechts Archief is het geheugen van de stad en provincie Utrecht. Het archief bewaart documenten, foto's, films en kaarten over de geschiedenis van Utrecht. Je vindt het archief aan de Hamburgerstraat 28 en op hetutrechtsarchief.nl.",
        deApp: 'Deze app',
        overApp: "Tijdvaart is gemaakt voor de tentoonstelling Ontmoet de Oudegracht. In 2027 is de Oudegracht 900 jaar oud. Je vaart mee met een film uit 1929 en vergelijkt toen en nu.",
        gemaaktDoor: 'Gemaakt door',
        maker: 'Artem, student Webdevelopment, Grafisch Lyceum Utrecht, 2026.',
        bronnen: 'Bronnen',
        bronFilm: 'Film: Een vaart door de Utrechtsche grachten, Polygoon, 1929. Collectie Het Utrechts Archief.',
        bronArchief: "Oude foto's en teksten: collectie Het Utrechts Archief.",
        bronNu: "Foto's van nu: Artem, 2026.",
        bronKaart: 'Kaart: © OpenStreetMap-bijdragers, Leaflet.',
    },
    en: {
        ondertitel: 'Sail along the Oudegracht in 1929',
        welkom: 'Welcome aboard',
        uitleg: 'Press play or choose a point.',
        verder: 'Sail on ▶',
        nu: 'Now',
        knop: 'Nederlands',
        meer: 'More from the archive',
        sluiten: 'Close ✕',
        colofon: 'About Tijdvaart',
        overArchief: 'Het Utrechts Archief is the memory of the city and province of Utrecht. The archive keeps documents, photos, films and maps about the history of Utrecht. You can find the archive at Hamburgerstraat 28 and on hetutrechtsarchief.nl.',
        deApp: 'This app',
        overApp: 'Tijdvaart was made for the exhibition Meet the Oudegracht. In 2027 the Oudegracht is 900 years old. You sail along with a film from 1929 and compare then and now.',
        gemaaktDoor: 'Made by',
        maker: 'Artem, Web Development student, Grafisch Lyceum Utrecht, 2026.',
        bronnen: 'Sources',
        bronFilm: 'Film: A trip through the canals of Utrecht, Polygoon, 1929. Collection of Het Utrechts Archief.',
        bronArchief: 'Old photos and texts: collection of Het Utrechts Archief.',
        bronNu: 'Photos of today: Artem, 2026.',
        bronKaart: 'Map: © OpenStreetMap contributors, Leaflet.',
    },
};

// Engels leeg in het CMS? dan toch het Nederlands laten zien
function titelVan(punt) {
    return (taal === 'en' && punt.titel_en) || punt.titel;
}

function tekstVan(punt) {
    return (taal === 'en' && punt.tekst_kort_en) || punt.tekst_kort;
}

function langeTekstVan(punt) {
    return (taal === 'en' && punt.tekst_lang_en) || punt.tekst_lang;
}

const taalKnop = document.getElementById('taal');

// elk element met data-woord="..." krijgt het woord in de goede taal
function vulWoorden() {
    document.querySelectorAll('[data-woord]').forEach((el) => {
        el.textContent = woorden[taal][el.dataset.woord];
    });
    taalKnop.textContent = woorden[taal].knop;
}

// een andere taal kiezen en alles opnieuw invullen
function zetTaal(nieuweTaal) {
    taal = nieuweTaal;
    document.documentElement.lang = taal;
    vulWoorden();
    toon(huidigPunt); // uit script.js
}

vulWoorden(); // bij het laden (o.a. het colofon)

taalKnop.addEventListener('click', () => {
    zetTaal(taal === 'nl' ? 'en' : 'nl');
});
