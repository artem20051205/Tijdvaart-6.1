<?php
// lijst met alle punten
require_once __DIR__ . '/../includes/login-check.php';

$punten = haal_punten($pdo);
$archief = haal_archief($pdo);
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
        <a href="../index.php">Bekijk de website</a>
    </p>

    <form method="post" action="logout.php" class="uitloggen">
        <?= csrf_veld() ?>
        Ingelogd als <?= e($_SESSION['beheerder']) ?>
        <button>Uitloggen</button>
    </form>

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
                <td>
                    <div class="acties">
                        <a href="punt.php?id=<?= $punt['id'] ?>">Bewerken</a>
                        <a href="archief.php?punt=<?= $punt['id'] ?>">Archief (<?= count($archief[$punt['id']] ?? []) ?>)</a>
                        <form method="post" action="verwijder.php" onsubmit="return confirm('Dit punt verwijderen?')">
                            <?= csrf_veld() ?>
                            <input type="hidden" name="id" value="<?= $punt['id'] ?>">
                            <button>Verwijderen</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>

</html>
