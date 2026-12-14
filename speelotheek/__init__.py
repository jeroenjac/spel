import os
from datetime import date

from flask import Flask


def create_app(test_config=None):
    app = Flask(__name__, instance_relative_config=True)
    app.config.from_mapping(
        SECRET_KEY=os.environ.get("SECRET_KEY", "dev"),
        DATABASE=os.path.join(app.instance_path, "speelotheek.sqlite"),
        # Gedeeld wachtwoord voor vrijwilligers. Leeg = geen login (handig tijdens ontwikkelen).
        APP_PASSWORD=os.environ.get("SPEELOTHEEK_PASSWORD", ""),
        LOAN_DAYS=int(os.environ.get("SPEELOTHEEK_LOAN_DAYS", 21)),
    )
    if test_config:
        app.config.update(test_config)

    os.makedirs(app.instance_path, exist_ok=True)

    from . import auth, dashboard, db, loans, members, toys

    db.init_app(app)
    for bp in (auth.bp, dashboard.bp, toys.bp, members.bp, loans.bp):
        app.register_blueprint(bp)

    @app.template_filter("datum")
    def format_date(value):
        if not value:
            return ""
        if isinstance(value, str):
            value = date.fromisoformat(value)
        return value.strftime("%d-%m-%Y")

    @app.context_processor
    def inject_today():
        return {"today": date.today()}

    return app
