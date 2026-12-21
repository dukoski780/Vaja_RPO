# RPO – MGJ: spletna trgovina s pajkicami in športnimi oblačili

RPO – MGJ je skupinski projekt pri predmetu Razvoj programske opreme. Po metodi Scrum razvijamo spletno trgovino z ženskimi pajkicami in športnimi oblačili.

**Stanje po 3. ciklu:** dokončane so vse obvezne funkcije trgovine. Kupec lahko izdelke dodaja v košarico, odda naročilo, pregleda pretekla naročila in izbere jezik.

**Tehnologije:** PHP 8.3 (Apache), MySQL 8, HTML, CSS, JavaScript in Docker Compose. **Repozitorij:** [Vaja_RPO](https://github.com/dukoski780/Vaja_RPO), veji `dev` in `master`.

## Kaj že deluje

| Funkcionalnost | Kaj omogoča |
|---|---|
| Seznam izdelkov | Brskanje po straneh, razvrščanje po ceni ali nazivu in filtriranje ponudbe. |
| Stran izdelka | Ogled opisa, tehničnih podatkov, garancije in povezave do uradne strani izdelka; izbira velikosti in barve ter dodajanje v košarico. |
| Uporabniški račun | Registracija, prijava, odjava, urejanje profila in ponastavitev gesla prek e-pošte. |
| Košarica in naročilo | Spreminjanje količin, izračun davka in dostave, naslov za dostavo (tudi za goste), izbira plačila in dostave ter oddaja naročila. |
| Moja naročila | Prijavljen kupec vidi številko, status, izdelke, količine, datum in skupno ceno svojih naročil. |
| Izbira jezika | Gumb z zastavo preklopi vse strani med slovenščino in angleščino. |
| Podatkovna baza | Podpora za uporabnike, katalog z različicami izdelkov, poslovalnice, naročila in ocene izdelkov. |

## Primer uporabe

1. Na seznamu izdelkov razvrsti ponudbo po ceni ali uporabi filtre.
2. Odpri izbrane pajkice, izberi velikost in barvo ter klikni **Dodaj v košarico**.
3. V košarici preveri količine in znesek, na blagajni vpiši naslov, izberi dostavo in plačilo ter klikni **Oddaj naročilo**. Račun za nakup ni obvezen.
4. Za urejanje profila in pregled naročil se registriraj ali prijavi. Če si pozabil geslo, na prijavni strani zahtevaj povezavo za ponastavitev.

## Tehnična izvedba

### Zagon

```bash
git clone https://github.com/dukoski780/Vaja_RPO.git
cd Vaja_RPO
docker compose up -d --wait
```

Trgovina teče na <http://localhost:8090>. Ob prvem zagonu se samodejno ustvarijo tabele in naložijo testni podatki. Testni račun in ponastavitev baze sta opisana v [ZAGON.md](ZAGON.md).

### Zgradba

Aplikacija teče v dveh vsebnikih: `web` (PHP 8.3 z Apachejem) in `db` (MySQL 8). Napisana je v PHP brez ogrodja, vsaka stran ima svojo datoteko.

| Pot | Vsebina |
|---|---|
| `public/` | Strani trgovine, npr. `izdelki.php`, `kosarica.php`, `blagajna.php` in `narocila.php`, ter slogi in JavaScript v `assets/` |
| `src/bootstrap.php` | Seja, povezava z bazo (PDO), izbira jezika, izračun košarice in preverjanje vnosov |
| `src/postavitev.php` | Skupna glava, noga in polja obrazcev |
| `src/en.php` | Angleški prevodi besedil strani in podatkov iz baze |
| `db/` | Shema baze in testni podatki (24 izdelkov, 366 različic) |

### Podatkovna baza

Baza ima 12 tabel, povezanih s tujimi ključi:

- **Katalog:** `kategorije`, `znamke`, `dobavitelji`, `izdelki`, `razlicice`, `ocene`
- **Poslovalnice:** `poslovalnice`, `poslovalnice_kategorije`
- **Uporabniki in naročila:** `uporabniki`, `ponastavitve_gesla`, `narocila`, `postavke_narocila`

Vsaka različica (velikost in barva) ima svojo zalogo. Postavka naročila hrani količino in ceno ob nakupu, zato poznejša sprememba cene ne vpliva na stara naročila.

### Kako delujejo glavne funkcije

- **Seznam izdelkov:** filtriranje, razvrščanje in paginacija (9 izdelkov na stran) se izvedejo v poizvedbi SQL. Izbrani filtri so zapisani v naslovu URL.
- **Košarica:** shranjena je v seji kot par različica in količina, zato deluje tudi brez prijave. Dostava stane 3,90 €, od 49 € naprej je brezplačna. Cene vključujejo 22 % DDV.
- **Oddaja naročila:** shranjevanje naročila in zmanjšanje zaloge potekata v eni transakciji. Če izdelka ni več dovolj na zalogi, se prekliče celotno naročilo. Način plačila se zabeleži pri naročilu, spletno plačevanje ni vključeno.
- **Izbira jezika:** izbrani jezik se hrani v seji. Privzeta je slovenščina, angleška besedila pa se preberejo iz `src/en.php`.

### Varnost

- Gesla so shranjena kot zgoščene vrednosti (`password_hash`).
- Uporabniški vnosi gredo v bazo prek pripravljenih poizvedb (PDO), kar preprečuje vrivanje SQL.
- Obrazci, ki spreminjajo podatke, so zaščiteni z žetonom CSRF, izpisi pa pred XSS.
- Povezava za ponastavitev gesla velja 1 uro in jo je mogoče uporabiti enkrat. V razvojnem okolju se e-pošta zapiše v `storage/posta/`.

## Delo po ciklih

### 1. cikel – priprava na razvoj

- V Jiri smo pripravili seznam uporabniških zgodb in jih ocenili z metodo Planning Poker.
- Uredili smo repozitorij na GitHubu z vejama `dev` in `master` ter napisali prvo različico README-ja.
- Izbrali smo tehnologije in se usklajevali prek Discorda.

### 2. cikel – razvoj trgovine (22. 11.–9. 12. 2026)

Cilj cikla smo dosegli: dokončali smo vse štiri načrtovane zgodbe, skupaj **21 točk**.

| Zgodba | Rezultat | Točke |
|---|---|---:|
| SCRUM-5 | Pripravili smo podatkovno bazo za uporabnike, izdelke s kategorijami, poslovalnice, naročila in ocene izdelkov. | 8 |
| SCRUM-6 | Izdelali smo seznam izdelkov s paginacijo, razvrščanjem po ceni in nazivu ter filtri. | 5 |
| SCRUM-7 | Izdelali smo stran izdelka z izbiro velikosti in barve ter dodajanjem v košarico. | 3 |
| SCRUM-9 | Uredili smo registracijo, prijavo in odjavo, urejanje profila ter ponastavitev gesla po e-pošti. | 5 |

Napredek smo spremljali v Jiri, za dogovore pa smo uporabljali Discord.

### 3. cikel – oddaja naročila in izbira jezika (december 2026)

Cilj cikla smo dosegli: dokončali smo vse tri načrtovane zgodbe, skupaj **14 točk**.

| Zgodba | Rezultat | Točke |
|---|---|---:|
| SCRUM-8 | Dokončali smo košarico z naslovom za dostavo, izbiro plačila in dostave ter oddajo naročila. | 8 |
| SCRUM-10 | Izdelali smo pregled preteklih naročil za registrirane uporabnike. | 3 |
| SCRUM-11 | Dodali smo izbiro jezika: slovenščina in angleščina na vseh straneh. | 3 |

Hitrost ekipe po ciklih: 5, 21 in 14 točk.

## Koncept trgovine

Ponudba vključuje dolge, 3/4, tople in brezšivne pajkice, hlače za vsak dan ter outlet. Poslovalnice imajo lahko različen izbor kategorij. Predvidena domača stran izpostavlja izdelke in omogoča prehod v posamezne kategorije.

**Primer izdelka:** dolge pajkice z visokim pasom, 19,90 € z DDV, v velikostih XS–XXL in v več barvah. Podatki o izdelku vključujejo znamko, dobavitelja, material, zalogo po različicah ter opis, tehnične podatke in garancijo.

## Ekipa

| Član | GitHub | Vloga |
|---|---|---|
| Martin Dukoski | [dukoski780](https://github.com/dukoski780) | Scrum mojster, razvijalec |
| Jure Kos | [jurethekos](https://github.com/jurethekos) | Razvijalec |
| Gregor Mlakar | [GregorMlakar](https://github.com/GregorMlakar) | Razvijalec |

Vlogo lastnika izdelka si delimo vsi trije.
