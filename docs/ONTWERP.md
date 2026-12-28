# Ontwerp: website en uitleensysteem Speel-o-theek Maarn-Maarsbergen

| | |
|---|---|
| **Status** | Concept, ter bespreking in het bestuur |
| **Versie** | 0.5, 28 december 2026 |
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

Alle drie de kandidaten zijn geschikt: PHP 8, MySQL, data in de EU, maandelijks opzegbaar, met
dagelijkse back-ups. Het verschil is klein.

| | Cloud86 Start | Hetzner Webhosting S | netcup Webhosting 1000 |
|---|---|---|---|
| Land datacenter | Nederland (Groningen) | Duitsland / Finland | Duitsland / Oostenrijk |
| Prijs per jaar (indicatie) | ca. €47 maandelijks, ca. €23 bij 3 jaar vooruit | ca. €20–23 + €8 eenmalig | ca. €27, inclusief domein |
| SSH-toegang | ✅ | ❌ | ✅ |
| Beheeromgeving | Plesk (gebruiksvriendelijk) | konsoleH | WCP (wat stroever) |
| Domeinnaam | apart | apart (ca. €10–15/jaar) | inbegrepen |

Prijzen komen uit vergelijkingssites en moeten op de sites van de hosters zelf gecontroleerd
worden. Alle prijzen excl. btw, tenzij anders vermeld.

**Advies:** begin met **een proefmaand bij Cloud86 Start**. Het is maandelijks opzegbaar, heeft SSH
en Plesk, en de installatie-instructies zijn daarop afgestemd. Valt het tegen, dan is Hetzner het
alternatief.

**Wat we in de proefmaand controleren** (dit kon niet op afstand worden nagegaan):

- [ ] De webmap (document root) is in te stellen op de map `public/`.
- [ ] PHP 8.1 of nieuwer beschikbaar, en zelf te kiezen.
- [ ] `.htaccess` wordt gerespecteerd (afscherming van mappen).
- [ ] Database aanmaken en importeren via phpMyAdmin werkt.
- [ ] SSH werkt, en het importscript van de oude site draait.
- [ ] Back-ups: wat wordt er bewaard, hoe lang, en hoe zet je iets terug?
- [ ] HTTPS via Let's Encrypt werkt.
- [ ] Verwerkersovereenkomst (AVG) is beschikbaar.
- [ ] Geplande taken (cronjobs) zijn mogelijk (voor B4).
- [ ] Mail versturen vanaf ons eigen domein werkt, met SPF/DKIM (voor B4).
- [ ] Uploadlimiet en geheugenlimiet van PHP zijn voldoende voor foto's (voor B6).

**Domeinnaam:** `speelotheekmm.com` staat nu bij WordPress.com en moet verhuisd worden.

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

Uit een kritische review van de proefversie. Punten 1–5 moeten opgelost zijn vóór livegang.

| # | Punt | Ernst | Wat er nodig is |
|---|---|---|---|
| 1 | Database-wijzigingen niet veilig: het enige script wist alle tabellen | 🔴 | Genummerde wijzigingsscripts die één keer en in volgorde draaien; wis-commando weigert op de live-server |
| 2 | Eén gedeeld wachtwoord, onbeperkt proberen, sessie verloopt niet | 🔴 | Persoonlijke accounts, versleutelde wachtwoorden, blokkade, time-out; eventueel tweestapsverificatie |
| 3 | Geen foutafhandeling en geen bewaking | 🔴 | Nette foutpagina's, logbestand, gratis uptime-check die mailt |
| 4 | Veiligheid hangt af van de instelling van de webmap bij de hoster | 🔴 | Controleren in de proefmaand; app ook veilig maken als het niet kan |
| 5 | Geen eigen back-up, herstel nooit geoefend | 🔴 | Wekelijkse eigen back-up, herstelprocedure, één keer oefenen |
| 6 | Online zetten is handwerk, geen testsite | 🟠 | Vaste procedure vanuit GitHub, terug naar vorige versie mogelijk, apart testadres |
| 7 | Tests draaien niet automatisch | 🟠 | Automatische tests op GitHub op alle ondersteunde PHP-versies |
| 8 | Lokaal SQLite, online MySQL | 🟠 | Overwegen: ook in de testomgeving MySQL |
| 9 | HTTPS niet afgedwongen, geen beveiligingsheaders | 🟠 | Toevoegen |
| 10 | AVG: geen vastlegging van wijzigingen, geen verwerkersovereenkomst | 🟠 | Toevoegen en regelen |
| 11 | Kennis bij weinig mensen | 🟠 | Eenvoud houden, onderhoudshandleiding, minstens twee mensen ingewerkt |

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

Lijst van gewenste functies en wensen. De prioriteiten zijn een eerste voorstel. Het ontwerp houdt
alvast rekening met alle items, zodat ze later toe te voegen zijn zonder grote aanpassingen.

