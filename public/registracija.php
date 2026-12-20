<?php
// Registracija novega uporabnika (SCRUM-9).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if (uporabnik()) {
    preusmeri('/profil.php');
}

$v = [];
$napake = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    preveri_csrf();
    $v = array_map(fn($x) => is_string($x) ? trim($x) : '', $_POST);
    $napake = preveri_podatke_profila($v);

    if (!filter_var($v['eposta'] ?? '', FILTER_VALIDATE_EMAIL)) {
        $napake['eposta'] = 'Vpišite veljaven e-poštni naslov.';
    } else {
        $st = db()->prepare('SELECT 1 FROM uporabniki WHERE eposta = ?');
        $st->execute([mb_strtolower($v['eposta'])]);
        if ($st->fetchColumn()) {
            $napake['eposta'] = 'Račun s tem e-poštnim naslovom že obstaja.';
        }
    }
    if ($n = preveri_geslo($_POST['geslo'] ?? '', $_POST['geslo2'] ?? '')) {
        $napake['geslo'] = $n;
    }
    if (empty($_POST['pogoji'])) {
        $napake['pogoji'] = 'Za registracijo se strinjajte s pogoji poslovanja.';
    }

    if (!$napake) {
        $st = db()->prepare('INSERT INTO uporabniki (ime, priimek, eposta, geslo_hash, naslov, postna_stevilka, kraj, telefon)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$v['ime'], $v['priimek'], mb_strtolower($v['eposta']), password_hash($_POST['geslo'], PASSWORD_DEFAULT),
            $v['naslov'], $v['postna_stevilka'], $v['kraj'], $v['telefon']]);
        prijavi((int) db()->lastInsertId());
        obvestilo(t('Dobrodošli, %s! Vaš račun je ustvarjen.', $v['ime']));
        preusmeri('/profil.php');
    }
}

glava('Registracija', 'prijava');
?>
<div class="racun-ovoj">
    <div class="racun-kartica racun-siroka">
        <h1><?= t('Ustvari račun') ?></h1>
        <p class="podnaslov"><?= t('Z računom boste hitreje oddali naročilo in imeli pregled nad preteklimi nakupi.') ?></p>
        <form method="post" novalidate>
            <?= csrf_polje() ?>
            <div class="reg-mreza">
            <div>
            <h3 class="obrazec-sklop"><?= t('Osebni podatki') ?></h3>
            <div class="vrstica-2">
                <?= polje('ime', 'Ime', $v, $napake, 'text', 'autocomplete="given-name" required') ?>
                <?= polje('priimek', 'Priimek', $v, $napake, 'text', 'autocomplete="family-name" required') ?>
            </div>
            <div class="vrstica-2">
                <?= polje('eposta', 'E-pošta', $v, $napake, 'email', 'autocomplete="email" required') ?>
                <?= polje('telefon', 'Telefon', $v, $napake, 'tel', 'autocomplete="tel" placeholder="041 123 456" required') ?>
            </div>
            <h3 class="obrazec-sklop"><?= t('Naslov za dostavo') ?></h3>
            <?= polje('naslov', 'Ulica in hišna številka', $v, $napake, 'text', 'autocomplete="street-address" required') ?>
            <div class="vrstica-2 vrstica-posta">
                <?= polje('postna_stevilka', 'Poštna številka', $v, $napake, 'text', 'autocomplete="postal-code" inputmode="numeric" maxlength="4" required') ?>
                <?= polje('kraj', 'Kraj', $v, $napake, 'text', 'autocomplete="address-level2" required') ?>
            </div>
            </div>
            <div>
            <h3 class="obrazec-sklop"><?= t('Geslo') ?></h3>
            <?= polje('geslo', 'Geslo', $v, $napake, 'password', 'autocomplete="new-password" required') ?>
            <?= polje('geslo2', 'Ponovite geslo', $v, $napake, 'password', 'autocomplete="new-password" required') ?>
            <small class="namig"><?= t('Najmanj 8 znakov, vsaj ena črka in ena številka.') ?></small>
            <label class="potrditev<?= isset($napake['pogoji']) ? ' z-napako' : '' ?>">
                <input type="checkbox" name="pogoji" value="1" <?= !empty($v['pogoji']) ? 'checked' : '' ?>> <?= t('Strinjam se s pogoji poslovanja in varstvom osebnih podatkov.') ?>
            </label>
            <?php if (isset($napake['pogoji'])): ?><small class="napaka"><?= e(t($napake['pogoji'])) ?></small><?php endif; ?>
            <button class="gumb gumb-poln gumb-sirok"><?= t('Ustvari račun') ?></button>
            <p class="racun-alt"><?= t('Že imate račun?') ?> <a href="/prijava.php"><?= t('Prijavite se') ?></a></p>
            </div>
            </div>
        </form>
    </div>
</div>
<?php noga();
