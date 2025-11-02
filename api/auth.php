<?php
// api/auth.php - PURE API ENDPOINT

// === DEBUG: SHOW ALL ERRORS ===
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/php_error.log');

// Prevent any HTML output
ob_start();

require_once __DIR__ . '/config.php';

// Headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- HELPERS ---------- */
function jsonOut(bool $ok, array $data = [], string $msg = ''): void
{
    // Clean any output before JSON
    ob_clean();
    echo json_encode(['success' => $ok, 'data' => $data, 'error' => $msg]);
    exit;
}

/* ---------- LOGIN ---------- */
function login(mysqli $db, array $in): void
{
    $email = strtolower(trim($in['email'] ?? ''));
    $pwd   = $in['password'] ?? '';

    if (!$email || !$pwd) {
        jsonOut(false, [], 'Email & password required');
    }

    $stmt = $db->prepare(
        'SELECT id, username, email, password_hash, user_type, first_name, last_name,
                profile_picture, dark_mode, department, phone, is_active
         FROM users WHERE email = ? LIMIT 1'
    );
    if (!$stmt) {
        jsonOut(false, [], 'DB prepare failed: ' . $db->error);
    }

    $stmt->bind_param('s', $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if (!$res || $res->num_rows === 0) {
        $stmt->close();
        jsonOut(false, [], 'Invalid credentials');
    }

    $u = $res->fetch_assoc();
    $stmt->close();

    if (!(bool)$u['is_active']) {
        jsonOut(false, [], 'Account deactivated');
    }

    if (!password_verify($pwd, $u['password_hash'])) {
        jsonOut(false, [], 'Invalid credentials');
    }

    // Set session
    $_SESSION['user_id']         = (int)$u['id'];
    $_SESSION['user_type']       = $u['user_type'];
    $_SESSION['username']        = $u['username'];
    $_SESSION['email']           = $u['email'];
    $_SESSION['first_name']      = $u['first_name'];
    $_SESSION['last_name']       = $u['last_name'];
    $_SESSION['profile_picture'] = $u['profile_picture'];
    $_SESSION['dark_mode']       = (bool)$u['dark_mode'];
    $_SESSION['department']      = $u['department'] ?? '';
    $_SESSION['phone']           = $u['phone'] ?? '';

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }

    $db->query("UPDATE users SET last_login = NOW() WHERE id = {$u['id']}");

    jsonOut(true, [
        'user'        => $u,
        'csrf_token'  => $_SESSION['csrf_token']
    ], 'Login OK');
}

/* ---------- REGISTER ---------- */
function register(mysqli $db, array $in): void
{
    $f = [
        'username' => trim($in['username'] ?? ''),
        'email'    => strtolower(trim($in['email'] ?? '')),
        'pwd1'     => $in['password1'] ?? '',
        'pwd2'     => $in['password2'] ?? '',
        'type'     => $in['user_type'] ?? '',
        'first'    => trim($in['first_name'] ?? ''),
        'last'     => trim($in['last_name'] ?? ''),
        'phone'    => trim($in['phone'] ?? ''),
        'dept'     => trim($in['department'] ?? ''),
        'course'   => trim($in['course'] ?? ''),
        'year'     => $in['year_of_study'] ?? null,
        'spec'     => trim($in['specialization'] ?? ''),
        'interests'=> $in['interests'] ?? []
    ];

    if (!$f['username'] || !$f['email'] || !$f['pwd1'] || !$f['pwd2'] || !$f['type']
        || !$f['first'] || !$f['last'] || !$f['dept']) {
        jsonOut(false, [], 'All required fields must be filled');
    }

    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        jsonOut(false, [], 'Invalid email');
    }

    if ($f['pwd1'] !== $f['pwd2']) {
        jsonOut(false, [], 'Passwords do not match');
    }

    if (strlen($f['pwd1']) < 8) {
        jsonOut(false, [], 'Password must be at least 8 characters');
    }

    $chk = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
    if (!$chk) {
        jsonOut(false, [], 'DB prepare failed: ' . $db->error);
    }
    $chk->bind_param('ss', $f['username'], $f['email']);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        $chk->close();
        jsonOut(false, [], 'Username or email already taken');
    }
    $chk->close();

    $student_id = ($f['type'] === 'student')
        ? ($in['student_id'] ?? 'ST' . date('Y') . rand(1000, 9999))
        : null;
    $staff_id = ($f['type'] === 'staff')
        ? ($in['staff_id'] ?? 'SF' . date('Y') . rand(1000, 9999))
        : null;

    $hash = password_hash($f['pwd1'], PASSWORD_DEFAULT);
    $interestsJson = json_encode($f['interests'] ?: []);

    $sql = 'INSERT INTO users (
                username, email, password_hash, user_type, first_name, last_name,
                phone, student_id, staff_id, department, course, year_of_study,
                specialization, interests, profile_picture, is_active, dark_mode
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 0
            )';

    $stmt = $db->prepare($sql);
    if (!$stmt) {
        jsonOut(false, [], 'DB prepare failed: ' . $db->error);
    }

    $defPic = 'default_avatar.png';
    $stmt->bind_param(
        'sssssssssssssss',
        $f['username'], $f['email'], $hash, $f['type'],
        $f['first'], $f['last'], $f['phone'],
        $student_id, $staff_id, $f['dept'], $f['course'],
        $f['year'], $f['spec'], $interestsJson, $defPic
    );

    if (!$stmt->execute()) {
        jsonOut(false, [], 'DB error: ' . $stmt->error);
    }
    $uid = $stmt->insert_id;
    $stmt->close();

    // Set session
    $_SESSION['user_id']         = $uid;
    $_SESSION['user_type']       = $f['type'];
    $_SESSION['username']        = $f['username'];
    $_SESSION['email']           = $f['email'];
    $_SESSION['first_name']      = $f['first'];
    $_SESSION['last_name']       = $f['last'];
    $_SESSION['profile_picture'] = $defPic;
    $_SESSION['dark_mode']       = false;
    $_SESSION['csrf_token']      = bin2hex(random_bytes(16));

    jsonOut(true, [
        'user_id'     => $uid,
        'csrf_token'  => $_SESSION['csrf_token']
    ], 'Registered');
}

/* ---------- LOGOUT ---------- */
function logout(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    jsonOut(true, [], 'Logged out');
}

/* ---------- MAIN ---------- */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    jsonOut(false, [], 'POST only');
}

$payload = json_decode(file_get_contents('php://input'), true);
if ($payload === null && json_last_error() !== JSON_ERROR_NONE) {
    jsonOut(false, [], 'Invalid JSON payload');
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        login($conn, $payload);
        break;
    case 'register':
        register($conn, $payload);
        break;
    case 'logout':
        logout();
        break;
    default:
        jsonOut(false, [], 'Invalid action');
}
?>