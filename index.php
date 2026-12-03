<?php
// scherm voor de bezoekers: huisstijl van Het Utrechts Archief met glazen bediening
// de werking zit in kiosk.js. extra: taal (taal.js), licht en lens (glass.js)

require_once __DIR__ . '/includes/scherm-data.php';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Tijdvaart – Het Utrechts Archief</title>
    <link rel="icon" href="assets/img/hua/logo-web.svg">
    <link rel="preload" href="assets/vendor/inter/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
    <?php if (preg_match('/^[a-z0-9]{5,12}$/', $config['adobe_fonts_kit'] ?? '')): ?>
        <!-- Akzidenz-Grotesk Next (huisstijl) via Adobe Fonts. laadt zonder de pagina op te houden,
             zonder internet blijft Inter staan -->
        <link rel="preconnect" href="https://use.typekit.net" crossorigin>
        <link rel="stylesheet" href="https://use.typekit.net/<?= e($config['adobe_fonts_kit']) ?>.css" media="print" onload="this.media='all'">
    <?php endif; ?>
    <link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
    <link rel="stylesheet" href="assets/css/glass.css?v=<?= filemtime(__DIR__ . '/assets/css/glass.css') ?>">
</head>
<body>

<!-- het licht van de film kleurt de achtergrond -->
<canvas class="ambient" id="ambient" width="64" height="48" aria-hidden="true"></canvas>
<div class="ambient-dim" aria-hidden="true"></div>

<!-- lens voor de toen/nu greep (alleen chromium) -->
<svg class="filters" width="0" height="0" aria-hidden="true" focusable="false">
    <filter id="lens" x="0" y="0" width="1" height="1" primitiveUnits="objectBoundingBox" color-interpolation-filters="sRGB">
        <feImage id="lensKaart" x="0" y="0" width="1" height="1" preserveAspectRatio="none" result="kaart"/>
        <feDisplacementMap in="SourceGraphic" in2="kaart" scale="0.18" xChannelSelector="R" yChannelSelector="G"/>
    </filter>
</svg>

<main class="scherm">

    <section class="film" aria-label="Film van de Oudegracht uit 1929">
        <!-- beschrijving van de stille film, voor wie het beeld niet ziet (WCAG 1.2.1) -->
        <p class="voor-schermlezer" id="filmUitleg" data-t="filmUitleg">Stille film uit 1929. Een boot vaart over de Oudegracht in Utrecht, van de Hamburgerbrug onder de Gaardbrug, Maartensbrug en Kalisbrug door tot de Stadhuisbrug. Je ziet de werven en werfkelders langs het water, de gevels van de huizen en mensen die vanaf de bruggen kijken. Bij elk punt staat wat je ziet.</p>
        <div class="film-buiten">
            <div class="film-kader" id="filmKader">
                <video id="film" aria-describedby="filmUitleg" src="<?= e($config['video']) ?>?v=<?= @filemtime(__DIR__ . '/' . $config['video']) ?>" muted playsinline preload="auto"></video>

                <div class="nu-laag" id="nuLaag" hidden>
                    <div class="nu-binnen">
                        <img id="nuFoto" alt="" draggable="false">
                        <p class="nu-leeg" id="nuLeeg" data-t="fotoVolgt">Foto van nu volgt</p>
                    </div>
                </div>
                <div class="splits" id="splits" hidden>
                    <span class="splits-lijn"></span>
                    <span class="splits-greep" id="splitsGreep" tabindex="0" role="slider" data-t-aria="lijnAria" aria-label="Lijn tussen toen en nu" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5"/></svg>
                    </span>
                </div>
            </div>
            <!-- buiten het 4:3-beeld, zodat ze niet buiten het scherm vallen -->
            <span class="jaar jaar-toen glas glas-helder" id="jaarToen" hidden>1929</span>
            <span class="jaar jaar-nu glas glas-helder" id="jaarNu" hidden data-t="jaarNu">Nu</span>
            <p class="sleep-hint glas glas-helder" id="sleepHint" hidden>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5"/></svg>
                <span data-t="sleepLijn">Sleep de lijn</span>
            </p>

            <!-- tijdens het varen: waar gaat de boot heen? -->
            <div class="volgende glas glas-helder" id="volgende" hidden>
                <span class="volgende-label" id="volgendeLabel" data-t="volgende">Volgende stop</span>
                <strong id="volgendeTitel"></strong>
                <span class="volgende-balk"><span id="volgendeGevaren"></span></span>
            </div>
        </div>

        <!-- punten tussen de bruggen (1a, 1b ...): de boot stopt niet, je ziet ze even voorbij komen -->
        <button class="langs glas" id="langs" hidden>
            <img id="langsFoto" alt="" draggable="false">
            <span class="langs-tekst">
                <span class="langs-label" id="langsLabel"></span>
                <strong id="langsTitel"></strong>
                <span class="langs-tik" data-t="langsTik">Tik om hier te stoppen</span>
            </span>
        </button>

        <!-- foto's uit het archief: verschijnen bij een punt in beeld -->
        <div class="archief-strook" id="archiefStrook" hidden>
            <p class="archief-label glas glas-helder" data-t="uitArchief">Uit het archief</p>
            <div class="archief-fotos" id="archiefFotos"></div>
        </div>

        <div class="bediening">
            <div class="bediening-balk glas glas-helder">
                <button class="knop-rond" id="afspeelKnop" data-t-aria="afspelen" aria-label="Afspelen of pauzeren">
                    <svg class="icoon-pauze" viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4.5" height="14" rx="1"/><rect x="13.5" y="5" width="4.5" height="14" rx="1"/></svg>
                    <svg class="icoon-speel" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5.6v12.8a1 1 0 0 0 1.5.86l10.3-6.4a1 1 0 0 0 0-1.72L9.5 4.74A1 1 0 0 0 8 5.6z"/></svg>
                </button>
                <div class="tijdlijn" id="tijdlijn" role="group" data-t-aria="tijdlijn" aria-label="Punten in de film">
                    <div class="tijdlijn-gevaren" id="tijdlijnGevaren"></div>
                </div>
            </div>
        </div>
    </section>

    <aside class="zijbalk">
        <!-- logo van het archief, taal en informatie -->
        <header class="zijkop glas glas-helder">
            <div class="hua-logo" role="img" aria-label="Het Utrechts Archief">
                <img src="assets/img/hua/logo-web.svg" alt="">
            </div>
            <div class="zijkop-naam">
                <strong>Tijdvaart</strong>
                <span>Het Utrechts Archief</span>
            </div>
            <button class="knop-icoon knop-taal" id="taalKnop" lang="en" aria-label="EN – English">EN</button>
            <button class="knop-icoon" id="colofonKnop" data-t-aria="info" aria-label="Informatie over Het Utrechts Archief en deze app">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" class="lijn"/><path d="M12 11v6" class="lijn"/><circle cx="12" cy="7.6" r="1.3"/></svg>
            </button>
        </header>

        <div class="kaart-tegel">
            <div class="kaart" id="kaart"></div>
        </div>

        <article class="punt-kaart glas" id="puntKaart" hidden aria-live="polite">
            <p class="punt-nummer" id="puntNummer"></p>
            <h2 id="puntTitel"></h2>
            <p class="punt-tekst" id="puntTekst"></p>
            <div class="punt-knoppen">
                <button class="knop knop-vulling" id="meerKnop" data-t="meerArchief">Meer uit het archief</button>
                <button class="knop knop-prominent" id="verderKnop">
                    <span data-t="verder">Verder varen</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" class="lijn"/></svg>
                </button>
            </div>
        </article>
    </aside>
