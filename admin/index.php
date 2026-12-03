<?php
// inloggen voor het beheer
require_once __DIR__ . '/../includes/auth.php';

if (is_ingelogd()) {
    header('Location: punten.php');
    exit;
}

$fout = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $gebruikersnaam = trim($_POST['gebruikersnaam'] ?? '');
    $wachtwoord = $_POST['wachtwoord'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM beheerders WHERE gebruikersnaam = :g LIMIT 1');
    $stmt->execute([':g' => $gebruikersnaam]);
    $beheerder = $stmt->fetch();

    if ($beheerder && password_verify($wachtwoord, $beheerder['wachtwoord_hash'])) {
        session_regenerate_id(true);
        $_SESSION['beheerder_id'] = (int) $beheerder['id'];
        $_SESSION['gebruikersnaam'] = $beheerder['gebruikersnaam'];
        header('Location: punten.php');
        exit;
    }

    $fout = 'Gebruikersnaam of wachtwoord klopt niet.';
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <title>Inloggen – Tijdvaart</title>
<?php require __DIR__ . '/hoofd.php'; ?>
</head>
<body class="login-pagina">
    <main class="login-kaart glas">
        <span class="hua-logo hua-logo-groot"><img src="../assets/img/hua/logo-default.svg" alt="Het Utrechts Archief"></span>
        <h1>Tijdvaart <span class="kop-label">Beheer</span></h1>

        <?php if ($fout): ?>
            <p class="melding melding-fout" role="alert"><?= e($fout) ?></p>
        <?php endif; ?>

        <form method="post">
            <?= csrf_veld() ?>
            <label for="gebruikersnaam">Gebruikersnaam</label>
            <input id="gebruikersnaam" name="gebruikersnaam" autocomplete="username" required autofocus
                   value="<?= e($_POST['gebruikersnaam'] ?? '') ?>">

            <label for="wachtwoord">Wachtwoord</label>
            <input id="wachtwoord" name="wachtwoord" type="password" autocomplete="current-password" required>

            <button class="knop knop-hoofd" type="submit">Inloggen</button>
        </form>
    </main>
</body>
</html>
