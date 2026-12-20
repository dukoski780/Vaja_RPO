<?php
// Moja naročila: pregled preteklih naročil registriranega uporabnika (SCRUM-10).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

const STATUSI = ['prejeto' => 'Prejeto', 'v_obdelavi' => 'V obdelavi', 'poslano' => 'Poslano', 'dostavljeno' => 'Dostavljeno', 'preklicano' => 'Preklicano'];

$u = zahtevaj_prijavo();

$st = db()->prepare('SELECT * FROM narocila WHERE uporabnik_id = ? ORDER BY datum DESC, id DESC');
$st->execute([$u['id']]);
$narocila = $st->fetchAll();

$st = db()->prepare('SELECT p.narocilo_id, p.kolicina, p.cena_ob_nakupu, r.barva, r.velikost, i.naziv
                     FROM postavke_narocila p
                     JOIN narocila n ON n.id = p.narocilo_id
                     JOIN razlicice r ON r.id = p.razlicica_id
                     JOIN izdelki i ON i.id = r.izdelek_id
                     WHERE n.uporabnik_id = ? ORDER BY p.id');
$st->execute([$u['id']]);
$postavke = [];
foreach ($st->fetchAll() as $p) {
    $postavke[$p['narocilo_id']][] = $p;
}

glava('Moja naročila', 'profil');
?>
<div class="profil">
    <?php profil_meni($u, 'narocila'); ?>
    <section class="profil-vsebina">
        <h1><?= t('Moja naročila') ?></h1>
        <?php if (!$narocila): ?>
            <div class="prazno"><p><?= t('Nimate še nobenega naročila.') ?></p></div>
        <?php endif; ?>
        <?php foreach ($narocila as $n): ?>
            <div class="racun-kartica">
                <h2><?= t('Naročilo') ?> <?= e($n['stevilka']) ?></h2>
                <p class="podnaslov"><?= t('Datum') ?>: <?= date('d. m. Y', strtotime($n['datum'])) ?> · <?= t('Status') ?>: <strong><?= t(STATUSI[$n['status']]) ?></strong></p>
                <table class="kosarica-tabela">
                    <thead><tr><th><?= t('Izdelek') ?></th><th><?= t('Količina') ?></th><th><?= t('Cena') ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($postavke[$n['id']] ?? [] as $p): ?>
                        <tr>
                            <td><?= e(tb($p['naziv'])) ?> (<?= e(tb($p['barva'])) ?>, <?= e($p['velikost']) ?>)</td>
                            <td><?= $p['kolicina'] ?></td>
                            <td><?= cena($p['cena_ob_nakupu']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p><?= t('Skupaj z dostavo') ?>: <strong><?= cena($n['skupaj']) ?></strong></p>
            </div>
        <?php endforeach; ?>
    </section>
</div>
<?php noga();
