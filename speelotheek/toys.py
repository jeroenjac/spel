import sqlite3

from flask import Blueprint, abort, flash, redirect, render_template, request, url_for

from .db import get_db

bp = Blueprint("toys", __name__, url_prefix="/speelgoed")

STATUSES = {"actief": "Actief", "reparatie": "In reparatie", "afgevoerd": "Afgevoerd"}

# Elk speelgoed met (indien uitgeleend) de openstaande uitlening erbij.
TOYS_SQL = """
    SELECT t.*, l.id AS loan_id, l.due_on, m.id AS member_id, m.name AS member_name
    FROM toys t
    LEFT JOIN loans l ON l.toy_id = t.id AND l.returned_on IS NULL
    LEFT JOIN members m ON m.id = l.member_id
"""


def get_toy(toy_id):
    toy = get_db().execute(TOYS_SQL + " WHERE t.id = ?", (toy_id,)).fetchone()
    if toy is None:
        abort(404)
    return toy


def _form_data():
    f = request.form
    data = {
        "code": f.get("code", "").strip().upper(),
        "name": f.get("name", "").strip(),
        "category": f.get("category", "").strip() or None,
        "age_min": f.get("age_min") or None,
        "age_max": f.get("age_max") or None,
        "parts": f.get("parts", "").strip() or None,
        "description": f.get("description", "").strip() or None,
        "status": f.get("status", "actief"),
    }
    errors = []
    if not data["code"]:
        errors.append("Code is verplicht.")
    if not data["name"]:
        errors.append("Naam is verplicht.")
    if data["status"] not in STATUSES:
        errors.append("Ongeldige status.")
    for key in ("age_min", "age_max"):
        if data[key] is not None:
            try:
                data[key] = int(data[key])
            except ValueError:
                errors.append("Leeftijd moet een getal zijn.")
    return data, errors


def _categories():
    rows = get_db().execute("SELECT DISTINCT category FROM toys WHERE category IS NOT NULL ORDER BY category")
    return [r["category"] for r in rows]


@bp.route("/")
def index():
    q = request.args.get("q", "").strip()
    category = request.args.get("categorie", "")
    beschikbaar = request.args.get("beschikbaar") == "1"
    sql, params = TOYS_SQL + " WHERE t.status != 'afgevoerd'", []
    if q:
        sql += " AND (t.name LIKE ? OR t.code LIKE ? OR t.description LIKE ?)"
        params += [f"%{q}%"] * 3
    if category:
        sql += " AND t.category = ?"
        params.append(category)
    if beschikbaar:
        sql += " AND l.id IS NULL AND t.status = 'actief'"
    toys = get_db().execute(sql + " ORDER BY t.code", params).fetchall()
    return render_template(
        "toys/index.html", toys=toys, q=q, category=category, beschikbaar=beschikbaar, categories=_categories()
    )


@bp.route("/nieuw", methods=("GET", "POST"))
def create():
    data = {"status": "actief"}
    if request.method == "POST":
        data, errors = _form_data()
        if not errors:
            db = get_db()
            try:
                cur = db.execute(
                    "INSERT INTO toys (code, name, category, age_min, age_max, parts, description, status)"
                    " VALUES (:code, :name, :category, :age_min, :age_max, :parts, :description, :status)",
                    data,
                )
                db.commit()
                flash(f"{data['name']} toegevoegd.", "success")
                return redirect(url_for("toys.detail", toy_id=cur.lastrowid))
            except sqlite3.IntegrityError:
                errors.append(f"Code {data['code']} bestaat al.")
        for e in errors:
            flash(e, "error")
    return render_template("toys/form.html", toy=data, statuses=STATUSES, categories=_categories())


@bp.route("/<int:toy_id>")
def detail(toy_id):
    toy = get_toy(toy_id)
    db = get_db()
    history = db.execute(
        "SELECT l.*, m.name AS member_name FROM loans l JOIN members m ON m.id = l.member_id"
        " WHERE l.toy_id = ? ORDER BY l.loaned_on DESC, l.id DESC",
        (toy_id,),
    ).fetchall()
    members = db.execute("SELECT id, name FROM members WHERE active = 1 ORDER BY name").fetchall()
    return render_template("toys/detail.html", toy=toy, history=history, members=members, statuses=STATUSES)


@bp.route("/<int:toy_id>/bewerken", methods=("GET", "POST"))
def edit(toy_id):
    toy = get_toy(toy_id)
    if request.method == "POST":
        data, errors = _form_data()
        if not errors:
            db = get_db()
            try:
                db.execute(
                    "UPDATE toys SET code=:code, name=:name, category=:category, age_min=:age_min,"
                    " age_max=:age_max, parts=:parts, description=:description, status=:status WHERE id=:id",
                    {**data, "id": toy_id},
                )
                db.commit()
                flash("Wijzigingen opgeslagen.", "success")
                return redirect(url_for("toys.detail", toy_id=toy_id))
            except sqlite3.IntegrityError:
                errors.append(f"Code {data['code']} bestaat al.")
        for e in errors:
            flash(e, "error")
        toy = {**dict(toy), **data}
    return render_template("toys/form.html", toy=toy, statuses=STATUSES, categories=_categories())
