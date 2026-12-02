<?php
// lijst met alle punten
require_once __DIR__ . '/../includes/login-check.php';

$punten = haal_punten($pdo);
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beheer - Tijdvaart</title>
    <link rel="stylesheet" href="admin.css">
</head>

<body>
    <h1>Punten</h1>
    <p>
        <a href="punt.php">Nieuw punt</a> |
        <a href="../index.php">Bekijk de website</a> |
        <a href="logout.php">Uitloggen (<?= e($_SESSION['beheerder']) ?>)</a>
    </p>

    <table>
        <tr>
            <th>Nummer</th>
            <th>Titel</th>
            <th>Seconde</th>
            <th>Foto</th>
            <th>Acties</th>
        </tr>
        <?php foreach ($punten as $punt): ?>
            <tr>
                <td><?= e($punt['nummer']) ?></td>
                <td><?= e($punt['titel']) ?></td>
                <td><?= e($punt['tijd']) ?></td>
                <td>
                    <?php if ($punt['foto']): ?>
                        <img src="../<?= e($punt['foto']) ?>" alt="" class="mini">
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td class="acties">
                    <a href="punt.php?id=<?= $punt['id'] ?>">Bewerken</a>
                    <form method="post" action="verwijder.php" onsubmit="return confirm('Dit punt verwijderen?')">
                        <input type="hidden" name="id" value="<?= $punt['id'] ?>">
                        <button>Verwijderen</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>

</html>
