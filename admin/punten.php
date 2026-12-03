<?php
// overzicht van alle punten langs de route
require_once __DIR__ . '/../includes/auth.php';
vereis_login();

$punten = haal_punten($pdo);
$melding = pak_melding();

function tijd_tekst(float $seconden): string
{
    return sprintf('%d:%04.1f', intdiv((int) $seconden, 60), fmod($seconden, 60));
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <title>Punten – Tijdvaart</title>
<?php require __DIR__ . '/hoofd.php'; ?>
</head>
<body>
<?php require __DIR__ . '/kop.php'; ?>

<main class="inhoud" id="inhoud" tabindex="-1">
    <div class="titel-rij">
        <h1>Punten</h1>
        <a class="knop knop-hoofd" href="punt.php">+ Nieuw punt</a>
    </div>

    <?php if ($melding): ?>
        <p class="melding" role="status"><?= e($melding) ?></p>
    <?php endif; ?>

    <?php if (!$punten): ?>
        <p class="leeg">Er zijn nog geen punten. Klik op <strong>Nieuw punt</strong> om te beginnen.</p>
    <?php else: ?>
        <ol class="punten-lijst">
            <?php foreach ($punten as $i => $punt): ?>
                <li class="punt-rij">
                    <span class="punt-nr<?= mb_strlen($punt['nummer'] ?? '') > 2 ? ' punt-nr-woord' : '' ?>"><?= e(($punt['nummer'] ?? '') !== '' ? $punt['nummer'] : (string) ($i + 1)) ?></span>
                    <div class="punt-foto">
                        <?php if ($punt['foto']): ?>
                            <img src="../uploads/<?= e($punt['foto']) ?>" alt="">
                        <?php else: ?>
                            <span class="label">Geen foto</span>
                        <?php endif; ?>
                    </div>
                    <div class="punt-info">
                        <h2><?= e($punt['titel']) ?></h2>
                        <p class="tijd"><?= tijd_tekst((float) $punt['tijd']) ?></p>
                    </div>
                    <div class="punt-acties">
                        <a class="knop" href="punt.php?id=<?= (int) $punt['id'] ?>">Bewerken</a>
                        <form method="post" action="verwijder.php"
                              data-bevestig="Punt &quot;<?= e($punt['titel']) ?>&quot; verwijderen? Dit kan niet ongedaan worden.">
                            <?= csrf_veld() ?>
                            <input type="hidden" name="id" value="<?= (int) $punt['id'] ?>">
                            <button class="knop knop-gevaar" type="submit">Verwijderen</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</main>
<script>
    // vraag om bevestiging voor het verwijderen
    document.querySelectorAll('form[data-bevestig]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(form.dataset.bevestig)) e.preventDefault();
        });
    });
</script>
</body>
</html>
