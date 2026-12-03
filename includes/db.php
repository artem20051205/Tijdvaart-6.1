<?php
// verbinding met de database (sqlite)

$pdo = new PDO('sqlite:' . __DIR__ . '/../data/tijdvaart.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// tabel maken als die er nog niet is
$pdo->exec("
    CREATE TABLE IF NOT EXISTS punten (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        nummer     TEXT NOT NULL,
        titel      TEXT NOT NULL,
        tijd       REAL NOT NULL, -- seconde in de film
        lat        REAL NOT NULL,
        lng        REAL NOT NULL,
        tekst_kort TEXT NOT NULL
    )
");

// nieuwe kolommen erbij (voor een database die al bestond)
// foto = foto van nu, tekst_lang = 'meer uit het archief', _en = Engels
$kolommen = $pdo->query('PRAGMA table_info(punten)')->fetchAll(PDO::FETCH_COLUMN, 1);

foreach (['foto', 'titel_en', 'tekst_kort_en', 'tekst_lang', 'tekst_lang_en'] as $kolom) {
    if (!in_array($kolom, $kolommen)) {
        $pdo->exec("ALTER TABLE punten ADD COLUMN $kolom TEXT NOT NULL DEFAULT ''");
    }
}

// is de tabel leeg? dan de eerste punten erin zetten
$aantal = $pdo->query('SELECT COUNT(*) FROM punten')->fetchColumn();

if ($aantal == 0) {
    $startpunten = [
        ['1', 'Gaardbrug', 47, 52.089199, 5.121168, 'De Gaardbrug is genoemd naar de tuin van de bisschop: de "gaard".',
            'Gaard Bridge', 'The Gaard Bridge is named after the garden of the bishop: the "gaard".'],
        //['1a', 'Werven en werfkelders', 59, 52.089492, 5.120977, 'Handelaren bewaarden hun spullen in de kelders onder de straat.'],
        ['2', 'Maartensbrug', 96, 52.090393, 5.120388, 'De oudste brug over de Oudegracht. De eerste stenen brug is uit 1404.',
            'Maartens Bridge', 'The oldest bridge over the Oudegracht. The first stone bridge dates from 1404.'],
        //['2a', 'Vismarkt', 107, 52.090726, 5.120283, 'De oudste markt van Utrecht. Hier wordt al eeuwen vis verkocht.'],
        ['3', 'Kalisbrug', 112, 52.090878, 5.120236, 'Op deze brug werd vroeger vis verkocht.',
            'Kalis Bridge', 'Fish used to be sold on this bridge.'],
        ['4', 'Stadhuisbrug', 142, 52.09156, 5.119613, 'Het stadhuis staat direct aan deze brug.',
            'City Hall Bridge', 'The city hall stands right next to this bridge.'],
    ];

    $stmt = $pdo->prepare('INSERT INTO punten (nummer, titel, tijd, lat, lng, tekst_kort, titel_en, tekst_kort_en) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($startpunten as $punt) {
        $stmt->execute($punt);
    }
}

// tabel voor de oude foto's uit het archief, bij elk punt een paar
$pdo->exec("
    CREATE TABLE IF NOT EXISTS archief_beelden (
        id           INTEGER PRIMARY KEY AUTOINCREMENT,
        punt_id      INTEGER NOT NULL, -- bij welk punt de foto hoort
        bestand      TEXT NOT NULL,    -- bijvoorbeeld uploads/archief-65a1f.jpg
        omschrijving TEXT NOT NULL DEFAULT '',
        maker        TEXT NOT NULL DEFAULT '',
        bron         TEXT NOT NULL DEFAULT ''  -- link naar de foto op hetutrechtsarchief.nl
    )
");

// tabel voor de beheerders (wie mag inloggen)
$pdo->exec("
    CREATE TABLE IF NOT EXISTS beheerders (
        id              INTEGER PRIMARY KEY AUTOINCREMENT,
        gebruikersnaam  TEXT NOT NULL UNIQUE,
        wachtwoord_hash TEXT NOT NULL
    )
");

// nog geen beheerders? dan de eerste maken met de gegevens uit config.php
$aantal = $pdo->query('SELECT COUNT(*) FROM beheerders')->fetchColumn();

if ($aantal == 0) {
    if (file_exists(__DIR__ . '/config.php')) {
        require __DIR__ . '/config.php';
    } else {
        require __DIR__ . '/config.voorbeeld.php';
    }

    $stmt = $pdo->prepare('INSERT INTO beheerders (gebruikersnaam, wachtwoord_hash) VALUES (?, ?)');
    $stmt->execute([$eerste_beheerder, password_hash($eerste_wachtwoord, PASSWORD_DEFAULT)]);
}

// alle punten, op volgorde van de film
function haal_punten($pdo)
{
    return $pdo->query('SELECT * FROM punten ORDER BY tijd')->fetchAll();
}

// de foto's uit het archief van alle punten
// geeft een lijst per punt: [punt_id => [foto, foto, ...]]
function haal_archief($pdo)
{
    $lijst = [];
    foreach ($pdo->query('SELECT * FROM archief_beelden ORDER BY id') as $foto) {
        $lijst[$foto['punt_id']][] = $foto;
    }
    return $lijst;
}

// een geuploade foto controleren en in de map uploads zetten
// $soort = 'nu' of 'archief', dat komt voor de naam van het bestand
// geeft het pad terug (bijvoorbeeld uploads/nu-65a1f.jpg) of een foutmelding
function sla_foto_op($bestand, $soort = 'nu')
{
    if ($bestand['error'] !== UPLOAD_ERR_OK) {
        return ['', 'Het uploaden is mislukt. Is de foto groter dan 5 MB?'];
    }
    if ($bestand['size'] > 5 * 1024 * 1024) {
        return ['', 'De foto mag maximaal 5 MB zijn.'];
    }

    // echt kijken wat voor bestand het is (niet de naam vertrouwen)
    $soorten = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info = @getimagesize($bestand['tmp_name']);

    if (!$info || !isset($soorten[$info[2]])) {
        return ['', 'Alleen JPG, PNG of WEBP.'];
    }

    // een eigen, nieuwe naam, zodat niemand een bestand kan overschrijven
    $pad = 'uploads/' . $soort . '-' . bin2hex(random_bytes(6)) . '.' . $soorten[$info[2]];

    if (!move_uploaded_file($bestand['tmp_name'], __DIR__ . '/../' . $pad)) {
        return ['', 'De foto kon niet worden opgeslagen.'];
    }

    return [$pad, ''];
}

// een oude foto weggooien (alleen bestanden in uploads/)
function gooi_foto_weg($pad)
{
    if ($pad && str_starts_with($pad, 'uploads/') && is_file(__DIR__ . '/../' . $pad)) {
        unlink(__DIR__ . '/../' . $pad);
    }
}

// tekst veilig in html zetten
function e($tekst)
{
    return htmlspecialchars((string) $tekst);
}
