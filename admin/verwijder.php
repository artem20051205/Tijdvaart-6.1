<?php
// punt verwijderen (alleen via een formulier met POST)
require_once __DIR__ . '/../includes/auth.php';
vereis_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: punten.php');
    exit;
}
controleer_csrf();

$id = (int) ($_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM punten WHERE id = :id');
$stmt->execute([':id' => $id]);
$punt = $stmt->fetch();

if ($punt) {
    // eerst de foto's uit het archief van dit punt weggooien
    $beelden = $pdo->prepare('SELECT bestand FROM archief_beelden WHERE punt_id = :id');
    $beelden->execute([':id' => $id]);
    foreach ($beelden->fetchAll(PDO::FETCH_COLUMN) as $bestand) {
        $pad = $config['uploads'] . '/archief/' . basename($bestand);
        if (is_file($pad)) unlink($pad);
    }
    $pdo->prepare('DELETE FROM archief_beelden WHERE punt_id = :id')->execute([':id' => $id]);
    $pdo->prepare('DELETE FROM punten WHERE id = :id')->execute([':id' => $id]);
    if ($punt['foto']) {
        $pad = $config['uploads'] . '/' . basename($punt['foto']);
        if (is_file($pad)) unlink($pad);
    }
    zet_melding('Punt "' . $punt['titel'] . '" is verwijderd.');
}

header('Location: punten.php');
exit;
