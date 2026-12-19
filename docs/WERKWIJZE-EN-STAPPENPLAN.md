# Werkwijze, persoonsgegevens en stappenplan

| | |
|---|---|
| **Status** | Concept, ter bespreking in het bestuur |
| **Versie** | 0.1, 19 december 2026 |
| **Opgesteld door** | Claude (AI-assistent), in opdracht van een bestuurslid |
| **Hoort bij** | [Ontwerpdocument](ONTWERP.md) |

Dit document heeft twee delen:

- **Deel A: hoe werkt een speelotheek?** Wie doet wat, welke gegevens zijn daarvoor nodig, en
  welke persoonsgegevens zetten we wel of niet in het nieuwe systeem.
- **Deel B: stappenplan.** In welke volgorde gaan we van de huidige situatie (WordPress + Google Sheet)
  naar het nieuwe systeem.

---

# Deel A: functionele architectuur

## A1. Wie is betrokken?

| Rol | Wie | Wat doen ze |
|---|---|---|
| **Lid** | Ca. 30 gezinnen, plus scholen, instellingen en gastouders | Lenen speelgoed, betalen een jaarabonnement |
| **Bezoeker van de website** | Iedereen | Bekijkt speelgoed, openingstijden en nieuws; wordt misschien lid |
| **Baliemedewerker** | Ca. 8 vrijwilligers | Lenen uit, nemen terug, controleren onderdelen, verlengen |
| **Collectiebeheerder** | Vrijwilliger(s) | Kopen speelgoed in, registreren, repareren, voeren af |
| **Ledenadministratie** | Secretaris / penningmeester | Schrijft leden in en uit, int contributie, boetes en schade |
| **Communicatie** | Vrijwilliger / bestuur | Website, nieuwsbrief (Laposta), social media |
| **Bestuur** | Bestuursleden | Beleid, financiën, statistieken, privacy |

## A2. Wat gebeurt er? De processen

```mermaid
flowchart LR
    subgraph Collectie
      C1[Aanschaffen] --> C2[Registreren<br>code, foto, onderdelen] --> C3[Onderhoud /<br>reparatie] --> C4[Afvoeren]
    end
    subgraph Leden
      L1[Inschrijven] --> L2[Abonnement<br>betalen / verlengen] --> L3[Uitschrijven]
    end
    subgraph Uitleen
      U1[Uitlenen] --> U2[Verlengen] --> U3[Terugbrengen<br>+ controle] --> U4[Te laat /<br>schade / boete]
    end
    subgraph Communicatie
      K1[Website:<br>catalogus, agenda, nieuws]
      K2[Nieuwsbrief<br>Laposta]
    end
    C2 --> K1
    C2 --> U1
    L1 --> U1
    U3 --> C3
```

| Proces | Kern | Gebruikt gegevens over |
|---|---|---|
| **Collectie** | Speelgoed toevoegen, bijhouden en afvoeren | Speelgoed |
| **Leden** | Inschrijven, abonnement en betaling, uitschrijven | Personen, betalingen |
| **Uitleen** | Wie heeft wat, tot wanneer, en is het compleet terug | Speelgoed, leden (alleen wie) |
| **Communicatie** | Laten zien wat er is en wanneer we open zijn | Speelgoed, agenda, nieuws; e-mailadressen (nieuwsbrief) |
| **Rapportage** | Statistieken, jaarverslag | Uitleningen, zonder namen |

## A3. Welke gegevens zijn er, en hoe gevoelig?

| Gegeven | Gevoeligheid | Waarvoor nodig |
|---|---|---|
| Speelgoed (naam, code, foto, onderdelen, categorie) | Openbaar | Catalogus, uitlenen |
| Agenda, nieuws, openingstijden | Openbaar | Website |
| Uitleningen (welk stuk, wanneer, tot wanneer, compleet?) | Intern | Uitlenen, statistieken |
| **Lidnummer** (of pasnummer) | Intern, nauwelijks herleidbaar | Uitlenen: wie heeft wat |
| **Gezinsnaam** | Persoonsgegeven | Herkennen aan de balie |
| **E-mailadres** | Persoonsgegeven | Herinneringen, contact |
| **Telefoonnummer** | Persoonsgegeven | Contact bij te laat |
| **Adres** | Persoonsgegeven | Ophalen bij niet terugbrengen (zelden) |
| **Abonnement, betalingen, boetes** | Persoonsgegeven, financieel | Ledenadministratie |
| **Gegevens over kinderen** (namen, leeftijden) | Gevoelig | Niet nodig. Niet vastleggen |

## A4. Waar staan persoonsgegevens? De keuze

Het uitlenen zelf heeft maar één ding nodig: **weten wie een stuk speelgoed heeft**. Daarvoor is een
lidnummer genoeg. De rest (naam, adres, telefoon, betalingen) is nodig voor de ledenadministratie en
voor contact als er iets misgaat. De vraag is of die gegevens in het nieuwe systeem moeten staan,
of daarbuiten.

