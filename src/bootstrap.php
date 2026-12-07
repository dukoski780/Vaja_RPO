<?php
// Skupna nastavitev za vse strani: seja, baza in pomožne funkcije.
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

const IZDELKOV_NA_STRAN = 9;
const VELIKOSTI = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];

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
        exit('Neveljavna zahteva. Osvežite stran in poskusite znova.');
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

// --- Razpoložljivost glede na skupno zalogo ---

function razpolozljivost(int $zaloga): array
{
    if ($zaloga <= 0) {
        return ['Ni na zalogi', 'ni'];
    }
    if ($zaloga <= 5) {
        return ['Zadnji kosi', 'malo'];
    }
    return ['Na zalogi', 'na'];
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
            $napake[$k] = "$oznaka je obvezen podatek.";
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
