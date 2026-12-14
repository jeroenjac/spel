import sqlite3
from datetime import date, timedelta

import click
from flask import current_app, g

# Datums als ISO-tekst opslaan en als datetime.date teruglezen.
sqlite3.register_adapter(date, lambda d: d.isoformat())
sqlite3.register_converter("DATE", lambda b: date.fromisoformat(b.decode()))


def get_db() -> sqlite3.Connection:
    if "db" not in g:
        g.db = sqlite3.connect(current_app.config["DATABASE"], detect_types=sqlite3.PARSE_DECLTYPES)
        g.db.row_factory = sqlite3.Row
        g.db.execute("PRAGMA foreign_keys = ON")
    return g.db


def close_db(e=None):
    db = g.pop("db", None)
    if db is not None:
        db.close()


def init_db():
    db = get_db()
    with current_app.open_resource("schema.sql") as f:
        db.executescript(f.read().decode("utf8"))


def seed_demo():
    """Vul de database met wat voorbeelddata om mee te spelen."""
    db = get_db()
    members = [
        ("Familie Jansen", "jansen@example.nl", "06-12345678", "Dorpsstraat 1"),
        ("Familie de Vries", "devries@example.nl", "06-23456789", "Kerklaan 12"),
        ("Familie El Amrani", "elamrani@example.nl", "06-34567890", "Molenweg 7"),
    ]
    db.executemany("INSERT INTO members (name, email, phone, address) VALUES (?, ?, ?, ?)", members)
    toys = [
        ("SP-001", "Houten treinset", "Bouwen & constructie", 3, 6, "20 rails\n3 wagons\n1 locomotief\n1 brug", None),
        ("SP-002", "Boerderij-puzzel", "Puzzels", 2, 4, "12 puzzelstukken", None),
        ("SP-003", "Keukentje met pannen", "Rollenspel", 2, 6, "1 keukentje\n2 pannen\n4 borden\n4 bestek", None),
        ("SP-004", "Ganzenbord", "Gezelschapsspellen", 5, 99, "1 bord\n4 pionnen\n2 dobbelstenen", None),
        ("SP-005", "Loopfiets", "Buitenspeelgoed", 2, 5, "1 loopfiets\n1 helm", None),
        ("SP-006", "Knikkerbaan", "Bouwen & constructie", 4, 10, "40 bouwdelen\n20 knikkers", None),
    ]
    db.executemany(
        "INSERT INTO toys (code, name, category, age_min, age_max, parts, description) VALUES (?, ?, ?, ?, ?, ?, ?)",
        toys,
    )
    today = date.today()
    db.execute(
        "INSERT INTO loans (toy_id, member_id, loaned_on, due_on) VALUES (1, 1, ?, ?)",
        (today - timedelta(days=10), today + timedelta(days=11)),
    )
    db.execute(
        "INSERT INTO loans (toy_id, member_id, loaned_on, due_on) VALUES (4, 2, ?, ?)",
        (today - timedelta(days=30), today - timedelta(days=9)),
    )
    db.commit()


@click.command("init-db")
@click.option("--demo", is_flag=True, help="Voeg voorbeelddata toe.")
def init_db_command(demo):
    """Maak de database (opnieuw) aan. LET OP: wist bestaande data."""
    init_db()
    if demo:
        seed_demo()
    click.echo("Database aangemaakt" + (" met voorbeelddata." if demo else "."))


def init_app(app):
    app.teardown_appcontext(close_db)
    app.cli.add_command(init_db_command)
