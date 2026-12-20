<?php
// Stran izdelka: opis, tehnične podrobnosti, garancija, izbira različice in dodajanje v košarico (SCRUM-7).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$st = db()->prepare('SELECT i.*, z.naziv AS znamka, d.naziv AS dobavitelj, k.naziv AS kategorija, k.slug AS kategorija_slug
                     FROM izdelki i
                     JOIN znamke z ON z.id = i.znamka_id
                     JOIN dobavitelji d ON d.id = i.dobavitelj_id
                     JOIN kategorije k ON k.id = i.kategorija_id
                     WHERE i.id = ?');
$st->execute([$id]);
$izdelek = $st->fetch();
if (!$izdelek) {
    http_response_code(404);
    glava('Izdelek ne obstaja');
    echo '<div class="prazno"><h1>' . t('Izdelek ne obstaja') . '</h1><a class="gumb" href="/izdelki.php">' . t('Nazaj na izdelke') . '</a></div>';
    noga();
    exit;
}

$st = db()->prepare('SELECT id, velikost, barva, barva_hex, zaloga FROM razlicice WHERE izdelek_id = ? ORDER BY id');
$st->execute([$id]);
$razlicice = $st->fetchAll();

$barve = [];
foreach ($razlicice as $r) {
    $barve[$r['barva']] ??= ['hex' => $r['barva_hex'], 'zaloga' => 0];
    $barve[$r['barva']]['zaloga'] += $r['zaloga'];
}
$izbranaBarva = isset($barve[$_GET['barva'] ?? '']) ? $_GET['barva'] : array_key_first($barve);
$skupnaZaloga = array_sum(array_column($razlicice, 'zaloga'));
[$razp, $razpRazred] = razpolozljivost($skupnaZaloga);

$st = db()->prepare('SELECT ime, ocena, komentar, ustvarjeno FROM ocene WHERE izdelek_id = ? ORDER BY ustvarjeno DESC');
$st->execute([$id]);
$ocene = $st->fetchAll();
$povprecje = $ocene ? array_sum(array_column($ocene, 'ocena')) / count($ocene) : 0;

// Podatki o različicah za JavaScript (zaloga posamezne velikosti v izbrani barvi).
$zaJs = [];
foreach ($razlicice as $r) {
    $zaJs[$r['barva']][$r['velikost']] = ['id' => $r['id'], 'zaloga' => (int) $r['zaloga']];
}

$zvezdice = fn(float $o) => str_repeat('★', (int) round($o)) . str_repeat('☆', 5 - (int) round($o));

glava(tb($izdelek['naziv']), $izdelek['kategorija_slug']);
?>
<nav class="drobtine">
    <a href="/"><?= t('Domov') ?></a> / <a href="/izdelki.php?kategorija=<?= e($izdelek['kategorija_slug']) ?>"><?= e(tb($izdelek['kategorija'])) ?></a> / <?= e(tb($izdelek['naziv'])) ?>
</nav>

