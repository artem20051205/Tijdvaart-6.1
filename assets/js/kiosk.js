// scherm voor bezoekers: film, kaart die meeloopt, punten en de toen/nu lijn
(() => {
    'use strict';

    const punten = (window.PUNTEN || []).slice().sort((a, b) => a.tijd - b.tijd);
    const inst = window.INSTELLINGEN;
    const minderBeweging = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // taal: taal.js zet window.Taal. zonder taal.js is alles nederlands
    const taal = () => (window.Taal && window.Taal.huidig) || 'nl';
    const t = (sleutel, standaard, waarden) => (window.Taal ? window.Taal.t(sleutel, waarden) : standaard);
    function tekstVan(p, veld) {
        if (taal() === 'en' && p[veld + 'En']) return p[veld + 'En'];
        return p[veld];
    }

    // laat andere scripts (taal) weten wat er gebeurt
    function meld(naam, detail) {
        document.dispatchEvent(new CustomEvent('tijdvaart:' + naam, { detail }));
    }

    const $ = (id) => document.getElementById(id);
    const film = $('film');
    const filmKader = $('filmKader');
    const nuLaag = $('nuLaag');
    const nuFoto = $('nuFoto');
    const nuLeeg = $('nuLeeg');
    const splits = $('splits');
    const jaarToen = $('jaarToen');
    const jaarNu = $('jaarNu');
    const sleepHint = $('sleepHint');
    const afspeelKnop = $('afspeelKnop');
    const tijdlijn = $('tijdlijn');
    const tijdlijnGevaren = $('tijdlijnGevaren');
    const puntKaart = $('puntKaart');
    const wachtstand = $('wachtstand');
    const intro = $('intro');
    const meer = $('meer');
    const einde = $('einde');
    const colofon = $('colofon');

    // wachtstand | intro | varen | punt | onderweg | einde
    let staat = 'wachtstand';
    let actiefPunt = null;
    let laatsteTijd = 0;
    // het punt dat we net gesloten hebben. na een sprong staat de film soms een beeld vóór het punt,
    // dan zou "Verder varen" hetzelfde punt meteen weer openen
    let netGesloten = null;
    let idleTimer = null;
    let autoVerderTimer = null;
    let eindeTimer = null;
    let lijnenBijgewerkt = 0;
    let speeldeVoorColofon = false;
    const bezocht = new Set();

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

    // de route loopt langs alle punten en eindigt net na het laatste punt
    const ankers = punten
        .map((p) => ({ t: p.tijd, ll: [p.lat, p.lng] }))
        .concat([{ t: inst.eindTijd, ll: inst.routeEind || verderNa(punten) }]);
    const routeLijn = ankers.map((a) => a.ll);

    // kleuren van de kaart komen uit de css, zodat elke stijl eigen kleuren kan hebben
    const stijl = getComputedStyle(document.documentElement);
    const kleur = (naam, standaard) => stijl.getPropertyValue(naam).trim() || standaard;
    const kleuren = {
        route: kleur('--kaart-route', '#2f6f73'),
        gevaren: kleur('--kaart-gevaren', '#e3a33b'),
        boot: kleur('--kaart-boot', '#2f6f73'),
    };

    const tegelUrl = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    const vast = {
        zoomControl: false, dragging: false, touchZoom: false, scrollWheelZoom: false,
        doubleClickZoom: false, boxZoom: false, keyboard: false,
    };

    const kaart = L.map('kaart', { ...vast, attributionControl: true });
    L.tileLayer(tegelUrl, { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(kaart);
    L.polyline(routeLijn, { color: kleuren.route, weight: 6, opacity: 0.6, dashArray: '2 12' }).addTo(kaart);
    const gevarenLijn = L.polyline([], { color: kleuren.gevaren, weight: 7 }).addTo(kaart);

    // het nummer van een punt zoals in het bronmateriaal (1, 1a, 1b ...). leeg = gewoon tellen
    const nummerVan = (p) => p.nummer || String(punten.indexOf(p) + 1);

    // punten tussen de bruggen (1a, 1b, 2a ...) liggen soms maar 5 seconden na elkaar.
    // daar stopt de boot niet: ze komen even in beeld en je kunt erop tikken om te stoppen
    const isTussen = (p) => /^\d+[a-z]$/i.test(nummerVan(p));
    const stops = punten.filter((p) => !isTussen(p));

    const markers = punten.map((p) => {
        const nr = nummerVan(p);
        const klein = isTussen(p) ? ' is-tussen' : (nr.length > 2 ? ' is-woord' : '');
        const marker = L.marker([p.lat, p.lng], {
            icon: L.divIcon({ className: 'punt-marker' + klein, html: isTussen(p) ? '' : nr, iconSize: [56, 56] }),
            keyboard: true, // met Tab bereikbaar, Enter = erheen varen (WCAG 2.1.1)
            title: p.titel,
            alt: nummerVan(p) + ' ' + p.titel,
        }).addTo(kaart);
        marker.on('click', () => { bijAanraking(); vaarNaarPunt(p); });
        return marker;
    });

    const boot = L.marker(routeLijn[0], {
        icon: L.divIcon({ className: 'boot-marker', html: '<span></span>', iconSize: [28, 28] }),
        interactive: false,
        zIndexOffset: 1000,
    }).addTo(kaart);

    // zonder punt: de hele route. met een open punt is de kaart kleiner,
    // dan zoomen we in op dat punt, anders vallen de rondjes over elkaar
    function pasKaartAan() {
        kaart.invalidateSize();
        if (actiefPunt) {
            kaart.setView([actiefPunt.lat, actiefPunt.lng], 18, { animate: !minderBeweging });
        } else {
            kaart.fitBounds(L.latLngBounds(routeLijn), { padding: [40, 40], animate: !minderBeweging });
        }
    }
    new ResizeObserver(pasKaartAan).observe($('kaart'));

    // waar is de boot op tijdstip t? (rechte lijn tussen twee punten)
    function positieOpTijd(t) {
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

    function gevarenTot(t) {
        const lijn = ankers.filter((a) => a.t < t).map((a) => a.ll);
        lijn.push(positieOpTijd(t));
        return lijn;
    }

    function werkMarkersBij() {
        markers.forEach((marker, i) => {
            const el = marker.getElement();
            if (!el) return;
            el.classList.toggle('is-bezocht', bezocht.has(punten[i].id));
            el.classList.toggle('is-actief', actiefPunt === punten[i]);
        });
        document.querySelectorAll('.tijdlijn-punt').forEach((knop, i) => {
            knop.classList.toggle('is-bezocht', bezocht.has(punten[i].id));
        });
    }

    // ---------------------------------------------------------------
    // tijdlijn onder de film
    // ---------------------------------------------------------------

    punten.forEach((p) => {
        const knop = document.createElement('button');
        knop.className = 'tijdlijn-punt' + (isTussen(p) ? ' is-tussen' : '');
        knop.style.left = (p.tijd / inst.eindTijd) * 100 + '%';
        knop.setAttribute('aria-label', nummerVan(p) + ' ' + p.titel);
        knop.innerHTML = '<span></span>';
        knop.addEventListener('click', (e) => {
            e.stopPropagation();
            vaarNaarPunt(p);
        });
        knop.addEventListener('pointerdown', (e) => e.stopPropagation());
        tijdlijn.appendChild(knop);
    });

    // pas bij loslaten (click), zo kun je nog wegschuiven (WCAG 2.5.2)
    tijdlijn.addEventListener('click', (e) => {
        const rect = tijdlijn.getBoundingClientRect();
        const t = Math.min(Math.max((e.clientX - rect.left) / rect.width, 0), 1) * inst.eindTijd;
        vaarNaarTijd(t, () => verderVaren());
    });

    // ---------------------------------------------------------------
    // de film volgen (elk beeld)
    // ---------------------------------------------------------------

    let getekendeTijd = -1;

    function lus(nu) {
        requestAnimationFrame(lus);
        // tijdens het varen naar een punt volgt de kaart de vloeiende tijd (vaartTijd).
        // de film springt daar zo snel mogelijk achteraan
        const t = staat === 'onderweg' ? vaartTijd : film.currentTime;

        // alleen iets op de kaart veranderen als de tijd veranderd is
        if (Math.abs(t - getekendeTijd) > 0.001) {
            getekendeTijd = t;
            const pos = positieOpTijd(t);
            boot.setLatLng(pos);
            tijdlijnGevaren.style.width = Math.min(t / inst.eindTijd, 1) * 100 + '%';
            if (nu - lijnenBijgewerkt > 250) {
                gevarenLijn.setLatLngs(gevarenTot(t));
                lijnenBijgewerkt = nu;
            }
        }

        if (staat === 'wachtstand' && t >= inst.attractEind) {
            film.currentTime = 0;
        }

        if (staat === 'varen' && !film.paused) {
            // zijn we net langs een punt gevaren?
            const gepasseerd = punten.find((p) => laatsteTijd < p.tijd && t >= p.tijd && p !== netGesloten);
            if (gepasseerd && isTussen(gepasseerd)) {
                toonLangs(gepasseerd);
            } else if (gepasseerd) {
                openPunt(gepasseerd);
            } else if (t >= inst.eindTijd) {
                toonEinde();
            }
        }

        if (staat === 'varen') werkVolgendeBij(t);
        else if (!volgende.hidden) volgende.hidden = true;

        if (staat !== 'onderweg') laatsteTijd = film.currentTime;
    }
    requestAnimationFrame(lus);

    // ---------------------------------------------------------------
    // tijdens het varen: volgende stop en punten die voorbij komen
    // ---------------------------------------------------------------

    const volgende = $('volgende');
    const langs = $('langs');
    let langsPunt = null;
    let langsTimer = null;

    let volgendeId = null;
    function werkVolgendeBij(t) {
        const doel = stops.find((p) => p.tijd > t + 0.05);
        const id = doel ? doel.id : 'einde';
        if (id !== volgendeId || volgende.hidden) {
            volgendeId = id;
            $('volgendeLabel').textContent = doel ? t2('volgende', 'Volgende stop') : t2('laatsteStuk', 'Laatste stuk');
            $('volgendeTitel').textContent = doel ? tekstVan(doel, 'titel') : t2('eindeVaart', 'Einde van de vaart');
            volgende.hidden = false;
        }
        const van = Math.max(0, ...stops.filter((p) => p.tijd <= t + 0.05).map((p) => p.tijd));
        const naar = doel ? doel.tijd : inst.eindTijd;
        $('volgendeGevaren').style.width = Math.min(Math.max((t - van) / Math.max(naar - van, 0.1), 0), 1) * 100 + '%';
    }
    // t is in lus() de tijd, dus de vertaalfunctie hier even anders genoemd
    const t2 = (sleutel, standaard, waarden) => t(sleutel, standaard, waarden);

    function toonLangs(p) {
        langsPunt = p;
        bezocht.add(p.id);
        werkMarkersBij();
        const beeld = (p.beelden || [])[0];
        $('langsFoto').hidden = !beeld;
        if (beeld) $('langsFoto').src = beeld.src;
        $('langsLabel').textContent = t('langsLabel', 'Je vaart langs · punt ' + nummerVan(p), { nr: nummerVan(p) });
        $('langsTitel').textContent = tekstVan(p, 'titel');
        langs.hidden = false;
        // opnieuw laten inschuiven
        langs.style.animation = 'none';
        void langs.offsetWidth;
        langs.style.animation = '';
        clearTimeout(langsTimer);
        langsTimer = setTimeout(verbergLangs, 8000);
    }

    function verbergLangs() {
        clearTimeout(langsTimer);
        langs.hidden = true;
        langsPunt = null;
    }

    langs.addEventListener('click', () => {
        const p = langsPunt;
        verbergLangs();
        if (p) vaarNaarPunt(p);
    });

    document.addEventListener('tijdvaart:taal', () => {
        volgendeId = null;
        if (langsPunt) {
            $('langsLabel').textContent = t('langsLabel', '', { nr: nummerVan(langsPunt) });
            $('langsTitel').textContent = tekstVan(langsPunt, 'titel');
        }
    });

    function speel() {
        const belofte = film.play();
        if (belofte) belofte.catch(() => {});
    }

    film.addEventListener('play', () => document.body.classList.remove('is-gepauzeerd'));
    film.addEventListener('pause', () => document.body.classList.add('is-gepauzeerd'));
    // wie gewoon kijkt, raakt niets aan; dan niet terug naar de wachtstand
    film.addEventListener('timeupdate', () => {
        if (staat === 'varen' && !film.paused) bijAanraking();
    });

    // ---------------------------------------------------------------
    // "varen" naar een punt: snel vooruit of achteruit door de film
    // ---------------------------------------------------------------

    let vaartNummer = 0;
    let vaartTijd = 0;

    function vaarNaarTijd(doel, daarna) {
        netGesloten = null;
        sluitPunt();
        verbergLangs();
        film.pause();

        // wordt er tijdens het varen opnieuw getikt, dan gaat de nieuwe vaart verder
        // vanaf waar de boot nu is (geen sprong terug)
        const start = staat === 'onderweg' ? vaartTijd : film.currentTime;
        staat = 'onderweg';
        const dezeVaart = ++vaartNummer;
        vaartTijd = start;
        meld('vaart', { van: start, naar: doel });
        const duur = minderBeweging ? 0 : Math.min(1800, 500 + Math.abs(doel - start) * 16);
        const begin = performance.now();

        // de film springt steeds naar de nieuwste plek, maar pas als de vorige sprong klaar is.
        // zo loopt de film nooit achter en stapelen de sprongen niet op
        function zoek() {
            if (dezeVaart !== vaartNummer || film.seeking) return;
            if (Math.abs(film.currentTime - vaartTijd) > 0.02) film.currentTime = vaartTijd;
        }
        film.addEventListener('seeked', zoek);

        function stap(nu) {
            if (dezeVaart !== vaartNummer) {
                film.removeEventListener('seeked', zoek);
                return;
            }
            const f = duur === 0 ? 1 : Math.min((nu - begin) / duur, 1);
            // rustig op gang, rustig afremmen
            const zacht = f < 0.5 ? 4 * f * f * f : 1 - Math.pow(-2 * f + 2, 3) / 2;
            vaartTijd = start + (doel - start) * zacht;
            if (f < 1) {
                zoek();
                requestAnimationFrame(stap);
                return;
            }

            film.removeEventListener('seeked', zoek);
            vaartTijd = doel;
            laatsteTijd = doel;
            const klaar = () => { if (dezeVaart === vaartNummer && daarna) daarna(); };
            if (!film.seeking && Math.abs(film.currentTime - doel) < 0.01) {
                klaar();
            } else {
                film.addEventListener('seeked', klaar, { once: true });
                film.currentTime = doel;
            }
        }
        requestAnimationFrame(stap);
    }

    function vaarNaarPunt(p) {
        if (staat === 'wachtstand' || staat === 'intro') return;
        verbergLaag(einde);
        clearTimeout(eindeTimer);
        vaarNaarTijd(p.tijd, () => openPunt(p));
    }

    // ---------------------------------------------------------------
    // punten
    // ---------------------------------------------------------------

    const splitsGreep = $('splitsGreep');
    function zetSplits(procent) {
        filmKader.style.setProperty('--split', procent + '%');
        const n = Math.round(procent);
        if (splitsGreep.getAttribute('aria-valuenow') !== String(n)) {
            splitsGreep.setAttribute('aria-valuenow', n);
            splitsGreep.setAttribute('aria-valuetext', t('lijnWaarde', n + ' procent 1929', { n }));
        }
    }

    function openPunt(p) {
        staat = 'punt';
        actiefPunt = p;
        film.pause();
        if (Math.abs(film.currentTime - p.tijd) > 0.05) film.currentTime = p.tijd;
        laatsteTijd = p.tijd;
        bezocht.add(p.id);
        document.body.classList.add('is-punt');
        verbergLangs();
        pasKaartAan();

        vulKaart(p);
        puntKaart.hidden = false;
        meld('punt', { id: p.id });

        // foto's uit het archief verschijnen in beeld
        toonArchiefStrook(p);

        // foto van nu over het filmbeeld, met de lijn (alleen als er een foto van nu is)
        nuLeeg.hidden = true;
        if (!p.foto) {
            nuFoto.removeAttribute('src');
            werkMarkersBij();
            lijnGebruikt = false;
            startAutoVerder();
            return;
        }
        nuFoto.src = p.foto;
        nuFoto.alt = t('fotoNu', tekstVan(p, 'titel') + ', nu', { titel: tekstVan(p, 'titel') });
        nuFoto.hidden = false;
        nuLaag.style.setProperty('--fs', p.fotoSchaal || 1);
        nuLaag.style.setProperty('--fx', (p.fotoX || 0) + '%');
        nuLaag.style.setProperty('--fy', (p.fotoY || 0) + '%');
        [nuLaag, splits, jaarToen, jaarNu, sleepHint].forEach((el) => { el.hidden = false; });

        // lijn schuift vanzelf een stukje open, zodat je ziet dat het kan
        zetSplits(100);
        if (minderBeweging) {
            zetSplits(50);
        } else {
            const begin = performance.now();
            const open = (nu) => {
                const f = Math.min((nu - begin) / 900, 1);
                zetSplits(100 - 50 * (1 - Math.pow(1 - f, 3)));
                if (f < 1 && actiefPunt === p) requestAnimationFrame(open);
            };
            requestAnimationFrame(open);
        }

        werkMarkersBij();
        lijnGebruikt = false;
        startAutoVerder();
    }

    // teksten van het punt in de gekozen taal
    function vulKaart(p) {
        const nr = nummerVan(p);
        $('puntNummer').textContent = /^\d+[a-z]?$/i.test(nr)
            ? t('puntNr', 'Punt ' + nr, { nr })
            : (nr === 'Start' ? t('startLabel', 'Start') : nr);
        $('puntTitel').textContent = tekstVan(p, 'titel');
        $('puntTekst').textContent = tekstVan(p, 'tekstKort');
    }

    // ---------------------------------------------------------------
    // foto's uit het archief
    // ---------------------------------------------------------------

    const archiefStrook = $('archiefStrook');
    const archiefFotos = $('archiefFotos');

    // kleine foto's op de film, bij het punt waar ze horen
    function toonArchiefStrook(p) {
        if (!archiefStrook) return;
        archiefFotos.replaceChildren();
        const beelden = p.beelden || [];
        archiefStrook.hidden = beelden.length === 0;
        beelden.forEach((beeld, i) => {
            const knop = document.createElement('button');
            knop.className = 'archief-foto';
            knop.style.setProperty('--i', i);
            knop.setAttribute('aria-label', t('bekijkFoto', 'Bekijk foto ' + (i + 1) + ' uit het archief', { n: i + 1 }));
            const img = document.createElement('img');
            img.src = beeld.src;
            img.alt = '';
            img.draggable = false;
            knop.appendChild(img);
            knop.addEventListener('click', () => {
                if (!actiefPunt) return;
                vulMeer(actiefPunt, i);
                toonLaag(meer);
                clearTimeout(autoVerderTimer);
            });
            archiefFotos.appendChild(knop);
        });
    }

    // grote foto in "meer uit het archief"
    function toonBeeld(p, i) {
        const vak = $('meerBeeldVak');
        if (!vak) return;
        const beelden = p.beelden || [];
        vak.hidden = beelden.length === 0;
        if (!beelden.length) return;
        const beeld = beelden[i] || beelden[0];
        $('meerBeeld').src = beeld.src;
        $('meerBeeld').alt = beeld.omschrijving;
        const maker = beeld.maker ? t('fotoVan', 'Foto: ' + beeld.maker, { maker: beeld.maker }) + ' · ' : '';
        $('meerOnderschrift').textContent = beeld.omschrijving + ' ' + maker + t('archiefCollectie', 'Collectie Het Utrechts Archief');
        document.querySelectorAll('.meer-duim').forEach((d, j) => d.setAttribute('aria-pressed', String(j === i)));
    }

    function vulMeer(p, beeldNr = 0) {
        $('meerTitel').textContent = tekstVan(p, 'titel');

        const duimen = $('meerDuimen');
        if (duimen) {
            duimen.replaceChildren();
            const beelden = p.beelden || [];
            if (beelden.length > 1) {
                beelden.forEach((beeld, i) => {
                    const knop = document.createElement('button');
                    knop.className = 'meer-duim';
                    knop.setAttribute('aria-label', t('bekijkFoto', 'Bekijk foto ' + (i + 1), { n: i + 1 }));
                    const img = document.createElement('img');
                    img.src = beeld.src;
                    img.alt = '';
                    knop.appendChild(img);
                    knop.addEventListener('click', () => toonBeeld(p, i));
                    duimen.appendChild(knop);
                });
            }
        }
        toonBeeld(p, beeldNr);

        const tekst = $('meerTekst');
        tekst.replaceChildren();
        tekstVan(p, 'tekstLang').split(/\n\s*\n/).forEach((alinea) => {
            const el = document.createElement('p');
            el.textContent = alinea.trim();
            tekst.appendChild(el);
        });
    }

    document.addEventListener('tijdvaart:taal', () => {
        if (!actiefPunt) return;
        vulKaart(actiefPunt);
        if (actiefPunt.foto) {
            const titel = tekstVan(actiefPunt, 'titel');
            nuFoto.alt = t('fotoNu', titel + ', nu', { titel });
        }
        if (!meer.hidden) vulMeer(actiefPunt);
    });

    function sluitPunt() {
        if (!actiefPunt) return;
        actiefPunt = null;
        document.body.classList.remove('is-punt');
        puntKaart.hidden = true;
        [nuLaag, splits, jaarToen, jaarNu, sleepHint].forEach((el) => { el.hidden = true; });
        if (archiefStrook) archiefStrook.hidden = true;
        clearTimeout(autoVerderTimer);
        werkMarkersBij();
        pasKaartAan();
    }

    // heeft de bezoeker de lijn (toen/nu) aangeraakt? dan vaart de boot niet meer vanzelf verder,
    // alleen met de knop. na de wachttijd zonder aanraking gaat het scherm wel terug naar de wachtstand
    let lijnGebruikt = false;

    function startAutoVerder() {
        clearTimeout(autoVerderTimer);
        if (staat !== 'punt' || lijnGebruikt || !meer.hidden || !colofon.hidden) return;
        autoVerderTimer = setTimeout(verderVaren, inst.puntAutoVerder * 1000);
    }

    function verderVaren() {
        netGesloten = actiefPunt;
        sluitPunt();
        verbergLaag(einde);
        staat = 'varen';
        laatsteTijd = film.currentTime;
        speel();
        meld('verder');
    }

    // de lijn slepen
    // de maat van het beeld meten we één keer bij het vastpakken,
    // en de lijn schuift hooguit één keer per beeld (requestAnimationFrame)
    let slepen = false;
    let kaderRect = null;
    let splitsDoel = null;
    function sleepNaar(e) {
        const nieuw = splitsDoel === null;
        splitsDoel = Math.min(Math.max((e.clientX - kaderRect.left) / kaderRect.width, 0), 1) * 100;
        if (nieuw) {
            requestAnimationFrame(() => {
                zetSplits(splitsDoel);
                splitsDoel = null;
            });
        }
    }
    filmKader.addEventListener('pointerdown', (e) => {
        if (staat !== 'punt') return;
        e.preventDefault(); // anders gaat de browser de foto zelf verslepen
        kaderRect = filmKader.getBoundingClientRect();
        slepen = true;
        lijnGebruikt = true;
        clearTimeout(autoVerderTimer);
        filmKader.setPointerCapture(e.pointerId);
        sleepHint.hidden = true;
        sleepNaar(e);
    });
    filmKader.addEventListener('pointermove', (e) => { if (slepen) sleepNaar(e); });
    filmKader.addEventListener('pointerup', () => { slepen = false; });
    filmKader.addEventListener('pointercancel', () => { slepen = false; });
    filmKader.addEventListener('dragstart', (e) => e.preventDefault());

    // ---------------------------------------------------------------
    // knoppen
    // ---------------------------------------------------------------

    afspeelKnop.addEventListener('click', () => {
        if (staat === 'punt') return verderVaren();
        if (staat !== 'varen') return;
        if (film.paused) speel(); else film.pause();
    });

    $('verderKnop').addEventListener('click', verderVaren);

    $('meerKnop').addEventListener('click', () => {
        if (!actiefPunt) return;
        vulMeer(actiefPunt);
        toonLaag(meer);
        clearTimeout(autoVerderTimer);
    });
    $('meerSluit').addEventListener('click', () => { verbergLaag(meer); startAutoVerder(); });

    $('colofonKnop').addEventListener('click', () => {
        speeldeVoorColofon = !film.paused;
        film.pause();
        clearTimeout(autoVerderTimer);
        toonLaag(colofon);
    });
    $('colofonSluit').addEventListener('click', () => {
        verbergLaag(colofon);
        if (speeldeVoorColofon && staat === 'varen') speel();
        startAutoVerder();
    });

    $('startKnop').addEventListener('click', startVaart);
    $('opnieuwKnop').addEventListener('click', startVaart);

    wachtstand.addEventListener('click', toonIntro);
    $('nogDaarKnop').addEventListener('click', () => bijAanraking());

    // focus naar het venster en daarna terug naar waar je was (toetsenbord en schermlezer)
    const focusVoor = new Map();
    function toonLaag(el) {
        if (!el.hidden) return;
        focusVoor.set(el, document.activeElement);
        el.hidden = false;
        const doel = el.hasAttribute('tabindex') ? el : el.querySelector('button');
        if (doel) doel.focus({ preventScroll: true });
    }
    function verbergLaag(el) {
        if (el.hidden) return;
        el.hidden = true;
        const terug = focusVoor.get(el);
        focusVoor.delete(el);
        if (terug && terug.isConnected && !terug.closest('[hidden]')) terug.focus({ preventScroll: true });
    }

    // wachtstand is ook met Enter of spatie te starten (WCAG 2.1.1)
    wachtstand.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toonIntro(); }
    });

    // de lijn tussen toen en nu met de pijltjes (WCAG 2.1.1)
    splitsGreep.addEventListener('keydown', (e) => {
        if (staat !== 'punt') return;
        const nu = parseFloat(splitsGreep.getAttribute('aria-valuenow')) || 50;
        const stap = e.shiftKey ? 20 : 5;
        const nieuw = { ArrowLeft: nu - stap, ArrowDown: nu - stap, ArrowRight: nu + stap, ArrowUp: nu + stap, Home: 0, End: 100 }[e.key];
        if (nieuw === undefined) return;
        e.preventDefault();
        lijnGebruikt = true;
        clearTimeout(autoVerderTimer);
        sleepHint.hidden = true;
        zetSplits(Math.min(Math.max(nieuw, 0), 100));
    });

    // ---------------------------------------------------------------
    // wachtstand, start en einde
    // ---------------------------------------------------------------

    function naarWachtstand() {
        sluitPunt();
        verbergLangs();
        verbergNogDaar();
        [intro, meer, einde, colofon].forEach(verbergLaag);
        clearTimeout(idleTimer);
        clearTimeout(eindeTimer);
        bezocht.clear();
        werkMarkersBij();
        staat = 'wachtstand';
        film.currentTime = 0;
        laatsteTijd = 0;
        toonLaag(wachtstand);
        if (!minderBeweging) speel();
        meld('staat', { staat });
    }

    function toonIntro() {
        staat = 'intro';
        verbergLangs();
        verbergLaag(wachtstand);
        toonLaag(intro);
        film.pause();
        film.currentTime = 0;
        bijAanraking();
        meld('staat', { staat });
    }

    function startVaart() {
        [intro, einde].forEach(verbergLaag);
        clearTimeout(eindeTimer);
        sluitPunt();
        bezocht.clear();
        werkMarkersBij();
        film.currentTime = 0;
        laatsteTijd = 0;
        netGesloten = null;
        staat = 'varen';
        speel();
        bijAanraking();
        meld('staat', { staat });
    }

    function toonEinde() {
        staat = 'einde';
        verbergLangs();
        film.pause();
        toonLaag(einde);
        clearTimeout(eindeTimer);
        eindeTimer = setTimeout(naarWachtstand, 30000);
        meld('staat', { staat });
    }

    // niemand raakt het scherm meer aan: terug naar de wachtstand
    // 20 seconden voor het einde vraagt het scherm "Ben je er nog?".
    // elke aanraking of toets geeft weer de volle tijd (WCAG 2.2.1)
    const nogDaar = $('nogDaar');
    const waarschuwing = Math.min(20, Math.max(inst.idleReset - 10, 0));
    let aftelTimer = null;

    function toonNogDaar() {
        let over = waarschuwing;
        const zetTekst = () => {
            $('nogDaarTekst').textContent = t('nogDaarTekst', 'Het scherm begint over ' + over + ' seconden opnieuw.', { s: over });
        };
        zetTekst();
        toonLaag(nogDaar);
        aftelTimer = setInterval(() => {
            over -= 1;
            if (over <= 0) { naarWachtstand(); return; }
            zetTekst();
        }, 1000);
    }

    function verbergNogDaar() {
        clearInterval(aftelTimer);
        verbergLaag(nogDaar);
    }

    function bijAanraking() {
        clearTimeout(idleTimer);
        verbergNogDaar();
        if (staat === 'wachtstand') return;
        idleTimer = setTimeout(toonNogDaar, (inst.idleReset - waarschuwing) * 1000);
        if (staat === 'punt') startAutoVerder();
    }
    document.addEventListener('pointerdown', bijAanraking, true);
    document.addEventListener('keydown', bijAanraking, true);

    // geen rechtermuisknop-menu op het touchscreen
    document.addEventListener('contextmenu', (e) => e.preventDefault());

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (!meer.hidden) { verbergLaag(meer); startAutoVerder(); }
        if (!colofon.hidden) verbergLaag(colofon);
    });

    // start
    film.addEventListener('loadedmetadata', pasKaartAan, { once: true });
    naarWachtstand();
})();
