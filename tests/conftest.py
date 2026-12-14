import pytest

from speelotheek import create_app
from speelotheek.db import init_db, seed_demo


@pytest.fixture
def app(tmp_path):
    app = create_app({"TESTING": True, "DATABASE": str(tmp_path / "test.sqlite"), "APP_PASSWORD": ""})
    with app.app_context():
        init_db()
        seed_demo()
    return app


@pytest.fixture
def client(app):
    return app.test_client()
