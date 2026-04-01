<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'dnd_pharmacy');

// Try to connect to database
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Database Connection Failed: " . $conn->connect_error);
    }
    
    // Set charset
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

// Application Settings
define('APP_NAME', "DND's Pharmacy POS");
define('APP_VERSION', '1.0.0');
define('CURRENCY', 'PHP');

// Session Configuration
session_start();

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>