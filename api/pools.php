<?php
// pools.php - Full implementation (create, list, details, create/join/request/approve/reject, update, delete, members, chat)
require_once 'config.php';

header('Content-Type: application/json');

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auth check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id   = intval($_SESSION['user_id']);
$user_type = $_SESSION['user_type'] ?? 'student';
$input     = json_decode(file_get_contents('php://input'), true) ?? [];
$action    = $_GET['action'] ?? $input['action'] ?? 'list';

switch ($action) {
    case 'create':
        handleCreatePool($input);
        break;
    case 'join':
        handleJoinPool($input);
        break;
    case 'request_join':
        handleRequestJoin($input);
        break;
    case 'manage_request':
        handleManageJoinRequest($input);
        break;
    case 'leave':
        handleLeavePool($input);
        break;
    case 'update':
        handleUpdatePool($input);
        break;
    case 'delete':
        handleDeletePool($input);
        break;
    case 'details':
        handleGetPoolDetails($input);
        break;
    case 'members':
        handleGetPoolMembers($input);
        break;
    case 'chat':
        handlePoolChat($input);
        break;
    case 'list':
    default:
        handleListPools();
        break;
}

/**
 * JSON Response helper
 */
function jsonResponse($success, $data = [], $error = '') {
    $response = ['success' => $success];
    if ($success) $response['data'] = $data;
    else $response['error'] = $error;
    echo json_encode($response);
    exit;
}

/**
 * CREATE pool
 */
function handleCreatePool($input) {
    global $conn, $user_id;

    $required = ['title', 'description', 'capacity'];
    foreach ($required as $f) {
        if (empty($input[$f]) && $input[$f] !== '0') {
            jsonResponse(false, [], "Field '$f' is required");
        }
    }

    $title             = trim($input['title']);
    $description       = trim($input['description']);
    $capacity          = max(1, intval($input['capacity']));
    $is_private        = $input['is_private'] ? 1 : 0;
    $category          = trim($input['category'] ?? 'academic');
    $subject           = trim($input['subject'] ?? '');
    $department        = trim($input['department'] ?? '');
    $meeting_frequency = trim($input['meeting_frequency'] ?? 'weekly');
    $published         = $input['published'] ? 1 : 0;

    if ($capacity < 2 || $capacity > 100) { // allow larger cap if needed
        jsonResponse(false, [], 'Capacity must be between 2 and 100');
    }

    $conn->begin_transaction();
    try {
        $sql = "INSERT INTO pools (title, description, capacity, is_private, category, subject, department, meeting_frequency, creator_id, published, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        if (!$stmt) throw new Exception('Prepare failed: ' . $conn->error);
        $stmt->bind_param("ssissssiii", $title, $description, $capacity, $is_private, $category, $subject, $department, $meeting_frequency, $user_id, $published);
        if (!$stmt->execute()) throw new Exception('Execution failed: ' . $stmt->error);
        $pool_id = $stmt->insert_id;
        $stmt->close();

        // Add creator as a member with role 'creator'
        $m_sql = "INSERT INTO pool_members (pool_id, user_id, role, status, joined_at) VALUES (?, ?, 'creator', 'joined', NOW())";
        $m_stmt = $conn->prepare($m_sql);
        $m_stmt->bind_param("ii", $pool_id, $user_id);
        if (!$m_stmt->execute()) throw new Exception('Failed to add creator to members: ' . $m_stmt->error);
        $m_stmt->close();

        $conn->commit();
        jsonResponse(true, ['pool_id' => $pool_id], 'Pool created successfully');
    } catch (Exception $e) {
        $conn->rollback();
        jsonResponse(false, [], 'Create pool error: ' . $e->getMessage());
    }
}

/**
 * LIST pools (published)
 */
function handleListPools() {
    global $conn, $user_id;

    $sql = "SELECT p.*, u.username as creator_name, u.profile_picture as creator_avatar,
                   (SELECT COUNT(*) FROM pool_members pm WHERE pm.pool_id = p.id AND pm.status = 'joined') as current_members,
                   EXISTS(SELECT 1 FROM pool_members pm2 WHERE pm2.pool_id = p.id AND pm2.user_id = ? AND pm2.status = 'joined') as is_member,
                   EXISTS(SELECT 1 FROM pool_members pm3 WHERE pm3.pool_id = p.id AND pm3.user_id = ? AND pm3.role = 'creator') as is_creator
            FROM pools p
            LEFT JOIN users u ON p.creator_id = u.id
            WHERE p.published = 1
            ORDER BY p.created_at DESC";
    $stmt = $conn->prepare($sql);
    if (!$stmt) jsonResponse(false, [], 'Prepare failed: ' . $conn->error);
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $pools = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    jsonResponse(true, ['pools' => $pools]);
}

