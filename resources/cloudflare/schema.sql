-- D1 stores times as Unix seconds. The dashboard displays them in Nepal time.
CREATE TABLE IF NOT EXISTS print_orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    request_key TEXT NOT NULL UNIQUE,
    code TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL CHECK (length(name) BETWEEN 1 AND 40),
    report TEXT NOT NULL CHECK (length(report) BETWEEN 1 AND 100),
    copies INTEGER NOT NULL CHECK (copies >= 1),
    discount INTEGER NOT NULL CHECK (discount BETWEEN 0 AND 100),
    created INTEGER NOT NULL,
    expires INTEGER NOT NULL,
    ready INTEGER,
    paid INTEGER,
    price INTEGER CHECK (price BETWEEN 1 AND 100000),
    cancelled INTEGER
);
CREATE INDEX IF NOT EXISTS print_orders_paid ON print_orders(paid);
CREATE INDEX IF NOT EXISTS print_orders_active ON print_orders(expires) WHERE paid IS NULL AND cancelled IS NULL;

CREATE TABLE IF NOT EXISTS owner_sessions (
    token_hash TEXT PRIMARY KEY,
    expires INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS print_limits (
    bucket TEXT PRIMARY KEY,
    hits INTEGER NOT NULL,
    expires INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS print_limits_expiry ON print_limits(expires);
