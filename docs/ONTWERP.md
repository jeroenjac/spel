# Ontwerp: website en uitleensysteem Speel-o-theek Maarn-Maarsbergen

| | |
|---|---|
| **Status** | Concept, ter bespreking in het bestuur |
| **Versie** | 0.13, 1 januari 2027 |
| **Opgesteld door** | Claude (AI-assistent), in opdracht van een bestuurslid |

Dit document beschrijft de technische keuzes voor een nieuwe website met uitleensysteem: welke
techniek, welke hosting, en wat er nog geregeld moet worden voordat het live kan. Het functionele
deel (wat het systeem precies moet kunnen) volgt later, op basis van onze huidige Google Sheet en
werkwijze.

Wat nu in deze repository staat, is een **proefversie** om ideeën aan te toetsen. Het is nog niet
klaar voor gebruik met echte ledengegevens.

**In het kort**

- 💻 Voorstel: een **eigen systeem in PHP + MySQL**, op gewone, goedkope webhosting (orde van
  enkele euro's per maand).
- 🧪 Wat hier nu staat is een **proefversie** om te laten zien wat kan; nog geen echte ledengegevens.
- 🔴 **5 van de 11 IT-punten** (§7) moeten opgelost zijn vóór livegang; nu nog open.
- 🗳️ Het bestuur neemt **8 besluiten** (§12): vooral over hosting, inloggen voor beheerders en de
  volgorde van wensen.

---

## 1. Aanleiding

- De huidige website draait op WordPress met een webwinkel-plugin (WooCommerce) als catalogus en
  diverse andere plugins. Dat vraagt voortdurend updates en past niet goed bij een uitleenbibliotheek.
- De uitleenadministratie zit in een Google Sheet. We willen naar een echte, eenvoudige webapplicatie
  met een database.
- Het speelgoed staat nu op **twee plekken**: in de Google Sheet voor het uitlenen, en in WordPress
  als assortiment op de website. Elke wijziging moet dus twee keer, en de lijsten lopen uit elkaar.
  Omdat we het assortiment flink aan het vernieuwen zijn, weegt dat extra zwaar.
- Het initiatief van SpeelotheekSoftware, waarvoor wij de pilot-speelotheek waren, is gestopt.

## 2. Uitgangspunten

**Omvang**

| | Aantal |
|---|---|
| Speelgoed | ca. 100–250 stuks |
| Leden (gezinnen) | ca. 30 |
| Uitleenvrijwilligers | 8; leden pakken zelf speelgoed en komen langs bij de vrijwilliger, die de uitlening op een laptop invoert |
| Openingen | wekelijks, zaterdagochtend |

**Eisen**

1. **Eenvoudig.** Een kleine database met eenvoudige handelingen en een website.
2. **Goedkoop.** Hosting in de orde van enkele euro's per maand.
3. **Gegevens in de EU,** in verband met de AVG: we bewaren namen, adressen en telefoonnummers.
4. **Geen lock-in.** We moeten zonder hulp van één leverancier kunnen verhuizen of stoppen.
5. **Betrouwbaar.** Telefonische support is niet nodig.
6. **Beheerbaar zonder ontwikkelaar of AI.** Na de bouwfase moet het onderhoud te doen zijn zonder
   grote aanpassingen, zonder vaste ontwikkelaar en zonder doorlopend abonnement op een AI-assistent.
7. **Eén bron voor het speelgoed.** Het assortiment staat in één database, die zowel het
   uitlenen als het overzicht op de website bedient. Speelgoed toevoegen, wijzigen of afvoeren
   gebeurt op één plek en is meteen overal zichtbaar.
8. **Open, zonder geheimhouding als beveiliging.** De code is openbaar; de beveiliging hangt niet af
   van geheimhouding ervan. Geheimen (wachtwoorden, databasegegevens) staan alleen in de
   instellingen op de server, en echte ledengegevens komen nooit in GitHub.

## 3. Overwogen oplossingen

| Optie | Oordeel | Reden |
|---|---|---|
| Google Sheet verbeteren, of een Google Apps Script-app erop | ❌ Afgevallen | We willen juist van de Sheet af |
| WordPress + plugins (huidige site) | ❌ Afgevallen | Veel onderhoud, groot doelwit voor aanvallen, webwinkel is geen uitleensysteem |
| SpeelotheekSoftware | ❌ Vervallen | Initiatief gestopt |
| Lend Engine (kant-en-klaar pakket voor uitleenbibliotheken, VK) | ⏸ Optie, niet uitgewerkt | Kort bekeken; lijkt veel werk om geschikt te maken. Kosten, Nederlandse taal en dataopslag niet onderzocht |
| Eigen app in Python | ❌ Afgevallen | Draait niet op goedkope standaardhosting (bij Cloud86 pas vanaf een VPS van ca. €205/maand) |
| **Eigen app in PHP + MySQL op gedeelde webhosting** | ✅ **Voorstel** | Zie hieronder |

**Waarom PHP + MySQL**

- Draait bij vrijwel elke hoster, ook in de goedkoopste pakketten. Daardoor is verhuizen eenvoudig.
- Geen frameworks en geen externe codepakketten. Er hoeft dus niets bijgehouden te worden behalve
  PHP zelf, en dat doet de hoster.
- Kleine, leesbare code: de proefversie is ca. 2.400 regels, inclusief website, beheer en tests.
- PHP en MySQL zijn gangbaar: veel vrijwilligers en freelancers kennen het.

**Het belangrijkste nadeel** is dat het maatwerk is. De kennis zit bij weinig mensen. Dat vangen we
op met eenvoud, automatische tests en een onderhoudshandleiding (zie §8).

## 4. Opbouw van de oplossing

```mermaid
flowchart LR
    B[Bezoekers] -->|website| S
    V[8 uitleenvrijwilligers] -->|/beheer/, met inlog| S
    subgraph H[Webhosting in de EU]
      S[PHP-applicatie] --> D[(MySQL-database)]
      S --> F[Foto's]
    end
    G[GitHub: code en documentatie] -->|nieuwe versie online zetten| S
    H -->|back-up| K[Eigen back-up op tweede plek]
```

- **Eén applicatie** voor de publieke website én het beheer. Wat je in het beheer aanpast, staat
  meteen op de website.
- **Database (MySQL/MariaDB)** met speelgoed, leden, uitleningen, nieuws en agenda.
- **Foto's** als bestanden op de server, automatisch verkleind bij het uploaden.
- **GitHub** bewaart de code, de geschiedenis van alle wijzigingen en deze documentatie.
- **Proberen zonder installatie:** via GitHub Codespaces draait een testversie in de browser.
- **Instellingen en wachtwoorden** staan in een apart bestand op de server, niet in GitHub.

## 5. Hosting

Alle drie de kandidaten zijn geschikt: PHP 8, MySQL, data in de EU, met dagelijkse back-ups. Het
verschil is klein.

| | Cloud86 Start | Hetzner Webhosting S | netcup Webhosting 1000 |
|---|---|---|---|
| Land datacenter | Nederland (Groningen) | Duitsland / Finland | Duitsland / Oostenrijk |
| Prijs per jaar (indicatie) | €35,40 in het eerste jaar, €47,40 vanaf jaar 2 (12 maanden; excl. btw — incl. 21% btw: €42,83 resp. €57,35) | ca. €20–23 + €8 eenmalig | ca. €27, inclusief domein |
| SSH-toegang | ✅ | ❌ | ✅ |
| Beheeromgeving | Plesk (gebruiksvriendelijk) | konsoleH | WCP (wat stroever) |
| Domeinnaam | apart | apart (ca. €10–15/jaar) | inbegrepen |

Prijzen komen uit vergelijkingssites en moeten op de sites van de hosters zelf gecontroleerd
worden. Bij Cloud86 zijn de genoemde prijzen bevestigd excl. btw (vermeld op cloud86.io); voor
de andere twee is dit niet apart geverifieerd.

**Advies:** begin bij **Cloud86 Start** met de **proefperiode van 30 dagen**. Let op: dit gaat
na die 30 dagen automatisch over in een **jaarcontract dat niet tussentijds opzegbaar is**
(€35,40 in het eerste jaar). Wil je niet doorgaan, dan moet dat dus binnen die 30 dagen geregeld
zijn. Cloud86 heeft SSH en Plesk, en de installatie-instructies zijn daarop afgestemd. Valt het
tegen, dan is Hetzner het alternatief.

Bij het bestellen vraagt Cloud86 om een domeinnaam: kies daar "een domein dat ik al heb" en vul
`speelotheekmm.com` in. Dat hoeft niet meteen verhuisd te worden (dat kan later via "Mijn
Cloud86") — de echte verhuizing van het domein is pas stap 5 in het stappenplan.

**Wat we in de proefmaand controleren** (dit kon niet op afstand worden nagegaan):

- [ ] De webmap (document root) is in te stellen op de map `public/`.
- [ ] PHP 8.1 of nieuwer beschikbaar, en zelf te kiezen.
- [ ] `.htaccess` wordt gerespecteerd (afscherming van mappen).
- [ ] Database aanmaken en importeren via phpMyAdmin werkt.
- [ ] SSH werkt, en het importscript van de oude site draait.
- [ ] Back-ups: wat wordt er bewaard, hoe lang, en hoe zet je iets terug?
- [ ] HTTPS via Let's Encrypt werkt.
- [ ] Verwerkersovereenkomst (AVG) is beschikbaar.
- [ ] Geplande taken (cronjobs) zijn mogelijk (voor [issue #2](https://github.com/jeroenjac/spel/issues/2)).
- [ ] Mail versturen vanaf ons eigen domein werkt, met SPF/DKIM (voor [issue #2](https://github.com/jeroenjac/spel/issues/2)).
- [ ] Uploadlimiet en geheugenlimiet van PHP zijn voldoende voor foto's (voor [issue #1](https://github.com/jeroenjac/spel/issues/1)).
- [ ] Plesk heeft de Git-extensie (voor deployen vanaf GitHub naar live, zie "Deployment" hieronder).

**Domeinnaam:** `speelotheekmm.com` staat nu bij WordPress.com en moet verhuisd worden.

### Deployment: van GitHub naar live

Zodra er getest en gevalideerd wordt op de Cloud86-versie zelf (in plaats van op tijdelijke
Codespaces), moet duidelijk zijn hoe code van GitHub naar de live site komt.

**Voorstel:** Plesk's ingebouwde Git-extensie koppelen aan de branch `main`: elke keer dat
`main` wordt bijgewerkt, haalt Plesk de nieuwste versie op (`git pull`), handmatig via een knop
of automatisch via een webhook. Er is geen aparte build-stap nodig (geen Node/Composer), dus een
`git pull` is voldoende om live te zetten.

Dit is veilig omdat `config.php` (wachtwoorden) en `public/uploads/` (geüploade foto's) beide
buiten git staan (`.gitignore`) — een `git pull` op de server raakt die dus nooit.

**Nog open:**
- Heeft het gekozen Cloud86-pakket de Git-extensie in Plesk?
- Handmatig of automatisch deployen? Automatisch sluit aan bij de bestaande afspraak dat een
  push naar `main` al expliciete goedkeuring vereist; in de eerste, kwetsbare fase kan een
  handmatige deploy-knop als extra buffer dienen.
- De MySQL-database en `config.php` op de server zelf moeten één keer handmatig worden
  aangemaakt (bewust buiten git gehouden) — eenmalig werk zodra het account er is.

## 6. Niet-functionele eisen

| Onderwerp | Eis |
|---|---|
| **Beveiliging** | Persoonlijke accounts per beheerder, wachtwoorden versleuteld opgeslagen, blokkade na herhaald mislukte inlogpogingen, sessie verloopt na inactiviteit. Alleen HTTPS. Beveiligingsheaders. Bescherming tegen de bekende webaanvallen (CSRF, XSS, SQL-injectie). In de uploadmap kan geen code worden uitgevoerd. |
| **Openheid** | De code staat openbaar op GitHub. Wachtwoorden en databasegegevens staan alleen in de instellingen op de server, nooit in GitHub. Echte ledengegevens komen nooit in GitHub, tests of voorbeelddata. GitHub controleert de repository automatisch op per ongeluk meegestuurde wachtwoorden en sleutels. |
| **Privacy (AVG)** | Ledengegevens alleen zichtbaar in het beheer, nooit op de website. Data in de EU. Verwerkersovereenkomst met de hoster. Vastleggen wie wat wijzigt. Leden kunnen verwijderd worden. Geen echte ledengegevens in GitHub, tests of testomgevingen. |
| **Beschikbaarheid** | Geen harde eis: als de site een uur plat ligt, is dat vervelend maar niet ernstig. Wel binnen een dag merken én oplossen. |
| **Back-up en herstel** | Dagelijks bij de hoster, plus wekelijks een eigen kopie (database + foto's) op een tweede plek. Maximaal een week gegevens kwijt. Herstelprocedure beschreven en minstens één keer geoefend. |
| **Prestaties** | Pagina's binnen 1 seconde; ruim voldoende bij deze omvang. |
| **Onderhoudbaarheid** | Geen externe codepakketten. Automatische tests bij elke wijziging en maandelijks. Onderhoudshandleiding in gewone taal. |
| **Overdraagbaarheid** | Alleen standaard PHP en MySQL. Verhuizen naar een andere hoster binnen een dagdeel. |
| **Gebruik** | Werkt in een gewone browser op pc, tablet en telefoon. Nederlandse taal. |

## 7. Openstaande IT-punten

Uit een kritische review van de proefversie. Staat niet meer in dit document, maar als issues in
GitHub, met het label `technisch` en, voor de 5 punten die vóór livegang klaar moeten zijn, ook
het label `kritiek`:

- 📋 Alle issues: https://github.com/jeroenjac/spel/issues
- 🔴 Kritiek, vóór livegang (milestone "testversie online"): https://github.com/jeroenjac/spel/milestone/1

## 8. Beheer en onderhoud na de bouw

| Wat | Hoe vaak | Wie |
|---|---|---|
| Beveiligingsupdates van server, webserver en database | doorlopend | hoster (automatisch) |
| Automatische tests op nieuwe PHP-versies | maandelijks + bij elke wijziging | GitHub (automatisch, mailt bij een fout) |
| Controleren of de eigen back-up er is | maandelijks | beheerder |
| Terugzetten van een back-up oefenen | jaarlijks | beheerder |
| Nieuwe PHP-versie aanzetten bij de hoster | ca. eens per 2–3 jaar | beheerder, volgens de handleiding |
| Accounts van vertrokken vrijwilligers verwijderen | bij vertrek | bestuur |
| Domeinnaam en hosting verlengen | jaarlijks | penningmeester |

Als er toch iets aangepast moet worden: een vrijwilliger met wat PHP-kennis, een freelancer voor een
paar uur, of een AI-assistent met de foutmelding van de tests erbij. Omdat de code klein is en de tests
laten zien of alles nog werkt, is dat overzichtelijk werk.

## 9. Functioneel ontwerp (nog te doen)

Dit deel werken we uit op basis van onze huidige Google Sheet en werkwijze. Onderwerpen:

- **Werkwijze aan de uitleen:** uitlenen, terugbrengen, controleren op onderdelen, verlengen.
- **Leden en abonnementen:** jaarabonnement €35, vrijwilligers €20, instellingen €40; elk een jaar
  geldig.
- **Regels:** maximaal 3 stuks per gezin, 8 voor scholen, instellingen en gastouders; boete €0,50 per
  stuk per week te laat; schadevergoeding 25–50% van de nieuwwaarde.
- **Beheerders en rechten:** wie mag wat?
- **Website:** welke pagina's, en welke teksten moeten via het beheer te bewerken zijn?
- **E-mail:** herinneringen bij te laat terugbrengen?
- **Gegevens overzetten** uit de Google Sheet en de oude website, en die samenvoegen tot één
  assortiment. Daarbij moeten we bepalen welke bron leidend is bij verschillen, en hoe we stukken in
  beide lijsten aan elkaar koppelen (bijvoorbeeld via de speelgoedcode).

De tarieven en regels hierboven komen van de huidige website en moeten bevestigd worden.

## 10. Feature-backlog

De backlog staat niet meer in dit document, maar in **GitHub Issues** van deze repository, met
een **Project-bord** erbovenop om te prioriteren:

- 📋 Alle wensen: https://github.com/jeroenjac/spel/issues
- 🗂️ Prioriteiten/bord: https://github.com/jeroenjac/spel/projects

Elk issue heeft een label voor het soort (`functioneel` of `technisch`) en bevat, waar van
toepassing, de gevolgen voor het ontwerp die eerder in dit document stonden.

Twee ideeën die verder vooruitkijken dan de rest van de backlog, en daarom (nog) geen issue zijn,
staan in een aparte pagina: [`TOEKOMSTVISIE.md`](TOEKOMSTVISIE.md).

## 11. Planning

| Fase | Inhoud | Status |
|---|---|---|
| 0. Proefversie | Laten zien wat kan; website en beheer in PHP | ✅ Klaar |
| 1. Technisch ontwerp | Dit document, besluit over techniek en hosting | 🔄 Nu |
| 2. Proefmaand hosting | Checklist §5 afwerken, hoster kiezen | ⏳ |
| 3. Functioneel ontwerp | §9 en §10 uitwerken met Google Sheet en werkwijze | ⏳ |
| 4. IT-basis bouwen | Punten 1–7 uit §7, onderhoudshandleiding | ⏳ |
| 5. Functies bouwen | Volgens het functioneel ontwerp, in kleine stappen | ⏳ |
| 6. Overstap | Gegevens overzetten, domein verhuizen, uitleenvrijwilligers instrueren | ⏳ |

Bij elke fase geldt: eerst een plan afstemmen, dan pas bouwen.

Een uitgewerkt stappenplan voor de overstap, en de keuze welke persoonsgegevens in het systeem
komen, staan in [Werkwijze, persoonsgegevens en stappenplan](WERKWIJZE-EN-STAPPENPLAN.md).

## 12. Besluiten voor het bestuur

1. Akkoord met een eigen systeem in PHP + MySQL op gedeelde hosting (§3)?
2. Akkoord met Cloud86 Start (§5)? Let op: na de proefperiode van 30 dagen volgt automatisch een
   niet-opzegbaar jaarcontract van €35,40 (eerste jaar), tenzij binnen die 30 dagen wordt
   opgezegd.
3. Wie wordt eigenaar van de hosting, de domeinnaam en het GitHub-account? Bij voorkeur
   een account van de vereniging, niet van één persoon.
4. Wie (minimaal twee mensen) wordt technisch aanspreekpunt en leert het onderhoud?
5. Lend Engine verder onderzoeken, of definitief laten vallen?
6. Akkoord met inloggen via Google voor beheerders ([issue #3](https://github.com/jeroenjac/spel/issues/3))?
   Hebben alle beheerders een Google-account, of willen we dat juist niet?
7. Akkoord met de voorgestelde prioriteiten in de backlog (zie [Issues](https://github.com/jeroenjac/spel/issues)
   en het [Project-bord](https://github.com/jeroenjac/spel/projects))?
8. Verkenning van lagere bankkosten (zie [`TOEKOMSTVISIE.md`](TOEKOMSTVISIE.md), B9): de nieuwe penningmeester haalt eerst op wat al is
   uitgezocht. Daarna bepalen of het de moeite waard is.

## Bijlage: begrippen

| Begrip | Betekenis |
|---|---|
| **PHP** | Programmeertaal voor websites; ook WordPress is erin geschreven |
| **MySQL / MariaDB** | Database waarin de gegevens staan |
| **Gedeelde webhosting** | Een plek op een server van een hoster, die het onderhoud van de server doet |
| **Uitleenvrijwilliger** | Vrijwilliger die uitleningen op de laptop invoert; heeft daarvoor een account voor het beheer (in dit document ook "beheerder") |
| **KYC** | *Know your customer*: de controles die banken verplicht doen naar wie een rekening heeft en wie erachter zit |
| **PWA** | Een website die je als app op je telefoon kunt installeren, met eigen icoon en schermvullend |
| **VPS** | Een eigen virtuele server, die je zelf moet bijhouden; voor ons niet nodig |
| **GitHub** | Website waar de code en de documentatie bewaard worden, met alle wijzigingen |
| **Codespaces** | Een testcomputer in de browser, via GitHub |
| **SSH** | Toegang tot de server via commando's; handig, niet noodzakelijk |
| **Document root / webmap** | De map op de server die vanaf internet bereikbaar is |
| **CSRF, XSS** | Bekende aanvallen op websites waartegen de app beschermd is |
| **AVG** | Algemene verordening gegevensbescherming (privacywet) |
| **OpenID Connect** | Standaard waarmee je inlogt via een bestaand account, zoals "Inloggen met Google" |
| **Cronjob / geplande taak** | Een taak die de server automatisch op vaste tijden uitvoert |
| **SPF / DKIM** | Instellingen bij het domein die laten zien dat mail echt van ons komt, zodat die niet in de spam belandt |
| **API** | Een koppeling waarmee twee systemen automatisch gegevens uitwisselen |
