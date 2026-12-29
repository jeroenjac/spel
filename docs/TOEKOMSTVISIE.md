# Toekomstvisie: Speel-o-theek Maarn-Maarsbergen

| | |
|---|---|
| **Status** | Concept |
| **Versie** | 1.0, 29 december 2026 |
| **Opgesteld door** | Claude (AI-assistent), in opdracht van een bestuurslid |

Twee ideeën die verder vooruitkijken dan de rest van de backlog
([GitHub Issues](https://github.com/jeroenjac/spel/issues)), en daarom (nog) geen issue zijn. Ze
horen niet bij de eerstvolgende stappen uit [`ONTWERP.md`](ONTWERP.md), maar zijn het waard om
onderweg in het achterhoofd te houden.

---

**B8. Uitleen-app (stip op de horizon)**

- **Doel:** uitlenen voelt als een echte app op telefoon of tablet: eigen icoon, schermvullend,
  snel, met de camera. In eerste instantie voor uitleenvrijwilligers; voor leden eventueel later.
- **Eerste stap: een installeerbare web-app (PWA)** op de huidige techniek en hosting. Geen
  app-winkel, geen ontwikkelaarsaccount, geen tweede systeem om te onderhouden.
- **Pas als dat tegenvalt** (zorg: een web-app "voelt nep") een echte app uit de app-winkels. Dat
  kost meer: bij Apple ca. €99 per jaar, een keuring bij elke update en meer onderhoud. Dat botst
  met de wens om zonder vaste ontwikkelaar te kunnen beheren.
- **Gevolg voor de keuzes nu:** geen. Wat een app later nodig heeft, doen we al: HTTPS, een beheer
  dat goed werkt op een telefoon ([issue #1](https://github.com/jeroenjac/spel/issues/1)), veilig
  inloggen ([issue #3](https://github.com/jeroenjac/spel/issues/3)) en de logica los van de pagina's.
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