/**
 * GET pool details
 */
function handleGetPoolDetails($input) {
    global $conn, $user_id;
    $pool_id = intval($_GET['pool_id'] ?? $input['pool_id'] ?? 0);
    if ($pool_id <= 0) jsonResponse(false, [], 'Invalid pool ID');

    $sql = "SELECT p.*, u.username as creator_name, u.first_name, u.last_name,
                   (SELECT COUNT(*) FROM pool_members pm WHERE pm.pool_id = p.id AND pm.status = 'joined') as current_members,
                   EXISTS(SELECT 1 FROM pool_members pm2 WHERE pm2.pool_id = p.id AND pm2.user_id = ? AND pm2.role = 'creator') as is_creator
            FROM pools p
            LEFT JOIN users u ON p.creator_id = u.id
            WHERE p.id = ?";
    $stmt = $conn->prepare($sql);
    if (!$stmt) jsonResponse(false, [], 'Prepare failed: ' . $conn->error);
    $stmt->bind_param("ii", $user_id, $pool_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows === 0) {
        $stmt->close();
        jsonResponse(false, [], 'Pool not found');
    }
    $pool = $res->fetch_assoc();
    $stmt->close();

    // Members
    $m_sql = "SELECT u.id, u.username, u.first_name, u.last_name, u.profile_picture, pm.role, pm.status, pm.joined_at, pm.left_at
              FROM pool_members pm
              JOIN users u ON pm.user_id = u.id
              WHERE pm.pool_id = ? AND pm.status IN ('joined')
              ORDER BY CASE WHEN pm.role = 'creator' THEN 1 ELSE 2 END, pm.joined_at";
    $m_stmt = $conn->prepare($m_sql);
    $m_stmt->bind_param("i", $pool_id);
    $m_stmt->execute();
    $members = $m_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $m_stmt->close();

    $pool['members'] = $members;
    jsonResponse(true, ['pool' => $pool]);
}

/**
 * JOIN pool (direct for public, pending for private). This endpoint will attempt to join immediately.
 */
