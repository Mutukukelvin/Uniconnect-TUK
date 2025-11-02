<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

$user_id = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $input['action'] ?? '';

switch ($action) {
    case 'send_message':
        handleSendMessage($input);
        break;
    case 'get_messages':
        handleGetMessages($input);
        break;
    case 'upload_file':
        handleFileUpload($input);
        break;
    default:
        jsonResponse(false, [], 'Invalid action');
        break;
}

function handleSendMessage($input) {
    global $conn, $user_id;
    
    $pool_id = intval($input['pool_id'] ?? 0);
    $consultation_id = intval($input['consultation_id'] ?? 0);
    $message_text = trim($input['message_text'] ?? '');
    
    if (empty($message_text)) {
        jsonResponse(false, [], 'Message cannot be empty');
    }
    
    if ($pool_id === 0 && $consultation_id === 0) {
        jsonResponse(false, [], 'Either pool_id or consultation_id is required');
    }

    // Check if user has access to the chat
    if ($pool_id > 0) {
        $access_sql = "SELECT id FROM pool_members WHERE pool_id = ? AND user_id = ? AND status = 'joined'";
        $access_stmt = $conn->prepare($access_sql);
        $access_stmt->bind_param("ii", $pool_id, $user_id);
        $access_stmt->execute();
        
        if ($access_stmt->get_result()->num_rows === 0) {
            jsonResponse(false, [], 'No access to this pool chat');
        }
        $access_stmt->close();
    } else {
        $access_sql = "SELECT id FROM consultation_participants WHERE consultation_id = ? AND user_id = ?";
        $access_stmt = $conn->prepare($access_sql);
        $access_stmt->bind_param("ii", $consultation_id, $user_id);
        $access_stmt->execute();
        
        if ($access_stmt->get_result()->num_rows === 0) {
            jsonResponse(false, [], 'No access to this consultation chat');
        }
        $access_stmt->close();
    }

    $sql = "INSERT INTO messages (pool_id, consultation_id, sender_id, message_text, message_type) 
            VALUES (?, ?, ?, ?, 'text')";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiis", $pool_id, $consultation_id, $user_id, $message_text);
    
    if ($stmt->execute()) {
        $message_id = $stmt->insert_id;
        
        // Get message with sender info
        $message_sql = "SELECT m.*, u.username, u.profile_picture, u.first_name, u.last_name
                       FROM messages m 
                       JOIN users u ON m.sender_id = u.id 
                       WHERE m.id = ?";
        $message_stmt = $conn->prepare($message_sql);
        $message_stmt->bind_param("i", $message_id);
        $message_stmt->execute();
        $message_result = $message_stmt->get_result();
        $message = $message_result->fetch_assoc();
        $message_stmt->close();
        
        jsonResponse(true, ['message' => $message], 'Message sent successfully');
    } else {
        jsonResponse(false, [], 'Failed to send message');
    }
    $stmt->close();
}

function handleGetMessages($input) {
    global $conn, $user_id;
    
    $pool_id = intval($input['pool_id'] ?? 0);
    $consultation_id = intval($input['consultation_id'] ?? 0);
    $limit = intval($input['limit'] ?? 50);
    $offset = intval($input['offset'] ?? 0);
    
    if ($pool_id === 0 && $consultation_id === 0) {
        jsonResponse(false, [], 'Either pool_id or consultation_id is required');
    }

    // Check access
    if ($pool_id > 0) {
        $access_sql = "SELECT id FROM pool_members WHERE pool_id = ? AND user_id = ? AND status = 'joined'";
        $access_stmt = $conn->prepare($access_sql);
        $access_stmt->bind_param("ii", $pool_id, $user_id);
        $access_stmt->execute();
        
        if ($access_stmt->get_result()->num_rows === 0) {
            jsonResponse(false, [], 'No access to this pool chat');
        }
        $access_stmt->close();
        
        $where_clause = "m.pool_id = ?";
        $param = $pool_id;
    } else {
        $access_sql = "SELECT id FROM consultation_participants WHERE consultation_id = ? AND user_id = ?";
        $access_stmt = $conn->prepare($access_sql);
        $access_stmt->bind_param("ii", $consultation_id, $user_id);
        $access_stmt->execute();
        
        if ($access_stmt->get_result()->num_rows === 0) {
            jsonResponse(false, [], 'No access to this consultation chat');
        }
        $access_stmt->close();
        
        $where_clause = "m.consultation_id = ?";
        $param = $consultation_id;
    }

    $sql = "SELECT m.*, u.username, u.profile_picture, u.first_name, u.last_name
           FROM messages m 
           JOIN users u ON m.sender_id = u.id 
           WHERE $where_clause 
           ORDER BY m.created_at DESC 
           LIMIT ? OFFSET ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iii", $param, $limit, $offset);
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

function handleFileUpload($input) {
    global $conn, $user_id;
    
    // This would handle file uploads - simplified for example
    jsonResponse(true, [], 'File upload functionality would be implemented here');
}
?>