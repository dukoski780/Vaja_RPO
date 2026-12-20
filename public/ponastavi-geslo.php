<?php
// Nastavitev novega gesla prek povezave iz e-pošte (SCRUM-9).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$zeton = (string) ($_GET['zeton'] ?? $_POST['zeton'] ?? '');
$st = db()->prepare('SELECT id, uporabnik_id FROM ponastavitve_gesla WHERE zeton_hash = ? AND uporabljeno IS NULL AND potece > NOW()');
$st->execute([hash('sha256', $zeton)]);
$zahteva = $zeton !== '' ? $st->fetch() : false;

$napake = [];
if ($zahteva && $_SERVER['REQUEST_METHOD'] === 'POST') {
    preveri_csrf();
    if ($n = preveri_geslo($_POST['geslo'] ?? '', $_POST['geslo2'] ?? '')) {
        $napake['geslo'] = $n;
    } else {
        db()->prepare('UPDATE uporabniki SET geslo_hash = ? WHERE id = ?')
            ->execute([password_hash($_POST['geslo'], PASSWORD_DEFAULT), $zahteva['uporabnik_id']]);
        db()->prepare('UPDATE ponastavitve_gesla SET uporabljeno = NOW() WHERE id = ?')->execute([$zahteva['id']]);
        obvestilo('Geslo je nastavljeno. Zdaj se lahko prijavite z novim geslom.');
        preusmeri('/prijava.php');
    }
}

glava('Novo geslo', 'prijava');
?>
<div class="racun-ovoj">
    <div class="racun-kartica racun-ozka">
        <h1><?= t('Nastavite novo geslo') ?></h1>
        <?php if (!$zahteva): ?>
            <div class="obvestilo obvestilo-napaka"><?= t('Povezava ni veljavna ali je potekla.') ?></div>
            <a class="gumb gumb-obroba gumb-sirok" href="/pozabljeno-geslo.php"><?= t('Zahtevaj novo povezavo') ?></a>
        <?php else: ?>
            <form method="post" novalidate>
                <?= csrf_polje() ?>
                <input type="hidden" name="zeton" value="<?= e($zeton) ?>">
                <?= polje('geslo', 'Novo geslo', [], $napake, 'password', 'autocomplete="new-password" required autofocus') ?>
                <?= polje('geslo2', 'Ponovite novo geslo', [], $napake, 'password', 'autocomplete="new-password" required') ?>
                <small class="namig"><?= t('Najmanj 8 znakov, vsaj ena črka in ena številka.') ?></small>
                <button class="gumb gumb-poln gumb-sirok"><?= t('Shrani novo geslo') ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php noga();
