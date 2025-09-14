<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'facechain_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Face API configuration (if using external service)
define('FACE_API_KEY', 'your_face_api_key_here');
define('FACE_API_SECRET', 'your_face_api_secret_here');

// System configuration
define('MIN_CONFIDENCE', 0.7); // Minimum confidence for face recognition

// Start session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>