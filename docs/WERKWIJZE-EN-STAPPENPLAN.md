# Werkwijze, persoonsgegevens en stappenplan

> **Concept** · versie 0.2, 21 december 2026 · opgesteld door Claude (AI-assistent) in opdracht van een
> bestuurslid · hoort bij het [ontwerpdocument](ONTWERP.md)

**In het kort**

- 🔒 Het systeem bewaart **zo min mogelijk persoonsgegevens**: alleen wat nodig is om uit te lenen.
- 🌐 Op de **website staan nooit persoonsgegevens**.
- 🪜 We stappen over in **5 stappen**. Echte ledengegevens komen er pas in bij stap 3, als de beveiliging op orde is.

---

## A. Wie doet wat, en waar staan welke gegevens?

Zo werkt het uitlenen: leden pakken zelf speelgoed en komen langs bij de **uitleenvrijwilliger**,
die de uitlening op de laptop invoert. Uitleenvrijwilligers kunnen zelf ook lid zijn, maar dat zijn
twee aparte rollen.

```mermaid
flowchart LR
    classDef open fill:#e3f4ea,stroke:#1e6b3c,color:#1e3d2a
    classDef intern fill:#fdecd8,stroke:#9a4a00,color:#5a2c00
    classDef prive fill:#fbe3e3,stroke:#9b1c1c,color:#5c1010
    classDef rol fill:#fff,stroke:#999,color:#333

    Bezoeker([👀 Bezoeker]):::rol
    Lid([👨‍👩‍👧 Lid]):::rol
    Vrijw([🙋 Uitleenvrijwilliger]):::rol
    Admin([📒 Secretaris /<br>penningmeester]):::rol
    Comm([📣 Communicatie]):::rol

    subgraph SYS[Nieuw systeem]
      W["🌐 Website — openbaar<br>catalogus · agenda · nieuws<br>beschikbaar ja/nee"]:::open
      B["🔐 Beheer — uitleenvrijwilligers<br>speelgoed · uitleningen<br>lidnummer · gezinsnaam · e-mail"]:::intern
    end
    L["🗂️ Ledenadministratie<br>adres · telefoon<br>abonnement · betalingen"]:::prive
    N["✉️ Laposta<br>e-mail nieuwsbrief"]:::intern

    Bezoeker --> W
    Lid --> W
    Lid -- "komt langs met speelgoed,<br>noemt lidnummer" --> Vrijw -- "voert in<br>op laptop" --> B
    B --> W
    Admin --> L
    L -. alleen lidnummer .- B
    Comm --> N
```

🟢 openbaar · 🟠 intern · 🔴 persoonsgegevens die buiten het systeem blijven

### Welke persoonsgegevens in het systeem?

Voor uitlenen hoef je alleen te weten **wie** iets heeft. Daarvoor is een lidnummer genoeg.

| | **A** Alles | **B** Alleen lidnummer | ⭐ **C** Lidnummer + naam + e-mail |
|---|:---:|:---:|:---:|
| In het systeem | naam, adres, e-mail, telefoon, betalingen | lidnummer | lidnummer, gezinsnaam, e-mail* |
| In de ledenadministratie | — | al het andere | adres, telefoon, betalingen |
| Naam zien bij het invoeren | ✅ | ❌ | ✅ |
| Automatische herinneringen | ✅ | ❌ | ✅ |
| Gevolgen van een datalek | 🔴 groot | 🟢 zeer klein | 🟠 beperkt |
| Twee lijsten bijhouden | 🟢 nee | 🔴 ja | 🟠 deels |

\* alleen met toestemming van het lid. **Advies: C.** B is de meest terughoudende keuze.

**Altijd, welke optie ook:**

- 🌐 Geen persoonsgegevens op de website: wel *dat* iets is uitgeleend, niet *aan wie*.
- 🧒 Geen gegevens over kinderen.
- ✉️ Laposta blijft een aparte lijst, met eigen toestemming, niet gekoppeld aan de ledenlijst.
- ⏳ Uitleengeschiedenis na 2 jaar losgekoppeld van het lid; alleen de statistiek blijft.
- 📄 Eén privacyverklaring die eerlijk zegt wat waar staat.

---

## B. Stappenplan

```mermaid
flowchart LR
    classDef nep fill:#e5eefb,stroke:#2b4f86,color:#1b3156
    classDef echt fill:#fdecd8,stroke:#9a4a00,color:#5a2c00

    S1["1️⃣ Demo laten zien<br>Codespaces"]:::nep
    S2["2️⃣ Continu hosten<br>testadres"]:::nep
    S3["3️⃣ Uitleensysteem<br>vervangen"]:::echt
    S4["4️⃣ Catalogus op<br>nieuwe site"]:::echt
    S5["5️⃣ Website migreren<br>WordPress uit"]:::echt

    S1 -- "🔒 inloggen,<br>HTTPS, fouten" --> S2
    S2 -- "🔒 IT-basis,<br>back-up, privacy" --> S3
    S3 --> S4 --> S5
```

🔵 verzonnen gegevens · 🟠 echte gegevens · 🔒 moet af zijn voordat we verder gaan

| Stap | Wat | Klaar als |
|---|---|---|
| **1** Demo | Uitwerken, laten zien, feedback ophalen | Bestuur akkoord met richting en besluiten |
| **2** Hosten | Hoster kiezen, IT-basis bouwen, onderhoudshandleiding | Testversie altijd bereikbaar, terugzetten geoefend |
| **3** Uitleen | Gegevens uit de Sheet overzetten, uitleenvrijwilligers inwerken, paar weken parallel | Een maand alleen via het systeem; Sheet gearchiveerd |
| **4** Catalogus | Nieuwe catalogus online; WordPress-menu "Speelgoed" verwijst ernaar | Speelgoed op één plek bijgehouden |
| **5** Website | Pagina's over, oude links doorsturen, domein verhuizen | WordPress opgezegd |

> ⚠️ **Tussen stap 3 en 4** staat het speelgoed tijdelijk op twee plekken. Houd die periode kort en
> voeg nieuw speelgoed dan alleen in het nieuwe systeem toe.

---

## Besluiten voor het bestuur

1. Welke optie voor persoonsgegevens: **A, B of C**?
2. Waar staat de ledenadministratie, en wie beheert die?
3. Krijgen leden een **lidnummer of pasje**?
4. Akkoord met **2 jaar** bewaartermijn voor de uitleengeschiedenis?
5. Akkoord met de **volgorde** van het stappenplan, met de catalogus vóór de hele website?
6. Wie is per stap **aanspreekpunt**, en welke uitleenvrijwilligers testen mee?
