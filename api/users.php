<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once 'config.php';

$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'list':
    default:
        handleListUsers();
        break;
}

function handleListUsers() {
    global $conn;
    
    $sql = "SELECT id, username, email, user_type, first_name, last_name, created_at 
            FROM users 
            ORDER BY created_at DESC";
    
    $result = $conn->query($sql);
    $users = [];
    
    while ($user = $result->fetch_assoc()) {
        $users[] = $user;
    }
    
    echo json_encode(['success' => true, 'users' => $users]);
}
?>