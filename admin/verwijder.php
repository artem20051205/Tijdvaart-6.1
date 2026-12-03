<?php
// een punt verwijderen
require_once __DIR__ . '/../includes/login-check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);

    // eerst de foto van het punt opzoeken en weggooien
    $stmt = $pdo->prepare('SELECT foto FROM punten WHERE id = ?');
    $stmt->execute([$id]);
    gooi_foto_weg($stmt->fetchColumn());

    // ook de foto's uit het archief van dit punt weggooien
    $stmt = $pdo->prepare('SELECT bestand FROM archief_beelden WHERE punt_id = ?');
    $stmt->execute([$id]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $bestand) {
        gooi_foto_weg($bestand);
    }
    $pdo->prepare('DELETE FROM archief_beelden WHERE punt_id = ?')->execute([$id]);

    $stmt = $pdo->prepare('DELETE FROM punten WHERE id = ?');
    $stmt->execute([$id]);
}

header('Location: punten.php');
