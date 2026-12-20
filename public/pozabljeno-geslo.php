<?php
// Pozabljeno geslo: pošljemo povezavo za ponastavitev (SCRUM-9).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$poslano = false;
$v = [];
$napake = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    preveri_csrf();
    $v['eposta'] = mb_strtolower(trim((string) ($_POST['eposta'] ?? '')));
    if (!filter_var($v['eposta'], FILTER_VALIDATE_EMAIL)) {
        $napake['eposta'] = 'Vpišite veljaven e-poštni naslov.';
    } else {
        $st = db()->prepare('SELECT id, ime FROM uporabniki WHERE eposta = ?');
        $st->execute([$v['eposta']]);
        if ($u = $st->fetch()) {
            $zeton = bin2hex(random_bytes(32));
            db()->prepare('DELETE FROM ponastavitve_gesla WHERE uporabnik_id = ? AND uporabljeno IS NULL')->execute([$u['id']]);
            db()->prepare('INSERT INTO ponastavitve_gesla (uporabnik_id, zeton_hash, potece) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))')
                ->execute([$u['id'], hash('sha256', $zeton)]);
            $povezava = 'http://' . $_SERVER['HTTP_HOST'] . '/ponastavi-geslo.php?zeton=' . $zeton;
            poslji_eposto($v['eposta'], t('Ponastavitev gesla'),
                t("Pozdravljeni, %s!\n\nZa nastavitev novega gesla odprite povezavo:\n%s\n\nPovezava velja 1 uro. Če ponastavitve niste zahtevali, sporočilo prezrite.", $u['ime'], $povezava));
        }
        // Enako sporočilo ne glede na to, ali račun obstaja, da ne razkrivamo uporabnikov.
        $poslano = true;
    }
}

glava('Pozabljeno geslo', 'prijava');
?>
<div class="racun-ovoj">
    <div class="racun-kartica racun-ozka">
        <div class="ikona-krog">
            <svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
        </div>
        <h1><?= t('Pozabljeno geslo') ?></h1>
        <?php if ($poslano): ?>
            <div class="obvestilo obvestilo-uspeh"><?= t('Če račun s tem naslovom obstaja, smo vam poslali e-pošto s povezavo za nastavitev novega gesla. Povezava velja 1 uro.') ?></div>
            <a class="gumb gumb-obroba gumb-sirok" href="/prijava.php"><?= t('Nazaj na prijavo') ?></a>
        <?php else: ?>
            <p class="podnaslov"><?= t('Vpišite e-poštni naslov svojega računa. Poslali vam bomo povezavo za nastavitev novega gesla.') ?></p>
            <form method="post" novalidate>
                <?= csrf_polje() ?>
                <?= polje('eposta', 'E-pošta', $v, $napake, 'email', 'autocomplete="email" required autofocus') ?>
                <button class="gumb gumb-poln gumb-sirok"><?= t('Pošlji povezavo') ?></button>
            </form>
            <p class="racun-alt"><a href="/prijava.php"><?= t('← Nazaj na prijavo') ?></a></p>
        <?php endif; ?>
    </div>
</div>
<?php noga();
