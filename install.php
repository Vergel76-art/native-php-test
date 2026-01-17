<?php
/**
 * Database Installation Script
 * Run this file once to create the database and table.
 * Access via: http://localhost/install.php
 */

$host = 'localhost';
$user = 'root';
$pass = '';
$dbName = 'image_upload_app';

echo "<h2>Image Upload App - Database Setup</h2>";

// Connect to MySQL
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("<p style='color:red;'>Connection failed: " . $conn->connect_error . "</p>");
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS `$dbName`";
if ($conn->query($sql) === TRUE) {
    echo "<p style='color:green;'>✓ Database '$dbName' created or already exists.</p>";
} else {
    die("<p style='color:red;'>Error creating database: " . $conn->error . "</p>");
}

// Select database
$conn->select_db($dbName);

// Create images table
$sql = "CREATE TABLE IF NOT EXISTS `images` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `filename` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql) === TRUE) {
    echo "<p style='color:green;'>✓ Table 'images' created or already exists.</p>";
} else {
    die("<p style='color:red;'>Error creating table: " . $conn->error . "</p>");
}

$conn->close();

echo "<hr>";
echo "<p><strong>Setup complete!</strong></p>";
echo "<p><a href='index.php'>Go to Image Gallery →</a></p>";
echo "<p style='color:orange;'><em>Note: Delete this file after installation for security.</em></p>";
