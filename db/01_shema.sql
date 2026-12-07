-- RPO – MGJ: shema podatkovne baze (SCRUM-5)
SET NAMES utf8mb4;

CREATE TABLE kategorije (
    id INT AUTO_INCREMENT PRIMARY KEY,
    naziv VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    opis VARCHAR(255) NOT NULL DEFAULT ''
);

CREATE TABLE znamke (
    id INT AUTO_INCREMENT PRIMARY KEY,
    naziv VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE dobavitelji (
    id INT AUTO_INCREMENT PRIMARY KEY,
    naziv VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE izdelki (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kategorija_id INT NOT NULL,
    znamka_id INT NOT NULL,
    dobavitelj_id INT NOT NULL,
    naziv VARCHAR(150) NOT NULL,
    cena DECIMAL(8,2) NOT NULL,
    kratek_opis VARCHAR(255) NOT NULL,
    dolg_opis TEXT NOT NULL,
    tehnicne_podrobnosti TEXT NOT NULL,
    material VARCHAR(150) NOT NULL,
    garancija_mesecev INT NOT NULL DEFAULT 24,
    povezava VARCHAR(255) NOT NULL DEFAULT '',
    izpostavljen TINYINT(1) NOT NULL DEFAULT 0,
    ustvarjeno DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategorija_id) REFERENCES kategorije(id),
    FOREIGN KEY (znamka_id) REFERENCES znamke(id),
    FOREIGN KEY (dobavitelj_id) REFERENCES dobavitelji(id)
);

-- Vsaka kombinacija velikosti in barve ima svojo zalogo.
CREATE TABLE razlicice (
    id INT AUTO_INCREMENT PRIMARY KEY,
    izdelek_id INT NOT NULL,
    velikost VARCHAR(5) NOT NULL,
    barva VARCHAR(50) NOT NULL,
    barva_hex CHAR(7) NOT NULL,
    zaloga INT NOT NULL DEFAULT 0,
    UNIQUE KEY (izdelek_id, velikost, barva),
    FOREIGN KEY (izdelek_id) REFERENCES izdelki(id) ON DELETE CASCADE
);

CREATE TABLE poslovalnice (
    id INT AUTO_INCREMENT PRIMARY KEY,
    naziv VARCHAR(100) NOT NULL,
    naslov VARCHAR(255) NOT NULL
);

CREATE TABLE poslovalnice_kategorije (
    poslovalnica_id INT NOT NULL,
    kategorija_id INT NOT NULL,
    PRIMARY KEY (poslovalnica_id, kategorija_id),
    FOREIGN KEY (poslovalnica_id) REFERENCES poslovalnice(id) ON DELETE CASCADE,
    FOREIGN KEY (kategorija_id) REFERENCES kategorije(id) ON DELETE CASCADE
);

CREATE TABLE uporabniki (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ime VARCHAR(100) NOT NULL,
    priimek VARCHAR(100) NOT NULL,
    eposta VARCHAR(190) NOT NULL UNIQUE,
    geslo_hash VARCHAR(255) NOT NULL,
    naslov VARCHAR(255) NOT NULL,
    postna_stevilka VARCHAR(10) NOT NULL,
    kraj VARCHAR(100) NOT NULL,
    telefon VARCHAR(30) NOT NULL,
    ustvarjeno DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- V bazi hranimo samo zgoščeno vrednost žetona, ne žetona samega.
CREATE TABLE ponastavitve_gesla (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uporabnik_id INT NOT NULL,
    zeton_hash CHAR(64) NOT NULL UNIQUE,
    potece DATETIME NOT NULL,
    uporabljeno DATETIME NULL,
    FOREIGN KEY (uporabnik_id) REFERENCES uporabniki(id) ON DELETE CASCADE
);

CREATE TABLE narocila (
    id INT AUTO_INCREMENT PRIMARY KEY,
    stevilka VARCHAR(20) NOT NULL UNIQUE,
    uporabnik_id INT NULL,
    ime VARCHAR(100) NOT NULL,
    priimek VARCHAR(100) NOT NULL,
    eposta VARCHAR(190) NOT NULL,
    naslov VARCHAR(255) NOT NULL,
    postna_stevilka VARCHAR(10) NOT NULL,
    kraj VARCHAR(100) NOT NULL,
    telefon VARCHAR(30) NOT NULL,
    datum DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('prejeto','v_obdelavi','poslano','dostavljeno','preklicano') NOT NULL DEFAULT 'prejeto',
    nacin_placila VARCHAR(50) NOT NULL,
    nacin_dostave VARCHAR(50) NOT NULL,
    skupaj DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (uporabnik_id) REFERENCES uporabniki(id) ON DELETE SET NULL
);

CREATE TABLE postavke_narocila (
    id INT AUTO_INCREMENT PRIMARY KEY,
    narocilo_id INT NOT NULL,
    razlicica_id INT NOT NULL,
    kolicina INT NOT NULL,
    cena_ob_nakupu DECIMAL(8,2) NOT NULL,
    FOREIGN KEY (narocilo_id) REFERENCES narocila(id) ON DELETE CASCADE,
    FOREIGN KEY (razlicica_id) REFERENCES razlicice(id)
);

CREATE TABLE ocene (
    id INT AUTO_INCREMENT PRIMARY KEY,
    izdelek_id INT NOT NULL,
    uporabnik_id INT NULL,
    ime VARCHAR(100) NOT NULL,
    ocena TINYINT NOT NULL,
    komentar VARCHAR(500) NOT NULL DEFAULT '',
    ustvarjeno DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK (ocena BETWEEN 1 AND 5),
    FOREIGN KEY (izdelek_id) REFERENCES izdelki(id) ON DELETE CASCADE,
    FOREIGN KEY (uporabnik_id) REFERENCES uporabniki(id) ON DELETE SET NULL
);