function handleJoinPool($input) {
    global $conn, $user_id;
    $pool_id = intval($input['pool_id'] ?? 0);
    if ($pool_id <= 0) jsonResponse(false, [], 'Invalid pool ID');

    // fetch pool & current members
    $pool_sql = "SELECT p.*, 
                        (SELECT COUNT(*) FROM pool_members pm WHERE pm.pool_id = p.id AND pm.status = 'joined') as current_members
                 FROM pools p WHERE p.id = ? AND p.published = 1";
    $p_stmt = $conn->prepare($pool_sql);
    $p_stmt->bind_param("i", $pool_id);
    $p_stmt->execute();
    $pool = $p_stmt->get_result()->fetch_assoc();
    $p_stmt->close();
    if (!$pool) jsonResponse(false, [], 'Pool not found or not published');

    // Check if already member/pending
    $check_sql = "SELECT id, status, role FROM pool_members WHERE pool_id = ? AND user_id = ?";
    $chk_stmt = $conn->prepare($check_sql);
    $chk_stmt->bind_param("ii", $pool_id, $user_id);
    $chk_stmt->execute();
    $member = $chk_stmt->get_result()->fetch_assoc();
    $chk_stmt->close();
    if ($member) {
        if ($member['status'] === 'joined') jsonResponse(false, [], 'Already a member');
        if ($member['status'] === 'pending') jsonResponse(false, [], 'Join request pending');
    }

    if ($pool['current_members'] >= $pool['capacity']) {
        jsonResponse(false, [], 'Pool is full');
    }

    $conn->begin_transaction();
    try {
        if ($pool['is_private']) {
            // Create pending request
            $ins = "INSERT INTO pool_members (pool_id, user_id, status, created_at) VALUES (?, ?, 'pending', NOW())";
            $i_stmt = $conn->prepare($ins);
            $i_stmt->bind_param("ii", $pool_id, $user_id);
            if (!$i_stmt->execute()) throw new Exception('Failed to create join request: ' . $i_stmt->error);
            $i_stmt->close();

            // Notify creator
            $notif_sql = "INSERT INTO notifications (user_id, title, message, type, related_entity, entity_id, created_at)
                          SELECT creator_id, 'New Join Request', CONCAT('User ', ?, ' requested to join pool: ', p.title), 'invitation', 'pool', ?, NOW()
                          FROM pools p WHERE p.id = ?";
            $uname = getUsername($user_id);
            $n_stmt = $conn->prepare($notif_sql);
            $n_stmt->bind_param("sii", $uname, $pool_id, $pool_id);
            $n_stmt->execute();
            $n_stmt->close();

            $conn->commit();
            jsonResponse(true, [], 'Join request submitted');
        } else {
            // Direct join
            $ins = "INSERT INTO pool_members (pool_id, user_id, status, joined_at) VALUES (?, ?, 'joined', NOW())";
            $i_stmt = $conn->prepare($ins);
            $i_stmt->bind_param("ii", $pool_id, $user_id);
            if (!$i_stmt->execute()) throw new Exception('Failed to join pool: ' . $i_stmt->error);
            $i_stmt->close();

            // add system message
            $username = getUsername($user_id);
            $msg_sql = "INSERT INTO messages (pool_id, sender_id, message_text, message_type, created_at) VALUES (?, ?, CONCAT(?, ' joined the pool'), 'system', NOW())";
            $msg_stmt = $conn->prepare($msg_sql);
            $msg_stmt->bind_param("iis", $pool_id, $user_id, $username);
            $msg_stmt->execute();
            $msg_stmt->close();

            $conn->commit();
            jsonResponse(true, [], 'Joined pool successfully');
        }
    } catch (Exception $e) {
        $conn->rollback();
        jsonResponse(false, [], 'Join error: ' . $e->getMessage());
    }
}

/**
 * REQUEST JOIN - alias of join but kept separate in case client wants to explicitly create a join request
 */
function handleRequestJoin($input) {
    // same as handleJoinPool but force pending irrespective of privacy
    global $conn, $user_id;
    $pool_id = intval($input['pool_id'] ?? 0);
    if ($pool_id <= 0) jsonResponse(false, [], 'Invalid pool ID');

    // check existence
    $p_stmt = $conn->prepare("SELECT id FROM pools WHERE id = ? AND published = 1");
    $p_stmt->bind_param("i", $pool_id);
    $p_stmt->execute();
    if ($p_stmt->get_result()->num_rows === 0) {
        $p_stmt->close();
        jsonResponse(false, [], 'Pool not found');
    }
    $p_stmt->close();

    // check existing membership
    $check = $conn->prepare("SELECT id, status FROM pool_members WHERE pool_id = ? AND user_id = ?");
    $check->bind_param("ii", $pool_id, $user_id);
    $check->execute();
    $row = $check->get_result()->fetch_assoc();
    $check->close();
    if ($row) {
        if ($row['status'] === 'joined') jsonResponse(false, [], 'Already a member');
        if ($row['status'] === 'pending') jsonResponse(false, [], 'Request already pending');
    }

    $ins = $conn->prepare("INSERT INTO pool_members (pool_id, user_id, status, created_at) VALUES (?, ?, 'pending', NOW())");
    $ins->bind_param("ii", $pool_id, $user_id);
    if ($ins->execute()) {
        // notify creator
        $notif_sql = "INSERT INTO notifications (user_id, title, message, type, related_entity, entity_id, created_at)
                      SELECT creator_id, 'New Join Request', CONCAT('User ', ?, ' requested to join pool: ', p.title), 'invitation', 'pool', ?, NOW()
                      FROM pools p WHERE p.id = ?";
        $uname = getUsername($user_id);
        $n_stmt = $conn->prepare($notif_sql);
        $n_stmt->bind_param("sii", $uname, $pool_id, $pool_id);
        $n_stmt->execute();
        $n_stmt->close();

        jsonResponse(true, [], 'Join request submitted');
    } else {
        jsonResponse(false, [], 'Failed to create join request: ' . $ins->error);
    }
}

