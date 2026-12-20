# RPO – MGJ: spletna trgovina s pajkicami in športnimi oblačili

RPO – MGJ je skupinski projekt pri predmetu Razvoj programske opreme. Po metodi Scrum razvijamo spletno trgovino z ženskimi pajkicami in športnimi oblačili.

**Stanje po 3. ciklu:** dokončane so vse obvezne funkcije trgovine. Kupec lahko izdelke dodaja v košarico, odda naročilo, pregleda pretekla naročila in izbere jezik.

**Tehnologije:** PHP, MySQL, HTML in CSS. **Repozitorij:** [Vaja_RPO](https://github.com/dukoski780/Vaja_RPO), veji `dev` in `master`.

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
3. Za urejanje profila se registriraj ali prijavi. Če si pozabil geslo, na prijavni strani zahtevaj povezavo za ponastavitev.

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

**Podatkovni model:** katalog povezuje kategorije, izdelke in njihove različice (velikost, barva, zaloga). Poslovalnice so povezane s kategorijami. Podatki o računu in profilu se hranijo pri uporabniku, naročila pa imajo ločene postavke z različico izdelka, količino in ceno ob nakupu.

## Ekipa

| Član | GitHub | Vloga |
|---|---|---|
| Martin Dukoski | [dukoski780](https://github.com/dukoski780) | Scrum mojster, razvijalec |
| Jure Kos | [jurethekos](https://github.com/jurethekos) | Razvijalec |
| Gregor Mlakar | [GregorMlakar](https://github.com/GregorMlakar) | Razvijalec |

Vlogo lastnika izdelka si delimo vsi trije.
