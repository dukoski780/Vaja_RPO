<?php
// Prijava z e-pošto in geslom (SCRUM-9).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if (uporabnik()) {
    preusmeri('/profil.php');
}

$v = [];
$napaka = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    preveri_csrf();
    $v['eposta'] = mb_strtolower(trim((string) ($_POST['eposta'] ?? '')));
    $st = db()->prepare('SELECT id, ime, geslo_hash FROM uporabniki WHERE eposta = ?');
    $st->execute([$v['eposta']]);
    $u = $st->fetch();

    // Enako sporočilo za napačno e-pošto in napačno geslo.
    if ($u && password_verify((string) ($_POST['geslo'] ?? ''), $u['geslo_hash'])) {
        if (password_needs_rehash($u['geslo_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE uporabniki SET geslo_hash = ? WHERE id = ?')
                ->execute([password_hash($_POST['geslo'], PASSWORD_DEFAULT), $u['id']]);
        }
        prijavi((int) $u['id']);
        obvestilo('Pozdravljeni, ' . $u['ime'] . '! Uspešno ste se prijavili.');
        preusmeri('/profil.php');
    }
    $napaka = 'Napačen e-poštni naslov ali geslo.';
}

glava('Prijava', 'prijava');
?>
<div class="racun-ovoj racun-dva">
    <div class="racun-kartica">
        <h1>Prijava</h1>
        <p class="podnaslov">Prijavite se v svoj račun.</p>
        <?php if ($napaka): ?><div class="obvestilo obvestilo-napaka"><?= e($napaka) ?></div><?php endif; ?>
        <form method="post" novalidate>
            <?= csrf_polje() ?>
            <?= polje('eposta', 'E-pošta', $v, [], 'email', 'autocomplete="email" required autofocus') ?>
            <?= polje('geslo', 'Geslo', $v, [], 'password', 'autocomplete="current-password" required') ?>
            <div class="vrstica-med">
                <span></span>
                <a href="/pozabljeno-geslo.php">Pozabljeno geslo?</a>
            </div>
            <button class="gumb gumb-poln gumb-sirok">Prijava</button>
        </form>
    </div>
    <div class="racun-kartica racun-nov">
        <h2>Nova stranka?</h2>
        <p>Z registracijo pridobite:</p>
        <ul class="kljukice">
            <li>hitrejše oddajanje naročil,</li>
            <li>shranjen naslov za dostavo,</li>
            <li>pregled preteklih naročil.</li>
        </ul>
        <a class="gumb gumb-obroba gumb-sirok" href="/registracija.php">Ustvari račun</a>
    </div>
</div>
<?php noga();