/**
 * MANAGE join requests - approve or reject
 * Required params: pool_id, target_user_id, decision (approve|reject)
 * Only pool creator may manage
 */
function handleManageJoinRequest($input) {
    global $conn, $user_id;

    $pool_id = intval($input['pool_id'] ?? 0);
    $target_user_id = intval($input['target_user_id'] ?? 0);
    $decision = strtolower(trim($input['decision'] ?? ''));

    if ($pool_id <= 0 || $target_user_id <= 0 || !in_array($decision, ['approve', 'reject'])) {
        jsonResponse(false, [], 'Missing or invalid parameters');
    }

    // Check if caller is creator of the pool
    $check_creator = $conn->prepare("SELECT id FROM pools WHERE id = ? AND creator_id = ?");
    $check_creator->bind_param("ii", $pool_id, $user_id);
    $check_creator->execute();
    if ($check_creator->get_result()->num_rows === 0) {
        $check_creator->close();
        jsonResponse(false, [], 'Only the pool creator can manage requests');
    }
    $check_creator->close();

    // Ensure request exists and is pending
    $req_stmt = $conn->prepare("SELECT id FROM pool_members WHERE pool_id = ? AND user_id = ? AND status = 'pending'");
    $req_stmt->bind_param("ii", $pool_id, $target_user_id);
    $req_stmt->execute();
    $req_res = $req_stmt->get_result();
    if ($req_res->num_rows === 0) {
        $req_stmt->close();
        jsonResponse(false, [], 'No pending request found for that user');
    }
    $req_row = $req_res->fetch_assoc();
    $req_stmt->close();

    $conn->begin_transaction();
    try {
        if ($decision === 'approve') {
            // Capacity check
            $cap_stmt = $conn->prepare("SELECT capacity, (SELECT COUNT(*) FROM pool_members pm WHERE pm.pool_id = p.id AND pm.status = 'joined') as current_members FROM pools p WHERE p.id = ?");
            $cap_stmt->bind_param("i", $pool_id);
            $cap_stmt->execute();
            $cap = $cap_stmt->get_result()->fetch_assoc();
            $cap_stmt->close();
            if (!$cap) throw new Exception('Pool not found');
            if ($cap['current_members'] >= $cap['capacity']) throw new Exception('Pool is full');

            // Update status to joined
            $upd = $conn->prepare("UPDATE pool_members SET status = 'joined', joined_at = NOW() WHERE pool_id = ? AND user_id = ? AND status = 'pending'");
            $upd->bind_param("ii", $pool_id, $target_user_id);
            if (!$upd->execute() || $upd->affected_rows === 0) throw new Exception('Failed to approve request');
            $upd->close();

            // system message
            $username = getUsername($target_user_id);
            $msg_sql = "INSERT INTO messages (pool_id, sender_id, message_text, message_type, created_at) VALUES (?, ?, CONCAT(?, ' joined the pool'), 'system', NOW())";
            $m_stmt = $conn->prepare($msg_sql);
            $m_stmt->bind_param("iis", $pool_id, $target_user_id, $username);
            $m_stmt->execute();
            $m_stmt->close();

            // notify user
            $n_sql = "INSERT INTO notifications (user_id, title, message, type, related_entity, entity_id, created_at) VALUES (?, 'Join Request Approved', ?, 'info', 'pool', ?, NOW())";
            $note_msg = "Your request to join the pool has been approved.";
            $n_stmt = $conn->prepare($n_sql);
            $n_stmt->bind_param("isi", $target_user_id, $note_msg, $pool_id);
            $n_stmt->execute();
            $n_stmt->close();

            $conn->commit();
            jsonResponse(true, [], 'Request approved');
        } else {
            // reject: mark as rejected or delete
            $del_stmt = $conn->prepare("UPDATE pool_members SET status = 'rejected', acted_at = NOW() WHERE pool_id = ? AND user_id = ? AND status = 'pending'");
            $del_stmt->bind_param("ii", $pool_id, $target_user_id);
            if (!$del_stmt->execute() || $del_stmt->affected_rows === 0) throw new Exception('Failed to reject request');
            $del_stmt->close();

            // notify user
            $n_sql = "INSERT INTO notifications (user_id, title, message, type, related_entity, entity_id, created_at) VALUES (?, 'Join Request Rejected', ?, 'info', 'pool', ?, NOW())";
            $note_msg = "Your request to join the pool has been rejected.";
            $n_stmt = $conn->prepare($n_sql);
            $n_stmt->bind_param("isi", $target_user_id, $note_msg, $pool_id);
            $n_stmt->execute();
            $n_stmt->close();

            $conn->commit();
            jsonResponse(true, [], 'Request rejected');
        }
    } catch (Exception $e) {
        $conn->rollback();
        jsonResponse(false, [], 'Manage request error: ' . $e->getMessage());
    }
}

