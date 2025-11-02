<?php
require_once 'config.php';

// Set proper error reporting for production
error_reporting(E_ALL);
ini_set('display_errors', 0); // Disable output of errors
ini_set('log_errors', 1); // Enable error logging
ini_set('error_log', 'php_errors.log'); // Log errors to file

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clean any previous output
if (ob_get_length()) ob_clean();

// Set content type first to ensure JSON output
header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Get input data safely
$input = [];
$raw_input = file_get_contents('php://input');
if (!empty($raw_input)) {
    $input = json_decode($raw_input, true) ?? [];
}

$action = $_GET['action'] ?? $input['action'] ?? '';

function jsonResponse($success, $data = [], $error = '') {
    // Clean any previous output to ensure clean JSON
    if (ob_get_length()) ob_clean();
    
    $response = ['success' => $success];
    if ($success) {
        $response['data'] = $data;
    } else {
        $response['error'] = $error;
        http_response_code(400);
    }
    echo json_encode($response);
    exit;
}

// Helper to bind params dynamically to a mysqli_stmt (bind_param requires references)
function mysqli_bind_params($stmt, $types, $params) {
    if (empty($params)) {
        return true;
    }
    // Create an array of references
    $refs = [];
    foreach ($params as $key => $value) {
        $refs[$key] = &$params[$key];
    }
    array_unshift($refs, $types);
    return call_user_func_array([$stmt, 'bind_param'], $refs);
}

// Handle database connection error
if (!$conn) {
    jsonResponse(false, [], 'Database connection failed');
}

try {
    switch ($action) {
        case 'create':
            handleCreateConsultation($input);
            break;
        case 'accept':
            handleAcceptConsultation($input);
            break;
        case 'update':
            handleUpdateConsultation($input);
            break;
        case 'delete':
            handleDeleteConsultation($input);
            break;
        case 'schedule':
            handleScheduleConsultation($input);
            break;
        case 'merge':
            handleMergeConsultations($input);
            break;
        case 'participants':
            handleGetParticipants($input);
            break;
        case 'generate_meet_link':
            handleGenerateMeetLink($input);
            break;
        case 'details':
            handleGetConsultationDetails($input);
            break;
        case 'chat_send':
            handleSendChatMessage($input);
            break;
        case 'chat_messages':
            handleGetChatMessages($input);
            break;
        case 'list':
        default:
            handleListConsultations();
            break;
    }
} catch (Exception $e) {
    jsonResponse(false, [], 'An error occurred: ' . $e->getMessage());
}

function handleCreateConsultation($input) {
    global $conn, $user_id, $user_type;
    
    // Only students can create consultations
    if ($user_type !== 'student') {
        jsonResponse(false, [], 'Only students can create consultation requests');
    }
    
    $required = ['title', 'description', 'department', 'topic'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            jsonResponse(false, [], "Field '$field' is required");
        }
    }
    
    $title = trim($input['title']);
    $description = trim($input['description']);
    $department = trim($input['department']);
    $course = trim($input['course'] ?? '');
    $topic = trim($input['topic']);
    $priority = trim($input['priority'] ?? 'medium');
    $consultation_type = trim($input['consultation_type'] ?? 'individual');
    $max_participants = intval($input['max_participants'] ?? 1);
    $published = boolval($input['published'] ?? true);

    if (!in_array($priority, ['low', 'medium', 'high'])) {
        jsonResponse(false, [], 'Invalid priority level');
    }

    if ($consultation_type === 'group' && $max_participants < 2) {
        jsonResponse(false, [], 'Group consultations must allow at least 2 participants');
    }

    $sql = "INSERT INTO consultations (title, description, creator_id, department, course, 
                                      topic, priority, consultation_type, max_participants, published) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    
    $stmt->bind_param("ssisssssii", $title, $description, $user_id, $department, $course, 
                     $topic, $priority, $consultation_type, $max_participants, $published);
    
    if ($stmt->execute()) {
        $consultation_id = $stmt->insert_id;
        
        // Add creator as participant
        $participant_sql = "INSERT INTO consultation_participants (consultation_id, user_id, role) 
                           VALUES (?, ?, 'creator')";
        $participant_stmt = $conn->prepare($participant_sql);
        if ($participant_stmt) {
            $participant_stmt->bind_param("ii", $consultation_id, $user_id);
            $participant_stmt->execute();
            $participant_stmt->close();
        }
        
        jsonResponse(true, ['consultation_id' => $consultation_id], 'Consultation request created successfully');
    } else {
        jsonResponse(false, [], 'Failed to create consultation request: ' . $stmt->error);
    }
    $stmt->close();
}

