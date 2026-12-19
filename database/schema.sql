-- Speelotheek database (MySQL / MariaDB).
-- Importeer dit bestand via phpMyAdmin in Plesk, of gebruik: php bin/init-db.php
-- LET OP: bestaande tabellen worden gewist.

DROP TABLE IF EXISTS loans;
DROP TABLE IF EXISTS news;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS toys;
DROP TABLE IF EXISTS members;

CREATE TABLE members (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(200) NOT NULL,
    email        VARCHAR(200) NULL,
    phone        VARCHAR(50)  NULL,
    address      VARCHAR(300) NULL,
    member_since DATE         NOT NULL,
    notes        TEXT         NULL,
    active       TINYINT      NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE toys (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(20)  NOT NULL UNIQUE,      -- label op de doos, bv. "SP-001"
    name        VARCHAR(200) NOT NULL,
    category    VARCHAR(100) NULL,
    age_min     INT          NULL,
    age_max     INT          NULL,
    parts       TEXT         NULL,                 -- onderdelen, één per regel
    description TEXT         NULL,
    image       VARCHAR(255) NULL,                 -- bestandsnaam in public/uploads/speelgoed/
    status      VARCHAR(20)  NOT NULL DEFAULT 'actief'  -- actief / reparatie / afgevoerd
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE loans (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    toy_id       INT  NOT NULL,
    member_id    INT  NOT NULL,
    loaned_on    DATE NOT NULL,
    due_on       DATE NOT NULL,
    returned_on  DATE NULL,
    complete     TINYINT NULL,                     -- 1 = compleet terug, 0 = er mist iets
    return_notes TEXT NULL,
    extensions   INT  NOT NULL DEFAULT 0,          -- aantal keer verlengd
    open_toy_id  INT  NULL UNIQUE,                 -- = toy_id zolang uitgeleend: voorkomt dubbel uitlenen
    FOREIGN KEY (toy_id) REFERENCES toys(id),
    FOREIGN KEY (member_id) REFERENCES members(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Nieuwsberichten op de website.
CREATE TABLE news (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(200) NOT NULL,
    body         TEXT         NOT NULL,
    published_on DATE         NOT NULL,
    image        VARCHAR(255) NULL                 -- bestandsnaam in public/uploads/nieuws/
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Agenda: bijzondere data. Gewone openingen (elke zaterdag) staan in config.php.
CREATE TABLE events (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    event_date DATE         NOT NULL,
    title      VARCHAR(200) NOT NULL,
    closed     TINYINT      NOT NULL DEFAULT 0     -- 1 = speelotheek gesloten op deze dag
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
