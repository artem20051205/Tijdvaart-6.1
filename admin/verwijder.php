<?php
// een punt verwijderen
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('DELETE FROM punten WHERE id = ?');
    $stmt->execute([(int) ($_POST['id'] ?? 0)]);
}

header('Location: punten.php');