| # | Functie / wens | Soort | Prioriteit (voorstel) | Status |
|---|---|---|---|---|
| B1 | Eén assortiment voor uitlenen en website | Functioneel | Hoog | In proefversie aanwezig |
| B2 | Echt veilig inloggen, eventueel via een bestaande inlogdienst | Technisch | Hoog, vóór livegang | Open, keuze nodig |
| B3 | Statistieken: welk speelgoed wordt vaak en hoe lang uitgeleend | Functioneel | Laag, maar gegevens vanaf dag 1 bewaren | Concept in proefversie (met verzonnen gegevens) |
| B4 | Automatische e-mailherinneringen als iemand speelgoed lang heeft | Functioneel | Midden | Open |
| B5 | Nieuw speelgoed promoten op de website en via de maillijst (Laposta) en andere kanalen | Functioneel | Midden | Open |
| B6 | Nieuw speelgoed eenvoudig toevoegen, met foto's, ook direct met de camera van een mobiel | Functioneel | Hoog, i.v.m. vernieuwing assortiment | Deels in proefversie |
| B7 | Korte feedback van het lid bij het inleveren, zichtbaar in de statistieken | Functioneel | Midden; vroeg beginnen, want het wordt pas waardevol als er veel is verzameld | Open |
| B8 | Stip op de horizon: een uitleen-app voor uitleenvrijwilligers | Functioneel / technisch | Lange termijn, pas als de rest op orde is | Idee |
| B9 | Ander betaalmodel met minder of geen geldstromen (bijv. punten of eenmalig betalen), zodat de hoge bankkosten omlaag kunnen | Bedrijfsmodel | Verkennen; eerst uitzoeken buiten de techniek | Idee |
| B10 | Opmerkingen bij inleveren, gekoppeld aan speelgoed en/of lid, met status open/afgehandeld | Functioneel | Midden; nuttig zodra er meer dan incidenteel iets misgaat | Idee |

### Gevolgen voor het ontwerp

**B2. Veilig inloggen** (hangt samen met IT-punt 2 in §7)

| Optie | Voordelen | Nadelen |
|---|---|---|
| **Inloggen met Google** (OpenID Connect), alleen voor e-mailadressen die we in het beheer toelaten | Geen wachtwoorden bij ons opgeslagen; tweestapsverificatie, blokkades en "wachtwoord vergeten" regelt Google; beheerders kennen het | Elke beheerder heeft een Google-account nodig; afhankelijk van Google; iets meer code, die precies goed moet zijn |
| **Eigen accounts met tweestapsverificatie** (wachtwoord + code uit een authenticator-app) | Geen externe partij nodig | Wij zijn verantwoordelijk voor wachtwoorden, blokkades en herstel bij een verloren telefoon |
| **Inloglink per e-mail** (geen wachtwoord, een eenmalige link) | Eenvoudig voor gebruikers | Zo veilig als de mailbox van de beheerder; vereist betrouwbaar mail versturen (zie B4) |

Advies: **inloggen met Google**, met de lijst van toegelaten beheerders in onze eigen database. Zo
kunnen we later van inlogdienst wisselen zonder dat de rest verandert (geen lock-in). Onafhankelijk
van de keuze: ook een extra afscherming van `/beheer/` via de hoster overwegen. Besluit nodig in §12.

**B3. Statistieken**
- Uitleningen worden nooit gewist maar bewaard als geschiedenis; daaruit volgen aantallen en
  uitleenduur per stuk speelgoed, per categorie en per periode.
- AVG: na een bewaartermijn (bijvoorbeeld 2 jaar) wordt de koppeling met het lid weggehaald. De
  statistiek per speelgoed blijft, zonder te weten wie het leende.

**B4. E-mailherinneringen**
- Vereist een **geplande taak** (cronjob) bij de hoster die dagelijks controleert wat te laat is, en
  **betrouwbaar mail versturen** vanaf ons eigen domein (SPF/DKIM ingesteld, anders belandt het in
  de spam).
- Leden hebben een e-mailadres nodig en moeten weten dat ze herinneringen krijgen.
- Vastleggen welke herinnering wanneer is verstuurd, zodat niemand dubbele mails krijgt.

**B5. Nieuw speelgoed promoten**
- Elk stuk speelgoed krijgt een datum "toegevoegd op"; de website toont dan automatisch een blok
  "Nieuw binnen".
- Voor Laposta: eerst eenvoudig, met een knop die een kant-en-klaar blok met het nieuwe speelgoed
  (titel, foto, link) maakt om in een Laposta-mailing te plakken. Laposta heeft ook een API; of
  automatisch koppelen de moeite waard is, zoeken we later uit. Een koppeling met Laposta mag nooit
  nodig zijn om de site te laten werken.
