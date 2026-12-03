<?php
// de foto's uit het archief bij een punt: toevoegen en verwijderen
// archief.php?punt=3 = de foto's van punt 3
require_once __DIR__ . '/../includes/login-check.php';

$puntId = (int) ($_GET['punt'] ?? 0);
$fout = '';

// het punt opzoeken
$stmt = $pdo->prepare('SELECT * FROM punten WHERE id = ?');
$stmt->execute([$puntId]);
$punt = $stmt->fetch();

if (!$punt) {
    exit('Dit punt bestaat niet.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // een foto verwijderen
    if (isset($_POST['verwijder'])) {
        $stmt = $pdo->prepare('SELECT bestand FROM archief_beelden WHERE id = ? AND punt_id = ?');
        $stmt->execute([(int) $_POST['verwijder'], $puntId]);
        gooi_foto_weg($stmt->fetchColumn());

        $stmt = $pdo->prepare('DELETE FROM archief_beelden WHERE id = ? AND punt_id = ?');
        $stmt->execute([(int) $_POST['verwijder'], $puntId]);

        header('Location: archief.php?punt=' . $puntId);
        exit;
    }

    // een foto toevoegen
    $omschrijving = trim($_POST['omschrijving'] ?? '');
    $maker = trim($_POST['maker'] ?? '');
    $bron = trim($_POST['bron'] ?? '');

    if ($omschrijving === '') {
        $fout = 'Schrijf wat er op de foto staat.';
    } elseif ($bron !== '' && !preg_match('#^https?://#', $bron)) {
        $fout = 'De bron moet een link zijn (begint met https://).';
    } elseif (($_FILES['bestand']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $fout = 'Kies een foto.';
    } else {
        [$pad, $fout] = sla_foto_op($_FILES['bestand'], 'archief');
    }

    if ($fout === '') {
        $stmt = $pdo->prepare('INSERT INTO archief_beelden (punt_id, bestand, omschrijving, maker, bron) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$puntId, $pad, $omschrijving, $maker, $bron]);

        header('Location: archief.php?punt=' . $puntId);
        exit;
    }
}

$fotos = haal_archief($pdo)[$puntId] ?? [];
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archief - Tijdvaart</title>
    <link rel="stylesheet" href="admin.css">
</head>

<body>
    <h1>Archief: <?= e($punt['titel']) ?></h1>
    <p><a href="punten.php">Terug naar de punten</a></p>

    <!-- de foto's die er al zijn -->
    <?php if (!$fotos): ?>
        <p>Nog geen foto's bij dit punt.</p>
    <?php endif; ?>

    <div class="archief-lijst">
        <?php foreach ($fotos as $foto): ?>
            <figure>
                <img src="../<?= e($foto['bestand']) ?>" alt="<?= e($foto['omschrijving']) ?>">
                <figcaption>
                    <?= e($foto['omschrijving']) ?><br>
                    <small><?= e($foto['maker']) ?></small>
                </figcaption>
                <form method="post" onsubmit="return confirm('Deze foto verwijderen?')">
                    <?= csrf_veld() ?>
                    <input type="hidden" name="verwijder" value="<?= $foto['id'] ?>">
                    <button>Verwijderen</button>
                </form>
            </figure>
        <?php endforeach; ?>
    </div>

    <!-- een nieuwe foto toevoegen -->
    <h2>Foto toevoegen</h2>

    <?php if ($fout): ?>
        <p class="fout"><?= e($fout) ?></p>
    <?php endif; ?>

    <form method="post" class="formulier" enctype="multipart/form-data">
        <?= csrf_veld() ?>
        <label for="bestand">Foto (JPG, PNG of WEBP, max 5 MB)</label>
        <input id="bestand" name="bestand" type="file" accept="image/jpeg,image/png,image/webp" required>

        <label for="omschrijving">Wat staat er op de foto?</label>
        <textarea id="omschrijving" name="omschrijving" rows="3" required><?= e($_POST['omschrijving'] ?? '') ?></textarea>

        <label for="maker">Maker</label>
        <input id="maker" name="maker" value="<?= e($_POST['maker'] ?? '') ?>">

        <label for="bron">Link naar de foto op hetutrechtsarchief.nl</label>
        <input id="bron" name="bron" type="url" value="<?= e($_POST['bron'] ?? '') ?>">

        <button>Toevoegen</button>
    </form>
</body>

</html>