/**
 * LEAVE pool
 */
function handleLeavePool($input) {
    global $conn, $user_id;
    $pool_id = intval($input['pool_id'] ?? 0);
    if ($pool_id <= 0) jsonResponse(false, [], 'Invalid pool ID');

    $conn->begin_transaction();
    try {
        // cannot allow creator to leave - must transfer or delete
        $cstmt = $conn->prepare("SELECT id FROM pool_members WHERE pool_id = ? AND user_id = ? AND role = 'creator'");
        $cstmt->bind_param("ii", $pool_id, $user_id);
        $cstmt->execute();
        if ($cstmt->get_result()->num_rows > 0) {
            $cstmt->close();
            jsonResponse(false, [], 'Pool creator cannot leave. Transfer ownership or delete the pool.');
        }
        $cstmt->close();

        // mark as left
        $leave = $conn->prepare("UPDATE pool_members SET status = 'left', left_at = NOW() WHERE pool_id = ? AND user_id = ? AND status = 'joined'");
        $leave->bind_param("ii", $pool_id, $user_id);
        if (!$leave->execute() || $leave->affected_rows === 0) throw new Exception('Not a joined member or failed to leave');
        $leave->close();

        // optional: send system message
        $username = getUsername($user_id);
        $msg_sql = "INSERT INTO messages (pool_id, sender_id, message_text, message_type, created_at) VALUES (?, ?, CONCAT(?, ' left the pool'), 'system', NOW())";
        $m_stmt = $conn->prepare($msg_sql);
        $m_stmt->bind_param("iis", $pool_id, $user_id, $username);
        $m_stmt->execute();
        $m_stmt->close();

        $conn->commit();
        jsonResponse(true, [], 'Left pool successfully');
    } catch (Exception $e) {
        $conn->rollback();
        jsonResponse(false, [], 'Leave error: ' . $e->getMessage());
    }
}

/**
 * DELETE pool (only creator)
 */
function handleDeletePool($input) {
    global $conn, $user_id;
    $pool_id = intval($input['pool_id'] ?? 0);
    if ($pool_id <= 0) jsonResponse(false, [], 'Invalid pool ID');

    $check = $conn->prepare("SELECT id FROM pools WHERE id = ? AND creator_id = ?");
    $check->bind_param("ii", $pool_id, $user_id);
    $check->execute();
    if ($check->get_result()->num_rows === 0) {
        $check->close();
        jsonResponse(false, [], 'You can only delete pools you created');
    }
    $check->close();

    $conn->begin_transaction();
    try {
        // delete related records (members, messages, notifications optionally)
        $d1 = $conn->prepare("DELETE FROM pool_members WHERE pool_id = ?");
        $d1->bind_param("i", $pool_id);
        $d1->execute();
        $d1->close();

        $d2 = $conn->prepare("DELETE FROM messages WHERE pool_id = ?");
        $d2->bind_param("i", $pool_id);
        $d2->execute();
        $d2->close();

        $d3 = $conn->prepare("DELETE FROM notifications WHERE related_entity = 'pool' AND entity_id = ?");
        $d3->bind_param("i", $pool_id);
        $d3->execute();
        $d3->close();

        $d4 = $conn->prepare("DELETE FROM pools WHERE id = ?");
        $d4->bind_param("i", $pool_id);
        if (!$d4->execute() || $d4->affected_rows === 0) throw new Exception('Failed to delete pool');
        $d4->close();

        $conn->commit();
        jsonResponse(true, [], 'Pool deleted successfully');
    } catch (Exception $e) {
        $conn->rollback();
        jsonResponse(false, [], 'Delete error: ' . $e->getMessage());
    }
}

/**
 * UPDATE pool (only creator)
 * Accepts any of: title, description, capacity, is_private, category, subject, department, meeting_frequency, published
 */
