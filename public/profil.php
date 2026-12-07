<?php
// Profil: pregled in urejanje osebnih podatkov ter sprememba gesla (SCRUM-9).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$u = zahtevaj_prijavo();
$v = $u;
$napake = [];
$napakeGeslo = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    preveri_csrf();

    if (($_POST['dejanje'] ?? '') === 'podatki') {
        $v = array_merge($u, array_map(fn($x) => is_string($x) ? trim($x) : '', $_POST));
        $napake = preveri_podatke_profila($v);
        if (!$napake) {
            db()->prepare('UPDATE uporabniki SET ime = ?, priimek = ?, naslov = ?, postna_stevilka = ?, kraj = ?, telefon = ? WHERE id = ?')
                ->execute([$v['ime'], $v['priimek'], $v['naslov'], $v['postna_stevilka'], $v['kraj'], $v['telefon'], $u['id']]);
            obvestilo('Podatki so shranjeni.');
            preusmeri('/profil.php');
        }
    }

    if (($_POST['dejanje'] ?? '') === 'geslo') {
        if (!password_verify((string) ($_POST['trenutno'] ?? ''), $u['geslo_hash'])) {
            $napakeGeslo['trenutno'] = 'Trenutno geslo ni pravilno.';
        } elseif ($n = preveri_geslo($_POST['geslo'] ?? '', $_POST['geslo2'] ?? '')) {
            $napakeGeslo['geslo'] = $n;
        } else {
            db()->prepare('UPDATE uporabniki SET geslo_hash = ? WHERE id = ?')
                ->execute([password_hash($_POST['geslo'], PASSWORD_DEFAULT), $u['id']]);
            obvestilo('Geslo je spremenjeno.');
            preusmeri('/profil.php');
        }
    }
}

glava('Moj profil', 'profil');
?>
<div class="profil">
    <aside class="profil-meni">
        <div class="profil-avatar"><?= e(mb_substr($u['ime'], 0, 1) . mb_substr($u['priimek'], 0, 1)) ?></div>
        <strong><?= e($u['ime'] . ' ' . $u['priimek']) ?></strong>
        <small><?= e($u['eposta']) ?></small>
        <nav>
            <a href="/profil.php" class="aktivno">Osebni podatki</a>
            <a href="#geslo">Sprememba gesla</a>
            <span class="onemogoceno" title="Na voljo v naslednjem ciklu">Moja naročila</span>
        </nav>
        <form action="/odjava.php" method="post">
            <?= csrf_polje() ?>
            <button class="gumb gumb-obroba gumb-sirok">Odjava</button>
        </form>
    </aside>

    <section class="profil-vsebina">
        <div class="racun-kartica">
            <h1>Osebni podatki</h1>
            <p class="podnaslov">Član od <?= date('d. m. Y', strtotime($u['ustvarjeno'])) ?></p>
            <form method="post" novalidate>
                <?= csrf_polje() ?>
                <input type="hidden" name="dejanje" value="podatki">
                <div class="vrstica-2">
                    <?= polje('ime', 'Ime', $v, $napake) ?>
                    <?= polje('priimek', 'Priimek', $v, $napake) ?>
                </div>
                <div class="vrstica-2">
                    <label class="polje"><span>E-pošta</span><input type="email" value="<?= e($u['eposta']) ?>" disabled></label>
                    <?= polje('telefon', 'Telefon', $v, $napake, 'tel') ?>
                </div>
                <h3 class="obrazec-sklop">Naslov za dostavo</h3>
                <?= polje('naslov', 'Ulica in hišna številka', $v, $napake) ?>
                <div class="vrstica-2 vrstica-posta">
                    <?= polje('postna_stevilka', 'Poštna številka', $v, $napake, 'text', 'maxlength="4" inputmode="numeric"') ?>
                    <?= polje('kraj', 'Kraj', $v, $napake) ?>
                </div>
                <button class="gumb gumb-poln">Shrani spremembe</button>
            </form>
        </div>

        <div class="racun-kartica" id="geslo">
            <h2>Sprememba gesla</h2>
            <form method="post" novalidate>
                <?= csrf_polje() ?>
                <input type="hidden" name="dejanje" value="geslo">
                <?= polje('trenutno', 'Trenutno geslo', [], $napakeGeslo, 'password', 'autocomplete="current-password"') ?>
                <div class="vrstica-2">
                    <?= polje('geslo', 'Novo geslo', [], $napakeGeslo, 'password', 'autocomplete="new-password"') ?>
                    <?= polje('geslo2', 'Ponovite novo geslo', [], $napakeGeslo, 'password', 'autocomplete="new-password"') ?>
                </div>
                <button class="gumb gumb-obroba">Spremeni geslo</button>
            </form>
        </div>
    </section>
</div>
<?php noga();
