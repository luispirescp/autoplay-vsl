CREATE TABLE IF NOT EXISTS campaigns (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    video_url VARCHAR(500) NOT NULL,
    checkout_url VARCHAR(1000) NOT NULL DEFAULT '',
    cta_delay_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    price_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
    player_headline VARCHAR(180) NOT NULL DEFAULT '',
    player_color VARCHAR(7) NOT NULL DEFAULT '#7ce8ad',
    player_rounded TINYINT(1) NOT NULL DEFAULT 1,
    player_shadow TINYINT(1) NOT NULL DEFAULT 1,
    player_big_play TINYINT(1) NOT NULL DEFAULT 1,
    player_width TINYINT UNSIGNED NOT NULL DEFAULT 100,
    player_autoplay_muted TINYINT(1) NOT NULL DEFAULT 0,
    player_overlay_image VARCHAR(500) NOT NULL DEFAULT '',
    player_unmute_text VARCHAR(100) NOT NULL DEFAULT 'Clique para ouvir',
    player_captions_url VARCHAR(1000) NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED NOT NULL,
    session_id VARCHAR(80) NOT NULL DEFAULT '',
    event_type VARCHAR(40) NOT NULL,
    position_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    duration_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    ip_hash CHAR(64) NOT NULL DEFAULT '',
    user_agent VARCHAR(500) NOT NULL DEFAULT '',
    referrer VARCHAR(1000) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_events_campaign (campaign_id),
    INDEX idx_events_type (event_type),
    CONSTRAINT fk_events_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
