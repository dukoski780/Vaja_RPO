<?php
// Glava in noga, ki sta enaki na vseh straneh.

function glava(string $naslov, string $aktivno = ''): void
{
    $kategorije = db()->query('SELECT naziv, slug FROM kategorije ORDER BY id')->fetchAll();
    $u = uporabnik();
    $st = kosarica_stevilo();
    $o = vzemi_obvestilo();
    ?>
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($naslov) ?> | RPO – MGJ</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<div class="pas-obvestilo">Brezplačna dostava nad 49 € · Vračilo v 30 dneh · Plačilo po povzetju</div>
<header class="glava">
    <div class="vsebnik glava-vrstica">
        <a class="logotip" href="/">RPO <span>–</span> MGJ</a>
        <form class="iskanje" action="/izdelki.php" method="get">
            <input type="search" name="q" placeholder="Iskanje izdelkov …" value="<?= e($_GET['q'] ?? '') ?>">
        </form>
        <nav class="ikone">
            <?php if ($u): ?>
                <a href="/profil.php" class="<?= $aktivno === 'profil' ? 'aktivno' : '' ?>">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    <?= e($u['ime']) ?>
                </a>
                <form action="/odjava.php" method="post" class="odjava-obrazec">
                    <?= csrf_polje() ?>
                    <button type="submit" class="povezava-gumb">Odjava</button>
                </form>
            <?php else: ?>
                <a href="/prijava.php" class="<?= $aktivno === 'prijava' ? 'aktivno' : '' ?>">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                    Prijava
                </a>
            <?php endif; ?>
            <a href="/kosarica.php" class="kosarica-ikona">
                <svg viewBox="0 0 24 24"><path d="M5 7h14l-1.5 12h-11z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                Košarica<?php if ($st): ?><span class="znacka"><?= $st ?></span><?php endif; ?>
            </a>
        </nav>
    </div>
    <nav class="meni">
        <div class="vsebnik">
            <a href="/izdelki.php" class="<?= $aktivno === 'vse' ? 'aktivno' : '' ?>">Vsi izdelki</a>
            <?php foreach ($kategorije as $k): ?>
                <a href="/izdelki.php?kategorija=<?= e($k['slug']) ?>"
                   class="<?= $aktivno === $k['slug'] ? 'aktivno' : '' ?><?= $k['slug'] === 'outlet' ? ' outlet' : '' ?>"><?= e($k['naziv']) ?></a>
            <?php endforeach; ?>
        </div>
    </nav>
</header>
<main class="vsebnik vsebina">
    <?php if ($o): ?>
        <div class="obvestilo obvestilo-<?= e($o[1]) ?>"><?= e($o[0]) ?></div>
    <?php endif; ?>
<?php
}

function noga(): void
{
    ?>
</main>
<footer class="noga">
    <div class="vsebnik noga-mreza">
        <div>
            <div class="logotip">RPO <span>–</span> MGJ</div>
            <p>Ženske pajkice in udobna oblačila za šport in vsak dan.</p>
        </div>
        <div>
            <h4>Nakupovanje</h4>
            <a href="/izdelki.php">Vsi izdelki</a>
            <a href="/izdelki.php?kategorija=outlet">Outlet</a>
            <a href="/kosarica.php">Košarica</a>
        </div>
        <div>
            <h4>Moj račun</h4>
            <a href="/prijava.php">Prijava</a>
            <a href="/registracija.php">Registracija</a>
            <a href="/profil.php">Profil</a>
        </div>
        <div>
            <h4>Poslovalnice</h4>
            <p>Ljubljana · Maribor · Koper</p>
        </div>
    </div>
    <div class="noga-spodaj">Šolski projekt pri predmetu Razvoj programske opreme · <?= date('Y') ?></div>
</footer>
<script src="/assets/app.js"></script>
</body>
</html>
<?php
}

// Polje obrazca z oznako in morebitno napako.
function polje(string $ime, string $oznaka, array $vrednosti, array $napake, string $tip = 'text', string $dodatno = ''): string
{
    $v = $tip === 'password' ? '' : e($vrednosti[$ime] ?? '');
    $n = $napake[$ime] ?? '';
    return '<label class="polje' . ($n ? ' z-napako' : '') . '"><span>' . e($oznaka) . '</span>'
        . '<input type="' . $tip . '" name="' . $ime . '" value="' . $v . '" ' . $dodatno . '>'
        . ($n ? '<small class="napaka">' . e($n) . '</small>' : '')
        . '</label>';
}

// Kartica izdelka na seznamu in domači strani.
function kartica_izdelka(array $i): void
{
    [$razp, $razpRazred] = razpolozljivost((int) $i['zaloga']);
    $barve = array_slice(explode(',', (string) $i['barve']), 0, 5);
    ?>
    <article class="kartica">
        <a href="/izdelek.php?id=<?= $i['id'] ?>" class="kartica-slika">
            <img src="<?= e(slika_url((int) $i['id'], (string) $i['barva_hex'])) ?>" alt="<?= e($i['naziv']) ?>" loading="lazy">
            <?php if ($i['kategorija'] === 'Outlet'): ?><span class="oznaka oznaka-outlet">Outlet</span>
            <?php elseif ($i['izpostavljen']): ?><span class="oznaka">Priljubljeno</span><?php endif; ?>
        </a>
        <div class="kartica-telo">
            <div class="kartica-znamka"><?= e($i['znamka']) ?></div>
            <h3><a href="/izdelek.php?id=<?= $i['id'] ?>"><?= e($i['naziv']) ?></a></h3>
            <p class="kartica-opis"><?= e($i['kratek_opis']) ?></p>
            <div class="kartica-barve"><?php foreach ($barve as $h): ?><span style="background: <?= e($h) ?>"></span><?php endforeach; ?></div>
            <div class="kartica-noga">
                <span class="cena"><?= cena($i['cena']) ?></span>
                <span class="zaloga zaloga-<?= $razpRazred ?>"><?= $razp ?></span>
            </div>
            <form action="/kosarica.php" method="post">
                <?= csrf_polje() ?>
                <input type="hidden" name="dejanje" value="dodaj">
                <input type="hidden" name="izdelek_id" value="<?= $i['id'] ?>">
                <button class="gumb gumb-obroba gumb-sirok" <?= $razpRazred === 'ni' ? 'disabled' : '' ?>><?= $razpRazred === 'ni' ? 'Ni na zalogi' : 'Dodaj v košarico' ?></button>
            </form>
        </div>
    </article>
    <?php
}

// Silhueta pajkic v barvi izdelka (namesto fotografij).
function slika_url(int $izdelekId, string $hex): string
{
    return '/slika.php?id=' . $izdelekId . '&b=' . urlencode(ltrim($hex, '#'));
}
