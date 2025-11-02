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
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $input['action'] ?? 'get';

switch ($action) {
    case 'update':
        handleUpdateSettings($user_id, $input);
        break;
    case 'change_password':
        handlePasswordChange($user_id, $input);
        break;
    case 'get':
    default:
        handleGetSettings($user_id);
        break;
}

function handleGetSettings($user_id) {
    global $conn;
    
    try {
        // Check if user_settings table exists
        $table_check = $conn->query("SHOW TABLES LIKE 'user_settings'");
        $settings_table_exists = $table_check && $table_check->num_rows > 0;
        
        if ($settings_table_exists) {
            $settings_sql = "SELECT 
                us.dark_mode, 
                us.email_notifications, 
                us.push_notifications,
                us.profile_visible,
                us.show_online_status,
                u.profile_picture
            FROM user_settings us
            RIGHT JOIN users u ON us.user_id = u.id
            WHERE u.id = ?";
            
            $stmt = $conn->prepare($settings_sql);
        } else {
            // Fallback to users table
            $settings_sql = "SELECT 
                dark_mode, 
                email_notifications,
                profile_picture
            FROM users 
            WHERE id = ?";
            
            $stmt = $conn->prepare($settings_sql);
        }
        
        if (!$stmt) {
            throw new Exception("Failed to prepare statement");
        }
        
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            
            $settings = [
                'dark_mode' => (bool)($row['dark_mode'] ?? false),
                'email_notifications' => (bool)($row['email_notifications'] ?? true),
                'push_notifications' => (bool)($row['push_notifications'] ?? true),
                'profile_visible' => (bool)($row['profile_visible'] ?? true),
                'show_online_status' => (bool)($row['show_online_status'] ?? true),
                'profile_picture' => htmlspecialchars($row['profile_picture'] ?? 'default_avatar.png')
            ];
            
            echo json_encode([
                'success' => true,
                'settings' => $settings
            ]);
        } else {
            // Return default settings if no record found
            echo json_encode([
                'success' => true,
                'settings' => [
                    'dark_mode' => false,
                    'email_notifications' => true,
                    'push_notifications' => true,
                    'profile_visible' => true,
                    'show_online_status' => true,
                    'profile_picture' => 'default_avatar.png'
                ]
            ]);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Get settings error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => 'Failed to load settings',
            'settings' => [
                'dark_mode' => false,
                'email_notifications' => true,
                'push_notifications' => true,
                'profile_visible' => true,
                'show_online_status' => true,
                'profile_picture' => 'default_avatar.png'
            ]
        ]);
    }
}

function handleUpdateSettings($user_id, $input) {
    global $conn;
    
    try {
        // Extract settings with defaults
        $dark_mode = isset($input['dark_mode']) ? (int)$input['dark_mode'] : null;
        $email_notifications = isset($input['email_notifications']) ? (int)$input['email_notifications'] : null;
        $push_notifications = isset($input['push_notifications']) ? (int)$input['push_notifications'] : null;
        $profile_visible = isset($input['profile_visible']) ? (int)$input['profile_visible'] : null;
        $show_online_status = isset($input['show_online_status']) ? (int)$input['show_online_status'] : null;
        
        // Check if user_settings table exists
        $table_check = $conn->query("SHOW TABLES LIKE 'user_settings'");
        $settings_table_exists = $table_check && $table_check->num_rows > 0;
        
        if ($settings_table_exists) {
            // Check if user has existing settings
            $check_sql = "SELECT user_id FROM user_settings WHERE user_id = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $user_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $settings_exist = $check_result->num_rows > 0;
            $check_stmt->close();
            
            if ($settings_exist) {
                // Update existing settings
                $updates = [];
                $params = [];
                $types = '';
                
                if ($dark_mode !== null) {
                    $updates[] = "dark_mode = ?";
                    $params[] = $dark_mode;
                    $types .= 'i';
                    $_SESSION['dark_mode'] = (bool)$dark_mode;
                }
                
                if ($email_notifications !== null) {
                    $updates[] = "email_notifications = ?";
                    $params[] = $email_notifications;
                    $types .= 'i';
                }
                
                if ($push_notifications !== null) {
                    $updates[] = "push_notifications = ?";
                    $params[] = $push_notifications;
                    $types .= 'i';
                }
                
                if ($profile_visible !== null) {
                    $updates[] = "profile_visible = ?";
                    $params[] = $profile_visible;
                    $types .= 'i';
                }
                
                if ($show_online_status !== null) {
                    $updates[] = "show_online_status = ?";
                    $params[] = $show_online_status;
                    $types .= 'i';
                }
                
                if (!empty($updates)) {
                    $types .= 'i';
                    $params[] = $user_id;
                    
                    $sql = "UPDATE user_settings SET " . implode(', ', $updates) . " WHERE user_id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param($types, ...$params);
                    
                    if (!$stmt->execute()) {
                        throw new Exception("Failed to update settings");
                    }
                    $stmt->close();
                }
            } else {
                // Insert new settings record with provided values or defaults
                $dark_mode = $dark_mode ?? 0;
                $email_notifications = $email_notifications ?? 1;
                $push_notifications = $push_notifications ?? 1;
                $profile_visible = $profile_visible ?? 1;
                $show_online_status = $show_online_status ?? 1;
                
                $sql = "INSERT INTO user_settings (
                    user_id, dark_mode, email_notifications, push_notifications, 
                    profile_visible, show_online_status
                ) VALUES (?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param(
                    "iiiiii", 
                    $user_id, $dark_mode, $email_notifications, $push_notifications,
                    $profile_visible, $show_online_status
                );
                
                if ($stmt->execute()) {
                    $_SESSION['dark_mode'] = (bool)$dark_mode;
                } else {
                    throw new Exception("Failed to create settings record");
                }
                $stmt->close();
            }
        }
        
        // Always update dark_mode in users table for backward compatibility
        if ($dark_mode !== null) {
            $user_sql = "UPDATE users SET dark_mode = ? WHERE id = ?";
            $user_stmt = $conn->prepare($user_sql);
            $user_stmt->bind_param("ii", $dark_mode, $user_id);
            $user_stmt->execute();
            $user_stmt->close();
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Settings updated successfully'
        ]);
        
    } catch (Exception $e) {
        error_log("Update settings error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}

function handlePasswordChange($user_id, $input) {
    global $conn;
    
    try {
        $current_password = $input['current_password'] ?? '';
        $new_password = $input['new_password'] ?? '';
        $confirm_password = $input['confirm_password'] ?? '';
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            throw new Exception("All password fields are required");
        }
        
        if ($new_password !== $confirm_password) {
            throw new Exception("New passwords do not match");
        }
        
        if (strlen($new_password) < 8) {
            throw new Exception("New password must be at least 8 characters long");
        }
        
        // Get current password hash
        $sql = "SELECT password_hash FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (!password_verify($current_password, $user['password_hash'])) {
                throw new Exception("Current password is incorrect");
            }
            
            // Update password
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $update_sql = "UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("si", $new_password_hash, $user_id);
            
            if ($update_stmt->execute()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Password updated successfully'
                ]);
            } else {
                throw new Exception("Failed to update password");
            }
            
            $update_stmt->close();
        } else {
            throw new Exception("User not found");
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        error_log("Password change error: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}
?>