- Elke speelgoedpagina krijgt een nette voorbeeldweergave (titel, foto) bij delen via WhatsApp of
  Facebook.

**B6. Nieuw speelgoed eenvoudig toevoegen**
- Het beheer moet goed werken op een telefoon. Een foto-knop opent op een mobiel direct de camera.
- Foto's van telefoons zijn groot (vaak 3–10 MB). Ze worden al in de browser verkleind vóór het
  uploaden, zodat de uploadlimiet en het geheugen van goedkope hosting geen probleem zijn.
- Meerdere foto's per stuk speelgoed (bijvoorbeeld het spel en de onderdelen); dat vraagt een
  aparte fototabel in de database.
- Automatisch voorstel voor de volgende vrije speelgoedcode per categorie.

**B7. Feedback bij het inleveren**

Doel: naast *hoe vaak* en *hoe lang* ook weten *hoe het bevalt*, als hulp bij aanschaffen,
afvoeren en het juist indelen van speelgoed.

- **Bij het invoeren, in één tik.** Bij het terugbrengen vraagt de uitleenvrijwilliger "Hoe vond je
  het?" en kiest een van drie smileys: 😀 leuk, 😐 gaat wel, 😞 viel tegen. Altijd over te slaan,
  zodat het niemand ophoudt.
- **Optioneel een paar vaste kenmerken** om aan te vinken, bijvoorbeeld: *veel mee gespeeld*,
  *te moeilijk*, *te makkelijk*, *leeftijd klopt niet*, *lastig compleet te houden*. Vaste keuzes
  zijn sneller dan typen en goed te tellen.
- **Optioneel een korte opmerking** (max. ca. 200 tekens). Afspraak voor de uitleenvrijwilligers: geen namen
  of andere persoonsgegevens noteren.
- **In de statistieken** per stuk speelgoed: aantal reacties, verdeling van de smileys, de meest
  gekozen kenmerken en de laatste opmerkingen. Plus een lijst "valt vaak tegen" als signaal voor
  de collectiebeheerder.
- **Bijvangst:** "leeftijd klopt niet" en "te moeilijk/makkelijk" helpen de ontbrekende
  leeftijdsindicaties in de catalogus in te vullen.
- **Privacy:** de feedback hoort bij het speelgoed, niet bij het lid. Bij het loskoppelen van de
  uitleengeschiedenis (B3) blijft de feedback anoniem bewaard.
- **In de database:** een aparte tabel met per teruggebrachte uitlening de smiley, de kenmerken
  en de opmerking. De lijst met kenmerken is in het beheer aan te passen.
- **Later mogelijk:** leden geven zelf feedback via een link in een bedankmail (vraagt B4), of
  een badge "favoriet" op de website, alleen op basis van de totalen.
- **Past in stap 3** van het stappenplan (uitleensysteem vervangen), omdat het onderdeel is van
  het terugbrengen.

**B8. Uitleen-app (stip op de horizon)**

- **Doel:** uitlenen voelt als een echte app op telefoon of tablet: eigen icoon, schermvullend,
  snel, met de camera. In eerste instantie voor uitleenvrijwilligers; voor leden eventueel later.
- **Eerste stap: een installeerbare web-app (PWA)** op de huidige techniek en hosting. Geen
  app-winkel, geen ontwikkelaarsaccount, geen tweede systeem om te onderhouden.
- **Pas als dat tegenvalt** (zorg: een web-app "voelt nep") een echte app uit de app-winkels. Dat
  kost meer: bij Apple ca. €99 per jaar, een keuring bij elke update en meer onderhoud. Dat botst
  met de wens om zonder vaste ontwikkelaar te kunnen beheren.
- **Gevolg voor de keuzes nu:** geen. Wat een app later nodig heeft, doen we al: HTTPS, een beheer
  dat goed werkt op een telefoon (B6), veilig inloggen (B2) en de logica los van de pagina's.
- Geen stap in het stappenplan: dit komt pas na stap 5.

**B9. Minder geldstromen, lagere bankkosten**

*Aanleiding:* de bankkosten zijn een relatief groot deel van de begroting, onder meer door de
verplichte controles (KYC) die banken bij verenigingen moeten doen. Het probleem zit in de **vaste
kosten van het aanhouden van de rekening**, niet in de transactiekosten.

*Huidige situatie:* een bankrekening met een klein pinapparaat. Abonnementen en soms een kleine
boete worden ter plekke gepind. Dat werkt goed.

*Idee:* kijken of het met minder bankzaken kan, of zelfs zonder eigen rekening. Dit is vooral een
vraag over het bedrijfsmodel; techniek kan het wel mogelijk maken.

