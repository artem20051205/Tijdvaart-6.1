<?php
// een punt toevoegen of bewerken
// punt.php = nieuw punt, punt.php?id=3 = punt 3 bewerken
require_once __DIR__ . '/../includes/login-check.php';

$id = (int) ($_GET['id'] ?? 0);
$fout = '';

// een leeg punt voor een leeg formulier
$punt = ['nummer' => '', 'titel' => '', 'tijd' => '', 'lat' => '', 'lng' => '', 'tekst_kort' => '', 'titel_en' => '', 'tekst_kort_en' => '', 'tekst_lang' => '', 'tekst_lang_en' => '', 'foto' => ''];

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
    foreach (['nummer', 'titel', 'tijd', 'lat', 'lng', 'tekst_kort', 'titel_en', 'tekst_kort_en', 'tekst_lang', 'tekst_lang_en'] as $veld) {
        $punt[$veld] = trim($_POST[$veld] ?? '');
    }

    // controleren
    if ($punt['nummer'] === '' || $punt['titel'] === '') {
        $fout = 'Vul een nummer en een titel in.';
    } elseif (!is_numeric($punt['tijd']) || $punt['tijd'] < 0 || !is_numeric($punt['lat']) || !is_numeric($punt['lng'])) {
        $fout = 'Seconde, lat en lng moeten getallen zijn.';
    }

    // een nieuwe foto gekozen? die opslaan
    $oudeFoto = $punt['foto'];
    $nieuweFoto = '';

    if ($fout === '' && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        [$nieuweFoto, $fout] = sla_foto_op($_FILES['foto']);
    }

    if ($nieuweFoto) {
        $punt['foto'] = $nieuweFoto;
    } elseif (isset($_POST['foto_weg'])) {
        $punt['foto'] = '';
    }

    // opslaan
    if ($fout === '') {
        $waarden = [$punt['nummer'], $punt['titel'], $punt['tijd'], $punt['lat'], $punt['lng'], $punt['tekst_kort'], $punt['titel_en'], $punt['tekst_kort_en'], $punt['tekst_lang'], $punt['tekst_lang_en'], $punt['foto']];

        if ($id) {
            $stmt = $pdo->prepare('UPDATE punten SET nummer = ?, titel = ?, tijd = ?, lat = ?, lng = ?, tekst_kort = ?, titel_en = ?, tekst_kort_en = ?, tekst_lang = ?, tekst_lang_en = ?, foto = ? WHERE id = ?');
            $waarden[] = $id;
        } else {
            $stmt = $pdo->prepare('INSERT INTO punten (nummer, titel, tijd, lat, lng, tekst_kort, titel_en, tekst_kort_en, tekst_lang, tekst_lang_en, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        }
        $stmt->execute($waarden);

        // de oude foto is niet meer nodig
        if ($oudeFoto !== $punt['foto']) {
            gooi_foto_weg($oudeFoto);
        }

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

    <!-- enctype is nodig om een bestand mee te sturen -->
    <form method="post" class="formulier" enctype="multipart/form-data">
        <?= csrf_veld() ?>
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

        <label for="tekst_kort">Korte tekst (een of twee zinnen)</label>
        <textarea id="tekst_kort" name="tekst_kort" rows="4"><?= e($punt['tekst_kort']) ?></textarea>

        <label for="tekst_lang">Meer uit het archief (lange tekst, een witregel = nieuwe alinea)</label>
        <textarea id="tekst_lang" name="tekst_lang" rows="8"><?= e($punt['tekst_lang']) ?></textarea>

        <!-- Engels: leeg laten mag, dan ziet de bezoeker het Nederlands -->
        <label for="titel_en">Titel (Engels)</label>
        <input id="titel_en" name="titel_en" value="<?= e($punt['titel_en']) ?>">

        <label for="tekst_kort_en">Korte tekst (Engels)</label>
        <textarea id="tekst_kort_en" name="tekst_kort_en" rows="4"><?= e($punt['tekst_kort_en']) ?></textarea>

        <label for="tekst_lang_en">Meer uit het archief (Engels)</label>
        <textarea id="tekst_lang_en" name="tekst_lang_en" rows="8"><?= e($punt['tekst_lang_en']) ?></textarea>

        <label for="foto">Foto van nu (4:3, vanaf dezelfde plek als in de film)</label>
        <?php if ($punt['foto']): ?>
            <img src="../<?= e($punt['foto']) ?>" alt="Foto van nu" class="voorbeeld">
            <label><input type="checkbox" name="foto_weg"> Foto weghalen</label>
        <?php endif; ?>
        <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp">

        <button>Opslaan</button>
        <a href="punten.php">Terug</a>
        <?php if ($id): ?>
            <a href="archief.php?punt=<?= $id ?>">Foto's uit het archief bij dit punt</a>
        <?php endif; ?>
    </form>
</body>

</html>
