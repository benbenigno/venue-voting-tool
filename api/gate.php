<?php
/**
 * Site Gate API - Password protection for the entire site
 */

require_once __DIR__ . '/../includes/config.php';
session_start();

header('Content-Type: application/json');

// Site password - change this to update the access password
define('SITE_PASSWORD', '@6663rd!');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'verify':
            if ($method !== 'POST') {
                jsonResponse(['error' => 'Method not allowed'], 405);
            }

            $data = json_decode(file_get_contents('php://input'), true);
            $password = $data['password'] ?? '';

            if ($password === SITE_PASSWORD) {
                $_SESSION['site_access_granted'] = true;
                jsonResponse(['success' => true]);
            } else {
                jsonResponse(['error' => 'Invalid password'], 401);
            }
            break;

        case 'status':
            $granted = isset($_SESSION['site_access_granted']) && $_SESSION['site_access_granted'] === true;
            jsonResponse(['access_granted' => $granted]);
            break;

        case 'revoke':
            unset($_SESSION['site_access_granted']);
            jsonResponse(['success' => true]);
            break;

        default:
            jsonResponse(['error' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    jsonResponse(['error' => $e->getMessage()], 400);
}