| | **A. Alles in het systeem** | **B. Alleen lidnummer in het systeem** | **C. Lidnummer + naam + e-mail** |
|---|---|---|---|
| **In het systeem** | Naam, adres, e-mail, telefoon, abonnement | Lidnummer (eventueel voornaam of initiaal) | Lidnummer, gezinsnaam, e-mail (alleen met toestemming) |
| **Daarbuiten** (kaartenbak of ledenlijst bij de secretaris) | Niets | Naam, adres, e-mail, telefoon, abonnement, betalingen | Adres, telefoon, abonnement, betalingen |
| **Aan de balie** | Alles in één scherm | Lid noemt nummer of toont pasje | Naam zichtbaar, contact via e-mail |
| **Automatische herinneringen (B4)** | ✅ | ❌ Handmatig via kaartenbak | ✅ |
| **Gevolgen van een datalek** | Groot | Zeer klein | Beperkt |
| **AVG-werk** | Meest: verwerkersovereenkomst, beveiliging, inzage, bewaartermijnen | Minst | Gemiddeld |
| **Dubbel bijhouden** | Nee | Ja: twee lijsten, gekoppeld via lidnummer | Deels |
| **Afhankelijk van één persoon of plek** | Nee | Ja: zonder kaartenbak geen contact | Beperkt |

**Advies: optie C**, met deze afspraken:

- Het systeem bewaart alleen wat nodig is om uit te lenen en te herinneren: **lidnummer, gezinsnaam
  en e-mailadres** (dat laatste alleen als het lid daarmee instemt).
- **Adres, telefoon, abonnement en betalingen** blijven in de ledenadministratie van secretaris en
  penningmeester (kaartenbak of een eigen beveiligd bestand), gekoppeld via het lidnummer.
- **Geen gegevens over kinderen.**
- **Uitleengeschiedenis** wordt na een bewaartermijn (bijvoorbeeld 2 jaar) losgekoppeld van het lid;
  de statistiek per speelgoed blijft.
- Kiest het bestuur voor maximale terughoudendheid, dan is **optie B** goed te doen. Herinneringen
  gaan dan met de hand, en het systeem bevat vrijwel geen persoonsgegevens meer.

Onafhankelijk van de keuze:

- **Op de openbare website staan nooit persoonsgegevens.** De website toont alleen catalogus,
  agenda en nieuws. Of een stuk "uitgeleend" is, is zichtbaar; aan wie niet.
- **Laposta** bewaart de e-mailadressen van de nieuwsbrief. Dat is een aparte lijst, met aparte
  toestemming. We koppelen die niet automatisch aan de ledenlijst, zodat duidelijk blijft waar een
  lid voor heeft gekozen.
- **Eén privacyverklaring** op de website beschrijft eerlijk welke gegevens waar staan: systeem,
  ledenadministratie en Laposta. Zo is er geen schijn dat gegevens overal gedeeld worden.

## A5. Gegevens per plek (bij optie C)

| Plek | Gegevens | Wie heeft toegang | Bewaartermijn |
|---|---|---|---|
| **Website (openbaar)** | Catalogus, agenda, nieuws, beschikbaarheid | Iedereen | n.v.t. |
| **Beheer (systeem)** | Speelgoed, uitleningen, lidnummer, gezinsnaam, e-mail | 8 beheerders, met persoonlijk account | Tot uitschrijving; uitleengeschiedenis 2 jaar herleidbaar |
| **Ledenadministratie** | Adres, telefoon, abonnement, betalingen | Secretaris, penningmeester | Volgens wettelijke termijnen (financieel 7 jaar) |
| **Laposta** | E-mailadres nieuwsbrief | Communicatie | Tot afmelden |
| **GitHub** | Code en documentatie, nooit persoonsgegevens | Openbaar | n.v.t. |

## A6. Besluiten voor het bestuur (deel A)

1. Optie A, B of C voor persoonsgegevens in het systeem?
2. Waar staat de ledenadministratie (kaartenbak, beveiligd bestand), en wie beheert die?
3. Krijgen leden een lidnummer of pasje? (Nodig bij optie B en C.)
4. Bewaartermijn voor de uitleengeschiedenis: 2 jaar herleidbaar, daarna alleen statistiek?

---

# Deel B: stappenplan

## B1. Overzicht

```mermaid
flowchart LR
    S1[1. Demoversie<br>laten zien] --> S2[2. Versie<br>continu hosten]
    S2 --> S3[3. Uitleensysteem<br>vervangen]
    S3 --> S4[4. Catalogus<br>op nieuwe site]
    S4 --> S5[5. Website migreren,<br>WordPress uit]
```

| Stap | Doel | Echte persoonsgegevens? | Na deze stap |
|---|---|---|---|
| **1. Demoversie laten zien** | Feedback van bestuur en vrijwilligers | Nee, verzonnen | Wensen en besluiten bekend |
| **2. Versie continu hosten** | Altijd bereikbare testversie bij de gekozen hoster | Nee, verzonnen | Hoster gekozen, IT-basis op orde |
| **3. Uitleensysteem vervangen** | Uitlenen via het systeem in plaats van de Google Sheet | **Ja** | Google Sheet gearchiveerd |
| **4. Catalogus op de nieuwe site** | Eén assortiment: de WordPress-catalogus vervalt | Nee | Geen dubbel bijhouden meer |
| **5. Website migreren** | Hele website over, WordPress opgezegd | Nee | Eén systeem |

