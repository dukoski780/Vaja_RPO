<?php
// Seznam izdelkov s paginacijo, razvrščanjem in filtri (SCRUM-6).
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$pdo = db();

// --- Preberemo parametre ---
$seznam = fn(string $k) => array_values(array_filter((array) ($_GET[$k] ?? []), fn($v) => $v !== ''));
$katSlug = (string) ($_GET['kategorija'] ?? '');
$iskanje = trim((string) ($_GET['q'] ?? ''));
$izbZnamke = array_map('intval', $seznam('znamka'));
$izbDobavitelji = array_map('intval', $seznam('dobavitelj'));
$izbZaloga = array_intersect($seznam('zaloga'), ['na', 'malo', 'ni']);
$izbVelikosti = array_intersect($seznam('velikost'), VELIKOSTI);
$izbBarve = $seznam('barva');
$cenaOd = is_numeric($_GET['cena_od'] ?? null) ? (float) $_GET['cena_od'] : null;
$cenaDo = is_numeric($_GET['cena_do'] ?? null) ? (float) $_GET['cena_do'] : null;
$razvrsti = (string) ($_GET['razvrsti'] ?? 'privzeto');
$stran = max(1, (int) ($_GET['stran'] ?? 1));

$razvrstitve = [
    'privzeto' => ['Priporočeno', 'i.izpostavljen DESC, i.id'],
    'cena_asc' => ['Cena: od najnižje', 'i.cena ASC, i.naziv'],
    'cena_desc' => ['Cena: od najvišje', 'i.cena DESC, i.naziv'],
    'naziv_asc' => ['Naziv: A–Ž', 'i.naziv ASC'],
    'naziv_desc' => ['Naziv: Ž–A', 'i.naziv DESC'],
];
if (!isset($razvrstitve[$razvrsti])) {
    $razvrsti = 'privzeto';
}

$kategorija = null;
if ($katSlug !== '') {
    $st = $pdo->prepare('SELECT * FROM kategorije WHERE slug = ?');
    $st->execute([$katSlug]);
    $kategorija = $st->fetch() ?: null;
}

// --- Sestavimo poizvedbo ---
$pogoji = [];
$p = [];
if ($kategorija) {
    $pogoji[] = 'i.kategorija_id = ?';
    $p[] = $kategorija['id'];
}
if ($iskanje !== '') {
    $pogoji[] = '(i.naziv LIKE ? OR i.kratek_opis LIKE ?)';
    $p[] = "%$iskanje%";
    $p[] = "%$iskanje%";
}
$vstavi = function (string $stolpec, array $vrednosti) use (&$pogoji, &$p) {
    if ($vrednosti) {
        $pogoji[] = $stolpec . ' IN (' . implode(',', array_fill(0, count($vrednosti), '?')) . ')';
        array_push($p, ...$vrednosti);
    }
};
$vstavi('i.znamka_id', $izbZnamke);
$vstavi('i.dobavitelj_id', $izbDobavitelji);
if ($cenaOd !== null) {
    $pogoji[] = 'i.cena >= ?';
    $p[] = $cenaOd;
}
if ($cenaDo !== null) {
    $pogoji[] = 'i.cena <= ?';
    $p[] = $cenaDo;
}
// Velikost in barva: izdelek mora imeti tako različico na zalogi.
if ($izbVelikosti || $izbBarve) {
    $pod = ['r2.izdelek_id = i.id', 'r2.zaloga > 0'];
    if ($izbVelikosti) {
        $pod[] = 'r2.velikost IN (' . implode(',', array_fill(0, count($izbVelikosti), '?')) . ')';
        array_push($p, ...array_values($izbVelikosti));
    }
    if ($izbBarve) {
        $pod[] = 'r2.barva IN (' . implode(',', array_fill(0, count($izbBarve), '?')) . ')';
        array_push($p, ...$izbBarve);
    }
    $pogoji[] = 'EXISTS (SELECT 1 FROM razlicice r2 WHERE ' . implode(' AND ', $pod) . ')';
}
$having = [];
foreach ($izbZaloga as $z) {
    $having[] = ['na' => 'zaloga > 5', 'malo' => 'zaloga BETWEEN 1 AND 5', 'ni' => 'zaloga = 0'][$z];
}

$sql = 'SELECT i.id, i.naziv, i.cena, i.kratek_opis, i.izpostavljen, z.naziv AS znamka, k.naziv AS kategorija,
               COALESCE(SUM(r.zaloga), 0) AS zaloga,
               (SELECT barva_hex FROM razlicice WHERE izdelek_id = i.id ORDER BY id LIMIT 1) AS barva_hex,
               (SELECT GROUP_CONCAT(DISTINCT barva_hex ORDER BY id) FROM razlicice WHERE izdelek_id = i.id) AS barve
        FROM izdelki i
        JOIN znamke z ON z.id = i.znamka_id
        JOIN kategorije k ON k.id = i.kategorija_id
        LEFT JOIN razlicice r ON r.izdelek_id = i.id'
    . ($pogoji ? ' WHERE ' . implode(' AND ', $pogoji) : '')
    . ' GROUP BY i.id'
    . ($having ? ' HAVING ' . implode(' OR ', $having) : '');

