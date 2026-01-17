<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

$conn = getDbConnection();
$result = $conn->query('SELECT * FROM images ORDER BY created_at DESC');

$images = [];
while ($row = $result->fetch_assoc()) {
    $images[] = $row;
}

$conn->close();

echo json_encode(['success' => true, 'data' => $images]);
