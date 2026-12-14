from flask import Blueprint, abort, flash, redirect, render_template, request, url_for

from .db import get_db

bp = Blueprint("members", __name__, url_prefix="/leden")

FIELDS = ("name", "email", "phone", "address", "notes")


def get_member(member_id):
    member = get_db().execute("SELECT * FROM members WHERE id = ?", (member_id,)).fetchone()
    if member is None:
        abort(404)
    return member


def _form_data():
    data = {k: request.form.get(k, "").strip() or None for k in FIELDS}
    data["active"] = 1 if request.form.get("active", "1") == "1" else 0
    errors = [] if data["name"] else ["Naam is verplicht."]
    return data, errors


@bp.route("/")
def index():
    q = request.args.get("q", "").strip()
    show_inactive = request.args.get("inactief") == "1"
    sql = """
        SELECT m.*,
          (SELECT COUNT(*) FROM loans l WHERE l.member_id = m.id AND l.returned_on IS NULL) AS open_loans,
          (SELECT COUNT(*) FROM loans l WHERE l.member_id = m.id AND l.returned_on IS NULL
             AND l.due_on < date('now')) AS overdue
        FROM members m WHERE 1=1
    """
    params = []
    if not show_inactive:
        sql += " AND m.active = 1"
    if q:
        sql += " AND (m.name LIKE ? OR m.email LIKE ? OR m.phone LIKE ?)"
        params += [f"%{q}%"] * 3
    members = get_db().execute(sql + " ORDER BY m.name", params).fetchall()
    return render_template("members/index.html", members=members, q=q, show_inactive=show_inactive)


@bp.route("/nieuw", methods=("GET", "POST"))
def create():
    data = {"active": 1}
    if request.method == "POST":
        data, errors = _form_data()
        if not errors:
            db = get_db()
            cur = db.execute(
                "INSERT INTO members (name, email, phone, address, notes, active)"
                " VALUES (:name, :email, :phone, :address, :notes, :active)",
                data,
            )
            db.commit()
            flash(f"{data['name']} toegevoegd.", "success")
            return redirect(url_for("members.detail", member_id=cur.lastrowid))
        for e in errors:
            flash(e, "error")
    return render_template("members/form.html", member=data)


@bp.route("/<int:member_id>")
def detail(member_id):
    member = get_member(member_id)
    db = get_db()
    loans = db.execute(
        "SELECT l.*, t.code, t.name AS toy_name FROM loans l JOIN toys t ON t.id = l.toy_id"
        " WHERE l.member_id = ? ORDER BY l.returned_on IS NOT NULL, l.loaned_on DESC, l.id DESC",
        (member_id,),
    ).fetchall()
    available = db.execute(
        "SELECT t.id, t.code, t.name FROM toys t WHERE t.status = 'actief' AND NOT EXISTS"
        " (SELECT 1 FROM loans l WHERE l.toy_id = t.id AND l.returned_on IS NULL) ORDER BY t.code"
    ).fetchall()
    return render_template("members/detail.html", member=member, loans=loans, available=available)


@bp.route("/<int:member_id>/bewerken", methods=("GET", "POST"))
def edit(member_id):
    member = get_member(member_id)
    if request.method == "POST":
        data, errors = _form_data()
        if not errors:
            db = get_db()
            db.execute(
                "UPDATE members SET name=:name, email=:email, phone=:phone, address=:address,"
                " notes=:notes, active=:active WHERE id=:id",
                {**data, "id": member_id},
            )
            db.commit()
            flash("Wijzigingen opgeslagen.", "success")
            return redirect(url_for("members.detail", member_id=member_id))
        for e in errors:
            flash(e, "error")
        member = {**dict(member), **data}
    return render_template("members/form.html", member=member)
