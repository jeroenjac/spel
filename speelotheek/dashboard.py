from datetime import date, timedelta

from flask import Blueprint, render_template

from .db import get_db

bp = Blueprint("dashboard", __name__)

OPEN_LOANS_SQL = """
    SELECT l.*, t.code, t.name AS toy_name, m.name AS member_name, m.phone, m.email
    FROM loans l JOIN toys t ON t.id = l.toy_id JOIN members m ON m.id = l.member_id
    WHERE l.returned_on IS NULL
"""


@bp.route("/")
def index():
    db = get_db()
    today = date.today()
    overdue = db.execute(OPEN_LOANS_SQL + " AND l.due_on < ? ORDER BY l.due_on", (today,)).fetchall()
    due_soon = db.execute(
        OPEN_LOANS_SQL + " AND l.due_on BETWEEN ? AND ? ORDER BY l.due_on",
        (today, today + timedelta(days=7)),
    ).fetchall()
    stats = db.execute(
        """
        SELECT
          (SELECT COUNT(*) FROM toys WHERE status != 'afgevoerd') AS toys,
          (SELECT COUNT(*) FROM loans WHERE returned_on IS NULL) AS on_loan,
          (SELECT COUNT(*) FROM toys WHERE status = 'reparatie') AS in_repair,
          (SELECT COUNT(*) FROM members WHERE active = 1) AS members
        """
    ).fetchone()
    return render_template("dashboard.html", overdue=overdue, due_soon=due_soon, stats=stats)
