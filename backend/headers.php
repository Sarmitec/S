<?php
// Centralized CORS and Security Headers

// In production, replace '*' with your specific frontend domain (e.g., http://localhost:3000)
$allowedOrigin = '*'; 

// If credentials (cookies/sessions) are needed, Origin cannot be '*'
// We detect the origin if it's a known safe one, or just set it to the requester for development
if (isset($_SERVER['HTTP_ORIGIN'])) {
    $allowedOrigin = $_SERVER['HTTP_ORIGIN'];
}

header("Access-Control-Allow-Origin: $allowedOrigin");
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
?>
