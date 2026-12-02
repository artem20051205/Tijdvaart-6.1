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
    },
    en: {
        ondertitel: 'Sail along the Oudegracht in 1929',
        welkom: 'Welcome aboard',
        uitleg: 'Press play or choose a point.',
        verder: 'Sail on ▶',
        nu: 'Now',
        knop: 'Nederlands',
    },
};

// Engels leeg in het CMS? dan toch het Nederlands laten zien
function titelVan(punt) {
    return (taal === 'en' && punt.titel_en) || punt.titel;
}

function tekstVan(punt) {
    return (taal === 'en' && punt.tekst_kort_en) || punt.tekst_kort;
}

const taalKnop = document.getElementById('taal');

// een andere taal kiezen en alles opnieuw invullen
function zetTaal(nieuweTaal) {
    taal = nieuweTaal;
    document.documentElement.lang = taal;

    // elk element met data-woord="..." krijgt het woord in de nieuwe taal
    document.querySelectorAll('[data-woord]').forEach((el) => {
        el.textContent = woorden[taal][el.dataset.woord];
    });

    taalKnop.textContent = woorden[taal].knop;
    toon(huidigPunt); // uit script.js
}

taalKnop.addEventListener('click', () => {
    zetTaal(taal === 'nl' ? 'en' : 'nl');
});
