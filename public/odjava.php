<?php
// Odjava (SCRUM-9). Samo POST, da odjave ne sproži navadna povezava.
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    preusmeri('/');
}
preveri_csrf();

$kosarica = $_SESSION['kosarica'] ?? [];
$jezik = jezik();
$_SESSION = [];
session_regenerate_id(true);
$_SESSION['kosarica'] = $kosarica;
$_SESSION['jezik'] = $jezik;

obvestilo('Uspešno ste se odjavili.');
preusmeri('/prijava.php');