</main>

<!-- wachtstand: in twee talen, voor wie van ver kijkt -->
<div class="laag wachtstand" id="wachtstand" role="button" tabindex="0" data-t-aria="wachtKnop" aria-label="Raak aan om te varen">
    <div class="hua-logo hua-logo-groot wachtstand-logo" role="img" aria-label="Het Utrechts Archief">
        <img src="assets/img/hua/logo-default.svg" alt="">
    </div>
    <div class="wachtstand-inhoud">
        <p class="ondertitel" data-t="wachtOnder">Ontmoet de Oudegracht · Utrecht 1929</p>
        <h1 data-t="wachtTitel">Vaar mee door de Oudegracht</h1>
        <p class="wachtstand-engels" lang="en" data-t="wachtEngels">Sail along the Oudegracht in 1929</p>
        <span class="knop knop-prominent knop-groot wachtstand-knop">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3.2"/><circle cx="12" cy="12" r="7.5" class="lijn zacht"/></svg>
            <span data-t="wachtKnop">Raak aan om te varen</span>
            <span class="wachtstand-knop-en" lang="en">· Touch to set sail</span>
        </span>
    </div>
</div>

<!-- uitleg bij de start -->
<div class="laag" id="intro" hidden>
    <div class="vel glas">
        <div class="vel-kop">
            <p class="ondertitel" data-t="introOnder">Utrecht, 1929</p>
            <div class="taal-keuze" role="group" aria-label="Taal / Language">
                <button class="taal-knop" data-taal-keuze="nl" lang="nl" aria-pressed="true">Nederlands</button>
                <button class="taal-knop" data-taal-keuze="en" lang="en" aria-pressed="false">English</button>
            </div>
        </div>
        <h1 data-t="introTitel">Vaar mee door de Oudegracht</h1>
        <ul class="stappen">
            <li>
                <span class="stap-icoon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 15h17l-2.4 4.2a1.5 1.5 0 0 1-1.3.8H7.2a1.5 1.5 0 0 1-1.3-.8L3.5 15zM12 4v11M12 5.5l5.5 7.5H12" class="lijn"/></svg></span>
                <div data-t="stap1">De boot vaart vanzelf. Op de kaart zie je waar je bent.</div>
            </li>
            <li>
                <span class="stap-icoon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 7l-5 5 5 5M15 7l5 5-5 5" class="lijn"/></svg></span>
                <div><span data-t="stap2a">Bij een punt stopt de boot.</span> <strong data-t="stap2b">Sleep de lijn</strong> <span data-t="stap2c">en zie hoe het er nu uitziet.</span></div>
            </li>
            <li>
                <span class="stap-icoon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-6.5-5.6-6.5-10.5a6.5 6.5 0 1 1 13 0C18.5 15.4 12 21 12 21z" class="lijn"/><circle cx="12" cy="10.5" r="2.2"/></svg></span>
                <div data-t="stap3">Tik op een punt op de kaart om erheen te varen.</div>
            </li>
        </ul>
        <button class="knop knop-prominent knop-groot" id="startKnop">
            <span data-t="start">Start de vaart</span>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" class="lijn"/></svg>
        </button>
    </div>