function handleUpdatePool($input) {
    global $conn, $user_id;
    $pool_id = intval($input['pool_id'] ?? 0);
    if ($pool_id <= 0) jsonResponse(false, [], 'Invalid pool ID');

    // verify creator
    $c = $conn->prepare("SELECT id FROM pools WHERE id = ? AND creator_id = ?");
    $c->bind_param("ii", $pool_id, $user_id);
    $c->execute();
    if ($c->get_result()->num_rows === 0) {
        $c->close();
        jsonResponse(false, [], 'Only the creator can update the pool');
    }
    $c->close();

    // allowed fields
    $fields = [];
    $types = '';
    $values = [];

    if (isset($input['title'])) { $fields[] = "title = ?"; $types .= "s"; $values[] = trim($input['title']); }
    if (isset($input['description'])) { $fields[] = "description = ?"; $types .= "s"; $values[] = trim($input['description']); }
    if (isset($input['capacity'])) { $cap = intval($input['capacity']); if ($cap < 2) jsonResponse(false, [], 'Capacity must be at least 2'); $fields[] = "capacity = ?"; $types .= "i"; $values[] = $cap; }
    if (isset($input['is_private'])) { $fields[] = "is_private = ?"; $types .= "i"; $values[] = $input['is_private'] ? 1 : 0; }
    if (isset($input['category'])) { $fields[] = "category = ?"; $types .= "s"; $values[] = trim($input['category']); }
    if (isset($input['subject'])) { $fields[] = "subject = ?"; $types .= "s"; $values[] = trim($input['subject']); }
    if (isset($input['department'])) { $fields[] = "department = ?"; $types .= "s"; $values[] = trim($input['department']); }
    if (isset($input['meeting_frequency'])) { $fields[] = "meeting_frequency = ?"; $types .= "s"; $values[] = trim($input['meeting_frequency']); }
    if (isset($input['published'])) { $fields[] = "published = ?"; $types .= "i"; $values[] = $input['published'] ? 1 : 0; }

    if (empty($fields)) jsonResponse(false, [], 'No valid fields to update');

    // if capacity reduced ensure it is not less than current members
    if (isset($cap)) {
        $cap_stmt = $conn->prepare("SELECT (SELECT COUNT(*) FROM pool_members pm WHERE pm.pool_id = p.id AND pm.status = 'joined') as current_members FROM pools p WHERE p.id = ?");
        $cap_stmt->bind_param("i", $pool_id);
        $cap_stmt->execute();
        $cap_row = $cap_stmt->get_result()->fetch_assoc();
        $cap_stmt->close();
        if ($cap_row && $cap_row['current_members'] > $cap) {
            jsonResponse(false, [], 'New capacity is less than current members');
        }
    }

    $set_sql = implode(', ', $fields);
    $sql = "UPDATE pools SET $set_sql WHERE id = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) jsonResponse(false, [], 'Prepare failed: ' . $conn->error);

    // bind params dynamically
    $types .= "i";
    $values[] = $pool_id;
    $bind_names = [];
    $bind_names[] = $types;
    for ($i = 0; $i < count($values); $i++) {
        $bind_names[] = &$values[$i];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_names);

    if ($stmt->execute()) {
        $stmt->close();
        jsonResponse(true, [], 'Pool updated successfully');
    } else {
        $stmt->close();
        jsonResponse(false, [], 'Failed to update pool: ' . $stmt->error);
    }
}

/**
 * MEMBERS endpoint - returns members; optional include_pending param
 */