<div class="izdelek">
    <div class="izdelek-galerija">
        <img id="glavna-slika" src="<?= e(slika_url($id, $barve[$izbranaBarva]['hex'])) ?>" alt="<?= e(tb($izdelek['naziv'])) ?>">
    </div>

    <div class="izdelek-podatki">
        <div class="kartica-znamka"><?= e($izdelek['znamka']) ?></div>
        <h1><?= e(tb($izdelek['naziv'])) ?></h1>
        <?php if ($ocene): ?>
            <a href="#ocene" class="ocena-povzetek"><span class="zvezdice"><?= $zvezdice($povprecje) ?></span> <?= number_format($povprecje, 1, ',', '') ?> (<?= count($ocene) ?> <?= t(count($ocene) === 1 ? 'ocena' : (count($ocene) === 2 ? 'oceni' : 'ocene')) ?>)</a>
        <?php endif; ?>
        <div class="izdelek-cena"><?= cena($izdelek['cena']) ?> <small><?= t('z DDV') ?></small></div>
        <p class="izdelek-kratek"><?= e(tb($izdelek['kratek_opis'])) ?></p>

        <form action="/kosarica.php" method="post" class="izbira" id="izbira"
              data-razlicice='<?= e(json_encode($zaJs, JSON_UNESCAPED_UNICODE)) ?>' data-izdelek="<?= $id ?>">
            <?= csrf_polje() ?>
            <input type="hidden" name="dejanje" value="dodaj">
            <input type="hidden" name="izdelek_id" value="<?= $id ?>">
            <input type="hidden" name="razlicica_id" id="razlicica_id" value="">

            <div class="izbira-vrstica">
                <span class="izbira-oznaka"><?= t('Barva') ?>: <strong id="ime-barve"><?= e(tb($izbranaBarva)) ?></strong></span>
                <div class="barve barve-velike">
                    <?php foreach ($barve as $ime => $b): ?>
                        <label class="barva-izbira" title="<?= e(tb($ime)) ?>">
                            <input type="radio" name="barva" value="<?= e($ime) ?>" data-ime="<?= e(tb($ime)) ?>" data-hex="<?= e(ltrim($b['hex'], '#')) ?>" <?= $ime === $izbranaBarva ? 'checked' : '' ?>>
                            <span style="background: <?= e($b['hex']) ?>"></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="izbira-vrstica">
                <span class="izbira-oznaka"><?= t('Velikost') ?>: <strong id="ime-velikosti"><?= t('izberite') ?></strong></span>
                <div class="velikosti velikosti-velike" id="velikosti">
                    <?php foreach (VELIKOSTI as $v): $z = $zaJs[$izbranaBarva][$v]['zaloga'] ?? 0; ?>
                        <label class="cip<?= $z ? '' : ' razprodano' ?>"><input type="radio" name="velikost" value="<?= $v ?>" <?= $z ? '' : 'disabled' ?>><span><?= $v ?></span></label>
                    <?php endforeach; ?>
                </div>
                <small class="zaloga-sporocilo" id="zaloga-sporocilo"></small>
            </div>

            <div class="izbira-dodaj">
                <div class="kolicina">
                    <button type="button" data-kolicina="-1" aria-label="<?= t('Manj') ?>">−</button>
                    <input type="number" name="kolicina" value="1" min="1" max="10" id="kolicina">
                    <button type="button" data-kolicina="1" aria-label="<?= t('Več') ?>">+</button>
                </div>
                <button type="submit" class="gumb gumb-poln gumb-dodaj" id="gumb-dodaj" <?= $razpRazred === 'ni' ? 'disabled' : '' ?>>
                    <?= $razpRazred === 'ni' ? t('Ni na zalogi') : t('Dodaj v košarico') ?>
                </button>
            </div>
        </form>

        <ul class="prednosti">
            <li><span class="zaloga zaloga-<?= $razpRazred ?>"><?= $razp ?></span></li>
            <li><?= t('Garancija %d leti', (int) ($izdelek['garancija_mesecev'] / 12)) ?></li>
            <li><?= t('Dostava v 1–3 delovnih dneh') ?></li>
        </ul>

        <div class="zavihki">
            <details open>
                <summary><?= t('Opis izdelka') ?></summary>
                <p><?= nl2br(e(tb($izdelek['dolg_opis']))) ?></p>
            </details>
            <details open>
                <summary><?= t('Tehnične podrobnosti') ?></summary>
                <table class="podrobnosti">
                    <tr><th><?= t('Material') ?></th><td><?= e(tb($izdelek['material'])) ?></td></tr>
                    <tr><th><?= t('Znamka') ?></th><td><?= e($izdelek['znamka']) ?></td></tr>
                    <tr><th><?= t('Dobavitelj') ?></th><td><?= e($izdelek['dobavitelj']) ?></td></tr>
                    <tr><th><?= t('Velikosti') ?></th><td><?= implode(', ', VELIKOSTI) ?></td></tr>
                    <tr><th><?= t('Garancija') ?></th><td><?= t('%d mesecev', (int) $izdelek['garancija_mesecev']) ?></td></tr>
                </table>
                <ul class="nega"><?php foreach (explode("\n", $izdelek['tehnicne_podrobnosti']) as $vrstica): ?><li><?= e(tb($vrstica)) ?></li><?php endforeach; ?></ul>
            </details>
            <details>
                <summary><?= t('Garancija in vračilo') ?></summary>
                <p><?= t('Za izdelek velja %d-letna garancija. Neustrezen izdelek lahko vrnete v 30 dneh.', (int) ($izdelek['garancija_mesecev'] / 12)) ?></p>
                <p><a href="<?= e($izdelek['povezava']) ?>" target="_blank" rel="noopener"><?= t('Uradna stran izdelka ↗') ?></a></p>
            </details>
        </div>
    </div>
</div>

<section class="ocene" id="ocene">
    <h2><?= t('Mnenja kupk') ?></h2>
    <?php if (!$ocene): ?>
        <p><?= t('Izdelek še nima ocen.') ?></p>
    <?php endif; ?>
    <div class="ocene-mreza">
        <?php foreach ($ocene as $o): ?>
            <article class="ocena">
                <div class="zvezdice"><?= $zvezdice((float) $o['ocena']) ?></div>
                <p>“<?= e(tb($o['komentar'])) ?>”</p>
                <small><?= e($o['ime']) ?> · <?= date('d. m. Y', strtotime($o['ustvarjeno'])) ?></small>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php noga();
