import hmac

from flask import Blueprint, current_app, flash, redirect, render_template, request, session, url_for

bp = Blueprint("auth", __name__)


@bp.before_app_request
def require_login():
    if not current_app.config["APP_PASSWORD"]:
        return None
    if request.endpoint in ("auth.login", "static") or session.get("logged_in"):
        return None
    return redirect(url_for("auth.login", next=request.path))


@bp.route("/login", methods=("GET", "POST"))
def login():
    if request.method == "POST":
        given = request.form.get("password", "")
        if hmac.compare_digest(given, current_app.config["APP_PASSWORD"]):
            session.clear()
            session["logged_in"] = True
            target = request.args.get("next", "")
            if not target.startswith("/") or target.startswith("//"):
                target = url_for("dashboard.index")
            return redirect(target)
        flash("Onjuist wachtwoord.", "error")
    return render_template("login.html")


@bp.route("/logout")
def logout():
    session.clear()
    return redirect(url_for("auth.login"))
