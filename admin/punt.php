<?php
// een punt toevoegen of bewerken
// punt.php = nieuw punt, punt.php?id=3 = punt 3 bewerken
require_once __DIR__ . '/../includes/db.php';

$id = (int) ($_GET['id'] ?? 0);
$fout = '';

// een leeg punt voor een leeg formulier
$punt = ['nummer' => '', 'titel' => '', 'tijd' => '', 'lat' => '', 'lng' => '', 'tekst_kort' => ''];

// bewerken: het punt uit de database halen
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM punten WHERE id = ?');
    $stmt->execute([$id]);
    $punt = $stmt->fetch();

    if (!$punt) {
        exit('Dit punt bestaat niet.');
    }
}

// op opslaan gedrukt
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // wat is ingevuld in het punt zetten
    foreach (['nummer', 'titel', 'tijd', 'lat', 'lng', 'tekst_kort'] as $veld) {
        $punt[$veld] = trim($_POST[$veld] ?? '');
    }

    // controleren
    if ($punt['nummer'] === '' || $punt['titel'] === '') {
        $fout = 'Vul een nummer en een titel in.';
    } elseif (!is_numeric($punt['tijd']) || $punt['tijd'] < 0 || !is_numeric($punt['lat']) || !is_numeric($punt['lng'])) {
        $fout = 'Seconde, lat en lng moeten getallen zijn.';
    }

    // opslaan
    if ($fout === '') {
        $waarden = [$punt['nummer'], $punt['titel'], $punt['tijd'], $punt['lat'], $punt['lng'], $punt['tekst_kort']];

        if ($id) {
            $stmt = $pdo->prepare('UPDATE punten SET nummer = ?, titel = ?, tijd = ?, lat = ?, lng = ?, tekst_kort = ? WHERE id = ?');
            $waarden[] = $id;
        } else {
            $stmt = $pdo->prepare('INSERT INTO punten (nummer, titel, tijd, lat, lng, tekst_kort) VALUES (?, ?, ?, ?, ?, ?)');
        }
        $stmt->execute($waarden);

        header('Location: punten.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punt - Tijdvaart</title>
    <link rel="stylesheet" href="admin.css">
</head>

<body>
    <h1><?= $id ? 'Punt bewerken' : 'Nieuw punt' ?></h1>

    <?php if ($fout): ?>
        <p class="fout"><?= e($fout) ?></p>
    <?php endif; ?>

    <form method="post" class="formulier">
        <label for="nummer">Nummer</label>
        <input id="nummer" name="nummer" value="<?= e($punt['nummer']) ?>" required>

        <label for="titel">Titel</label>
        <input id="titel" name="titel" value="<?= e($punt['titel']) ?>" required>

        <label for="tijd">Seconde in de film</label>
        <input id="tijd" name="tijd" type="number" step="any" min="0" value="<?= e($punt['tijd']) ?>" required>

        <label for="lat">Lat</label>
        <input id="lat" name="lat" type="number" step="any" value="<?= e($punt['lat']) ?>" required>

        <label for="lng">Lng</label>
        <input id="lng" name="lng" type="number" step="any" value="<?= e($punt['lng']) ?>" required>

        <label for="tekst_kort">Tekst</label>
        <textarea id="tekst_kort" name="tekst_kort" rows="4"><?= e($punt['tekst_kort']) ?></textarea>

        <button>Opslaan</button>
        <a href="punten.php">Terug</a>
    </form>
</body>

</html>
