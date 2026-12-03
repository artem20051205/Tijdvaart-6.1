// beheer: een punt kiezen in de film, op de kaart zetten en de foto van nu uitlijnen
(() => {
    'use strict';

    const data = window.PUNT;
    const $ = (id) => document.getElementById(id);

    const film = $('film');
    const filmBalk = $('filmBalk');
    const filmTijd = $('filmTijd');
    const afspelen = $('afspelen');
    const tijdVeld = $('tijd');
    const tijdTekst = $('tijdTekst');
    const naarMoment = $('naarMoment');
    const latVeld = $('lat');
    const lngVeld = $('lng');

    function tijdNaarTekst(s) {
        const min = Math.floor(s / 60);
        const sec = (s - min * 60).toFixed(1).padStart(4, '0');
        return min + ':' + sec;
    }

    // ---------------------------------------------------------------
    // film
    // ---------------------------------------------------------------

    // film naar het moment van dit punt (metadata kan al geladen zijn uit de cache)
    function naMetadata() {
        filmBalk.max = Math.min(film.duration, data.eindTijd).toFixed(1);
        if (data.tijd !== null) film.currentTime = data.tijd;
    }
    if (film.readyState >= 1) naMetadata();
    else film.addEventListener('loadedmetadata', naMetadata, { once: true });

    function toonFilmTijd() {
        filmBalk.value = film.currentTime;
        filmTijd.textContent = tijdNaarTekst(film.currentTime);
    }
    film.addEventListener('timeupdate', toonFilmTijd);
    film.addEventListener('seeked', toonFilmTijd);

    filmBalk.addEventListener('input', () => { film.currentTime = parseFloat(filmBalk.value); });

    afspelen.addEventListener('click', () => {
        if (film.paused) film.play(); else film.pause();
    });
    film.addEventListener('play', () => { afspelen.textContent = '❚❚ Pauze'; });
    film.addEventListener('pause', () => { afspelen.textContent = '▶ Afspelen'; });

    document.querySelectorAll('[data-stap]').forEach((knop) => {
        knop.addEventListener('click', () => {
            film.pause();
            film.currentTime = Math.max(0, film.currentTime + parseFloat(knop.dataset.stap));
        });
    });

    function toonGekozenTijd() {
        if (tijdVeld.value === '') return;
        tijdTekst.textContent = tijdNaarTekst(parseFloat(tijdVeld.value));
        naarMoment.hidden = false;
    }
    toonGekozenTijd();

    naarMoment.addEventListener('click', () => {
        film.pause();
        film.currentTime = parseFloat(tijdVeld.value);
    });

    // ---------------------------------------------------------------
    // kaart
    // ---------------------------------------------------------------


    // eind van de route: als het niet is ingesteld, vaart de boot na het laatste punt
    // nog een klein stukje (± 25 meter) rechtdoor, zoals in de film (onder de brug door)
    function verderNa(lijst) {
        const p = lijst.slice().sort((a, b) => a.tijd - b.tijd);
        if (!p.length) return [52.0905, 5.1205];
        const b = p[p.length - 1];
        if (p.length === 1) return [b.lat, b.lng];
        const a = p[p.length - 2];
        const dLat = b.lat - a.lat;
        const dLng = (b.lng - a.lng) * Math.cos(b.lat * Math.PI / 180);
        const lengte = Math.hypot(dLat, dLng) || 1;
        const stap = 0.00022; // ongeveer 25 meter
        return [b.lat + dLat / lengte * stap, b.lng + (dLng / lengte * stap) / Math.cos(b.lat * Math.PI / 180)];
    }

    const ankers = data.anderen
        .map((p) => ({ t: p.tijd, ll: [p.lat, p.lng] }))
        .concat([{ t: data.eindTijd, ll: data.routeEind || verderNa(data.anderen) }])
        .sort((a, b) => a.t - b.t);

    // gok waar de boot is op tijdstip t, tussen de andere punten in
    function gokPlek(t) {
        if (t <= ankers[0].t) return ankers[0].ll;
        for (let i = 0; i < ankers.length - 1; i++) {
            const a = ankers[i];
            const b = ankers[i + 1];
            if (t <= b.t) {
                const f = (t - a.t) / Math.max(b.t - a.t, 0.001);
                return [a.ll[0] + (b.ll[0] - a.ll[0]) * f, a.ll[1] + (b.ll[1] - a.ll[1]) * f];
            }
        }
        return ankers[ankers.length - 1].ll;
    }

    const kaart = L.map('kaart', { scrollWheelZoom: false });
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19, attribution: '© OpenStreetMap',
    }).addTo(kaart);

    L.polyline(ankers.map((a) => a.ll), { color: '#2f6f73', weight: 4, dashArray: '2 8' }).addTo(kaart);
    data.anderen.forEach((p) => {
        L.circleMarker([p.lat, p.lng], { radius: 8, color: '#fff', weight: 2, fillColor: '#8a8070', fillOpacity: 1 })
            .bindTooltip(p.titel)
            .addTo(kaart);
    });

    const heeftPlek = data.lat !== null && data.lng !== null;
    const startPlek = heeftPlek ? [data.lat, data.lng] : gokPlek(data.tijd ?? 0);
    const speld = L.marker(startPlek, { draggable: true, autoPan: true }).addTo(kaart);
    let speldVerplaatst = heeftPlek;

    function zetPlek(ll) {
        speld.setLatLng(ll);
        latVeld.value = ll[0].toFixed(6);
        lngVeld.value = ll[1].toFixed(6);
    }
    if (heeftPlek) zetPlek(startPlek);

    speld.on('dragend', () => {
        const ll = speld.getLatLng();
        speldVerplaatst = true;
        zetPlek([ll.lat, ll.lng]);
    });
    kaart.on('click', (e) => {
        speldVerplaatst = true;
        zetPlek([e.latlng.lat, e.latlng.lng]);
    });

    kaart.fitBounds(L.latLngBounds(ankers.map((a) => a.ll).concat([startPlek])), { padding: [30, 30], maxZoom: 18 });

    // ---------------------------------------------------------------
    // "Zet punt hier"
    // ---------------------------------------------------------------

    $('zetPuntHier').addEventListener('click', () => {
        film.pause();
        const t = Math.round(film.currentTime * 10) / 10;
        tijdVeld.value = t;
        toonGekozenTijd();

        // nieuw punt: speld alvast op de plek waar de boot ongeveer is
        if (!speldVerplaatst) {
            const ll = gokPlek(t);
            zetPlek(ll);
            kaart.panTo(ll);
        }

        tijdTekst.classList.remove('flits');
        void tijdTekst.offsetWidth;
        tijdTekst.classList.add('flits');
    });

    // ---------------------------------------------------------------
    // foto van nu en uitlijnen
    // ---------------------------------------------------------------

    const nuLaag = $('nuLaag');
    const nuFoto = $('nuFoto');
    const uitlijnen = $('uitlijnen');
    const fotoInvoer = $('foto');
    const fotoVerwijderen = $('fotoVerwijderen');
    const schaal = $('fotoSchaal');
    const x = $('fotoX');
    const y = $('fotoY');
    const doorzicht = $('doorzicht');

    function toonFoto(src) {
        if (src) {
            nuFoto.src = src;
            nuLaag.hidden = false;
            uitlijnen.hidden = false;
        } else {
            nuFoto.removeAttribute('src');
            nuLaag.hidden = true;
            uitlijnen.hidden = true;
        }
    }

    function werkUitlijningBij() {
        nuLaag.style.setProperty('--fs', schaal.value);
        nuLaag.style.setProperty('--fx', x.value + '%');
        nuLaag.style.setProperty('--fy', y.value + '%');
        nuLaag.style.opacity = doorzicht.value;
        $('schaalUit').textContent = Math.round(schaal.value * 100) + '%';
        $('xUit').textContent = x.value;
        $('yUit').textContent = y.value;
    }
    [schaal, x, y, doorzicht].forEach((el) => el.addEventListener('input', werkUitlijningBij));
    werkUitlijningBij();

    // de foto direct op het filmbeeld verslepen, scrollen maakt hem groter of kleiner
    const kader = $('filmKader');
    const binnen = (waarde, min, max) => Math.min(Math.max(waarde, min), max);
    let sleep = null;

    kader.addEventListener('pointerdown', (e) => {
        if (nuLaag.hidden) return;
        sleep = { x: e.clientX, y: e.clientY, fx: parseFloat(x.value), fy: parseFloat(y.value) };
        kader.setPointerCapture(e.pointerId);
        e.preventDefault();
    });
    kader.addEventListener('pointermove', (e) => {
        if (!sleep) return;
        const rect = kader.getBoundingClientRect();
        x.value = binnen(sleep.fx + (e.clientX - sleep.x) / rect.width * 100, -50, 50);
        y.value = binnen(sleep.fy + (e.clientY - sleep.y) / rect.height * 100, -50, 50);
        werkUitlijningBij();
    });
    ['pointerup', 'pointercancel'].forEach((t) => kader.addEventListener(t, () => { sleep = null; }));

    kader.addEventListener('wheel', (e) => {
        if (nuLaag.hidden) return;
        e.preventDefault();
        schaal.value = binnen(parseFloat(schaal.value) - Math.sign(e.deltaY) * 0.02, 0.5, 3);
        werkUitlijningBij();
    }, { passive: false });

    $('uitlijnenReset').addEventListener('click', () => {
        schaal.value = 1;
        x.value = 0;
        y.value = 0;
        werkUitlijningBij();
    });

    fotoInvoer.addEventListener('change', () => {
        const bestand = fotoInvoer.files[0];
        if (!bestand) return toonFoto(data.foto);
        if (bestand.size > data.maxBytes) {
            alert('Deze foto is te groot. Kies een foto kleiner dan ' + Math.round(data.maxBytes / 1048576) + ' MB.');
            fotoInvoer.value = '';
            return toonFoto(data.foto);
        }
        if (fotoVerwijderen) fotoVerwijderen.checked = false;
        toonFoto(URL.createObjectURL(bestand));
    });

    if (fotoVerwijderen) {
        fotoVerwijderen.addEventListener('change', () => {
            toonFoto(fotoVerwijderen.checked ? null : data.foto);
        });
    }

    toonFoto(data.foto);

    // ---------------------------------------------------------------
    // korte tekst: tekens tellen
    // ---------------------------------------------------------------

    const kort = $('tekst_kort');
    const teller = $('teller');
    function tel() {
        const n = kort.value.length;
        teller.textContent = n + ' / 300';
        teller.classList.toggle('te-lang', n > 200);
    }
    kort.addEventListener('input', tel);
    tel();
})();
