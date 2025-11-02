<?php
require_once 'config.php';

// Start session FIRST before any output
session_start();
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'count':
            $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception('Database prepare failed: ' . $conn->error);
            }
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            
            echo json_encode([
                'success' => true, 
                'count' => (int)$row['count']
            ]);
            break;
            
        case 'list':
            $sql = "SELECT id, title, message, type, is_read, created_at 
                    FROM notifications 
                    WHERE user_id = ? 
                    ORDER BY created_at DESC 
                    LIMIT 20";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception('Database prepare failed: ' . $conn->error);
            }
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $notifications = [];
            while ($row = $result->fetch_assoc()) {
                $notifications[] = [
                    'id' => (int)$row['id'],
                    'title' => $row['title'],
                    'message' => $row['message'],
                    'type' => $row['type'],
                    'is_read' => (bool)$row['is_read'],
                    'created_at' => $row['created_at']
                ];
            }
            
            echo json_encode([
                'success' => true, 
                'notifications' => $notifications
            ]);
            break;
            
        case 'mark_read':
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                throw new Exception('Invalid JSON input');
            }
            
            $notification_id = isset($input['notification_id']) ? (int)$input['notification_id'] : 0;
            
            if ($notification_id > 0) {
                $sql = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
                $stmt = $conn->prepare($sql);
            } else {
                $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
                $stmt = $conn->prepare($sql);
            }
            
            if (!$stmt) {
                throw new Exception('Database prepare failed: ' . $conn->error);
            }
            
            if ($notification_id > 0) {
                $stmt->bind_param("ii", $notification_id, $user_id);
            } else {
                $stmt->bind_param("i", $user_id);
            }
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true]);
            } else {
                throw new Exception('Failed to update notifications: ' . $stmt->error);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    error_log("Notifications error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ]);
}
?>