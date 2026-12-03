<?php
// database verbinding (sqlite via pdo)
// bij de eerste keer worden de tabellen en de startpunten aangemaakt

$config = require __DIR__ . '/config.php';

try {
    $pdo = new PDO('sqlite:' . $config['database']);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS punten (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            nummer          TEXT    NOT NULL DEFAULT '', -- zoals in het bronmateriaal: 1, 1a, 1b, 2 ...
            titel           TEXT    NOT NULL,
            tijd            REAL    NOT NULL,            -- seconde in de film
            lat             REAL    NOT NULL,
            lng             REAL    NOT NULL,
            tekst_kort      TEXT    NOT NULL DEFAULT '', -- kort en simpel, ook voor kinderen
            tekst_lang      TEXT    NOT NULL DEFAULT '', -- 'meer uit het archief'
            titel_en        TEXT    NOT NULL DEFAULT '', -- engelse versie (mag leeg, dan nederlands)
            tekst_kort_en   TEXT    NOT NULL DEFAULT '',
            tekst_lang_en   TEXT    NOT NULL DEFAULT '',
            foto            TEXT,                        -- bestandsnaam in /uploads
            foto_auteur     TEXT    NOT NULL DEFAULT '',
            foto_licentie   TEXT    NOT NULL DEFAULT '',
            foto_bron       TEXT    NOT NULL DEFAULT '', -- link naar de bron (bv. wikimedia commons)
            foto_schaal     REAL    NOT NULL DEFAULT 1,  -- uitlijnen van de foto over het filmbeeld
            foto_x          REAL    NOT NULL DEFAULT 0,  -- in procenten
            foto_y          REAL    NOT NULL DEFAULT 0,  -- in procenten
            bijgewerkt      TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // foto's uit het archief bij een punt (meer per punt)
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS archief_beelden (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            punt_id         INTEGER NOT NULL REFERENCES punten(id) ON DELETE CASCADE,
            bestand         TEXT    NOT NULL,            -- bestandsnaam in /uploads/archief
            omschrijving    TEXT    NOT NULL DEFAULT '',
            maker           TEXT    NOT NULL DEFAULT '',
            bron            TEXT    NOT NULL DEFAULT '', -- link naar de foto op hetutrechtsarchief.nl
            volgorde        INTEGER NOT NULL DEFAULT 1
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS beheerders (
            id              INTEGER PRIMARY KEY AUTOINCREMENT,
            gebruikersnaam  TEXT NOT NULL UNIQUE,
            wachtwoord_hash TEXT NOT NULL
        )
    ");

    // oudere database: nieuwe kolommen toevoegen als ze er nog niet zijn
    $kolommen = array_column($pdo->query('PRAGMA table_info(punten)')->fetchAll(), 'name');
    foreach (['nummer', 'titel_en', 'tekst_kort_en', 'tekst_lang_en'] as $kolom) {
        if (!in_array($kolom, $kolommen, true)) {
            $pdo->exec("ALTER TABLE punten ADD COLUMN $kolom TEXT NOT NULL DEFAULT ''");
        }
    }

    // eerste beheerder aanmaken
    if ((int) $pdo->query('SELECT COUNT(*) FROM beheerders')->fetchColumn() === 0) {
        $stmt = $pdo->prepare('INSERT INTO beheerders (gebruikersnaam, wachtwoord_hash) VALUES (:g, :w)');
        $stmt->execute([
            ':g' => $config['standaard_admin']['gebruikersnaam'],
            ':w' => password_hash($config['standaard_admin']['wachtwoord'], PASSWORD_DEFAULT),
        ]);
    }

    // startpunten (alleen als de tabel nog leeg is).
    // teksten en foto's uit het archief komen uit het bronmateriaal van Het Utrechts Archief
    if ((int) $pdo->query('SELECT COUNT(*) FROM punten')->fetchColumn() === 0) {
        $startpunten = json_decode(file_get_contents(__DIR__ . '/startpunten.json'), true);

        $stmt = $pdo->prepare('
            INSERT INTO punten (nummer, titel, tijd, lat, lng, tekst_kort, tekst_lang, titel_en, tekst_kort_en, tekst_lang_en,
                                foto_auteur, foto_licentie, foto_bron)
            VALUES (:nummer, :titel, :tijd, :lat, :lng, :tekst_kort, :tekst_lang, :titel_en, :tekst_kort_en, :tekst_lang_en,
                    :foto_auteur, :foto_licentie, :foto_bron)
        ');
        $beeldStmt = $pdo->prepare('
            INSERT INTO archief_beelden (punt_id, bestand, omschrijving, maker, bron, volgorde)
            VALUES (:punt_id, :bestand, :omschrijving, :maker, :bron, :volgorde)
        ');
        foreach ($startpunten as $punt) {
            $beelden = $punt['beelden'];
            unset($punt['beelden']);
            $stmt->execute($punt);
            $puntId = (int) $pdo->lastInsertId();
            foreach ($beelden as $i => $beeld) {
                $beeldStmt->execute($beeld + ['punt_id' => $puntId, 'volgorde' => $i + 1]);
            }
        }
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database fout: ' . htmlspecialchars($e->getMessage()));
}

// alle punten op volgorde van de film
function haal_punten(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM punten ORDER BY tijd ASC')->fetchAll();
}

// foto's uit het archief, per punt: [punt_id => [beeld, beeld, ...]]
function haal_archief_beelden(PDO $pdo): array
{
    $perPunt = [];
    foreach ($pdo->query('SELECT * FROM archief_beelden ORDER BY punt_id, volgorde, id') as $beeld) {
        $perPunt[(int) $beeld['punt_id']][] = $beeld;
    }
    return $perPunt;
}

// tekst veilig in html zetten
function e(?string $tekst): string
{
    return htmlspecialchars($tekst ?? '', ENT_QUOTES, 'UTF-8');
}