$st = $pdo->prepare("SELECT COUNT(*) FROM ($sql) t");
$st->execute($p);
$skupaj = (int) $st->fetchColumn();
$strani = max(1, (int) ceil($skupaj / IZDELKOV_NA_STRAN));
$stran = min($stran, $strani);

$st = $pdo->prepare($sql . ' ORDER BY ' . $razvrstitve[$razvrsti][1] . ' LIMIT ' . IZDELKOV_NA_STRAN . ' OFFSET ' . (($stran - 1) * IZDELKOV_NA_STRAN));
$st->execute($p);
$izdelki = $st->fetchAll();

// Podatki za filtre
$znamke = $pdo->query('SELECT id, naziv FROM znamke ORDER BY naziv')->fetchAll();
$dobavitelji = $pdo->query('SELECT id, naziv FROM dobavitelji ORDER BY naziv')->fetchAll();
$barve = $pdo->query('SELECT barva, MIN(barva_hex) AS hex FROM razlicice GROUP BY barva ORDER BY barva')->fetchAll();
$meje = $pdo->query('SELECT FLOOR(MIN(cena)) AS od, CEIL(MAX(cena)) AS do FROM izdelki')->fetch();

function url_z(array $spremembe): string
{
    $q = array_merge($_GET, $spremembe);
    $q = array_filter($q, fn($v) => $v !== null && $v !== '' && $v !== []);
    return '/izdelki.php' . ($q ? '?' . http_build_query($q) : '');
}

$naslov = $kategorija['naziv'] ?? ($iskanje !== '' ? "Iskanje: $iskanje" : 'Vsi izdelki');
$aktivniFiltri = count($izbZnamke) + count($izbDobavitelji) + count($izbZaloga) + count($izbVelikosti) + count($izbBarve) + ($cenaOd !== null) + ($cenaDo !== null);

glava($naslov, $kategorija['slug'] ?? 'vse');
?>
<nav class="drobtine"><a href="/">Domov</a> / <?= $kategorija ? '<a href="/izdelki.php">Izdelki</a> / ' . e($kategorija['naziv']) : 'Izdelki' ?></nav>

<div class="seznam-glava">
    <div>
        <h1><?= e($naslov) ?></h1>
        <p class="podnaslov"><?= e($kategorija['opis'] ?? 'Celotna ponudba pajkic in oblačil') ?></p>
    </div>
</div>

