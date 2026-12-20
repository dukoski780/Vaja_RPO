<?php
// Domača stran: izpostavljeni izdelki in kategorije.
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$izpostavljeni = db()->query(
    'SELECT i.id, i.naziv, i.cena, i.kratek_opis, i.izpostavljen, z.naziv AS znamka, k.naziv AS kategorija,
            COALESCE(SUM(r.zaloga), 0) AS zaloga,
            (SELECT barva_hex FROM razlicice WHERE izdelek_id = i.id ORDER BY id LIMIT 1) AS barva_hex,
            (SELECT GROUP_CONCAT(DISTINCT barva_hex ORDER BY id) FROM razlicice WHERE izdelek_id = i.id) AS barve
     FROM izdelki i
     JOIN znamke z ON z.id = i.znamka_id
     JOIN kategorije k ON k.id = i.kategorija_id
     LEFT JOIN razlicice r ON r.izdelek_id = i.id
     WHERE i.izpostavljen = 1
     GROUP BY i.id ORDER BY i.id LIMIT 6'
)->fetchAll();

$kategorije = db()->query(
    'SELECT k.naziv, k.slug, k.opis,
            (SELECT id FROM izdelki WHERE kategorija_id = k.id ORDER BY id LIMIT 1) AS izdelek_id,
            (SELECT r.barva_hex FROM razlicice r JOIN izdelki i ON i.id = r.izdelek_id
             WHERE i.kategorija_id = k.id ORDER BY i.id, r.id LIMIT 1) AS hex
     FROM kategorije k ORDER BY k.id'
)->fetchAll();

glava('Domov');
?>
<section class="naslovnica">
    <div>
        <span class="nadnaslov"><?= t('Nova zimska kolekcija') ?></span>
        <h1><?= t('Pajkice, v katerih se počutiš dobro.') ?></h1>
        <p><?= t('Udobne pajkice in oblačila za šport, službo in prosti čas. Velikosti od XS do XXL.') ?></p>
        <div class="naslovnica-gumbi">
            <a class="gumb gumb-poln" href="/izdelki.php"><?= t('Oglej si ponudbo') ?></a>
            <a class="gumb gumb-obroba" href="/izdelki.php?kategorija=tople-pajkice"><?= t('Tople pajkice') ?></a>
        </div>
    </div>
    <div class="naslovnica-slike">
        <img src="<?= e(slika_url(10, '#6b4a3a')) ?>" alt="">
        <img src="<?= e(slika_url(1, '#1f1f22')) ?>" alt="">
    </div>
</section>

<section>
    <h2 class="sklop-naslov"><?= t('Kategorije') ?></h2>
    <div class="mreza-kategorij">
        <?php foreach ($kategorije as $k): ?>
            <a class="kategorija" href="/izdelki.php?kategorija=<?= e($k['slug']) ?>">
                <img src="<?= e(slika_url((int) $k['izdelek_id'], (string) $k['hex'])) ?>" alt="" loading="lazy">
                <span><?= e(tb($k['naziv'])) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <div class="sklop-glava">
        <h2 class="sklop-naslov"><?= t('Priljubljeno') ?></h2>
        <a href="/izdelki.php"><?= t('Vsi izdelki →') ?></a>
    </div>
    <div class="mreza-izdelkov mreza-3">
        <?php foreach ($izpostavljeni as $i) { kartica_izdelka($i); } ?>
    </div>
</section>
<?php noga();
