<?php
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'title' => 'Forbidden ⛔', 'message' => 'Please log in as an admin.']);
    exit;
}

include '../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    http_response_code(400);
    echo json_encode(['success' => false, 'title' => 'Error ⚠️', 'message' => 'Invalid request. Reload the page and try again.']);
    exit;
}

$news_id = (int) ($_POST['id'] ?? 0);

if ($news_id > 0) {
    $db = new Database();
    $deleted = $db->delete('news', 'id = ?', [$news_id], 'i');
    if ($deleted) {
        echo json_encode([
            'success' => true,
            'title' => 'Deleted ✅',
            'message' => 'The news item was successfully deleted.'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'title' => 'Error ⚠️',
            'message' => 'Failed to delete the news item.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'title' => 'Not Found ❌',
        'message' => 'News ID was not provided.'
    ]);
}
