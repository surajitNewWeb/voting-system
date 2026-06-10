<?php
// check_error.php - Place this in your root directory
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h1>Debugging Voting System</h1>";

// Check PHP version
echo "<p>PHP Version: " . phpversion() . "</p>";

// Check if config file exists
if (file_exists('config/config.php')) {
    echo "<p style='color:green'>✓ config/config.php exists</p>";
    require_once 'config/config.php';
} else {
    die("<p style='color:red'>✗ config/config.php not found!</p>");
}
?>