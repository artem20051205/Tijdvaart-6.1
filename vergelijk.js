// toen en nu vergelijken
// links zie je de film (1929), rechts de foto van nu
// met de lijn schuif je tussen de twee
// film komt uit script.js

const vergelijk = document.getElementById('vergelijk');
const nuFoto = document.getElementById('nu-foto');
const verder = document.getElementById('verder');

// laten zien bij een punt (alleen als het punt een foto heeft)
function toonVergelijk(punt) {
    if (!punt.foto) {
        vergelijk.hidden = true;
        return;
    }

    nuFoto.src = punt.foto;
    zetLijn(50); // de lijn in het midden
    vergelijk.hidden = false;
}

// de lijn op een plek zetten (0 = helemaal links, 100 = helemaal rechts)
function zetLijn(procent) {
    procent = Math.min(100, Math.max(0, procent));
    vergelijk.style.setProperty('--split', procent + '%');
}

// slepen met muis of vinger (pointer = allebei)
let slepen = false;

function beweeg(e) {
    const vak = vergelijk.getBoundingClientRect();
    zetLijn(((e.clientX - vak.left) / vak.width) * 100);
}

vergelijk.addEventListener('pointerdown', (e) => {
    if (e.target === verder) return; // de knop is geen sleep
    slepen = true;
    vergelijk.setPointerCapture(e.pointerId); // blijven volgen, ook buiten het vak
    beweeg(e);
});

vergelijk.addEventListener('pointermove', (e) => {
    if (slepen) beweeg(e);
});

vergelijk.addEventListener('pointerup', () => {
    slepen = false;
});

// verder varen: film weer aan
verder.addEventListener('click', () => film.play());

// speelt de film, dan de foto weg
film.addEventListener('play', () => {
    vergelijk.hidden = true;
});