## B2. De stappen

### Stap 1. Demoversie uitwerken en laten zien

Via GitHub Codespaces, steeds voor een sessie van maximaal ca. 4 uur.

- Demoversie verder uitwerken op basis van de reacties op de eerste demo.
- Delen via een tijdelijke openbare link, met wachtwoord, alleen verzonnen gegevens.
- Feedback ophalen bij bestuur en een paar baliemedewerkers.
- Besluiten nemen: techniek en hosting (ontwerpdocument §12), persoonsgegevens (deel A).

**Klaar als:** het bestuur akkoord is met de richting, en de besluiten genomen zijn.

### Stap 2. Versie continu hosten

- Hostingpakket afsluiten (proefmaand), checklist uit het ontwerpdocument §5 afwerken.
- Een vast testadres, bijvoorbeeld een tijdelijk adres van de hoster of `test.` op een eigen
  domein. Het domein `speelotheekmm.com` blijft voorlopig bij WordPress.
- **IT-basis bouwen** (ontwerpdocument §7, punten 1–7): veilige database-wijzigingen, persoonlijke
  accounts en veilig inloggen, foutafhandeling en bewaking, back-ups, online zetten vanuit GitHub,
  automatische tests.
- Onderhoudshandleiding schrijven.

**Klaar als:** de testversie altijd bereikbaar is, de IT-basis af is en een terugzet-oefening gelukt is.

### Stap 3. Uitleensysteem vervangen

- Functioneel ontwerp uitleen afronden: werkwijze aan de balie, regels (maximum per gezin,
  boetes, schade), wie mag wat.
- Gekozen optie voor persoonsgegevens inbouwen (deel A).
- Gegevens overzetten uit de Google Sheet: speelgoed, leden (alleen wat we bewaren), lopende
  uitleningen.
- Beheerders inwerken: korte uitleg, een oefenmiddag.
- **Een paar weken parallel draaien**: uitlenen in het systeem, de Sheet als vangnet.
- Daarna de Google Sheet archiveren en de persoonsgegevens erin verwijderen.

**Klaar als:** alle uitleningen een maand lang alleen via het systeem gingen, zonder problemen.

**Let op:** vanaf deze stap staat het speelgoed in het nieuwe systeem én nog in WordPress. Dat is
precies het dubbele bijhouden dat we willen voorkomen. Houd de tijd tot stap 4 daarom kort, en
voeg in die periode nieuw speelgoed alleen in het nieuwe systeem toe.

### Stap 4. Catalogus op de nieuwe site

Dit kan **vóór** de complete verhuizing van de website.

- De openbare catalogus van het nieuwe systeem komt online op het testadres of een subdomein
  (bijvoorbeeld `speelgoed.speelotheekmm.com`).
- Op de huidige WordPress-site verwijst het menu-item "Speelgoed" naar die nieuwe catalogus.
- De WooCommerce-catalogus in WordPress wordt uitgezet.
- Nieuw speelgoed promoten (backlog B5) en eenvoudig toevoegen met foto's (B6) horen hier.

**Klaar als:** het speelgoed nog maar op één plek wordt bijgehouden.

### Stap 5. Website migreren, WordPress uit

- Overige pagina's, nieuws en agenda overzetten; teksten nalopen.
- Oude adressen doorsturen naar de nieuwe pagina's, zodat links en zoekmachines blijven werken.
- Domein `speelotheekmm.com` verhuizen naar de nieuwe hoster.
- Privacyverklaring publiceren (deel A).
- WordPress-abonnement opzeggen, na een laatste export als archief.

**Klaar als:** de hele site op het nieuwe systeem draait en WordPress is opgezegd.

## B3. Wanneer de IT-basis af moet zijn

De volgorde van de IT-punten volgt de risico's:

| Vóór stap | Moet af zijn | Waarom |
|---|---|---|
| 2 (continu online) | Veilig inloggen, HTTPS, foutafhandeling, beveiliging van de webmap | De site staat dan permanent op internet |
| 3 (echte ledengegevens) | Alles uit §7 van het ontwerpdocument, plus de keuze voor persoonsgegevens, verwerkersovereenkomst en privacyverklaring | Vanaf hier is er echte data om te beschermen |
| 5 (domein verhuizen) | Doorsturen van oude adressen, monitoring op het echte domein | Bezoekers en zoekmachines mogen niets merken |

## B4. Besluiten voor het bestuur (deel B)

1. Akkoord met deze volgorde, en met de catalogus (stap 4) vóór de hele website (stap 5)?
2. Wie is per stap het aanspreekpunt, en welke baliemedewerkers testen mee?
3. Hoe lang mag het parallel draaien in stap 3 duren?
