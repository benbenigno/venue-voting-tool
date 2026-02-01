<?php
/**
 * Votes API endpoints
 */

require_once __DIR__ . '/../includes/config.php';
session_start();
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/venues.php';
require_once __DIR__ . '/../includes/votes.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Check authentication
$user = Auth::getCurrentUser();
if (!$user) {
    jsonResponse(['error' => 'Unauthorized'], 401);
}

try {
    switch ($action) {
        case 'cast':
            if ($method !== 'POST') {
                jsonResponse(['error' => 'Method not allowed'], 405);
            }

            if ($user['event_status'] !== 'voting') {
                jsonResponse(['error' => 'Voting is not currently open'], 400);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            $venueId = intval($data['venue_id'] ?? 0);

            if ($venueId <= 0) {
                jsonResponse(['error' => 'Invalid venue'], 400);
            }

            Votes::cast($user['event_id'], $user['id'], $venueId);

            jsonResponse(['success' => true]);
            break;

        case 'results':
            if ($user['event_status'] !== 'results' && !$user['is_admin']) {
                jsonResponse(['error' => 'Results are not yet available'], 400);
            }

            $results = Votes::getResults($user['event_id']);
            $stats = Votes::getStats($user['event_id']);

            jsonResponse([
                'results' => $results,
                'stats' => $stats
            ]);
            break;

        default:
            jsonResponse(['error' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}
