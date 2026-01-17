<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Validate title
$title = trim($_POST['title'] ?? '');
if (empty($title)) {
    echo json_encode(['success' => false, 'message' => 'Title is required']);
    exit;
}

// Validate file
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Please select an image file']);
    exit;
}

$file = $_FILES['image'];

// Check file type
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, ALLOWED_TYPES)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Allowed: JPG, PNG, GIF, WebP']);
    exit;
}

// Check file size
if ($file['size'] > MAX_FILE_SIZE) {
    echo json_encode(['success' => false, 'message' => 'File too large. Maximum size: 5MB']);
    exit;
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = uniqid() . '_' . time() . '.' . $extension;
$destination = UPLOAD_DIR . $filename;

// Move uploaded file
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
    exit;
}

// Insert into database
$conn = getDbConnection();
$stmt = $conn->prepare('INSERT INTO images (title, filename) VALUES (?, ?)');
$stmt->bind_param('ss', $title, $filename);

if ($stmt->execute()) {
    $id = $conn->insert_id;
    $stmt->close();

    // Fetch the created record
    $result = $conn->query("SELECT * FROM images WHERE id = $id");
    $image = $result->fetch_assoc();
    $conn->close();

    echo json_encode(['success' => true, 'message' => 'Image uploaded successfully', 'data' => $image]);
} else {
    unlink($destination); // Remove uploaded file on DB error
    $conn->close();
    echo json_encode(['success' => false, 'message' => 'Failed to save image data']);
}
