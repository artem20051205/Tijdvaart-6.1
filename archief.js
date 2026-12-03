// "Meer uit het archief": een venster met de lange tekst en oude foto's
// en het colofon (informatie over de app)

const meerKnop = document.getElementById('meer-knop');
const meerVenster = document.getElementById('meer-venster');
const meerTitel = document.getElementById('meer-titel');
const meerTekst = document.getElementById('meer-tekst');
const galerij = document.getElementById('galerij');
const colofon = document.getElementById('colofon');

// de knop alleen laten zien als het punt iets extra's heeft
function zetMeerKnop(punt) {
    meerKnop.hidden = !punt || (!langeTekstVan(punt) && punt.archief.length === 0);
}

// het venster vullen met de lange tekst en de foto's van het huidige punt
function openMeer() {
    const punt = huidigPunt; // uit script.js
    film.pause();

    meerTitel.textContent = titelVan(punt);

    // de lange tekst: elke witregel wordt een nieuwe alinea
    meerTekst.innerHTML = '';
    langeTekstVan(punt).split(/\n\s*\n/).forEach((stuk) => {
        const p = document.createElement('p');
        p.textContent = stuk; // textContent: veilig, geen html
        meerTekst.appendChild(p);
    });

    // de oude foto's met wat erop staat en wie ze maakte
    galerij.innerHTML = '';
    punt.archief.forEach((foto) => {
        const figuur = document.createElement('figure');
        const img = document.createElement('img');
        const onderschrift = document.createElement('figcaption');

        img.src = foto.bestand;
        img.alt = foto.omschrijving;
        img.loading = 'lazy';
        onderschrift.textContent = foto.omschrijving + (foto.maker ? ' (' + foto.maker + ')' : '');

        // tik op een foto: groot of weer klein
        figuur.addEventListener('click', () => figuur.classList.toggle('groot'));

        figuur.append(img, onderschrift);
        galerij.appendChild(figuur);
    });

    meerVenster.hidden = false;
    meerVenster.querySelector('.venster-inhoud').scrollTop = 0;
}

meerKnop.addEventListener('click', openMeer);

// het colofon openen met de i-knop
document.getElementById('info-knop').addEventListener('click', () => {
    colofon.hidden = false;
});

// alle vensters dicht
function sluitVensters() {
    meerVenster.hidden = true;
    colofon.hidden = true;
}

// dicht met de sluit-knop, of door naast het venster te tikken
document.querySelectorAll('.venster').forEach((venster) => {
    venster.addEventListener('click', (e) => {
        if (e.target === venster || e.target.classList.contains('sluiten')) {
            sluitVensters();
        }
    });
});
