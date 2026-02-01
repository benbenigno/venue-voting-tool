<?php
/**
 * Voting functions
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/venues.php';

class Votes {
    /**
     * Cast a vote
     */
    public static function cast(int $eventId, int $userId, int $venueId): bool {
        $db = Database::getInstance();

        // Check if user already voted
        $stmt = $db->prepare("SELECT has_voted FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($user && $user['has_voted']) {
            throw new Exception('You have already voted');
        }

        // Check if trying to vote for own venue
        $venue = Venues::getById($venueId);
        if ($venue && $venue['user_id'] == $userId) {
            throw new Exception('You cannot vote for your own venue');
        }

        // Check venue belongs to same event
        if ($venue && $venue['event_id'] != $eventId) {
            throw new Exception('Invalid venue for this event');
        }

        $stmt = $db->prepare("
            INSERT INTO votes (event_id, user_id, venue_id)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$eventId, $userId, $venueId]);

        // Mark user as having voted
        $updateStmt = $db->prepare("UPDATE users SET has_voted = 1 WHERE id = ?");
        $updateStmt->execute([$userId]);

        return true;
    }

    /**
     * Get vote results for an event
     */
    public static function getResults(int $eventId): array {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT v.id, v.name, v.google_maps_link, v.address, v.rating, v.price_level, v.photo_url, v.venue_type,
                   COUNT(vt.id) as vote_count
            FROM venues v
            LEFT JOIN votes vt ON v.id = vt.venue_id
            WHERE v.event_id = ?
            GROUP BY v.id
            ORDER BY vote_count DESC, v.name ASC
        ");
        $stmt->execute([$eventId]);
        return $stmt->fetchAll();
    }

    /**
     * Check if all users have voted
     */
    public static function allUsersVoted(int $eventId): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT COUNT(*) as total,
                   SUM(CASE WHEN has_voted = 1 THEN 1 ELSE 0 END) as voted
            FROM users
            WHERE event_id = ?
        ");
        $stmt->execute([$eventId]);
        $result = $stmt->fetch();
        return $result['total'] > 0 && $result['total'] == $result['voted'];
    }

    /**
     * Get voting statistics
     */
    public static function getStats(int $eventId): array {
        $db = Database::getInstance();

        $stmt = $db->prepare("
            SELECT COUNT(*) as total_users,
                   SUM(CASE WHEN has_submitted_venue = 1 THEN 1 ELSE 0 END) as venues_submitted,
                   SUM(CASE WHEN has_voted = 1 THEN 1 ELSE 0 END) as votes_cast
            FROM users
            WHERE event_id = ?
        ");
        $stmt->execute([$eventId]);
        return $stmt->fetch();
    }
}
