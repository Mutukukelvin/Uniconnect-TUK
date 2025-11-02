<?php
require_once 'config.php';

// Start session to check authentication
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

function jsonResponse($success, $data = [], $error = '') {
    $response = ['success' => $success];
    if ($success) {
        $response['data'] = $data;
    } else {
        $response['error'] = $error;
    }
    echo json_encode($response);
    exit;
}

try {
    $stats = [];

    // ACTIVE POOLS
    if ($user_type === 'student') {
        $pools_sql = "SELECT COUNT(DISTINCT pm.pool_id) as count 
                     FROM pool_members pm 
                     JOIN pools p ON pm.pool_id = p.id 
                     WHERE pm.user_id = ? AND pm.status = 'joined' AND p.published = 1";
        $pools_stmt = $conn->prepare($pools_sql);
        $pools_stmt->bind_param("i", $user_id);
    } else {
        $pools_sql = "SELECT COUNT(DISTINCT p.id) as count 
                     FROM pools p 
                     LEFT JOIN pool_members pm ON p.id = pm.pool_id 
                     WHERE (p.creator_id = ? OR pm.user_id = ?) 
                     AND p.published = 1 
                     AND (pm.status = 'joined' OR pm.status IS NULL)";
        $pools_stmt = $conn->prepare($pools_sql);
        $pools_stmt->bind_param("ii", $user_id, $user_id);
    }
    $pools_stmt->execute();
    $pools_result = $pools_stmt->get_result();
    $stats['pools_count'] = $pools_result->fetch_assoc()['count'] ?? 0;
    $pools_stmt->close();

    // ACTIVE CONSULTATIONS - FIXED FOR STAFF
    if ($user_type === 'student') {
        $consults_sql = "SELECT COUNT(*) as count 
                        FROM consultations 
                        WHERE creator_id = ? 
                        AND status IN ('open', 'accepted', 'in_progress')";
        $consults_stmt = $conn->prepare($consults_sql);
        $consults_stmt->bind_param("i", $user_id);
    } else {
        // Staff: Only count consultations in their department AND (assigned to them OR unassigned)
        $consults_sql = "SELECT COUNT(*) as count 
                        FROM consultations 
                        WHERE department = (SELECT department FROM users WHERE id = ?)
                        AND status IN ('open', 'accepted', 'in_progress')";
        $consults_stmt = $conn->prepare($consults_sql);
        $consults_stmt->bind_param("i", $user_id);
    }
    $consults_stmt->execute();
    $consults_result = $consults_stmt->get_result();
    $stats['consultations_count'] = $consults_result->fetch_assoc()['count'] ?? 0;
    $consults_stmt->close();

    // UNREAD NOTIFICATIONS
    $notifs_sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
    $notifs_stmt = $conn->prepare($notifs_sql);
    $notifs_stmt->bind_param("i", $user_id);
    $notifs_stmt->execute();
    $notifs_result = $notifs_stmt->get_result();
    $stats['notifications_count'] = $notifs_result->fetch_assoc()['count'] ?? 0;
    $notifs_stmt->close();

    // UPCOMING EVENTS
    $events_sql = "SELECT COUNT(*) as count FROM calendar_events 
                  WHERE creator_id = ? AND start_time >= NOW()";
    $events_stmt = $conn->prepare($events_sql);
    $events_stmt->bind_param("i", $user_id);
    $events_stmt->execute();
    $events_result = $events_stmt->get_result();
    $stats['events_count'] = $events_result->fetch_assoc()['count'] ?? 0;
    $events_stmt->close();

    // STAFF-SPECIFIC STATISTICS - FIXED
    if ($user_type === 'staff') {
        // Department Requests: all consultations in staff's department
        $consults_sql = "SELECT COUNT(*) as count 
                        FROM consultations 
                        WHERE department = (SELECT department FROM users WHERE id = ?)";
        $consults_stmt = $conn->prepare($consults_sql);
        $consults_stmt->bind_param("i", $user_id);

        // Pending Requests: all open, unassigned consultations (any department)
        $pending_sql = "SELECT COUNT(*) as count 
                       FROM consultations 
                       WHERE staff_id IS NULL 
                       AND status = 'open'";
        $pending_stmt = $conn->prepare($pending_sql);
        // No department filter, just count all open, unassigned
        $pending_stmt->execute();
        $pending_result = $pending_stmt->get_result();
        $stats['pending_requests'] = $pending_result->fetch_assoc()['count'] ?? 0;
        $pending_stmt->close();

        // My assigned consultations
        $my_consults_sql = "SELECT COUNT(*) as count 
                           FROM consultations 
                           WHERE staff_id = ? 
                           AND status IN ('accepted', 'in_progress')";
        $my_consults_stmt = $conn->prepare($my_consults_sql);
        $my_consults_stmt->bind_param("i", $user_id);
        $my_consults_stmt->execute();
        $my_consults_result = $my_consults_stmt->get_result();
        $stats['my_consultations'] = $my_consults_result->fetch_assoc()['count'] ?? 0;
        $my_consults_stmt->close();

        // Upcoming scheduled consultations (only assigned to them)
        $upcoming_consults_sql = "SELECT COUNT(*) as count 
                                 FROM consultations 
                                 WHERE staff_id = ? 
                                 AND status IN ('accepted', 'in_progress')
                                 AND scheduled_date >= NOW()";
        $upcoming_consults_stmt = $conn->prepare($upcoming_consults_sql);
        $upcoming_consults_stmt->bind_param("i", $user_id);
        $upcoming_consults_stmt->execute();
        $upcoming_consults_result = $upcoming_consults_stmt->get_result();
        $stats['upcoming_consultations'] = $upcoming_consults_result->fetch_assoc()['count'] ?? 0;
        $upcoming_consults_stmt->close();
    }

    // STUDENT-SPECIFIC STATISTICS
    if ($user_type === 'student') {
        // Available public pools to join
        $available_pools_sql = "SELECT COUNT(*) as count 
                               FROM pools p
                               LEFT JOIN pool_members pm ON p.id = pm.pool_id AND pm.user_id = ?
                               WHERE p.published = 1 
                               AND p.is_private = 0 
                               AND pm.user_id IS NULL
                               AND p.status = 'active'";
        $available_pools_stmt = $conn->prepare($available_pools_sql);
        $available_pools_stmt->bind_param("i", $user_id);
        $available_pools_stmt->execute();
        $available_pools_result = $available_pools_stmt->get_result();
        $stats['available_pools'] = $available_pools_result->fetch_assoc()['count'] ?? 0;
        $available_pools_stmt->close();

        // Pending consultation requests (their own)
        $student_pending_sql = "SELECT COUNT(*) as count 
                               FROM consultations 
                               WHERE creator_id = ? AND status = 'open'";
        $student_pending_stmt = $conn->prepare($student_pending_sql);
        $student_pending_stmt->bind_param("i", $user_id);
        $student_pending_stmt->execute();
        $student_pending_result = $student_pending_stmt->get_result();
        $stats['pending_consultations'] = $student_pending_result->fetch_assoc()['count'] ?? 0;
        $student_pending_stmt->close();
    }

    // RECENT ACTIVITY
    $activity_sql = "SELECT n.* 
                    FROM notifications n 
                    WHERE n.user_id = ? 
                    ORDER BY n.created_at DESC 
                    LIMIT 5";
    $activity_stmt = $conn->prepare($activity_sql);
    $activity_stmt->bind_param("i", $user_id);
    $activity_stmt->execute();
    $activity_result = $activity_stmt->get_result();
    $stats['recent_activity'] = [];
    
    while ($row = $activity_result->fetch_assoc()) {
        $stats['recent_activity'][] = [
            'id' => $row['id'],
            'title' => $row['title'],
            'message' => $row['message'],
            'type' => $row['type'],
            'icon' => getNotificationIcon($row['type']),
            'created_at' => $row['created_at'],
            'is_read' => $row['is_read']
        ];
    }
    $activity_stmt->close();

    jsonResponse(true, $stats);

} catch (Exception $e) {
    jsonResponse(false, [], 'Database error: ' . $e->getMessage());
}

function getNotificationIcon($type) {
    $icons = [
        'pool_invite' => 'users',
        'consultation_request' => 'message-circle',
        'consultation_accepted' => 'check-circle',
        'consultation_scheduled' => 'calendar',
        'consultation_completed' => 'check-square',
        'message' => 'message-square',
        'system' => 'info',
        'success' => 'check-circle',
        'info' => 'info',
        'warning' => 'alert-triangle',
        'error' => 'alert-circle'
    ];
    
    return $icons[$type] ?? 'bell';
}
?>