<?php
require_once __DIR__ . '/includes/db.php';

$punten = haal_punten($pdo);
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tijdvaart</title>
    <link rel="stylesheet" href="assets/leaflet/leaflet.css">
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header class="kop">
        <h1>Tijdvaart</h1>
        <p>Vaar mee over de Oudegracht in 1929</p>
    </header>

    <div class="container">
        <div class="videodiv">
            <div class="beeld">
                <video id="film" src="assets/film-1929.mp4" controls></video>

                <!-- toen en nu: de foto van nu ligt over de film -->
                <div class="vergelijk" id="vergelijk" hidden>
                    <img id="nu-foto" src="" alt="Dezelfde plek nu">
                    <div class="lijn"></div>
                    <span class="label label-toen">1929</span>
                    <span class="label label-nu">Nu</span>
                    <button class="verder" id="verder">Verder varen ▶</button>
                </div>
            </div>
        </div>

        <div class="kaartdiv">
            <div class="kaart" id="kaart"></div>

            <div class="punten" id="punten"></div>

            <div class="info">
                <h2 id="titel">Welkom aan boord</h2>
                <p id="tekst">Druk op play of kies een punt.</p>
            </div>
        </div>
    </div>

    <script src="assets/leaflet/leaflet.js"></script>
    <script>
        // de punten van php naar javascript
        const punten = <?= json_encode($punten, JSON_HEX_TAG) ?>;
    </script>
    <script src="script.js?v=3"></script>
    <script src="kaart.js?v=3"></script>
    <script src="vergelijk.js?v=1"></script>
</body>

</html>