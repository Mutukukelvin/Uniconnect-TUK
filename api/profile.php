<?php
require_once 'config.php';

// Start session FIRST before any output
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? ($input['action'] ?? 'get');

try {
    if ($action === 'update') {
        // Validate input
        if (!$input) {
            throw new Exception('No data provided');
        }
        
        $first_name = trim($input['first_name'] ?? '');
        $last_name = trim($input['last_name'] ?? '');
        $phone = trim($input['phone'] ?? '');
        $department = trim($input['department'] ?? '');
        $course = trim($input['course'] ?? '');
        $bio = trim($input['bio'] ?? '');
        $year_of_study = isset($input['year_of_study']) ? (int)$input['year_of_study'] : null;
        $specialization = trim($input['specialization'] ?? '');
        $interests = trim($input['interests'] ?? '');
        
        // Validate required fields
        if (empty($first_name) || empty($last_name)) {
            throw new Exception('First name and last name are required');
        }
        
        // Build update query dynamically based on provided fields
        $updates = [];
        $params = [];
        $types = '';
        
        $fields = [
            'first_name' => $first_name,
            'last_name' => $last_name,
            'phone' => $phone,
            'department' => $department,
            'course' => $course,
            'bio' => $bio,
            'year_of_study' => $year_of_study,
            'specialization' => $specialization,
            'interests' => $interests
        ];
        
        foreach ($fields as $field => $value) {
            if ($value !== '' && $value !== null) {
                $updates[] = "$field = ?";
                $params[] = $value;
                $types .= $field === 'year_of_study' ? 'i' : 's';
            }
        }
        
        if (empty($updates)) {
            throw new Exception('No fields to update');
        }
        
        $params[] = $user_id;
        $types .= 'i';
        
        $sql = "UPDATE users SET " . implode(', ', $updates) . ", updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            // Update session data
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['department'] = $department;
            
            echo json_encode([
                'success' => true, 
                'message' => 'Profile updated successfully',
                'user' => [
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'department' => $department
                ]
            ]);
        } else {
            throw new Exception('Failed to update profile: ' . $stmt->error);
        }
        
    } elseif ($action === 'upload_photo' && isset($_FILES['profile_picture'])) {
        // Handle file upload
        $upload_dir = '../uploads/profiles/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file = $_FILES['profile_picture'];
        
        // Validate file
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File upload failed with error code: ' . $file['error']);
        }
        
        // Check file size (max 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            throw new Exception('File size must be less than 2MB');
        }
        
        // Check file type
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = mime_content_type($file['tmp_name']);
        if (!in_array($file_type, $allowed_types)) {
            throw new Exception('Only JPG, PNG, GIF, and WebP images are allowed');
        }
        
        // Generate unique filename
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
        $filepath = $upload_dir . $filename;
        
        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            throw new Exception('Failed to save uploaded file');
        }
        
        // Update database
        $sql = "UPDATE users SET profile_picture = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $filename, $user_id);
        
        if ($stmt->execute()) {
            $_SESSION['profile_picture'] = $filename;
            echo json_encode([
                'success' => true,
                'message' => 'Profile picture updated successfully',
                'profile_picture' => $filename
            ]);
        } else {
            // Delete the uploaded file if database update fails
            unlink($filepath);
            throw new Exception('Failed to update database');
        }
        
    } else {
        // Get profile
        $sql = "SELECT id, username, email, user_type, first_name, last_name, phone, 
                       student_id, staff_id, department, course, year_of_study, specialization, 
                       bio, profile_picture, interests, is_active, created_at, updated_at
                FROM users 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception('Database error: ' . $conn->error);
        }
        
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $profile = $result->fetch_assoc();
            
            // Return profile without excessive sanitization (let frontend handle display)
            echo json_encode([
                'success' => true, 
                'profile' => $profile
            ]);
        } else {
            throw new Exception('Profile not found');
        }
    }
} catch (Exception $e) {
    error_log("Profile error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ]);
}
?>