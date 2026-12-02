<?php
// een punt verwijderen
require_once __DIR__ . '/../includes/login-check.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);

    // eerst de foto van het punt opzoeken en weggooien
    $stmt = $pdo->prepare('SELECT foto FROM punten WHERE id = ?');
    $stmt->execute([$id]);
    gooi_foto_weg($stmt->fetchColumn());

    $stmt = $pdo->prepare('DELETE FROM punten WHERE id = ?');
    $stmt->execute([$id]);
}

header('Location: punten.php');
