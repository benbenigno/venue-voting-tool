<?php
/**
 * Authentication API endpoints
 */

require_once __DIR__ . '/../includes/config.php';
session_start();
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'create-event':
            if ($method !== 'POST') {
                jsonResponse(['error' => 'Method not allowed'], 405);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            $name = sanitize($data['name'] ?? '');
            $description = sanitize($data['description'] ?? '');

            if (empty($name)) {
                jsonResponse(['error' => 'Event name is required'], 400);
            }

            $result = Auth::createEvent($name, $description);
            jsonResponse([
                'success' => true,
                'invitation_code' => $result['invitation_code'],
                'admin_code' => $result['admin_code']
            ]);
            break;

        case 'register':
            if ($method !== 'POST') {
                jsonResponse(['error' => 'Method not allowed'], 405);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            $invitationCode = sanitize($data['invitation_code'] ?? '');
            $username = sanitize($data['username'] ?? '');
            $password = $data['password'] ?? '';

            if (empty($invitationCode) || empty($username) || empty($password)) {
                jsonResponse(['error' => 'All fields are required'], 400);
            }

            if (strlen($password) < 4) {
                jsonResponse(['error' => 'Password must be at least 4 characters'], 400);
            }

            $result = Auth::register($invitationCode, $username, $password);

            $_SESSION['user_id'] = $result['user_id'];
            $_SESSION['event_id'] = $result['event_id'];

            jsonResponse([
                'success' => true,
                'user' => $result
            ]);
            break;

        case 'login':
            if ($method !== 'POST') {
                jsonResponse(['error' => 'Method not allowed'], 405);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            $invitationCode = sanitize($data['invitation_code'] ?? '');
            $username = sanitize($data['username'] ?? '');
            $password = $data['password'] ?? '';

            if (empty($invitationCode) || empty($username) || empty($password)) {
                jsonResponse(['error' => 'All fields are required'], 400);
            }

            $result = Auth::login($invitationCode, $username, $password);

            $_SESSION['user_id'] = $result['user_id'];
            $_SESSION['event_id'] = $result['event_id'];

            jsonResponse([
                'success' => true,
                'user' => $result
            ]);
            break;

        case 'logout':
            session_destroy();
            jsonResponse(['success' => true]);
            break;

        case 'status':
            $user = Auth::getCurrentUser();
            if (!$user) {
                jsonResponse(['authenticated' => false]);
            }
            jsonResponse([
                'authenticated' => true,
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'is_admin' => (bool)$user['is_admin'],
                    'has_submitted_venue' => (bool)$user['has_submitted_venue'],
                    'has_voted' => (bool)$user['has_voted'],
                    'event_id' => $user['event_id'],
                    'event_name' => $user['event_name'],
                    'event_status' => $user['event_status'],
                    'invitation_code' => $user['invitation_code']
                ]
            ]);
            break;

        case 'update-status':
            if ($method !== 'POST') {
                jsonResponse(['error' => 'Method not allowed'], 405);
            }

            $user = Auth::getCurrentUser();
            if (!$user || !$user['is_admin']) {
                jsonResponse(['error' => 'Unauthorized'], 401);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            $status = sanitize($data['status'] ?? '');

            if (!in_array($status, ['collecting', 'voting', 'results'])) {
                jsonResponse(['error' => 'Invalid status'], 400);
            }

            Auth::updateEventStatus($user['event_id'], $status);
            jsonResponse(['success' => true]);
            break;

        default:
            jsonResponse(['error' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}
