<?php
require_once 'config.php';

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $input['action'] ?? '';

switch ($action) {
    case 'create_event':
        handleCreateEvent($user_id, $input);
        break;
    case 'events':
    default:
        handleGetEvents($user_id, $user_type);
        break;
}

function handleGetEvents($user_id, $user_type) {
    global $conn;
    
    try {
        $events = [];
        
        // Get consultations - using your consultations table
        if ($user_type === 'student') {
            $consult_sql = "SELECT 
                c.id,
                c.title,
                c.description,
                'consultation' as event_type,
                c.scheduled_date as start_time,
                DATE_ADD(c.scheduled_date, INTERVAL COALESCE(c.duration_minutes, 30) MINUTE) as end_time,
                c.meeting_link,
                CONCAT('Consultation with ', COALESCE(s.first_name, 'Staff')) as location,
                'green' as color,
                NULL as pool_id,
                c.id as consultation_id
            FROM consultations c
            LEFT JOIN users s ON c.staff_id = s.id
            WHERE c.creator_id = ? 
            AND c.scheduled_date IS NOT NULL 
            AND c.scheduled_date >= CURDATE()
            AND c.status IN ('accepted', 'in_progress', 'scheduled')";
        } else {
            $consult_sql = "SELECT 
                c.id,
                c.title,
                c.description,
                'consultation' as event_type,
                c.scheduled_date as start_time,
                DATE_ADD(c.scheduled_date, INTERVAL COALESCE(c.duration_minutes, 30) MINUTE) as end_time,
                c.meeting_link,
                CONCAT('Consultation with ', COALESCE(u.first_name, 'Student')) as location,
                'green' as color,
                NULL as pool_id,
                c.id as consultation_id
            FROM consultations c
            LEFT JOIN users u ON c.creator_id = u.id
            WHERE c.staff_id = ? 
            AND c.scheduled_date IS NOT NULL 
            AND c.scheduled_date >= CURDATE()
            AND c.status IN ('accepted', 'in_progress', 'scheduled')";
        }
        
        $consult_stmt = $conn->prepare($consult_sql);
        if ($consult_stmt) {
            $consult_stmt->bind_param("i", $user_id);
            $consult_stmt->execute();
            $consult_result = $consult_stmt->get_result();
            
            while ($event = $consult_result->fetch_assoc()) {
                if ($event['start_time']) {
                    $events[] = formatEvent($event);
                }
            }
            $consult_stmt->close();
        }
        
        // Get study pool meetings - using your pool_meetings table
        $pool_sql = "SELECT 
            pm.id,
            CONCAT('Pool Meeting: ', COALESCE(pm.title, p.title)) as title,
            pm.description,
            'pool_meeting' as event_type,
            pm.scheduled_date as start_time,
            DATE_ADD(pm.scheduled_date, INTERVAL COALESCE(pm.duration_minutes, 60) MINUTE) as end_time,
            pm.meeting_link,
            COALESCE(pm.location, 'TBA') as location,
            'blue' as color,
            p.id as pool_id,
            NULL as consultation_id
        FROM pool_meetings pm 
        JOIN study_pools p ON pm.pool_id = p.id 
        JOIN pool_members pmem ON p.id = pmem.pool_id 
        WHERE pmem.user_id = ? 
        AND pmem.status = 'active'
        AND pm.scheduled_date >= CURDATE()";
        
        $pool_stmt = $conn->prepare($pool_sql);
        if ($pool_stmt) {
            $pool_stmt->bind_param("i", $user_id);
            $pool_stmt->execute();
            $pool_result = $pool_stmt->get_result();
            
            while ($event = $pool_result->fetch_assoc()) {
                if ($event['start_time']) {
                    $events[] = formatEvent($event);
                }
            }
            $pool_stmt->close();
        }
        
        // Get personal events from calendar_events table
        $personal_sql = "SELECT 
            id,
            title,
            description,
            event_type,
            start_time,
            end_time,
            meeting_link,
            COALESCE(location, '') as location,
            'purple' as color,
            NULL as pool_id,
            NULL as consultation_id
        FROM calendar_events 
        WHERE creator_id = ? 
        AND start_time >= CURDATE()
        ORDER BY start_time ASC";
        
        $personal_stmt = $conn->prepare($personal_sql);
        if ($personal_stmt) {
            $personal_stmt->bind_param("i", $user_id);
            $personal_stmt->execute();
            $personal_result = $personal_stmt->get_result();
            
            while ($event = $personal_result->fetch_assoc()) {
                if ($event['start_time']) {
                    $events[] = formatEvent($event);
                }
            }
            $personal_stmt->close();
        }
        
        // Sort events by start time
        usort($events, function($a, $b) {
            return strtotime($a['start_time']) - strtotime($b['start_time']);
        });
        
        echo json_encode([
            'success' => true,
            'events' => $events
        ]);
        
    } catch (Exception $e) {
        error_log("Calendar events error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => 'Failed to load calendar events',
            'events' => []
        ]);
    }
}

function handleCreateEvent($user_id, $input) {
    global $conn;
    
    try {
        $required = ['title', 'start_time'];
        foreach ($required as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field '$field' is required");
            }
        }
        
        $title = trim($input['title']);
        $description = trim($input['description'] ?? '');
        $event_type = trim($input['event_type'] ?? 'personal');
        $start_time = $input['start_time'];
        $end_time = $input['end_time'] ?? date('Y-m-d H:i:s', strtotime($start_time . ' +1 hour'));
        $meeting_link = trim($input['meeting_link'] ?? '');
        $location = trim($input['location'] ?? '');
        $pool_id = isset($input['pool_id']) ? (int)$input['pool_id'] : null;
        $consultation_id = isset($input['consultation_id']) ? (int)$input['consultation_id'] : null;
        
        // Validate dates
        if (!strtotime($start_time) || !strtotime($end_time)) {
            throw new Exception("Invalid date format");
        }
        
        if (strtotime($end_time) <= strtotime($start_time)) {
            throw new Exception("End time must be after start time");
        }
        
        $sql = "INSERT INTO calendar_events (
            title, description, event_type, pool_id, consultation_id,
            creator_id, start_time, end_time, meeting_link, location
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("Failed to prepare statement");
        }
        
        $stmt->bind_param(
            "sssiisssss", 
            $title, $description, $event_type, $pool_id, $consultation_id,
            $user_id, $start_time, $end_time, $meeting_link, $location
        );
        
        if ($stmt->execute()) {
            echo json_encode([
                'success' => true,
                'event_id' => $stmt->insert_id,
                'message' => 'Event created successfully'
            ]);
        } else {
            throw new Exception("Failed to execute query");
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Create event error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

function formatEvent($event) {
    return [
        'id' => (int)$event['id'],
        'title' => htmlspecialchars($event['title']),
        'description' => htmlspecialchars($event['description'] ?? ''),
        'event_type' => $event['event_type'],
        'start_time' => $event['start_time'],
        'end_time' => $event['end_time'],
        'meeting_link' => $event['meeting_link'] ?? '',
        'location' => htmlspecialchars($event['location'] ?? ''),
        'color' => $event['color'] ?? 'blue',
        'pool_id' => $event['pool_id'] ? (int)$event['pool_id'] : null,
        'consultation_id' => $event['consultation_id'] ? (int)$event['consultation_id'] : null
    ];
}
?>