<?php
// Ilustracija izdelka v SVG: silhueta pajkic ali hlač v izbrani barvi.
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$barva = preg_match('/^[0-9a-f]{6}$/i', $_GET['b'] ?? '') ? '#' . $_GET['b'] : '#1f1f22';

$st = db()->prepare('SELECT k.slug FROM izdelki i JOIN kategorije k ON k.id = i.kategorija_id WHERE i.id = ?');
$st->execute([$id]);
$kat = $st->fetchColumn() ?: 'dolge-pajkice';

// Dolžina in širina hlačnic glede na kategorijo.
$dno = $kat === '34-pajkice' ? 600 : 735;
$sirina = $kat === 'hlace-za-vsak-dan' ? 1.35 : 1.0;
$ozadja = ['#f3eee8', '#eef1ef', '#f1eef2', '#eef0f4'];
$ozadje = $ozadja[$id % count($ozadja)];

// Ena hlačnica (leva), desno dobimo z zrcaljenjem.
$x = fn(float $v) => 300 - (300 - $v) * $sirina;
$noga = sprintf(
    'M300,150 L%.1f,150 C%.1f,260 %.1f,380 %.1f,%d L%.1f,%d C%.1f,420 %.1f,320 300,250 Z',
    $x(185), $x(170), $x(195), $x(215), $dno, $x(262), $dno, $x(270), $x(285)
);
$temna = 'rgba(0,0,0,.18)';
$sev = $kat === 'brezsivne-pajkice' ? '' : '<path d="M300,250 L300,165" stroke="' . $temna . '" stroke-width="2" fill="none"/>';

header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=86400');
?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 800" width="600" height="800">
    <defs>
        <linearGradient id="senca" x1="0" x2="1">
            <stop offset="0" stop-color="#000" stop-opacity=".22"/>
            <stop offset=".45" stop-color="#fff" stop-opacity=".10"/>
            <stop offset="1" stop-color="#000" stop-opacity=".12"/>
        </linearGradient>
    </defs>
    <rect width="600" height="800" fill="<?= $ozadje ?>"/>
    <ellipse cx="300" cy="<?= $dno + 25 ?>" rx="<?= 150 * $sirina ?>" ry="14" fill="rgba(0,0,0,.06)"/>
    <g>
        <path d="<?= $noga ?>" fill="<?= $barva ?>"/>
        <path d="<?= $noga ?>" fill="<?= $barva ?>" transform="translate(600,0) scale(-1,1)"/>
        <path d="<?= $noga ?>" fill="url(#senca)"/>
        <path d="<?= $noga ?>" fill="url(#senca)" transform="translate(600,0) scale(-1,1)"/>
        <rect x="<?= $x(183) ?>" y="105" width="<?= 600 - 2 * $x(183) ?>" height="52" rx="10" fill="<?= $barva ?>"/>
        <rect x="<?= $x(183) ?>" y="105" width="<?= 600 - 2 * $x(183) ?>" height="52" rx="10" fill="<?= $temna ?>"/>
        <?= $sev ?>
    </g>
</svg>
