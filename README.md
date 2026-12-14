# 🧸 Speelotheek

_Experiment Claude Coding om een speelotheek beheer systeem te maken._

Een kleine web-app voor vrijwilligers van een speelotheek: speelgoed, leden en uitleningen bijhouden.

![Overzicht](docs/overzicht.png)

## Wat kan het?

- **Overzicht**: wat is te laat, wat moet deze week terug (met telefoon/e-mail erbij om te bellen of mailen)
- **Speelgoed**: catalogus met code, categorie, leeftijd en onderdelenlijst; zoeken en filteren op "beschikbaar"
- **Leden**: gezinnen met contactgegevens, actief/inactief, uitleenhistorie
- **Uitlenen / terugbrengen / verlengen**: bij terugbrengen verschijnt de onderdelenlijst als checklist;
  incompleet teruggebracht speelgoed kan direct op "in reparatie" gezet worden

## Starten

```bash
python3 -m venv .venv
source .venv/bin/activate
pip install --upgrade pip      # oude pip (bv. macOS Python 3.9) kan dit project niet installeren
pip install -e ".[dev]"

flask --app speelotheek init-db --demo   # LET OP: wist bestaande data. Laat --demo weg voor een lege database
flask --app speelotheek run --debug       # http://localhost:5000
```

Tests: `pytest`

## Instellingen (omgevingsvariabelen)

| Variabele | Betekenis | Standaard |
|---|---|---|
| `SPEELOTHEEK_PASSWORD` | Gedeeld wachtwoord voor vrijwilligers. Leeg = geen login. | leeg |
| `SPEELOTHEEK_LOAN_DAYS` | Uitleentermijn in dagen | 21 |
| `SECRET_KEY` | Flask-sessiesleutel; **zet een willekeurige waarde in productie** | `dev` |

De database is één SQLite-bestand in `instance/speelotheek.sqlite`. Back-up = dat bestand kopiëren.

## Opbouw

```
speelotheek/
  __init__.py     app-factory en instellingen
  schema.sql      database (members, toys, loans)
  db.py           databaseverbinding + `init-db` commando
  auth.py         eenvoudige login met gedeeld wachtwoord
  dashboard.py    overzichtspagina
  toys.py         speelgoed
  members.py      leden
  loans.py        uitlenen, terugbrengen, verlengen
  templates/      Jinja-pagina's
  static/         CSS
tests/            pytest
```
