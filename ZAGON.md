# Zagon trgovine na svojem računalniku

Potrebujete [Docker](https://docs.docker.com/get-docker/) z Docker Compose.

```bash
git clone git@github.com:dukoski780/Vaja_RPO.git
cd Vaja_RPO
docker compose up -d --wait
```

Trgovina je na naslovu <http://localhost:8090>. Ob prvem zagonu se iz mape `db/` samodejno ustvarijo tabele in naložijo testni podatki (24 izdelkov v 6 kategorijah).

| Kaj | Vrednost |
|---|---|
| Testni račun | `ana.novak@example.com` / `Geslo123!` |
| Baza | MySQL 8, baza `rpo_mgj`, uporabnik `rpo` / `rpo` |
| E-pošta | Lokalno se ne pošilja; sporočila (npr. povezava za ponastavitev gesla) se zapišejo v `storage/posta/`. |

Bazo ponastavite na začetne podatke z `docker compose down -v` in ponovnim `docker compose up -d --wait`.

## Struktura

| Mapa | Vsebina |
|---|---|
| `public/` | Strani trgovine (PHP), slogi in JavaScript |
| `src/` | Povezava z bazo, seja, pomožne funkcije, glava in noga |
| `db/` | `01_shema.sql` (tabele), `02_podatki.sql` (testni podatki) |
| `docker/` | Slika PHP 8.3 z Apachejem |

## Strani po zgodbah

| Zgodba | Datoteke |
|---|---|
| SCRUM-5 Podatkovna baza | `db/01_shema.sql`, `db/02_podatki.sql` |
| SCRUM-6 Seznam izdelkov | `public/izdelki.php` |
| SCRUM-7 Stran izdelka | `public/izdelek.php`, `public/kosarica.php` |
| SCRUM-9 Uporabniški račun | `registracija.php`, `prijava.php`, `odjava.php`, `profil.php`, `pozabljeno-geslo.php`, `ponastavi-geslo.php` |
