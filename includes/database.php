<?php
/**
 * Database connection and initialization
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dbDir = dirname(DB_PATH);
            if (!is_dir($dbDir)) {
                mkdir($dbDir, 0755, true);
            }

            self::$instance = new PDO('sqlite:' . DB_PATH);
            self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            self::initialize();
        }
        return self::$instance;
    }

    private static function initialize(): void {
        $db = self::$instance;

        // Create tables
        $db->exec("
            CREATE TABLE IF NOT EXISTS events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(255) NOT NULL,
                description TEXT,
                invitation_code VARCHAR(50) UNIQUE NOT NULL,
                admin_code VARCHAR(50) UNIQUE NOT NULL,
                status VARCHAR(20) DEFAULT 'collecting',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_id INTEGER NOT NULL,
                username VARCHAR(100) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                is_admin INTEGER DEFAULT 0,
                has_submitted_venue INTEGER DEFAULT 0,
                has_voted INTEGER DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (event_id) REFERENCES events(id),
                UNIQUE(event_id, username)
            );

            CREATE TABLE IF NOT EXISTS venues (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                name VARCHAR(255) NOT NULL,
                google_maps_link TEXT NOT NULL,
                place_id VARCHAR(255),
                address TEXT,
                rating REAL,
                price_level INTEGER,
                photo_url TEXT,
                venue_type VARCHAR(100),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (event_id) REFERENCES events(id),
                FOREIGN KEY (user_id) REFERENCES users(id)
            );

            CREATE TABLE IF NOT EXISTS votes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                venue_id INTEGER NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (event_id) REFERENCES events(id),
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (venue_id) REFERENCES venues(id),
                UNIQUE(event_id, user_id)
            );

            CREATE INDEX IF NOT EXISTS idx_users_event ON users(event_id);
            CREATE INDEX IF NOT EXISTS idx_venues_event ON venues(event_id);
            CREATE INDEX IF NOT EXISTS idx_votes_event ON votes(event_id);
            CREATE INDEX IF NOT EXISTS idx_votes_venue ON votes(venue_id);
        ");
    }
}