*Beperking:* waarschijnlijk is een eigen rekening nodig zolang de speelotheek zelf kosten
betaalt, zoals hosting en domein. Een mogelijke uitweg is een partner die de geldzaken voor ons
doet (zie "onderdak bij een partner"). Dit is een redenering, niet uitgezocht: navragen bij de
overdracht.

*Eerste actie:* de nieuwe penningmeester haalt bij de overdracht op wat de vorige penningmeester
hierover al heeft uitgezocht.

Richtingen om te verkennen. Alleen de laatste twee pakken de vaste rekeningkosten direct aan; de
andere verminderen vooral het aantal betalingen:

| Richting | Wat het is | Wat het oplost | Kanttekening |
|---|---|---|---|
| **Eén betaling per jaar** | Alleen het jaarabonnement; geen losse bedragen voor boetes of schade | Veel minder kleine betalingen | Rekening blijft nodig |
| **Puntensysteem / strippenkaart** | Eenmalig of jaarlijks tegoed; het systeem houdt per lid de punten bij | Geen afrekenen per uitlening | Het geld moet nog steeds ergens binnenkomen |
| **Boetes zonder geld** | Bij te laat: punten eraf, een herinnering, of tijdelijk niet lenen | Geen kleine boetebetalingen | Minder prikkel? Regels aanpassen |
| **Betalen in natura** | Meehelpen als vrijwilliger in plaats van contributie (bestaat deels al: €20) | Minder betalingen | Niet voor iedereen |
| **Volledig gratis lidmaatschap** | Financiering via subsidie, fondsen of sponsoring | Geen betalingen van leden | Subsidie vraagt meestal ook een rekening |
| **Onderdak bij een partner** | Een andere organisatie (bijv. dorpshuis, bibliotheek, stichting) int en beheert namens ons | Mogelijk geen eigen rekening nodig | Afhankelijkheid; afspraken nodig |
| **Goedkopere bank of pakket** | Tarieven voor verenigingen vergelijken, inclusief het pinapparaat | Lagere kosten, zelfde model | Minst ingrijpend |

Een QR-code maakt betalen makkelijker, maar het geld komt dan nog steeds op een rekening
binnen. Of een vereniging zonder eigen rekening kan (of mag) werken, moet uitgezocht worden door
penningmeester en bestuur, eventueel met advies; dit document geeft daar geen oordeel over.

*Gevolg voor het ontwerp:* een puntensaldo per lid is technisch eenvoudig toe te voegen. Kiest
het bestuur voor punten, dan hoort dat bij optie C voor persoonsgegevens (een saldo per lidnummer,
geen betaalgegevens in het systeem).

**B10. Opmerkingen bij inleveren**

Doel: operationele opvolging van dingen die misgaan bij het uitlenen, zodat niets blijft liggen —
bijvoorbeeld een ontbrekend onderdeel dat een lid thuis nog gaat zoeken. Dit is iets anders dan B7:
B7 is anoniem en gaat alleen over het speelgoed (voor statistiek); deze opmerkingen horen juist wél
bij een lid en/of stuk speelgoed, en moeten actief opgevolgd worden tot ze zijn afgehandeld.

- Een opmerking kan horen bij **het speelgoed**, **het lid**, of **beide** — dus twee losse,
  optionele koppelingen in plaats van verplicht één van de twee.
- Status **open** of **afgehandeld**: bij het opzoeken van een lid zie je in één oogopslag wat nog
  openstaat, en je kunt 'm afsluiten zodra het is opgelost.
- Zichtbaar op twee plekken: op de pagina van het lid (open opmerkingen over diegene) en op de
  pagina van het speelgoed (open opmerkingen daarover).
- Ontstaat meestal bij het inleveren (bouwt voort op het huidige vrije tekstveld bij een uitlening),
  maar kan ook los worden toegevoegd.
- **Privacy:** een opmerking bij een lid is een persoonsgegeven. Bij het loskoppelen van
  uitleengeschiedenis na de bewaartermijn (zie B3) worden afgehandelde opmerkingen met een
  lid-koppeling ook verwijderd of losgekoppeld.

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
2. Akkoord met een proefmaand bij Cloud86 Start (§5)? Kosten: enkele euro's.
3. Wie wordt eigenaar van de hosting, de domeinnaam en het GitHub-account? Bij voorkeur
   een account van de vereniging, niet van één persoon.
4. Wie (minimaal twee mensen) wordt technisch aanspreekpunt en leert het onderhoud?
5. Lend Engine verder onderzoeken, of definitief laten vallen?
6. Akkoord met inloggen via Google voor beheerders (§10, B2)? Hebben alle beheerders een
   Google-account, of willen we dat juist niet?
7. Akkoord met de voorgestelde prioriteiten in de backlog (§10)?
8. Verkenning van lagere bankkosten (§10, B9): de nieuwe penningmeester haalt eerst op wat al is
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
