<?php
// Skupna nastavitev za vse strani: seja, baza in pomožne funkcije.
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

const IZDELKOV_NA_STRAN = 9;
const VELIKOSTI = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];

// --- Jezik (SCRUM-11): izbira se shrani v sejo ---

const JEZIKI = ['sl' => 'Slovenščina', 'en' => 'English'];

if (isset($_GET['jezik'])) {
    if (is_string($_GET['jezik']) && isset(JEZIKI[$_GET['jezik']])) {
        $_SESSION['jezik'] = $_GET['jezik'];
    }
    $q = http_build_query(array_diff_key($_GET, ['jezik' => 0]));
    preusmeri($_SERVER['SCRIPT_NAME'] . ($q ? '?' . $q : ''));
}

function jezik(): string
{
    return $_SESSION['jezik'] ?? 'sl';
}

function prevodi(string $del): array
{
    static $en = null;
    return jezik() === 'en' ? ($en ??= require __DIR__ . '/en.php')[$del] : [];
}

// Prevod besedila strani.
function t(string $besedilo, string|int ...$vrednosti): string
{
    $s = prevodi('strani')[$besedilo] ?? $besedilo;
    return $vrednosti ? sprintf($s, ...$vrednosti) : $s;
}

// Prevod besedila iz baze (nazivi, opisi, barve).
function tb(?string $besedilo): string
{
    return strtr((string) $besedilo, prevodi('baza'));
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST') ?: 'db', getenv('DB_NAME') ?: 'rpo_mgj');
        $pdo = new PDO($dsn, getenv('DB_USER') ?: 'rpo', getenv('DB_PASS') ?: 'rpo', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function cena(float|string $v): string
{
    return number_format((float) $v, 2, ',', '.') . ' €';
}

function preusmeri(string $url): never
{
    header('Location: ' . $url);
    exit;
}

// --- Zaščita obrazcev (CSRF) ---

function csrf_polje(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function preveri_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit(t('Neveljavna zahteva. Osvežite stran in poskusite znova.'));
    }
}

// --- Obvestila med preusmeritvami ---

function obvestilo(string $besedilo, string $vrsta = 'uspeh'): void
{
    $_SESSION['obvestilo'] = [$besedilo, $vrsta];
}

function vzemi_obvestilo(): ?array
{
    $o = $_SESSION['obvestilo'] ?? null;
    unset($_SESSION['obvestilo']);
    return $o;
}

// --- Uporabnik ---

function uporabnik(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uporabnik_id'])) {
            $st = db()->prepare('SELECT * FROM uporabniki WHERE id = ?');
            $st->execute([$_SESSION['uporabnik_id']]);
            $u = $st->fetch() ?: null;
        }
    }
    return $u;
}

function zahtevaj_prijavo(): array
{
    $u = uporabnik();
    if (!$u) {
        obvestilo('Za ogled te strani se prijavite.', 'napaka');
        preusmeri('/prijava.php');
    }
    return $u;
}

function prijavi(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uporabnik_id'] = $id;
}

// --- Košarica (hranimo jo v seji: razlicica_id => količina) ---

function kosarica_stevilo(): int
{
    return array_sum($_SESSION['kosarica'] ?? []);
}

// Vsebina košarice s podatki o izdelkih.
function kosarica_postavke(): array
{
    $kosarica = $_SESSION['kosarica'] ?? [];
    if (!$kosarica) {
        return [];
    }
    $ids = array_keys($kosarica);
    $st = db()->prepare('SELECT r.id, r.velikost, r.barva, r.barva_hex, r.zaloga, i.id AS izdelek_id, i.naziv, i.cena
                         FROM razlicice r JOIN izdelki i ON i.id = r.izdelek_id
                         WHERE r.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY r.id');
    $st->execute($ids);
    return array_map(fn($r) => $r + ['kolicina' => $kosarica[$r['id']]], $st->fetchAll());
}

function kosarica_zneski(array $postavke): array
{
    $vmesna = round(array_sum(array_map(fn($p) => $p['cena'] * $p['kolicina'], $postavke)), 2);
    $dostava = $vmesna >= 49 || !$postavke ? 0.0 : 3.90;
    $skupaj = round($vmesna + $dostava, 2);
    return ['vmesna' => $vmesna, 'dostava' => $dostava, 'ddv' => $skupaj - $skupaj / 1.22, 'skupaj' => $skupaj];
}

// --- Razpoložljivost glede na skupno zalogo ---

function razpolozljivost(int $zaloga): array
{
    if ($zaloga <= 0) {
        return [t('Ni na zalogi'), 'ni'];
    }
    if ($zaloga <= 5) {
        return [t('Zadnji kosi'), 'malo'];
    }
    return [t('Na zalogi'), 'na'];
}

// Pošiljanje e-pošte: v lokalnem okolju sporočilo zapišemo v mapo storage/posta.
function poslji_eposto(string $za, string $zadeva, string $besedilo): void
{
    $mapa = dirname(__DIR__) . '/storage/posta';
    if (!is_dir($mapa)) {
        mkdir($mapa, 0777, true);
    }
    $vsebina = "Za: $za\nZadeva: $zadeva\nDatum: " . date('d. m. Y H:i') . "\n\n$besedilo\n";
    file_put_contents($mapa . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.txt', $vsebina);
}

function preveri_podatke_profila(array $p): array
{
    $napake = [];
    foreach (['ime' => 'Ime', 'priimek' => 'Priimek', 'naslov' => 'Naslov', 'postna_stevilka' => 'Poštna številka', 'kraj' => 'Kraj', 'telefon' => 'Telefon'] as $k => $oznaka) {
        if (trim($p[$k] ?? '') === '') {
            $napake[$k] = t('%s je obvezen podatek.', t($oznaka));
        }
    }
    if (!isset($napake['postna_stevilka']) && !preg_match('/^\d{4}$/', trim($p['postna_stevilka']))) {
        $napake['postna_stevilka'] = 'Poštna številka ima 4 števke.';
    }
    if (!isset($napake['telefon']) && !preg_match('/^[0-9 +\/-]{6,20}$/', trim($p['telefon']))) {
        $napake['telefon'] = 'Vpišite veljavno telefonsko številko.';
    }
    return $napake;
}

function preveri_geslo(string $geslo, string $ponovitev): ?string
{
    if (mb_strlen($geslo) < 8) {
        return 'Geslo mora imeti vsaj 8 znakov.';
    }
    if (!preg_match('/\d/', $geslo) || !preg_match('/\pL/u', $geslo)) {
        return 'Geslo mora vsebovati vsaj eno črko in eno številko.';
    }
    if ($geslo !== $ponovitev) {
        return 'Gesli se ne ujemata.';
    }
    return null;
}

require __DIR__ . '/postavitev.php';
