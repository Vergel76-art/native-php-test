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

// Validate title
$title = trim($_POST['title'] ?? '');
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Title is required']);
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

$filename = $existing['filename'];
$newFile = false;

// Check if new image uploaded
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['image'];

    // Check file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_TYPES)) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, GIF, WebP']);
        exit;
    }

    // Check file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'File too large. Maximum size: 5MB']);
        exit;
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $destination = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $conn->close();
        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
        exit;
    }

    $newFile = true;
}

// Update database
$stmt = $conn->prepare('UPDATE images SET title = ?, filename = ? WHERE id = ?');
$stmt->bind_param('ssi', $title, $filename, $id);

if ($stmt->execute()) {
    // Delete old file if new one was uploaded
    if ($newFile && $existing['filename'] !== $filename) {
        $oldFile = UPLOAD_DIR . $existing['filename'];
        if (file_exists($oldFile)) {
            unlink($oldFile);
        }
    }

    $stmt->close();

    // Fetch updated record
    $result = $conn->query("SELECT * FROM images WHERE id = $id");
    $image = $result->fetch_assoc();
    $conn->close();

    echo json_encode(['success' => true, 'message' => 'Image updated successfully', 'data' => $image]);
} else {
    // Remove new file on DB error
    if ($newFile) {
        unlink(UPLOAD_DIR . $filename);
    }
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Failed to update image']);
}