</div>

<!-- waarschuwing voordat het scherm opnieuw begint (WCAG 2.2.1) -->
<div class="laag" id="nogDaar" hidden>
    <div class="vel glas vel-klein" role="alertdialog" aria-labelledby="nogDaarTitel" aria-describedby="nogDaarTekst">
        <h2 id="nogDaarTitel" data-t="nogDaarTitel">Ben je er nog?</h2>
        <p id="nogDaarTekst"></p>
        <button class="knop knop-prominent knop-groot" id="nogDaarKnop" data-t="nogDaarKnop">Ik kijk nog</button>
    </div>
</div>

<!-- meer uit het archief -->
<div class="laag" id="meer" hidden>
    <div class="vel glas vel-meer">
        <p class="ondertitel" data-t="meerArchief">Meer uit het archief</p>
        <h2 id="meerTitel"></h2>
        <figure class="meer-beeld" id="meerBeeldVak" hidden>
            <img id="meerBeeld" alt="">
            <figcaption id="meerOnderschrift"></figcaption>
        </figure>
        <div class="meer-duimen" id="meerDuimen"></div>
        <div class="meer-tekst" id="meerTekst"></div>
        <button class="knop knop-prominent" id="meerSluit" data-t="terug">Terug naar de vaart</button>
    </div>
</div>

<!-- einde -->
<div class="laag" id="einde" hidden>
    <div class="vel glas">
        <p class="ondertitel" data-t="eindeOnder">En straks?</p>
        <h1 data-t="eindeTitel">De Oudegracht blijft veranderen</h1>
        <p data-t="eindeTekst">Je hebt gezien hoe de gracht er in 1929 uitzag en hoe het nu is. Hoe ziet de Oudegracht eruit over honderd jaar?</p>
        <button class="knop knop-prominent knop-groot" id="opnieuwKnop" data-t="opnieuw">Opnieuw varen</button>
    </div>
</div>

<!-- informatie: het archief, de app en de maker (een soort colofon) -->
<div class="laag" id="colofon" hidden>
    <div class="vel glas vel-info" role="dialog" aria-labelledby="infoTitel">
        <div class="info-kop">
            <div class="hua-logo hua-logo-groot" role="img" aria-label="Het Utrechts Archief">
                <img src="assets/img/hua/logo-default.svg" alt="">
            </div>
            <div>
                <p class="ondertitel" data-t="infoOnder">Informatie</p>
                <h2 id="infoTitel" data-t="infoTitel">Over Tijdvaart</h2>
            </div>
        </div>

        <h3 data-t="overArchief">Het Utrechts Archief</h3>
        <p data-t="overArchiefTekst"></p>

        <h3 data-t="overApp">Deze app</h3>
        <p data-t="overAppTekst"></p>

        <h3 data-t="makers">Gemaakt door</h3>
        <p data-t="makersTekst"></p>

        <h3 data-t="bronnen">Bronnen</h3>
        <dl class="colofon-lijst">
            <dt data-t="bronFilm">Film</dt>
            <dd data-t="bronFilmTekst"></dd>
            <dt data-t="bronArchief">Foto's uit het archief</dt>
            <dd data-t="bronArchiefTekst"></dd>
            <dt data-t="bronFotos">Foto's van nu</dt>
            <dd>
                <?php foreach ($fotoCredits as $credit): ?>
                    <span class="credit"><strong><?= e($credit['titel']) ?></strong> · <?= e($credit['auteur']) ?>, <?= e($credit['licentie']) ?></span>
                <?php endforeach; ?>
            </dd>
            <dt data-t="bronKaart">Kaart</dt>
            <dd data-t="bronKaartTekst"></dd>
        </dl>
        <button class="knop knop-prominent" id="colofonSluit" data-t="sluiten">Sluiten</button>
    </div>
</div>

<?= scherm_script($puntenVoorScherm, $instellingen) ?>
<script src="assets/vendor/leaflet/leaflet.js"></script>
<script src="assets/js/taal.js?v=<?= filemtime(__DIR__ . '/assets/js/taal.js') ?>"></script>
<script src="assets/js/kiosk.js?v=<?= filemtime(__DIR__ . '/assets/js/kiosk.js') ?>"></script>
<script src="assets/js/glass.js?v=<?= filemtime(__DIR__ . '/assets/js/glass.js') ?>"></script>
</body>
</html>
