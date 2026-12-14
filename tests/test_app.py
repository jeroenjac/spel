from speelotheek import create_app
from speelotheek.db import get_db, init_db


def open_loan(app, toy_id):
    with app.app_context():
        return get_db().execute(
            "SELECT * FROM loans WHERE toy_id = ? AND returned_on IS NULL", (toy_id,)
        ).fetchone()


def test_pages_render(client):
    for url in ["/", "/speelgoed/", "/speelgoed/1", "/speelgoed/nieuw", "/speelgoed/1/bewerken",
                "/leden/", "/leden/1", "/leden/nieuw", "/uitleningen/", "/uitleningen/1/terugbrengen"]:
        assert client.get(url).status_code == 200, url


def test_dashboard_shows_overdue(client):
    html = client.get("/").get_data(as_text=True)
    assert "Ganzenbord" in html and "te laat" in html


def test_create_toy_and_duplicate_code(client):
    r = client.post("/speelgoed/nieuw", data={"code": "sp-100", "name": "Memory"}, follow_redirects=True)
    assert "Memory toegevoegd" in r.get_data(as_text=True)
    r = client.post("/speelgoed/nieuw", data={"code": "SP-100", "name": "Nog een"}, follow_redirects=True)
    assert "bestaat al" in r.get_data(as_text=True)


def test_search_and_available_filter(client):
    html = client.get("/speelgoed/?q=puzzel").get_data(as_text=True)
    assert "Boerderij-puzzel" in html and "Loopfiets" not in html
    html = client.get("/speelgoed/?beschikbaar=1").get_data(as_text=True)
    assert "Houten treinset" not in html and "Loopfiets" in html


def test_lend_and_return(client, app):
    client.post("/uitleningen/nieuw", data={"toy_id": 5, "member_id": 3})
    loan = open_loan(app, 5)
    assert loan is not None and (loan["due_on"] - loan["loaned_on"]).days == 21

    r = client.post("/uitleningen/nieuw", data={"toy_id": 5, "member_id": 1}, follow_redirects=True)
    assert "al uitgeleend" in r.get_data(as_text=True)

    client.post(f"/uitleningen/{loan['id']}/terugbrengen", data={"complete": "1"})
    assert open_loan(app, 5) is None


def test_incomplete_return_requires_notes_and_can_set_repair(client, app):
    loan = open_loan(app, 1)
    r = client.post(f"/uitleningen/{loan['id']}/terugbrengen", data={"complete": "0"})
    assert "Beschrijf wat er ontbreekt" in r.get_data(as_text=True)
    assert open_loan(app, 1) is not None

    client.post(f"/uitleningen/{loan['id']}/terugbrengen",
                data={"complete": "0", "return_notes": "brug kapot", "to_repair": "1"})
    with app.app_context():
        assert get_db().execute("SELECT status FROM toys WHERE id = 1").fetchone()["status"] == "reparatie"
    r = client.post("/uitleningen/nieuw", data={"toy_id": 1, "member_id": 2}, follow_redirects=True)
    assert "kan niet uitgeleend worden" in r.get_data(as_text=True)


def test_extend(client, app):
    before = open_loan(app, 1)["due_on"]
    client.post(f"/uitleningen/{open_loan(app, 1)['id']}/verlengen")
    assert (open_loan(app, 1)["due_on"] - before).days == 21


def test_inactive_member_cannot_borrow(client):
    client.post("/leden/2/bewerken", data={"name": "Familie de Vries", "active": "0"})
    r = client.post("/uitleningen/nieuw", data={"toy_id": 5, "member_id": 2}, follow_redirects=True)
    assert "geen actief lid" in r.get_data(as_text=True)


def test_login_required_when_password_set(tmp_path):
    app = create_app({"TESTING": True, "DATABASE": str(tmp_path / "t.sqlite"), "APP_PASSWORD": "geheim"})
    with app.app_context():
        init_db()
    c = app.test_client()
    assert c.get("/leden/").status_code == 302
    assert "Onjuist" in c.post("/login", data={"password": "fout"}).get_data(as_text=True)
    assert c.post("/login?next=/leden/", data={"password": "geheim"}).headers["Location"] == "/leden/"
    assert c.get("/leden/").status_code == 200
