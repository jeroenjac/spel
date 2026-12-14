DROP TABLE IF EXISTS loans;
DROP TABLE IF EXISTS toys;
DROP TABLE IF EXISTS members;

CREATE TABLE members (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    name         TEXT NOT NULL,
    email        TEXT,
    phone        TEXT,
    address      TEXT,
    member_since DATE NOT NULL DEFAULT (date('now')),
    notes        TEXT,
    active       INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE toys (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    code        TEXT NOT NULL UNIQUE,          -- label op de doos, bv. "SP-001"
    name        TEXT NOT NULL,
    category    TEXT,
    age_min     INTEGER,
    age_max     INTEGER,
    parts       TEXT,                          -- onderdelenlijst om te controleren bij terugbrengen
    description TEXT,
    status      TEXT NOT NULL DEFAULT 'actief'
                CHECK (status IN ('actief', 'reparatie', 'afgevoerd'))
);

CREATE TABLE loans (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    toy_id       INTEGER NOT NULL REFERENCES toys(id),
    member_id    INTEGER NOT NULL REFERENCES members(id),
    loaned_on    DATE NOT NULL,
    due_on       DATE NOT NULL,
    returned_on  DATE,
    complete     INTEGER,                      -- 1 = compleet terug, 0 = onderdelen missen
    return_notes TEXT
);

-- Een speelgoed kan maar één openstaande uitlening hebben.
CREATE UNIQUE INDEX one_open_loan_per_toy ON loans(toy_id) WHERE returned_on IS NULL;
CREATE INDEX loans_member ON loans(member_id);
