# 🧸 Speelotheek

_Experiment Claude Coding om een speelotheek beheer systeem te maken._

Zie het [ontwerpdocument](docs/ONTWERP.md) (concept) voor de technische keuzes, hosting en planning, en
[werkwijze, persoonsgegevens en stappenplan](docs/WERKWIJZE-EN-STAPPENPLAN.md) (concept) voor de overstap.
Wat hier staat is een proefversie, nog niet klaar voor echte ledengegevens.

Website én beheersysteem voor de Speel-o-theek Maarn-Maarsbergen, in één geheel:

- **De website** (voor iedereen): welkom, agenda, hoe het werkt, het complete speelgoedoverzicht
  (met zoeken, categorieën en of iets nu beschikbaar is), nieuws, vrijwilligers en contact.
- **Het beheer** (`/beheer/`, met wachtwoord): speelgoed met foto's, leden, uitlenen/terugbrengen/verlengen,
  nieuwsberichten, de agenda (sluitingen en activiteiten) en statistieken over het uitlenen.

Wat je in het beheer aanpast, staat meteen op de website. Gebouwd met **PHP 8 + MySQL/MariaDB**, zonder
frameworks, zodat alles samen past in het kleinste webhostingpakket (zoals Cloud86 Start: 5 GB, PHP + database).

![Website](docs/website.png)
![Speelgoed op de website](docs/website-speelgoed.png)
![Beheer](docs/beheer.png)

## Overzetten van de oude WordPress-site

`bin/import-wordpress.php` haalt van https://speelotheekmm.com al het speelgoed op (code, naam, categorie,
omschrijving, onderdelen en foto) en de nieuwsberichten. Je kunt het vaker draaien; er komt niets dubbel in.
**Draai het voordat de oude site wordt opgeheven.**

```bash
php bin/import-wordpress.php                 # alles, met foto's
php bin/import-wordpress.php --zonder-fotos  # sneller
```

De vaste teksten (welkom, hoe werkt het, vrijwilligers, contact) staan in `app/views/site/`.
De agenda hoeft niet over: elke zaterdag is automatisch "open"; vakanties en activiteiten zet je in het beheer.

## Online zetten op Cloud86 (Plesk)

1. **PHP-versie**: Websites & Domains → PHP → kies PHP 8.1 of hoger.
2. **Database**: Databases → *Database toevoegen* (bv. `speelotheek`) met een gebruiker en wachtwoord.
   Open daarna **phpMyAdmin**, kies de database → *Importeren* → `database/schema.sql`.
3. **Bestanden**: zet de bestanden van deze repo in `httpdocs/`, via Plesk *Git* (koppelen aan deze
   GitHub-repo) of via Bestandsbeheer/FTP. Je hebt dan `httpdocs/public/`, `httpdocs/app/`, enz.
4. **Webmap**: Hosting-instellingen → *Document root* → `httpdocs/public`.
   Zo is alleen `public/` vanaf internet bereikbaar en blijven `config.php` en de code afgeschermd.
5. **Instellingen**: kopieer in Bestandsbeheer `config.example.php` naar `config.php` (in `httpdocs/`,
   naast `public/`) en vul de databasegegevens, een wachtwoord voor de beheerders en de gegevens
   van de website (e-mail, openingstijden, social media) in.
6. **Gegevens overzetten**: open in Plesk de *SSH-terminal* en draai in `httpdocs/`:
   `php bin/import-wordpress.php`
7. **HTTPS**: SSL/TLS-certificaten → gratis Let's Encrypt-certificaat aanzetten.
8. **Domein**: laat `speelotheekmm.com` naar Cloud86 wijzen (DNS). Staat het domein nu bij WordPress.com,
   dan moet het eerst verhuisd worden; Cloud86 helpt daarbij (gratis verhuisservice).

Klaar: de website staat op je domein, het beheer op `/beheer/`.

> Back-ups: Cloud86 maakt elke nacht een back-up van bestanden én database (7 dagen bewaard).
> Een eigen kopie maken kan in phpMyAdmin via *Exporteren*.

## Proberen zonder iets te installeren (GitHub Codespaces)

1. Ga op GitHub naar deze repo → groene knop **Code** → tab **Codespaces** → **Create codespace on main**.
2. Wacht een paar minuten. PHP en de database (met het speelgoed van de huidige site) worden automatisch
   klaargezet en de website wordt gestart. Het beheer staat op `/beheer/` achter het adres.
3. De app opent in een voorbeeldvenster in de editor. In een eigen browsertabblad: onderaan tabblad **Ports** →
   bij poort 8000 op het 🌐-icoontje. Staat poort 8000 er niet bij, typ dan in de terminal:
   `php -S 0.0.0.0:8000 -t public`

Gratis tot ca. 60 uur per maand. Een Codespace stopt vanzelf na 30 minuten niets doen; weggooien kan via
github.com/codespaces. Opnieuw beginnen met verse gegevens: `rm database/speelotheek.sqlite && bash .devcontainer/setup.sh`.

De Codespace vult de database met een jaar aan **verzonnen** uitleningen en gezinnen ("Familie … (demo)"),
zodat de statistieken iets laten zien. Opnieuw verzinnen: `php bin/demo-uitleningen.php --opnieuw`.
Gebruik dit script nooit op de echte site: het wist alle uitleningen.

## Lokaal draaien

Nodig: PHP 8.1+ met de SQLite-extensie (macOS: `brew install php`). Geen MySQL nodig.

```bash
cp config.example.php config.php
# zet in config.php:  'db_dsn' => 'sqlite:' . __DIR__ . '/database/speelotheek.sqlite',
#                     'password' => '',
php bin/init-db.php --demo        # LET OP: wist bestaande data
php bin/import-wordpress.php      # optioneel: echt speelgoed en nieuws van de oude site
php -S localhost:8000 -t public   # website: http://localhost:8000, beheer: http://localhost:8000/beheer/
```

Tests (starten zelf een webserver met een tijdelijke SQLite-database):

```bash
tests/run.sh
```

## Opbouw

```
public/              ← het enige deel dat vanaf internet bereikbaar is
  index.php          ingang van de website (?p=speelgoed, ?p=agenda, …)
  beheer/index.php   ingang van het beheer
  assets/            CSS en logo
  uploads/           foto's van speelgoed en nieuws (niet in Git)
app/
  bootstrap.php      instellingen laden
  db.php             databaseverbinding, schema en voorbeelddata
  helpers.php        hulpfuncties (escapen, formulieren, datums, foto's, CSRF)
  pages.php          beheerpagina's: overzicht, speelgoed, leden, uitleningen, nieuws, agenda, login
  site.php           websitepagina's
  view_helpers.php   herbruikbare stukjes HTML
  views/             HTML-templates; views/site/ zijn die van de website
database/schema.sql  de tabellen (import via phpMyAdmin)
bin/init-db.php      tabellen aanmaken via de commandline
bin/import-wordpress.php  speelgoed en nieuws overhalen van de oude site
tests/               end-to-end tests (beheer én website)
config.example.php   voorbeeldinstellingen → kopieer naar config.php
```

De eerdere Python/Flask-proefversie staat op de branch `python-proefversie`.
