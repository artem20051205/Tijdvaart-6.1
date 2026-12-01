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

// is de tabel leeg? dan de eerste punten erin zetten
$aantal = $pdo->query('SELECT COUNT(*) FROM punten')->fetchColumn();

if ($aantal == 0) {
    $startpunten = [
        ['1', 'Gaardbrug', 47, 52.089199, 5.121168, 'De Gaardbrug is genoemd naar de tuin van de bisschop: de "gaard".'],
        //['1a', 'Werven en werfkelders', 59, 52.089492, 5.120977, 'Handelaren bewaarden hun spullen in de kelders onder de straat.'],
        ['2', 'Maartensbrug', 96, 52.090393, 5.120388, 'De oudste brug over de Oudegracht. De eerste stenen brug is uit 1404.'],
        //['2a', 'Vismarkt', 107, 52.090726, 5.120283, 'De oudste markt van Utrecht. Hier wordt al eeuwen vis verkocht.'],
        ['3', 'Kalisbrug', 112, 52.090878, 5.120236, 'Op deze brug werd vroeger vis verkocht.'],
        ['4', 'Stadhuisbrug', 142, 52.09156, 5.119613, 'Het stadhuis staat direct aan deze brug.'],
    ];

    $stmt = $pdo->prepare('INSERT INTO punten (nummer, titel, tijd, lat, lng, tekst_kort) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($startpunten as $punt) {
        $stmt->execute($punt);
    }
}

// alle punten, op volgorde van de film
function haal_punten($pdo)
{
    return $pdo->query('SELECT * FROM punten ORDER BY tijd')->fetchAll();
}

// tekst veilig in html zetten
function e($tekst)
{
    return htmlspecialchars((string) $tekst);
}
