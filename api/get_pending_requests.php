<?php
require_once 'config.php';

header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'staff') {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

try {
    // Get all open, unassigned consultations (matches dashboard stats)
    $sql = "SELECT c.*, u.first_name, u.last_name, u.username, u.course 
            FROM consultations c
            JOIN users u ON c.creator_id = u.id
            WHERE c.staff_id IS NULL AND c.status = 'open'
            ORDER BY c.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $result = $stmt->get_result();

    $pending_requests = [];
    while ($row = $result->fetch_assoc()) {
        $pending_requests[] = $row;
    }

    echo json_encode(['success' => true, 'pending_requests' => $pending_requests]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>