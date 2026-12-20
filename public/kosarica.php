<?php
// Košarica: dodajanje izdelka (SCRUM-7), pregled vsebine in zneski (SCRUM-8).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$_SESSION['kosarica'] ??= [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    preveri_csrf();
    $dejanje = $_POST['dejanje'] ?? '';
    $izdelekId = (int) ($_POST['izdelek_id'] ?? 0);

    if ($dejanje === 'dodaj') {
        // Različico poiščemo po id-ju ali po izbrani barvi in velikosti.
        $razlicica = null;
        if (!empty($_POST['razlicica_id'])) {
            $st = db()->prepare('SELECT * FROM razlicice WHERE id = ? AND izdelek_id = ?');
            $st->execute([(int) $_POST['razlicica_id'], $izdelekId]);
            $razlicica = $st->fetch();
        } elseif (!empty($_POST['barva']) && !empty($_POST['velikost'])) {
            $st = db()->prepare('SELECT * FROM razlicice WHERE izdelek_id = ? AND barva = ? AND velikost = ?');
            $st->execute([$izdelekId, $_POST['barva'], $_POST['velikost']]);
            $razlicica = $st->fetch();
        }

        if (!$razlicica) {
            obvestilo('Izberite velikost in barvo, nato izdelek dodajte v košarico.', 'napaka');
            preusmeri('/izdelek.php?id=' . $izdelekId . '#izbira');
        }

        $vKosarici = $_SESSION['kosarica'][$razlicica['id']] ?? 0;
        $kolicina = max(1, min(10, (int) ($_POST['kolicina'] ?? 1)));
        $nova = min($vKosarici + $kolicina, (int) $razlicica['zaloga']);

        if ($nova <= $vKosarici) {
            obvestilo('Izbrane različice ni več na zalogi v želeni količini.', 'napaka');
            preusmeri('/izdelek.php?id=' . $izdelekId . '&barva=' . urlencode($razlicica['barva']));
        }
        $_SESSION['kosarica'][$razlicica['id']] = $nova;
        obvestilo(t('Izdelek je dodan v košarico (%s, %s).', tb($razlicica['barva']), $razlicica['velikost']));
        preusmeri('/izdelek.php?id=' . $izdelekId . '&barva=' . urlencode($razlicica['barva']));
    }

    $rid = (int) ($_POST['razlicica_id'] ?? 0);
    if ($dejanje === 'posodobi' && isset($_SESSION['kosarica'][$rid])) {
        $st = db()->prepare('SELECT zaloga FROM razlicice WHERE id = ?');
        $st->execute([$rid]);
        $k = min((int) ($_POST['kolicina'] ?? 1), (int) $st->fetchColumn());
        if ($k > 0) {
            $_SESSION['kosarica'][$rid] = $k;
        } else {
            unset($_SESSION['kosarica'][$rid]);
        }
    }
    if ($dejanje === 'odstrani') {
        unset($_SESSION['kosarica'][$rid]);
        obvestilo('Izdelek je odstranjen iz košarice.');
    }
    preusmeri('/kosarica.php');
}

$postavke = kosarica_postavke();

glava('Košarica');
?>
<h1><?= t('Košarica') ?></h1>
<?php if (!$postavke): ?>
    <div class="prazno">
        <p><?= t('Vaša košarica je prazna.') ?></p>
        <a class="gumb gumb-poln" href="/izdelki.php"><?= t('Nadaljuj z nakupovanjem') ?></a>
    </div>
<?php else: ?>
<div class="kosarica">
    <table class="kosarica-tabela">
        <thead><tr><th><?= t('Izdelek') ?></th><th><?= t('Cena') ?></th><th><?= t('Količina') ?></th><th><?= t('Skupaj') ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($postavke as $p): ?>
            <tr>
                <td class="kosarica-izdelek">
                    <img src="<?= e(slika_url((int) $p['izdelek_id'], $p['barva_hex'])) ?>" alt="">
                    <div><a href="/izdelek.php?id=<?= $p['izdelek_id'] ?>"><?= e(tb($p['naziv'])) ?></a><small><?= e(tb($p['barva'])) ?> · <?= e($p['velikost']) ?></small></div>
                </td>
                <td><?= cena($p['cena']) ?></td>
                <td>
                    <form method="post" class="kosarica-kolicina">
                        <?= csrf_polje() ?>
                        <input type="hidden" name="dejanje" value="posodobi">
                        <input type="hidden" name="razlicica_id" value="<?= $p['id'] ?>">
                        <input type="number" name="kolicina" value="<?= $p['kolicina'] ?>" min="0" max="<?= (int) $p['zaloga'] ?>" data-samodejno>
                    </form>
                </td>
                <td><strong><?= cena($p['cena'] * $p['kolicina']) ?></strong></td>
                <td>
                    <form method="post">
                        <?= csrf_polje() ?>
                        <input type="hidden" name="dejanje" value="odstrani">
                        <input type="hidden" name="razlicica_id" value="<?= $p['id'] ?>">
                        <button class="povezava-gumb" aria-label="<?= t('Odstrani') ?>">✕</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <aside class="povzetek">
        <h3><?= t('Povzetek') ?></h3>
        <?php povzetek_zneskov(kosarica_zneski($postavke)); ?>
        <a class="gumb gumb-poln gumb-sirok" href="/blagajna.php"><?= t('Na blagajno') ?></a>
    </aside>
</div>
<?php endif; ?>
<?php noga();
