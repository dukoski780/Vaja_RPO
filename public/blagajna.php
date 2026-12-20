<?php
// Blagajna: naslov, izbira plačila in dostave ter oddaja naročila (SCRUM-8).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

const PLACILA = ['Po povzetju', 'Plačilna kartica', 'Bančno nakazilo'];
const DOSTAVE = ['Dostava na dom', 'Paketomat'];

// Potrditev po oddaji naročila.
if (isset($_GET['oddano']) && !empty($_SESSION['zadnje_narocilo'])) {
    glava('Naročilo je oddano');
    ?>
    <div class="prazno">
        <h1><?= t('Hvala za naročilo!') ?></h1>
        <p><?= t('Številka naročila') ?>: <strong><?= e($_SESSION['zadnje_narocilo']) ?></strong></p>
        <?php if (uporabnik()): ?>
            <a class="gumb gumb-obroba" href="/narocila.php"><?= t('Moja naročila') ?></a>
        <?php endif; ?>
        <a class="gumb gumb-poln" href="/izdelki.php"><?= t('Nadaljuj z nakupovanjem') ?></a>
    </div>
    <?php
    noga();
    exit;
}

$postavke = kosarica_postavke();
if (!$postavke) {
    preusmeri('/kosarica.php');
}
$zneski = kosarica_zneski($postavke);

$u = uporabnik();
$v = $u ?? [];
$v['placilo'] = PLACILA[0];
$v['dostava'] = DOSTAVE[0];
$napake = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    preveri_csrf();
    $v = array_merge($v, array_map(fn($x) => is_string($x) ? trim($x) : '', $_POST));
    if ($u) {
        $v['eposta'] = $u['eposta'];
    }
    $napake = preveri_podatke_profila($v);
    if (!filter_var($v['eposta'] ?? '', FILTER_VALIDATE_EMAIL)) {
        $napake['eposta'] = 'Vpišite veljaven e-poštni naslov.';
    }
    if (!in_array($v['placilo'], PLACILA, true)) {
        $v['placilo'] = PLACILA[0];
    }
    if (!in_array($v['dostava'], DOSTAVE, true)) {
        $v['dostava'] = DOSTAVE[0];
    }

    if (!$napake) {
        $stevilka = date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $pdo = db();
        $pdo->beginTransaction();

        $pdo->prepare('INSERT INTO narocila (stevilka, uporabnik_id, ime, priimek, eposta, naslov, postna_stevilka, kraj, telefon, nacin_placila, nacin_dostave, skupaj)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$stevilka, $u['id'] ?? null, $v['ime'], $v['priimek'], $v['eposta'], $v['naslov'], $v['postna_stevilka'],
                $v['kraj'], $v['telefon'], $v['placilo'], $v['dostava'], $zneski['skupaj']]);
        $narociloId = (int) $pdo->lastInsertId();

        $zaloga = $pdo->prepare('UPDATE razlicice SET zaloga = zaloga - ? WHERE id = ? AND zaloga >= ?');
        $vstavi = $pdo->prepare('INSERT INTO postavke_narocila (narocilo_id, razlicica_id, kolicina, cena_ob_nakupu) VALUES (?, ?, ?, ?)');
        foreach ($postavke as $p) {
            $zaloga->execute([$p['kolicina'], $p['id'], $p['kolicina']]);
            if ($zaloga->rowCount() === 0) {
                $pdo->rollBack();
                obvestilo(t('Izdelka »%s« ni več dovolj na zalogi. Spremenite količino.', tb($p['naziv'])), 'napaka');
                preusmeri('/kosarica.php');
            }
            $vstavi->execute([$narociloId, $p['id'], $p['kolicina'], $p['cena']]);
        }
        $pdo->commit();

        $_SESSION['kosarica'] = [];
        $_SESSION['zadnje_narocilo'] = $stevilka;
        preusmeri('/blagajna.php?oddano=1');
    }
}

glava('Blagajna');
?>
<h1><?= t('Blagajna') ?></h1>
<form method="post" class="kosarica" novalidate>
    <?= csrf_polje() ?>
    <div class="racun-kartica racun-siroka">
        <h3 class="obrazec-sklop"><?= t('Naslov za dostavo') ?></h3>
        <div class="vrstica-2">
            <?= polje('ime', 'Ime', $v, $napake, 'text', 'autocomplete="given-name"') ?>
            <?= polje('priimek', 'Priimek', $v, $napake, 'text', 'autocomplete="family-name"') ?>
        </div>
        <div class="vrstica-2">
            <?= polje('eposta', 'E-pošta', $v, $napake, 'email', $u ? 'disabled' : 'autocomplete="email"') ?>
            <?= polje('telefon', 'Telefon', $v, $napake, 'tel', 'autocomplete="tel"') ?>
        </div>
        <?= polje('naslov', 'Ulica in hišna številka', $v, $napake, 'text', 'autocomplete="street-address"') ?>
        <div class="vrstica-2 vrstica-posta">
            <?= polje('postna_stevilka', 'Poštna številka', $v, $napake, 'text', 'autocomplete="postal-code" inputmode="numeric" maxlength="4"') ?>
            <?= polje('kraj', 'Kraj', $v, $napake, 'text', 'autocomplete="address-level2"') ?>
        </div>

        <h3 class="obrazec-sklop"><?= t('Način dostave') ?></h3>
        <?php foreach (DOSTAVE as $d): ?>
            <label class="potrditev"><input type="radio" name="dostava" value="<?= e($d) ?>" <?= $v['dostava'] === $d ? 'checked' : '' ?>> <?= e(t($d)) ?></label>
        <?php endforeach; ?>

        <h3 class="obrazec-sklop"><?= t('Način plačila') ?></h3>
        <?php foreach (PLACILA as $pl): ?>
            <label class="potrditev"><input type="radio" name="placilo" value="<?= e($pl) ?>" <?= $v['placilo'] === $pl ? 'checked' : '' ?>> <?= e(t($pl)) ?></label>
        <?php endforeach; ?>
    </div>
    <aside class="povzetek">
        <h3><?= t('Povzetek') ?></h3>
        <dl>
            <?php foreach ($postavke as $p): ?>
                <dt><?= $p['kolicina'] ?> × <?= e(tb($p['naziv'])) ?> (<?= e(tb($p['barva'])) ?>, <?= e($p['velikost']) ?>)</dt><dd><?= cena($p['cena'] * $p['kolicina']) ?></dd>
            <?php endforeach; ?>
        </dl>
        <?php povzetek_zneskov($zneski); ?>
        <button class="gumb gumb-poln gumb-sirok"><?= t('Oddaj naročilo') ?></button>
    </aside>
</form>
<?php noga();