function handleGetPoolMembers($input) {
    global $conn, $user_id;
    $pool_id = intval($_GET['pool_id'] ?? $input['pool_id'] ?? 0);
    if ($pool_id <= 0) jsonResponse(false, [], 'Invalid pool ID');

    $include_pending = isset($input['include_pending']) ? boolval($input['include_pending']) : (isset($_GET['include_pending']) ? boolval($_GET['include_pending']) : false);
    if ($include_pending) {
        $sql = "SELECT u.id, u.username, u.first_name, u.last_name, u.profile_picture, pm.role, pm.status, pm.joined_at, pm.created_at
                FROM pool_members pm JOIN users u ON pm.user_id = u.id
                WHERE pm.pool_id = ?
                ORDER BY CASE WHEN pm.role = 'creator' THEN 1 ELSE 2 END, pm.status, pm.joined_at";
    } else {
        $sql = "SELECT u.id, u.username, u.first_name, u.last_name, u.profile_picture, pm.role, pm.joined_at
                FROM pool_members pm JOIN users u ON pm.user_id = u.id
                WHERE pm.pool_id = ? AND pm.status = 'joined'
                ORDER BY CASE WHEN pm.role = 'creator' THEN 1 ELSE 2 END, pm.joined_at";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $pool_id);
    $stmt->execute();
    $members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    jsonResponse(true, ['members' => $members]);
}

/**
 * CHAT endpoint
 * Sub-actions:
 *   - sub = send -> requires pool_id, message_text
 *   - sub = history -> requires pool_id, optional limit, offset
 */
function handlePoolChat($input) {
    global $conn, $user_id;
    $sub = strtolower(trim($input['sub'] ?? $_GET['sub'] ?? 'history'));

    if ($sub === 'send') {
        $pool_id = intval($input['pool_id'] ?? 0);
        $message_text = trim($input['message_text'] ?? '');
        if ($pool_id <= 0 || $message_text === '') jsonResponse(false, [], 'pool_id and message_text are required');

        // check membership
        $check = $conn->prepare("SELECT status FROM pool_members WHERE pool_id = ? AND user_id = ? AND status = 'joined'");
        $check->bind_param("ii", $pool_id, $user_id);
        $check->execute();
        if ($check->get_result()->num_rows === 0) {
            $check->close();
            jsonResponse(false, [], 'You are not a member of this pool');
        }
        $check->close();

        $stmt = $conn->prepare("INSERT INTO messages (pool_id, sender_id, message_text, message_type, created_at) VALUES (?, ?, ?, 'user', NOW())");
        $stmt->bind_param("iis", $pool_id, $user_id, $message_text);
        if ($stmt->execute()) {
            $stmt->close();
            jsonResponse(true, [], 'Message sent');
        } else {
            $stmt->close();
            jsonResponse(false, [], 'Failed to send message: ' . $stmt->error);
        }
    } else { // history
        $pool_id = intval($input['pool_id'] ?? $_GET['pool_id'] ?? 0);
        if ($pool_id <= 0) jsonResponse(false, [], 'Invalid pool ID');

        // ensure requester is member or pool is public/published (depending on privacy)
        $pool_stmt = $conn->prepare("SELECT is_private, published FROM pools WHERE id = ?");
        $pool_stmt->bind_param("i", $pool_id);
        $pool_stmt->execute();
        $pool = $pool_stmt->get_result()->fetch_assoc();
        $pool_stmt->close();
        if (!$pool || !$pool['published']) jsonResponse(false, [], 'Pool not found or unpublished');

        if ($pool['is_private']) {
            $mcheck = $conn->prepare("SELECT id FROM pool_members WHERE pool_id = ? AND user_id = ? AND status = 'joined'");
            $mcheck->bind_param("ii", $pool_id, $user_id);
            $mcheck->execute();
            if ($mcheck->get_result()->num_rows === 0) {
                $mcheck->close();
                jsonResponse(false, [], 'You must be a member to view messages of this private pool');
            }
            $mcheck->close();
        }

        $limit = intval($input['limit'] ?? $_GET['limit'] ?? 50);
        $offset = intval($input['offset'] ?? $_GET['offset'] ?? 0);
        if ($limit <= 0) $limit = 50;

        $stmt = $conn->prepare("SELECT m.id, m.pool_id, m.sender_id, u.username, m.message_text, m.message_type, m.created_at
                                FROM messages m
                                LEFT JOIN users u ON m.sender_id = u.id
                                WHERE m.pool_id = ?
                                ORDER BY m.created_at DESC
                                LIMIT ? OFFSET ?");
        $stmt->bind_param("iii", $pool_id, $limit, $offset);
        $stmt->execute();
        $messages = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // return chronologically (oldest first)
        $messages = array_reverse($messages);
        jsonResponse(true, ['messages' => $messages]);
    }
}

/**
 * Utility: get username by id
 */
function getUsername($id) {
    global $conn;
    $stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $uname = $res->num_rows ? $res->fetch_assoc()['username'] : 'User';
    $stmt->close();
    return $uname;
}
?>
