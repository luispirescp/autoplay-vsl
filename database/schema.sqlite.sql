CREATE TABLE IF NOT EXISTS campaigns (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    video_url TEXT NOT NULL,
    checkout_url TEXT NOT NULL DEFAULT '',
    cta_delay_seconds INTEGER NOT NULL DEFAULT 0,
    price_cents INTEGER NOT NULL DEFAULT 0,
    player_headline TEXT NOT NULL DEFAULT '',
    player_color TEXT NOT NULL DEFAULT '#7ce8ad',
    player_rounded INTEGER NOT NULL DEFAULT 1,
    player_shadow INTEGER NOT NULL DEFAULT 1,
    player_big_play INTEGER NOT NULL DEFAULT 1,
    player_width INTEGER NOT NULL DEFAULT 100,
    player_autoplay_muted INTEGER NOT NULL DEFAULT 0,
    player_overlay_image TEXT NOT NULL DEFAULT '',
    player_unmute_text TEXT NOT NULL DEFAULT 'Clique para ouvir',
    player_captions_url TEXT NOT NULL DEFAULT '',
    status TEXT NOT NULL DEFAULT 'active',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS events (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    campaign_id INTEGER NOT NULL,
    session_id TEXT NOT NULL DEFAULT '',
    event_type TEXT NOT NULL,
    position_seconds INTEGER NOT NULL DEFAULT 0,
    duration_seconds INTEGER NOT NULL DEFAULT 0,
    ip_hash TEXT NOT NULL DEFAULT '',
    user_agent TEXT NOT NULL DEFAULT '',
    referrer TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES campaigns(id)
);

CREATE INDEX IF NOT EXISTS idx_events_campaign ON events(campaign_id);
CREATE INDEX IF NOT EXISTS idx_events_type ON events(event_type);
