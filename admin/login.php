<?php
// inloggen voor de beheerders
require_once __DIR__ . '/../includes/sessie.php';

$fout = '';

// al ingelogd? dan meteen naar de punten
if (!empty($_SESSION['beheerder'])) {
    header('Location: punten.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $naam = trim($_POST['gebruikersnaam'] ?? '');
    $wachtwoord = $_POST['wachtwoord'] ?? '';

    // de beheerder zoeken
    $stmt = $pdo->prepare('SELECT * FROM beheerders WHERE gebruikersnaam = ?');
    $stmt->execute([$naam]);
    $beheerder = $stmt->fetch();

    // wachtwoord vergelijken met de hash in de database
    if ($beheerder && password_verify($wachtwoord, $beheerder['wachtwoord_hash'])) {
        session_regenerate_id(true); // nieuwe sessie-id, veiliger
        $_SESSION['beheerder'] = $beheerder['gebruikersnaam'];

        header('Location: punten.php');
        exit;
    }

    // niet zeggen wat er fout is (naam of wachtwoord), dat is veiliger
    $fout = 'Gebruikersnaam of wachtwoord klopt niet.';
}
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inloggen - Tijdvaart</title>
    <link rel="stylesheet" href="admin.css">
</head>

<body class="smal">
    <h1>Inloggen</h1>

    <?php if ($fout): ?>
        <p class="fout"><?= e($fout) ?></p>
    <?php endif; ?>

    <form method="post" class="formulier">
        <?= csrf_veld() ?>
        <label for="gebruikersnaam">Gebruikersnaam</label>
        <input id="gebruikersnaam" name="gebruikersnaam" value="<?= e($naam ?? '') ?>" autocomplete="username" required>

        <label for="wachtwoord">Wachtwoord</label>
        <input id="wachtwoord" name="wachtwoord" type="password" autocomplete="current-password" required>

        <button>Inloggen</button>
    </form>
</body>

</html>
