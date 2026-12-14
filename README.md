# 🧸 Speelotheek

_Experiment Claude Coding om een speelotheek beheer systeem te maken._

Een kleine web-app voor de beheerders van een speelotheek: speelgoed, leden en uitleningen bijhouden.
Gebouwd met **PHP 8 + MySQL/MariaDB**, zonder frameworks, zodat het draait op eenvoudige webhosting
(zoals het Cloud86 Start-pakket).

![Overzicht](docs/overzicht.png)

## Wat kan het?

- **Overzicht**: wat is te laat, wat moet deze week terug (met telefoon/e-mail erbij)
- **Speelgoed**: code, categorie, leeftijd en onderdelenlijst; zoeken en filteren op "beschikbaar"
- **Leden**: gezinnen met contactgegevens, actief/inactief, uitleenhistorie
- **Uitlenen / terugbrengen / verlengen**: bij terugbrengen verschijnt de onderdelenlijst als checklist;
  incompleet teruggebracht speelgoed kan direct op "in reparatie" gezet worden
- **Inloggen** met één gedeeld wachtwoord voor de beheerders

## Online zetten op Cloud86 (Plesk)

1. **PHP-versie**: Websites & Domains → PHP → kies PHP 8.1 of hoger.
2. **Database**: Databases → *Database toevoegen* (bv. `speelotheek`) met een gebruiker en wachtwoord.
   Open daarna **phpMyAdmin**, kies de database → *Importeren* → `database/schema.sql`.
3. **Bestanden**: zet de bestanden van deze repo in `httpdocs/`, via Plesk *Git* (koppelen aan deze
   GitHub-repo) of via Bestandsbeheer/FTP. Je hebt dan `httpdocs/public/`, `httpdocs/app/`, enz.
4. **Webmap**: Hosting-instellingen → *Document root* → `httpdocs/public`.
   Zo is alleen `public/` vanaf internet bereikbaar en blijven `config.php` en de code afgeschermd.
5. **Instellingen**: kopieer in Bestandsbeheer `config.example.php` naar `config.php` (in `httpdocs/`,
   naast `public/`) en vul de databasegegevens en een wachtwoord voor de beheerders in.
6. **HTTPS**: SSL/TLS-certificaten → gratis Let's Encrypt-certificaat aanzetten.

Klaar: open je domein en log in met het wachtwoord uit `config.php`.

> Back-ups: Cloud86 maakt elke nacht een back-up van bestanden én database (7 dagen bewaard).
> Een eigen kopie maken kan in phpMyAdmin via *Exporteren*.

## Proberen zonder iets te installeren (GitHub Codespaces)

1. Ga op GitHub naar deze repo → groene knop **Code** → tab **Codespaces** → **Create codespace on main**.
2. Wacht een paar minuten. PHP en een demodatabase worden automatisch klaargezet en de app wordt gestart.
3. De app opent in een voorbeeldvenster in de editor. In een eigen browsertabblad: onderaan tabblad **Ports** →
   bij poort 8000 op het 🌐-icoontje. Staat poort 8000 er niet bij, typ dan in de terminal:
   `php -S 0.0.0.0:8000 -t public`

Gratis tot ca. 60 uur per maand. Een Codespace stopt vanzelf na 30 minuten niets doen; weggooien kan via
github.com/codespaces. Begin je opnieuw met lege voorbeelddata: verwijder `database/speelotheek.sqlite`
en draai `php bin/init-db.php --demo` in de terminal.

## Lokaal draaien

Nodig: PHP 8.1+ met de SQLite-extensie (macOS: `brew install php`). Geen MySQL nodig.

```bash
cp config.example.php config.php
# zet in config.php:  'db_dsn' => 'sqlite:' . __DIR__ . '/database/speelotheek.sqlite',
#                     'password' => '',
php bin/init-db.php --demo        # LET OP: wist bestaande data
php -S localhost:8000 -t public   # open http://localhost:8000
```

Tests (starten zelf een webserver met een tijdelijke SQLite-database):

```bash
tests/run.sh
```

## Opbouw

```
public/            ← het enige deel dat vanaf internet bereikbaar is
  index.php        ingang: kiest de pagina op basis van ?p=...
  style.css
app/
  bootstrap.php    instellingen laden
  db.php           databaseverbinding, schema en voorbeelddata
  helpers.php      kleine hulpfuncties (escapen, formulieren, datums, CSRF)
  pages.php        alle pagina's: overzicht, speelgoed, leden, uitleningen, login
  view_helpers.php herbruikbare stukjes HTML
  views/           de HTML-templates
database/schema.sql  de tabellen (import via phpMyAdmin)
bin/init-db.php      tabellen aanmaken via de commandline
tests/               end-to-end tests
config.example.php   voorbeeldinstellingen → kopieer naar config.php
```

De eerdere Python/Flask-proefversie staat op de branch `python-proefversie`.
