<?php
/**
 * Venue management functions
 */

require_once __DIR__ . '/database.php';

class Venues {
    /**
     * Submit a venue
     */
    public static function submit(int $eventId, int $userId, string $name, string $googleMapsLink, array $details = []): int {
        $db = Database::getInstance();

        // Check if user already submitted
        $stmt = $db->prepare("SELECT has_submitted_venue FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($user && $user['has_submitted_venue']) {
            throw new Exception('You have already submitted a venue');
        }

        $stmt = $db->prepare("
            INSERT INTO venues (event_id, user_id, name, google_maps_link, place_id, address, rating, price_level, photo_url, venue_type)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $eventId,
            $userId,
            $name,
            $googleMapsLink,
            $details['place_id'] ?? null,
            $details['address'] ?? null,
            $details['rating'] ?? null,
            $details['price_level'] ?? null,
            $details['photo_url'] ?? null,
            $details['venue_type'] ?? null
        ]);

        // Mark user as having submitted
        $updateStmt = $db->prepare("UPDATE users SET has_submitted_venue = 1 WHERE id = ?");
        $updateStmt->execute([$userId]);

        return $db->lastInsertId();
    }

    /**
     * Get all venues for an event
     */
    public static function getByEvent(int $eventId): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT v.*,
                   (SELECT COUNT(*) FROM votes WHERE venue_id = v.id) as vote_count
            FROM venues v
            WHERE v.event_id = ?
            ORDER BY v.created_at ASC
        ");
        $stmt->execute([$eventId]);
        return $stmt->fetchAll();
    }

    /**
     * Get venue by ID
     */
    public static function getById(int $venueId): ?array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM venues WHERE id = ?");
        $stmt->execute([$venueId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Check if all users have submitted venues
     */
    public static function allUsersSubmitted(int $eventId): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT COUNT(*) as total,
                   SUM(CASE WHEN has_submitted_venue = 1 THEN 1 ELSE 0 END) as submitted
            FROM users
            WHERE event_id = ?
        ");
        $stmt->execute([$eventId]);
        $result = $stmt->fetch();
        return $result['total'] > 0 && $result['total'] == $result['submitted'];
    }

    /**
     * Get user's own venue
     */
    public static function getUserVenue(int $userId): ?array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM venues WHERE user_id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }
}
