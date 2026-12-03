// extra's voor de stijl "liquid glass" (index.php). de werking zelf zit in kiosk.js.
(() => {
    'use strict';

    const film = document.getElementById('film');
    const filmKader = document.getElementById('filmKader');
    const body = document.body;
    const minderTransparant = window.matchMedia('(prefers-reduced-transparency: reduce)').matches;

    // ---------------------------------------------------------------
    // 1. het licht van de film kleurt de achtergrond
    //    (een heel klein plaatje van het filmbeeld, groot en wazig gemaakt).
    //    alleen opnieuw tekenen als er echt een ander filmbeeld is
    // ---------------------------------------------------------------

    const canvas = document.getElementById('ambient');
    const ctx = canvas.getContext('2d', { alpha: false });
    let vorige = 0;
    let vorigeTijd = -1;

    function teken(nu) {
        requestAnimationFrame(teken);
        if (nu - vorige < 120 || film.readyState < 2) return;
        if (film.currentTime === vorigeTijd) return;
        vorige = nu;
        vorigeTijd = film.currentTime;
        ctx.drawImage(film, 0, 0, canvas.width, canvas.height);
    }
    if (!minderTransparant) requestAnimationFrame(teken);

    // ---------------------------------------------------------------
    // 2. de lens: het filmbeeld onder de greep wordt vergroot en gebogen.
    //    we maken een "verschuivingskaart": rood = links/rechts, groen = op/neer
    // ---------------------------------------------------------------

    const LENS = 128;

    function maakLensKaart() {
        const c = document.createElement('canvas');
        c.width = c.height = LENS;
        const g = c.getContext('2d');
        const beeld = g.createImageData(LENS, LENS);
        const r = LENS / 2;

        for (let y = 0; y < LENS; y++) {
            for (let x = 0; x < LENS; x++) {
                const dx = (x + 0.5 - r) / r;
                const dy = (y + 0.5 - r) / r;
                const d = Math.hypot(dx, dy);
                let ox = 0;
                let oy = 0;
                if (d < 1) {
                    // in het midden licht vergroten, naar de rand toe sterk buigen
                    const k = 0.22 + 0.78 * Math.pow(d, 4);
                    ox = -dx * k;
                    oy = -dy * k;
                }
                const i = (y * LENS + x) * 4;
                beeld.data[i] = Math.round(128 + ox * 127);
                beeld.data[i + 1] = Math.round(128 + oy * 127);
                beeld.data[i + 2] = 128;
                beeld.data[i + 3] = 255;
            }
        }
        g.putImageData(beeld, 0, 0);
        return c.toDataURL();
    }

    // svg-filters als backdrop-filter werken (nu) alleen in chromium (chrome, edge)
    const kanLens = !!window.chrome && !minderTransparant
        && (CSS.supports('backdrop-filter', 'url(#lens)') || CSS.supports('-webkit-backdrop-filter', 'url(#lens)'));
    if (kanLens) {
        document.getElementById('lensKaart').setAttribute('href', maakLensKaart());
        body.classList.add('heeft-lens');
    }

    // ---------------------------------------------------------------
    // 3. de greep wordt pas een lens als je hem vasthoudt
    //    (Apple: schuifknoppen krijgen glas als je ze gebruikt)
    // ---------------------------------------------------------------

    filmKader.addEventListener('pointerdown', () => {
        if (body.classList.contains('is-punt')) body.classList.add('is-slepen');
    });
    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach((type) => {
        filmKader.addEventListener(type, () => body.classList.remove('is-slepen'));
    });
})();
