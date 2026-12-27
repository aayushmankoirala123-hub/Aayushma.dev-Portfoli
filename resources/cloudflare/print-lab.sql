-- Apply only to the separate PRIVATE_DB binding. No booking tables are used here.
CREATE TABLE IF NOT EXISTS lab_sessions (
    owner_hash TEXT PRIMARY KEY,
    session_hash TEXT NOT NULL,
    expires INTEGER NOT NULL
);

-- The dashboard has one owner. Throttle across sessions and IP addresses.
CREATE TABLE IF NOT EXISTS lab_attempts (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    attempts INTEGER NOT NULL,
    expires INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS lab_columns (
    id INTEGER PRIMARY KEY CHECK (id = 1),
    labels TEXT NOT NULL UNIQUE CHECK (json_valid(labels) AND json_array_length(labels) = 5)
);

CREATE TABLE IF NOT EXISTS lab_rows (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    labels TEXT NOT NULL REFERENCES lab_columns(labels),
    cells TEXT NOT NULL CHECK (json_valid(cells) AND json_array_length(cells) = 5),
    source_key TEXT NOT NULL UNIQUE,
    revision INTEGER NOT NULL DEFAULT 1,
    deleted INTEGER
);
CREATE INDEX IF NOT EXISTS lab_rows_by_state ON lab_rows(deleted, id);