<div class="seznam-postavitev">
    <form class="filtri" method="get" action="/izdelki.php" id="filtri">
        <?php if ($katSlug !== ''): ?><input type="hidden" name="kategorija" value="<?= e($katSlug) ?>"><?php endif; ?>
        <?php if ($iskanje !== ''): ?><input type="hidden" name="q" value="<?= e($iskanje) ?>"><?php endif; ?>
        <input type="hidden" name="razvrsti" value="<?= e($razvrsti) ?>">

        <div class="filtri-glava">
            <strong>Filtri<?= $aktivniFiltri ? " ($aktivniFiltri)" : '' ?></strong>
            <?php if ($aktivniFiltri): ?><a href="<?= e(url_z(['znamka' => null, 'dobavitelj' => null, 'zaloga' => null, 'velikost' => null, 'barva' => null, 'cena_od' => null, 'cena_do' => null, 'stran' => null])) ?>">Počisti</a><?php endif; ?>
        </div>

        <fieldset>
            <legend>Velikost</legend>
            <div class="velikosti">
                <?php foreach (VELIKOSTI as $v): ?>
                    <label class="cip"><input type="checkbox" name="velikost[]" value="<?= $v ?>" <?= in_array($v, $izbVelikosti, true) ? 'checked' : '' ?>><span><?= $v ?></span></label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset>
            <legend>Barva</legend>
            <div class="barve">
                <?php foreach ($barve as $b): ?>
                    <label class="barva-izbira" title="<?= e($b['barva']) ?>">
                        <input type="checkbox" name="barva[]" value="<?= e($b['barva']) ?>" <?= in_array($b['barva'], $izbBarve, true) ? 'checked' : '' ?>>
                        <span style="background: <?= e($b['hex']) ?>"></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <fieldset>
            <legend>Cena (€)</legend>
            <div class="cena-razpon">
                <input type="number" name="cena_od" min="0" step="1" placeholder="<?= (int) $meje['od'] ?>" value="<?= $cenaOd !== null ? e((string) $cenaOd) : '' ?>">
                <span>–</span>
                <input type="number" name="cena_do" min="0" step="1" placeholder="<?= (int) $meje['do'] ?>" value="<?= $cenaDo !== null ? e((string) $cenaDo) : '' ?>">
            </div>
        </fieldset>

        <fieldset>
            <legend>Znamka</legend>
            <?php foreach ($znamke as $z): ?>
                <label class="potrditev"><input type="checkbox" name="znamka[]" value="<?= $z['id'] ?>" <?= in_array($z['id'], $izbZnamke, true) ? 'checked' : '' ?>> <?= e($z['naziv']) ?></label>
            <?php endforeach; ?>
        </fieldset>

        <fieldset>
            <legend>Razpoložljivost</legend>
            <?php foreach (['na' => 'Na zalogi', 'malo' => 'Zadnji kosi', 'ni' => 'Ni na zalogi'] as $k => $oznaka): ?>
                <label class="potrditev"><input type="checkbox" name="zaloga[]" value="<?= $k ?>" <?= in_array($k, $izbZaloga, true) ? 'checked' : '' ?>> <?= $oznaka ?></label>
            <?php endforeach; ?>
        </fieldset>

        <fieldset>
            <legend>Dobavitelj</legend>
            <?php foreach ($dobavitelji as $d): ?>
                <label class="potrditev"><input type="checkbox" name="dobavitelj[]" value="<?= $d['id'] ?>" <?= in_array($d['id'], $izbDobavitelji, true) ? 'checked' : '' ?>> <?= e($d['naziv']) ?></label>
            <?php endforeach; ?>
        </fieldset>

        <button type="submit" class="gumb gumb-poln filtri-gumb">Prikaži rezultate</button>
    </form>

    <section>
        <div class="orodna-vrstica">
            <span><?= $skupaj ?> <?= $skupaj === 1 ? 'izdelek' : ($skupaj === 2 ? 'izdelka' : ($skupaj <= 4 && $skupaj > 0 ? 'izdelki' : 'izdelkov')) ?></span>
            <div class="orodna-desno">
            <?php if ($strani > 1): ?>
                <div class="mini-pager">
                    <a class="<?= $stran <= 1 ? 'onemogoceno' : '' ?>" href="<?= e(url_z(['stran' => $stran - 1])) ?>" aria-label="Prejšnja stran">‹</a>
                    <span>Stran <?= $stran ?> od <?= $strani ?></span>
                    <a class="<?= $stran >= $strani ? 'onemogoceno' : '' ?>" href="<?= e(url_z(['stran' => $stran + 1])) ?>" aria-label="Naslednja stran">›</a>
                </div>
            <?php endif; ?>
            <form method="get" action="/izdelki.php" class="razvrsti">
                <?php foreach ($_GET as $k => $v): if (in_array($k, ['razvrsti', 'stran'], true)) continue; ?>
                    <?php foreach ((array) $v as $vv): ?>
                        <input type="hidden" name="<?= e($k) . (is_array($v) ? '[]' : '') ?>" value="<?= e((string) $vv) ?>">
                    <?php endforeach; ?>
                <?php endforeach; ?>
                <label>Razvrsti po
                    <select name="razvrsti" data-samodejno>
                        <?php foreach ($razvrstitve as $k => [$oznaka]): ?>
                            <option value="<?= $k ?>" <?= $k === $razvrsti ? 'selected' : '' ?>><?= $oznaka ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </form>
            </div>
        </div>

        <?php if (!$izdelki): ?>
            <div class="prazno">
                <p>Ni izdelkov, ki bi ustrezali izbranim filtrom.</p>
                <a class="gumb" href="<?= e($kategorija ? '/izdelki.php?kategorija=' . $kategorija['slug'] : '/izdelki.php') ?>">Počisti filtre</a>
            </div>
        <?php else: ?>
            <div class="mreza-izdelkov">
                <?php foreach ($izdelki as $i) { kartica_izdelka($i); } ?>
            </div>
        <?php endif; ?>

        <?php if ($strani > 1): ?>
            <nav class="paginacija" aria-label="Strani">
                <a class="<?= $stran <= 1 ? 'onemogoceno' : '' ?>" href="<?= e(url_z(['stran' => $stran - 1])) ?>">‹ Prejšnja</a>
                <?php for ($s = 1; $s <= $strani; $s++): ?>
                    <a class="<?= $s === $stran ? 'trenutna' : '' ?>" href="<?= e(url_z(['stran' => $s])) ?>"><?= $s ?></a>
                <?php endfor; ?>
                <a class="<?= $stran >= $strani ? 'onemogoceno' : '' ?>" href="<?= e(url_z(['stran' => $stran + 1])) ?>">Naslednja ›</a>
            </nav>
            <p class="paginacija-info">Stran <?= $stran ?> od <?= $strani ?></p>
        <?php endif; ?>
    </section>
</div>
<?php noga();
