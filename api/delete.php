<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Validate ID
$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid image ID']);
    exit;
}

$conn = getDbConnection();

// Get existing record
$stmt = $conn->prepare('SELECT filename FROM images WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$existing = $result->fetch_assoc();
$stmt->close();

if (!$existing) {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Image not found']);
    exit;
}

// Delete from database
$stmt = $conn->prepare('DELETE FROM images WHERE id = ?');
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    // Delete file
    $filePath = UPLOAD_DIR . $existing['filename'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }

    $stmt->close();
    $conn->close();

    echo json_encode(['success' => true, 'message' => 'Image deleted successfully']);
} else {
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Failed to delete image']);
}