function handleAcceptConsultation($input) {
    global $conn, $user_id, $user_type;
    
    // Only staff can accept consultations
    if ($user_type !== 'staff') {
        jsonResponse(false, [], 'Only staff can accept consultations');
    }
    
    $consultation_id = intval($input['consultation_id'] ?? 0);
    
    if ($consultation_id === 0) {
        jsonResponse(false, [], 'Invalid consultation ID');
    }

    $conn->begin_transaction();

    try {
        // Check if consultation is available
        $check_sql = "SELECT id, title, creator_id FROM consultations 
                     WHERE id = ? AND status = 'open' AND staff_id IS NULL";
        $check_stmt = $conn->prepare($check_sql);
        if (!$check_stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        $check_stmt->bind_param("i", $consultation_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows === 0) {
            throw new Exception('Consultation not available or already accepted');
        }
        
        $consultation = $check_result->fetch_assoc();
        $check_stmt->close();

        // Accept consultation
        $accept_sql = "UPDATE consultations SET status = 'accepted', staff_id = ? WHERE id = ?";
        $accept_stmt = $conn->prepare($accept_sql);
        if (!$accept_stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        $accept_stmt->bind_param("ii", $user_id, $consultation_id);
        
        if (!$accept_stmt->execute() || $accept_stmt->affected_rows === 0) {
            throw new Exception('Failed to accept consultation');
        }
        $accept_stmt->close();

        // Add staff as participant
        $staff_participant_sql = "INSERT INTO consultation_participants (consultation_id, user_id, role) 
                                 VALUES (?, ?, 'staff')";
        $staff_participant_stmt = $conn->prepare($staff_participant_sql);
        if ($staff_participant_stmt) {
            $staff_participant_stmt->bind_param("ii", $consultation_id, $user_id);
            $staff_participant_stmt->execute();
            $staff_participant_stmt->close();
        }

        // Add system message to chat
        $staff_sql = "SELECT first_name, last_name FROM users WHERE id = ?";
        $staff_stmt = $conn->prepare($staff_sql);
        if ($staff_stmt) {
            $staff_stmt->bind_param("i", $user_id);
            $staff_stmt->execute();
            $staff_result = $staff_stmt->get_result();
            if ($staff_result->num_rows > 0) {
                $staff = $staff_result->fetch_assoc();
                $staff_name = $staff['first_name'] . ' ' . $staff['last_name'];
                
                $chat_sql = "INSERT INTO consultation_chat (consultation_id, user_id, message, message_type) 
                            VALUES (?, ?, ?, 'system')";
                $chat_stmt = $conn->prepare($chat_sql);
                if ($chat_stmt) {
                    $system_message = "Consultation accepted by staff: " . $staff_name;
                    $chat_stmt->bind_param("iis", $consultation_id, $user_id, $system_message);
                    $chat_stmt->execute();
                    $chat_stmt->close();
                }
            }
            $staff_stmt->close();
        }

        $conn->commit();
        jsonResponse(true, [], 'Consultation accepted successfully');

    } catch (Exception $e) {
        $conn->rollback();
        jsonResponse(false, [], $e->getMessage());
    }
}

function handleGetConsultationDetails($input) {
    global $conn, $user_id, $user_type;
    
    $consultation_id = intval($_GET['consultation_id'] ?? $input['consultation_id'] ?? 0);
    
    if ($consultation_id === 0) {
        jsonResponse(false, [], 'Invalid consultation ID');
    }

    // Build query based on user type
    if ($user_type === 'staff') {
        $sql = "SELECT c.*, 
                       u.first_name as student_first_name, u.last_name as student_last_name,
                       u.username as student_username, u.department as student_department,
                       u.course as student_course,
                       CASE 
                           WHEN EXISTS (SELECT 1 FROM merged_consultation_links mcl WHERE mcl.original_consultation_id = c.id) THEN 1
                           ELSE 0
                       END as is_merged
                FROM consultations c
                JOIN users u ON c.creator_id = u.id
                WHERE c.id = ?";
        $stmt = $conn->prepare($sql);
    } else {
        $sql = "SELECT c.*, 
                       u.username as staff_name, u.first_name as staff_first_name, 
                       u.last_name as staff_last_name,
                       CASE 
                           WHEN EXISTS (SELECT 1 FROM merged_consultation_links mcl WHERE mcl.original_consultation_id = c.id) THEN 1
                           ELSE 0
                       END as is_merged
                FROM consultations c
                LEFT JOIN users u ON c.staff_id = u.id
                WHERE c.id = ? AND c.creator_id = ?";
        $stmt = $conn->prepare($sql);
    }
    
    if (!$stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    
    if ($user_type === 'staff') {
        $stmt->bind_param("i", $consultation_id);
    } else {
        $stmt->bind_param("ii", $consultation_id, $user_id);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        jsonResponse(false, [], 'Consultation not found');
    }
    
    $consultation = $result->fetch_assoc();
    $stmt->close();
    
    // Get merged consultations info if this consultation is part of a merged consultation
    if ($consultation['is_merged']) {
        $merged_sql = "SELECT mc.* 
                      FROM merged_consultations mc
                      JOIN merged_consultation_links mcl ON mc.id = mcl.merged_consultation_id
                      WHERE mcl.original_consultation_id = ?";
        $merged_stmt = $conn->prepare($merged_sql);
        if ($merged_stmt) {
            $merged_stmt->bind_param("i", $consultation_id);
            $merged_stmt->execute();
            $merged_result = $merged_stmt->get_result();
            $consultation['merged_info'] = [];
            while ($merged = $merged_result->fetch_assoc()) {
                $consultation['merged_info'][] = $merged;
            }
            $merged_stmt->close();
        }
    }
    
    // Return in consistent format
    jsonResponse(true, [
        'consultation' => $consultation
    ]);
}

function handleListConsultations() {
    global $conn, $user_id, $user_type;
    
    $filter = $_GET['filter'] ?? 'all';
    
    try {
        if ($user_type === 'student') {
            // Students see their own consultations and any merged consultations they're part of
            $sql = "SELECT c.*, 
                           u.username as staff_name,
                           u2.first_name as staff_first_name, u2.last_name as staff_last_name,
                           CASE 
                               WHEN c.creator_id = ? THEN 'my_consultation'
                               WHEN EXISTS (
                                   SELECT 1 FROM merged_consultation_links mcl 
                                   WHERE mcl.original_consultation_id = c.id 
                                   AND mcl.merged_consultation_id IN (
                                       SELECT mcl2.merged_consultation_id FROM merged_consultation_links mcl2
                                       JOIN consultations c2 ON mcl2.original_consultation_id = c2.id
                                       WHERE c2.creator_id = ?
                                   )
                               ) THEN 'merged_consultation'
                               ELSE 'other'
                           END as consultation_origin
                    FROM consultations c 
                    LEFT JOIN users u ON c.staff_id = u.id 
                    LEFT JOIN users u2 ON c.staff_id = u2.id 
                    WHERE c.creator_id = ? 
                       OR EXISTS (
                           SELECT 1 FROM merged_consultation_links mcl 
                           WHERE mcl.original_consultation_id = c.id 
                           AND mcl.merged_consultation_id IN (
                               SELECT mcl2.merged_consultation_id FROM merged_consultation_links mcl2
                               JOIN consultations c2 ON mcl2.original_consultation_id = c2.id
                               WHERE c2.creator_id = ?
                           )
                       )
                    ORDER BY c.created_at DESC";
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception('Database error: ' . $conn->error);
            }
            $stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
        } else {
            // Staff see consultations with filtering
            $base_sql = "SELECT c.*, 
                           u.username as creator_name, u.first_name as student_first_name,
                           u.last_name as student_last_name, u.department as student_department,
                           u.course as student_course,
                           CASE 
                               WHEN EXISTS (SELECT 1 FROM merged_consultation_links mcl WHERE mcl.original_consultation_id = c.id) THEN 1
                               ELSE 0
                           END as is_merged
                    FROM consultations c 
                    JOIN users u ON c.creator_id = u.id 
                    WHERE 1=1";
            
            // Add filter conditions
            $params = [];
            $types = "";
            
            // Get staff's department for filtering
            $staff_dept_sql = "SELECT department FROM users WHERE id = ?";
            $dept_stmt = $conn->prepare($staff_dept_sql);
            $dept_stmt->bind_param("i", $user_id);
            $dept_stmt->execute();
            $staff_department = $dept_stmt->get_result()->fetch_assoc()['department'];
            $dept_stmt->close();

            switch ($filter) {
                case 'my':
                    // Show consultations from staff's department
                    $base_sql .= " AND c.department = ?";
                    $params[] = $staff_department;
                    $types .= "s";
                    break;
                case 'other':
                    // Show consultations from other departments
                    $base_sql .= " AND (c.department != ? OR c.department IS NULL)";
                    $params[] = $staff_department;
                    $types .= "s";
                    break;
                case 'merged':
                    // Show only merged consultations
                    $base_sql .= " AND EXISTS (SELECT 1 FROM merged_consultation_links mcl WHERE mcl.original_consultation_id = c.id)";
                    break;
                case 'accepted':
                    // Show only consultations accepted by this staff member
                    $base_sql .= " AND c.staff_id = ?";
                    $params[] = $user_id;
                    $types .= "i";
                    break;
                case 'all':
                default:
                    // No department filter for 'all'
                    break;
            }
            
            $sql = $base_sql . " ORDER BY 
                        CASE 
                            WHEN c.staff_id = ? THEN 0
                            WHEN c.staff_id IS NULL THEN 1
                            ELSE 2
                        END,
                        c.priority DESC,
                        c.created_at DESC";
            
            $params[] = $user_id;
            $types .= "i";
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception('Database error: ' . $conn->error);
            }
            
            if (!empty($params)) {
                mysqli_bind_params($stmt, $types, $params);
            }
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $consultations = [];
        
        while ($consult = $result->fetch_assoc()) {
            $consultations[] = $consult;
        }
        $stmt->close();
        
        // Return data in the exact format expected by frontend
        // Clean any buffered output before JSON response
        if (ob_get_length()) ob_clean();
        
        $response_data = [
            'consultations' => $consultations,
            'count' => count($consultations)
        ];
        
        echo json_encode([
            'success' => true,
            'data' => $response_data
        ]);
        
    } catch (Exception $e) {
        // Clean any buffered output before error response
        if (ob_get_length()) ob_clean();
        
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

function handleScheduleConsultation($input) {
    global $conn, $user_id, $user_type;
    
    if ($user_type !== 'staff') {
        jsonResponse(false, [], 'Only staff can schedule consultations');
    }
    
    $consultation_id = intval($input['consultation_id'] ?? 0);
    $scheduled_date = $input['scheduled_date'] ?? null;
    $duration_minutes = intval($input['duration_minutes'] ?? 30);
    
    if ($consultation_id === 0 || !$scheduled_date) {
        jsonResponse(false, [], 'Consultation ID and scheduled date are required');
    }

    // Check if user is the assigned staff
    $check_sql = "SELECT id FROM consultations WHERE id = ? AND staff_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    if (!$check_stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $check_stmt->bind_param("ii", $consultation_id, $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows === 0) {
        $check_stmt->close();
        jsonResponse(false, [], 'Not authorized to schedule this consultation');
    }
    $check_stmt->close();

    // Generate a mock Google Meet link
    $meet_link = "https://meet.google.com/" . substr(md5(uniqid() . $consultation_id), 0, 12);
    
    // Update consultation with meeting details
    $update_sql = "UPDATE consultations SET meeting_link = ?, scheduled_date = ?, duration_minutes = ?, status = 'in_progress' 
                   WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    if (!$update_stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $update_stmt->bind_param("ssii", $meet_link, $scheduled_date, $duration_minutes, $consultation_id);
    
    if ($update_stmt->execute()) {
        // Add system message to chat
        $chat_sql = "INSERT INTO consultation_chat (consultation_id, user_id, message, message_type) 
                    VALUES (?, ?, ?, 'system')";
        $chat_stmt = $conn->prepare($chat_sql);
        if ($chat_stmt) {
            $system_message = "Consultation scheduled for " . date('F j, Y g:i A', strtotime($scheduled_date));
            $chat_stmt->bind_param("iis", $consultation_id, $user_id, $system_message);
            $chat_stmt->execute();
            $chat_stmt->close();
        }
        
        jsonResponse(true, ['meet_link' => $meet_link], 'Meeting scheduled successfully');
    } else {
        jsonResponse(false, [], 'Failed to schedule meeting: ' . $update_stmt->error);
    }
    $update_stmt->close();
}

function handleMergeConsultations($input) {
    global $conn, $user_id, $user_type;
    
    if ($user_type !== 'staff') {
        jsonResponse(false, [], 'Only staff can merge consultations');
    }
    
    $consultation_ids = $input['consultation_ids'] ?? [];
    $title = trim($input['title'] ?? '');
    $description = trim($input['description'] ?? '');
    
    if (count($consultation_ids) < 2) {
        jsonResponse(false, [], 'Please select at least 2 consultations to merge');
    }
    
    if (empty($title)) {
        jsonResponse(false, [], 'Title is required for merged consultation');
    }

    $conn->begin_transaction();

    try {
        // Verify all consultations are accepted by this staff member
        $num_ids = count($consultation_ids);
        $placeholders = str_repeat('?,', $num_ids - 1) . '?';
        $check_sql = "SELECT id, title, creator_id, department FROM consultations 
                     WHERE id IN ($placeholders) 
                     AND status = 'accepted' 
                     AND staff_id = ?";

        $check_stmt = $conn->prepare($check_sql);
        if (!$check_stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        // Types string must match number of params
        $types = str_repeat('i', $num_ids) . 'i';
        $params = array_merge($consultation_ids, [$user_id]);
        if (strlen($types) !== count($params)) {
            throw new Exception('Internal error: types string does not match number of params for merge check');
        }
        mysqli_bind_params($check_stmt, $types, $params);
        $check_stmt->execute();
        $result = $check_stmt->get_result();

        $valid_consultations = [];
        while ($row = $result->fetch_assoc()) {
            $valid_consultations[] = $row;
        }
        $check_stmt->close();

        if (count($valid_consultations) !== $num_ids) {
            throw new Exception('Some consultations are not accepted by you or are not available for merging');
        }

        // Create merged consultation in merged_consultations table
        $merged_sql = "INSERT INTO merged_consultations (title, description, staff_id, scheduled_date, status) 
                      VALUES (?, ?, ?, NOW(), 'scheduled')";
        $merged_stmt = $conn->prepare($merged_sql);
        if (!$merged_stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        $merged_stmt->bind_param("ssi", $title, $description, $user_id);

        if (!$merged_stmt->execute()) {
            throw new Exception('Failed to create merged consultation');
        }

        $merged_id = $merged_stmt->insert_id;
        $merged_stmt->close();

        // Create links between original consultations and merged consultation
        foreach ($consultation_ids as $orig_id) {
            $link_sql = "INSERT INTO merged_consultation_links (merged_consultation_id, original_consultation_id) 
                         VALUES (?, ?)";
            $link_stmt = $conn->prepare($link_sql);
            if (!$link_stmt) {
                throw new Exception('Database error: ' . $conn->error);
            }
            $link_stmt->bind_param("ii", $merged_id, $orig_id);
            if (!$link_stmt->execute()) {
                throw new Exception('Failed to create merge link');
            }
            $link_stmt->close();
        }

        // Update original consultations status to 'merged'
        $update_sql = "UPDATE consultations SET status = 'merged' WHERE id IN ($placeholders)";
        $update_stmt = $conn->prepare($update_sql);
        if (!$update_stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        $update_types = str_repeat('i', $num_ids);
        if (strlen($update_types) !== count($consultation_ids)) {
            throw new Exception('Internal error: types string does not match number of params for update');
        }
        mysqli_bind_params($update_stmt, $update_types, $consultation_ids);
        $update_stmt->execute();
        $update_stmt->close();

        // Add system messages to original consultations
        $system_message = "This consultation has been merged into a group consultation: \"$title\"";
        foreach ($consultation_ids as $orig_id) {
            $chat_sql = "INSERT INTO consultation_chat (consultation_id, user_id, message, message_type) 
                        VALUES (?, ?, ?, 'system')";
            $chat_stmt = $conn->prepare($chat_sql);
            if ($chat_stmt) {
                $chat_stmt->bind_param("iis", $orig_id, $user_id, $system_message);
                $chat_stmt->execute();
                $chat_stmt->close();
            }
        }

        // Create a consultation record for the merged group (optional - for easier tracking)
        $group_consultation_sql = "INSERT INTO consultations (title, description, creator_id, department, 
                                  consultation_type, max_participants, status, published, staff_id) 
                              VALUES (?, ?, ?, ?, 'group', 10, 'in_progress', 1, ?)";
        $group_stmt = $conn->prepare($group_consultation_sql);
        if ($group_stmt) {
            $first_consultation = $valid_consultations[0];
            $group_stmt->bind_param("ssisi", $title, $description, $first_consultation['creator_id'], 
                                  $first_consultation['department'], $user_id);
            $group_stmt->execute();
            $group_consultation_id = $group_stmt->insert_id;
            $group_stmt->close();

            // Add all original creators as participants to the group consultation
            foreach ($valid_consultations as $consult) {
                $participant_sql = "INSERT INTO consultation_participants (consultation_id, user_id, role) 
                                   VALUES (?, ?, 'participant')";
                $participant_stmt = $conn->prepare($participant_sql);
                if ($participant_stmt) {
                    $participant_stmt->bind_param("ii", $group_consultation_id, $consult['creator_id']);
                    $participant_stmt->execute();
                    $participant_stmt->close();
                }
            }

            // Add staff as participant to the group consultation
            $staff_participant_sql = "INSERT INTO consultation_participants (consultation_id, user_id, role) 
                                     VALUES (?, ?, 'staff')";
            $staff_participant_stmt = $conn->prepare($staff_participant_sql);
            if ($staff_participant_stmt) {
                $staff_participant_stmt->bind_param("ii", $group_consultation_id, $user_id);
                $staff_participant_stmt->execute();
                $staff_participant_stmt->close();
            }
        }

        $conn->commit();
        jsonResponse(true, ['merged_id' => $merged_id], 'Consultations merged successfully');

    } catch (Exception $e) {
        $conn->rollback();
        jsonResponse(false, [], $e->getMessage());
    }
}

function handleGetParticipants($input) {
    global $conn;
    
    $consultation_id = intval($_GET['consultation_id'] ?? $input['consultation_id'] ?? 0);
    
    if ($consultation_id === 0) {
        jsonResponse(false, [], 'Invalid consultation ID');
    }

    $sql = "SELECT cp.*, u.username, u.first_name, u.last_name, u.profile_picture, u.email
            FROM consultation_participants cp
            JOIN users u ON cp.user_id = u.id
            WHERE cp.consultation_id = ?
            ORDER BY 
                CASE 
                    WHEN cp.role = 'creator' THEN 0
                    WHEN cp.role = 'staff' THEN 1
                    ELSE 2
                END,
                cp.joined_at";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $stmt->bind_param("i", $consultation_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $participants = [];
    while ($participant = $result->fetch_assoc()) {
        $participants[] = $participant;
    }
    
    jsonResponse(true, ['participants' => $participants]);
    $stmt->close();
}

function handleUpdateConsultation($input) {
    global $conn, $user_id, $user_type;
    
    if ($user_type !== 'student') {
        jsonResponse(false, [], 'Only students can update consultation requests');
    }
    
    $consultation_id = intval($input['consultation_id'] ?? 0);
    $title = trim($input['title'] ?? '');
    $description = trim($input['description'] ?? '');
    $department = trim($input['department'] ?? '');
    $course = trim($input['course'] ?? '');
    $topic = trim($input['topic'] ?? '');
    $priority = trim($input['priority'] ?? 'medium');
    $published = boolval($input['published'] ?? true);
    
    if ($consultation_id === 0) {
        jsonResponse(false, [], 'Invalid consultation ID');
    }
    
    if (empty($title) || empty($description) || empty($department) || empty($topic)) {
        jsonResponse(false, [], 'All required fields must be filled');
    }

    // Check if user owns this consultation
    $check_sql = "SELECT id FROM consultations WHERE id = ? AND creator_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    if (!$check_stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $check_stmt->bind_param("ii", $consultation_id, $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows === 0) {
        $check_stmt->close();
        jsonResponse(false, [], 'Not authorized to update this consultation');
    }
    $check_stmt->close();

    $update_sql = "UPDATE consultations SET title = ?, description = ?, department = ?, 
                          course = ?, topic = ?, priority = ?, published = ?
                   WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    if (!$update_stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $update_stmt->bind_param("ssssssii", $title, $description, $department, $course, 
                           $topic, $priority, $published, $consultation_id);
    
    if ($update_stmt->execute()) {
        jsonResponse(true, [], 'Consultation updated successfully');
    } else {
        jsonResponse(false, [], 'Failed to update consultation: ' . $update_stmt->error);
    }
    $update_stmt->close();
}

function handleDeleteConsultation($input) {
    global $conn, $user_id, $user_type;
    
    if ($user_type !== 'student') {
        jsonResponse(false, [], 'Only students can delete consultation requests');
    }
    
    $consultation_id = intval($_GET['consultation_id'] ?? $input['consultation_id'] ?? 0);
    
    if ($consultation_id === 0) {
        jsonResponse(false, [], 'Invalid consultation ID');
    }

    // Check if user owns this consultation
    $check_sql = "SELECT id FROM consultations WHERE id = ? AND creator_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    if (!$check_stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $check_stmt->bind_param("ii", $consultation_id, $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows === 0) {
        $check_stmt->close();
        jsonResponse(false, [], 'Not authorized to delete this consultation');
    }
    $check_stmt->close();

    $delete_sql = "DELETE FROM consultations WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    if (!$delete_stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $delete_stmt->bind_param("i", $consultation_id);
    
    if ($delete_stmt->execute()) {
        jsonResponse(true, [], 'Consultation deleted successfully');
    } else {
        jsonResponse(false, [], 'Failed to delete consultation: ' . $delete_stmt->error);
    }
    $delete_stmt->close();
}

function handleGenerateMeetLink($input) {
    $consultation_id = intval($input['consultation_id'] ?? 0);
    
    if ($consultation_id === 0) {
        jsonResponse(false, [], 'Invalid consultation ID');
    }

    // Generate a mock Google Meet link
    $meet_link = "https://meet.google.com/" . substr(md5(uniqid() . $consultation_id), 0, 12);
    
    jsonResponse(true, ['meet_link' => $meet_link]);
}

function handleSendChatMessage($input) {
    global $conn, $user_id;
    
    $consultation_id = intval($input['consultation_id'] ?? 0);
    $message = trim($input['message'] ?? '');
    
    if ($consultation_id === 0) {
        jsonResponse(false, [], 'Invalid consultation ID');
    }
    
    if (empty($message)) {
        jsonResponse(false, [], 'Message cannot be empty');
    }

    // Check if user is a participant in this consultation
    $check_sql = "SELECT cp.id FROM consultation_participants cp 
                  WHERE cp.consultation_id = ? AND cp.user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    if (!$check_stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $check_stmt->bind_param("ii", $consultation_id, $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows === 0) {
        $check_stmt->close();
        jsonResponse(false, [], 'Not authorized to send messages in this consultation');
    }
    $check_stmt->close();

    $sql = "INSERT INTO consultation_chat (consultation_id, user_id, message, message_type) 
            VALUES (?, ?, ?, 'text')";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $stmt->bind_param("iis", $consultation_id, $user_id, $message);
    
    if ($stmt->execute()) {
        jsonResponse(true, ['message_id' => $stmt->insert_id], 'Message sent successfully');
    } else {
        jsonResponse(false, [], 'Failed to send message: ' . $stmt->error);
    }
    $stmt->close();
}

function handleGetChatMessages($input) {
    global $conn, $user_id;
    
    $consultation_id = intval($_GET['consultation_id'] ?? $input['consultation_id'] ?? 0);
    $limit = intval($_GET['limit'] ?? $input['limit'] ?? 50);
    $offset = intval($_GET['offset'] ?? $input['offset'] ?? 0);
    
    if ($consultation_id === 0) {
        jsonResponse(false, [], 'Invalid consultation ID');
    }

    // Check if user is a participant in this consultation
    $check_sql = "SELECT cp.id FROM consultation_participants cp 
                  WHERE cp.consultation_id = ? AND cp.user_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    if (!$check_stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $check_stmt->bind_param("ii", $consultation_id, $user_id);
    $check_stmt->execute();
    
    if ($check_stmt->get_result()->num_rows === 0) {
        $check_stmt->close();
        jsonResponse(false, [], 'Not authorized to view messages in this consultation');
    }
    $check_stmt->close();

    $sql = "SELECT cc.*, u.username, u.first_name, u.last_name, u.profile_picture
            FROM consultation_chat cc
            JOIN users u ON cc.user_id = u.id
            WHERE cc.consultation_id = ?
            ORDER BY cc.created_at DESC
            LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        jsonResponse(false, [], 'Database error: ' . $conn->error);
    }
    $stmt->bind_param("iii", $consultation_id, $limit, $offset);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $messages = [];
    while ($message = $result->fetch_assoc()) {
        $messages[] = $message;
    }
    
    // Reverse to get chronological order
    $messages = array_reverse($messages);
    
    jsonResponse(true, ['messages' => $messages]);
    $stmt->close();
}
?>