// raakt niemand het scherm 90 seconden aan, dan begint alles opnieuw
// zo staat de film klaar voor de volgende bezoeker

const WACHTTIJD = 90 * 1000; // in milliseconden
let wekker;

function opnieuwBeginnen() {
    // de film speelt nog: dan kijkt er waarschijnlijk iemand, nog even wachten
    if (!film.paused) {
        startWekker();
        return;
    }

    // het startscherm staat er al: niets te doen
    if (!start.hidden) {
        startWekker();
        return;
    }

    film.currentTime = 0;
    vergelijk.hidden = true; // uit vergelijk.js
    sluitVensters(); // uit archief.js
    toonStart(); // uit start.js
    zetTaal('nl'); // uit taal.js
    toon(null); // uit script.js
    kaart.fitBounds(lijn.getBounds(), { padding: [30, 30] }); // uit kaart.js
}

// de wekker opnieuw zetten
function startWekker() {
    clearTimeout(wekker);
    wekker = setTimeout(opnieuwBeginnen, WACHTTIJD);
}

// elke aanraking, klik of toets zet de wekker opnieuw
document.addEventListener('pointerdown', startWekker);
document.addEventListener('keydown', startWekker);

startWekker();
