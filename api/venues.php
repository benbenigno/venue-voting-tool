<?php
/**
 * Venues API endpoints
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
        case 'submit':
            if ($method !== 'POST') {
                jsonResponse(['error' => 'Method not allowed'], 405);
            }

            if ($user['event_status'] !== 'collecting') {
                jsonResponse(['error' => 'Venue submission is closed'], 400);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            $name = sanitize($data['name'] ?? '');
            $googleMapsLink = sanitize($data['google_maps_link'] ?? '');

            if (empty($name) || empty($googleMapsLink)) {
                jsonResponse(['error' => 'Venue name and Google Maps link are required'], 400);
            }

            // Validate Google Maps link
            if (!preg_match('/^https?:\/\/(www\.)?(google\.[a-z.]+\/maps|maps\.google\.[a-z.]+|goo\.gl\/maps|maps\.app\.goo\.gl)/i', $googleMapsLink)) {
                jsonResponse(['error' => 'Please provide a valid Google Maps link'], 400);
            }

            $details = [
                'place_id' => sanitize($data['place_id'] ?? ''),
                'address' => sanitize($data['address'] ?? ''),
                'rating' => isset($data['rating']) ? floatval($data['rating']) : null,
                'price_level' => isset($data['price_level']) ? intval($data['price_level']) : null,
                'photo_url' => sanitize($data['photo_url'] ?? ''),
                'venue_type' => sanitize($data['venue_type'] ?? '')
            ];

            $venueId = Venues::submit($user['event_id'], $user['id'], $name, $googleMapsLink, $details);

            jsonResponse([
                'success' => true,
                'venue_id' => $venueId
            ]);
            break;

        case 'list':
            $venues = Venues::getByEvent($user['event_id']);

            // Only show full list if in voting or results phase
            if ($user['event_status'] === 'collecting' && !$user['is_admin']) {
                // During collection, only show if user has submitted
                if ($user['has_submitted_venue']) {
                    $myVenue = Venues::getUserVenue($user['id']);
                    jsonResponse([
                        'venues' => $myVenue ? [$myVenue] : [],
                        'event_status' => $user['event_status'],
                        'can_view_all' => false
                    ]);
                } else {
                    jsonResponse([
                        'venues' => [],
                        'event_status' => $user['event_status'],
                        'can_view_all' => false
                    ]);
                }
            }

            // Remove user_id from venues to maintain anonymity in voting
            $anonymousVenues = array_map(function($venue) use ($user) {
                $v = $venue;
                $v['is_own'] = ($venue['user_id'] == $user['id']);
                unset($v['user_id']);
                return $v;
            }, $venues);

            jsonResponse([
                'venues' => $anonymousVenues,
                'event_status' => $user['event_status'],
                'can_view_all' => true
            ]);
            break;

        case 'stats':
            $stats = Votes::getStats($user['event_id']);
            jsonResponse([
                'stats' => $stats,
                'event_status' => $user['event_status']
            ]);
            break;

        default:
            jsonResponse(['error' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}
