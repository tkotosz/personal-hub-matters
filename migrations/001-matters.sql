-- Matters, their items, the links between them, the reminders sent; and the tables of the event
-- outbox (tkotosz/cloudevents-outbox, Pdo\): events waiting to be sent, and the events the
-- consumer handled (for deduplication).
CREATE TABLE matters (
    id uuid PRIMARY KEY,
    title TEXT NOT NULL,
    time_kind TEXT NOT NULL,
    day DATE,
    time TEXT,
    duration_minutes INTEGER,
    recurrence JSONB,
    first_year INTEGER,
    count_style TEXT,
    reminders JSONB,
    snoozed_until DATE,
    status TEXT NOT NULL,
    outcome TEXT,
    created_at TIMESTAMPTZ NOT NULL,
    touched_at TIMESTAMPTZ NOT NULL,
    closed_at TIMESTAMPTZ,
    deleted_at TIMESTAMPTZ
);

CREATE TABLE items (
    id uuid PRIMARY KEY,
    matter_id uuid NOT NULL REFERENCES matters (id) ON DELETE CASCADE,
    kind TEXT NOT NULL,
    occurrence DATE,
    created_at TIMESTAMPTZ NOT NULL,
    text TEXT,
    url TEXT,
    title TEXT,
    file_id TEXT,
    file_path TEXT,
    file_name TEXT,
    media_type TEXT,
    size BIGINT,
    removed_at TIMESTAMPTZ
);
CREATE INDEX items_matter ON items (matter_id);

CREATE TABLE links (
    from_id uuid NOT NULL REFERENCES matters (id) ON DELETE CASCADE,
    kind TEXT NOT NULL,
    to_id uuid NOT NULL REFERENCES matters (id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL,
    PRIMARY KEY (from_id, kind, to_id)
);

CREATE TABLE sent_reminders (
    matter_id uuid NOT NULL REFERENCES matters (id) ON DELETE CASCADE,
    occurrence DATE NOT NULL,
    step TEXT NOT NULL,
    sent_at TIMESTAMPTZ NOT NULL,
    PRIMARY KEY (matter_id, occurrence, step)
);

CREATE TABLE outbox (
    id VARCHAR(36) PRIMARY KEY,
    type VARCHAR(255) NOT NULL,
    event TEXT NOT NULL,
    recorded_at VARCHAR(32) NOT NULL
);

CREATE TABLE processed_events (
    consumer VARCHAR(255) NOT NULL,
    event_id VARCHAR(255) NOT NULL,
    processed_at VARCHAR(32) NOT NULL,
    PRIMARY KEY (consumer, event_id)
);
