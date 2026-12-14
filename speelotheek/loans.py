import sqlite3
from datetime import date, timedelta

from flask import Blueprint, abort, current_app, flash, redirect, render_template, request, url_for

from .db import get_db
from .dashboard import OPEN_LOANS_SQL

bp = Blueprint("loans", __name__, url_prefix="/uitleningen")


def _back(default):
    target = request.form.get("next", "")
    return redirect(target if target.startswith("/") and not target.startswith("//") else default)


def get_open_loan(loan_id):
    loan = get_db().execute(OPEN_LOANS_SQL + " AND l.id = ?", (loan_id,)).fetchone()
    if loan is None:
        abort(404)
    return loan


@bp.route("/")
def index():
    loans = get_db().execute(OPEN_LOANS_SQL + " ORDER BY l.due_on").fetchall()
    return render_template("loans/index.html", loans=loans)


@bp.route("/nieuw", methods=("POST",))
def create():
    db = get_db()
    toy_id = request.form.get("toy_id", type=int)
    member_id = request.form.get("member_id", type=int)
    toy = db.execute("SELECT * FROM toys WHERE id = ?", (toy_id,)).fetchone()
    member = db.execute("SELECT * FROM members WHERE id = ?", (member_id,)).fetchone()
    fallback = url_for("loans.index")

    if toy is None or member is None:
        flash("Kies een speelgoed én een lid.", "error")
        return _back(fallback)
    if toy["status"] != "actief":
        flash(f"{toy['name']} kan niet uitgeleend worden (status: {toy['status']}).", "error")
        return _back(fallback)
    if not member["active"]:
        flash(f"{member['name']} is geen actief lid.", "error")
        return _back(fallback)

    today = date.today()
    try:
        db.execute(
            "INSERT INTO loans (toy_id, member_id, loaned_on, due_on) VALUES (?, ?, ?, ?)",
            (toy_id, member_id, today, today + timedelta(days=current_app.config["LOAN_DAYS"])),
        )
        db.commit()
    except sqlite3.IntegrityError:
        flash(f"{toy['name']} is al uitgeleend.", "error")
        return _back(fallback)
    flash(f"{toy['name']} uitgeleend aan {member['name']}.", "success")
    return _back(fallback)


@bp.route("/<int:loan_id>/terugbrengen", methods=("GET", "POST"))
def return_loan(loan_id):
    loan = get_open_loan(loan_id)
    toy = get_db().execute("SELECT * FROM toys WHERE id = ?", (loan["toy_id"],)).fetchone()
    if request.method == "POST":
        complete = request.form.get("complete") == "1"
        notes = request.form.get("return_notes", "").strip() or None
        if not complete and not notes:
            flash("Beschrijf wat er ontbreekt of kapot is.", "error")
            return render_template("loans/return.html", loan=loan, toy=toy)
        db = get_db()
        db.execute(
            "UPDATE loans SET returned_on = ?, complete = ?, return_notes = ? WHERE id = ?",
            (date.today(), int(complete), notes, loan_id),
        )
        if request.form.get("to_repair") == "1":
            db.execute("UPDATE toys SET status = 'reparatie' WHERE id = ?", (loan["toy_id"],))
        db.commit()
        flash(f"{loan['toy_name']} teruggebracht.", "success")
        return redirect(url_for("toys.detail", toy_id=loan["toy_id"]))
    return render_template("loans/return.html", loan=loan, toy=toy)


@bp.route("/<int:loan_id>/verlengen", methods=("POST",))
def extend(loan_id):
    loan = get_open_loan(loan_id)
    due = max(loan["due_on"], date.today()) + timedelta(days=current_app.config["LOAN_DAYS"])
    db = get_db()
    db.execute("UPDATE loans SET due_on = ? WHERE id = ?", (due, loan_id))
    db.commit()
    flash(f"{loan['toy_name']} verlengd tot {due.strftime('%d-%m-%Y')}.", "success")
    return _back(url_for("loans.index"))
