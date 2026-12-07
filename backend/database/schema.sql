PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS categories (
    id   INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS services (
    id          INTEGER PRIMARY KEY,
    category_id INTEGER NOT NULL REFERENCES categories(id),
    name        TEXT    NOT NULL,
    price       INTEGER NOT NULL CHECK (price >= 0),
    image       TEXT    NOT NULL,
    badge       TEXT,
    specs       TEXT    NOT NULL DEFAULT ''
);
CREATE INDEX IF NOT EXISTS idx_services_category ON services(category_id);

CREATE TABLE IF NOT EXISTS promo_codes (
    code     TEXT PRIMARY KEY,
    percent  INTEGER NOT NULL CHECK (percent BETWEEN 1 AND 100)
);

CREATE TABLE IF NOT EXISTS orders (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    number     INTEGER NOT NULL UNIQUE,
    name       TEXT    NOT NULL,
    phone      TEXT    NOT NULL,
    car        TEXT    NOT NULL,
    visit_date TEXT    NOT NULL,
    visit_time TEXT    NOT NULL,
    comment    TEXT    NOT NULL DEFAULT '',
    promo      TEXT,
    subtotal   INTEGER NOT NULL,
    discount   INTEGER NOT NULL,
    total      INTEGER NOT NULL,
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS order_items (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id   INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    service_id INTEGER NOT NULL REFERENCES services(id),
    qty        INTEGER NOT NULL CHECK (qty > 0),
    price      INTEGER NOT NULL
);
