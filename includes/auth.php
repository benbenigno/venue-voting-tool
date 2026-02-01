<?php
/**
 * Authentication functions
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/config.php';

class Auth {
    /**
     * Create a new event with invitation code
     */
    public static function createEvent(string $name, string $description = ''): array {
        $db = Database::getInstance();

        $invitationCode = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $adminCode = strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));

        $stmt = $db->prepare("
            INSERT INTO events (name, description, invitation_code, admin_code)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$name, $description, $invitationCode, $adminCode]);

        return [
            'id' => $db->lastInsertId(),
            'invitation_code' => $invitationCode,
            'admin_code' => $adminCode
        ];
    }

    /**
     * Get event by invitation code
     */
    public static function getEventByCode(string $code): ?array {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM events WHERE invitation_code = ? OR admin_code = ?");
        $stmt->execute([$code, $code]);
        $event = $stmt->fetch();
        return $event ?: null;
    }

    /**
     * Register a new user
     */
    public static function register(string $invitationCode, string $username, string $password): array {
        $db = Database::getInstance();

        // Check if it's an admin code
        $stmt = $db->prepare("SELECT * FROM events WHERE admin_code = ?");
        $stmt->execute([$invitationCode]);
        $event = $stmt->fetch();
        $isAdmin = false;

        if ($event) {
            $isAdmin = true;
        } else {
            // Check regular invitation code
            $stmt = $db->prepare("SELECT * FROM events WHERE invitation_code = ?");
            $stmt->execute([$invitationCode]);
            $event = $stmt->fetch();
        }

        if (!$event) {
            throw new Exception('Invalid invitation code');
        }

        // Check if username exists for this event
        $stmt = $db->prepare("SELECT id FROM users WHERE event_id = ? AND username = ?");
        $stmt->execute([$event['id'], $username]);
        if ($stmt->fetch()) {
            throw new Exception('Username already taken for this event');
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $db->prepare("
            INSERT INTO users (event_id, username, password_hash, is_admin)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$event['id'], $username, $passwordHash, $isAdmin ? 1 : 0]);

        return [
            'user_id' => $db->lastInsertId(),
            'event_id' => $event['id'],
            'username' => $username,
            'is_admin' => $isAdmin
        ];
    }

    /**
     * Login user
     */
    public static function login(string $invitationCode, string $username, string $password): array {
        $db = Database::getInstance();

        // Find event by either code
        $stmt = $db->prepare("SELECT * FROM events WHERE invitation_code = ? OR admin_code = ?");
        $stmt->execute([$invitationCode, $invitationCode]);
        $event = $stmt->fetch();

        if (!$event) {
            throw new Exception('Invalid invitation code');
        }

        $stmt = $db->prepare("SELECT * FROM users WHERE event_id = ? AND username = ?");
        $stmt->execute([$event['id'], $username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            throw new Exception('Invalid username or password');
        }

        return [
            'user_id' => $user['id'],
            'event_id' => $event['id'],
            'username' => $user['username'],
            'is_admin' => (bool)$user['is_admin'],
            'has_submitted_venue' => (bool)$user['has_submitted_venue'],
            'has_voted' => (bool)$user['has_voted'],
            'event_name' => $event['name'],
            'event_status' => $event['status']
        ];
    }

    /**
     * Get current user from session
     */
    public static function getCurrentUser(): ?array {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.*, e.name as event_name, e.status as event_status, e.invitation_code
            FROM users u
            JOIN events e ON u.event_id = e.id
            WHERE u.id = ?
        ");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Update event status
     */
    public static function updateEventStatus(int $eventId, string $status): bool {
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE events SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $eventId]);
    }
}
