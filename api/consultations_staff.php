<?php
session_start();
require_once '../config/database.php';

header('Content-Type: 'application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'staff') {
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_GET['action'] === 'list') {
        $filter = $_GET['filter'] ?? 'all';
        
        // Base query
        $base_sql = "
            SELECT 
                c.*,
                u.first_name as student_first_name,
                u.last_name as student_last_name,
                u.username as student_username,
                u.department as student_department,
                u.course as student_course
            FROM consultations c
            JOIN users u ON c.creator_id = u.id
            WHERE c.staff_id = ? OR (c.staff_id IS NULL AND c.status = 'open')
        ";
        
        // Add filter conditions
        switch ($filter) {
            case 'my':
                $sql = $base_sql . " AND c.department = (SELECT department FROM users WHERE id = ?)";
                break;
            case 'other':
                $sql = $base_sql . " AND c.department != (SELECT department FROM users WHERE id = ?)";
                break;
            case 'all':
            default:
                $sql = $base_sql;
                break;
        }
        
        $sql .= " ORDER BY 
                    CASE 
                        WHEN c.staff_id = ? THEN 1
                        ELSE 2 
                    END,
                    c.priority DESC,
                    c.created_at DESC";
        
        $stmt = $db->prepare($sql);
        
        if ($filter === 'my' || $filter === 'other') {
            $stmt->execute([$user_id, $user_id, $user_id]);
        } else {
            $stmt->execute([$user_id, $user_id]);
        }
        
        $consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'consultations' => $consultations]);
    }

    elseif ($_GET['action'] === 'accept') {
        $data = json_decode(file_get_contents('php://input'), true);
        $consultation_id = $data['consultation_id'];
        
        // Check if consultation is still available
        $stmt = $db->prepare("SELECT staff_id FROM consultations WHERE id = ?");
        $stmt->execute([$consultation_id]);
        $consultation = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($consultation['staff_id'] !== null) {
            echo json_encode(['success' => false, 'error' => 'Consultation already accepted by another staff member']);
            exit;
        }
        
        // Accept consultation
        $stmt = $db->prepare("UPDATE consultations SET staff_id = ?, status = 'accepted' WHERE id = ?");
        $stmt->execute([$user_id, $consultation_id]);
        
        // Create notification for student
        $staff_stmt = $db->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
        $staff_stmt->execute([$user_id]);
        $staff = $staff_stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type, related_entity, entity_id)
            SELECT 
                creator_id,
                'Consultation Accepted',
                CONCAT('Your consultation request has been accepted by ', ?),
                'consultation_accepted',
                'consultation',
                ?
            FROM consultations WHERE id = ?
        ");
        $stmt->execute([$staff['first_name'] . ' ' . $staff['last_name'], $consultation_id, $consultation_id]);
        
        echo json_encode(['success' => true, 'message' => 'Consultation accepted successfully']);
    }

    elseif ($_GET['action'] === 'schedule') {
        $data = json_decode(file_get_contents('php://input'), true);
        $consultation_id = $data['consultation_id'];
        $scheduled_date = $data['scheduled_date'];
        $meeting_link = $data['meeting_link'];
        $notes = $data['notes'] ?? '';
        
        // Verify staff owns this consultation
        $stmt = $db->prepare("SELECT staff_id FROM consultations WHERE id = ?");
        $stmt->execute([$consultation_id]);
        $consultation = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($consultation['staff_id'] != $user_id) {
            echo json_encode(['success' => false, 'error' => 'Not authorized to schedule this consultation']);
            exit;
        }
        
        // Schedule consultation
        $stmt = $db->prepare("
            UPDATE consultations 
            SET scheduled_date = ?, meeting_link = ?, notes = ?, status = 'in_progress' 
            WHERE id = ?
        ");
        $stmt->execute([$scheduled_date, $meeting_link, $notes, $consultation_id]);
        
        // Create notification for student
        $stmt = $db->prepare("
            INSERT INTO notifications (user_id, title, message, type, related_entity, entity_id)
            SELECT 
                creator_id,
                'Consultation Scheduled',
                CONCAT('Your consultation has been scheduled for ', ?),
                'consultation_scheduled',
                'consultation',
                ?
            FROM consultations WHERE id = ?
        ");
        $stmt->execute([$scheduled_date, $consultation_id, $consultation_id]);
        
        echo json_encode(['success' => true, 'message' => 'Consultation scheduled successfully']);
    }

    elseif ($_GET['action'] === 'merge') {
        $data = json_decode(file_get_contents('php://input'), true);
        $consultation_ids = $data['consultation_ids'] ?? [];
        $title = $data['title'] ?? '';
        $description = $data['description'] ?? '';

        if (count($consultation_ids) < 2) {
            echo json_encode(['success' => false, 'error' => 'Please select at least 2 consultations to merge']);
            exit;
        }

        if (empty($title)) {
            echo json_encode(['success' => false, 'error' => 'Title is required for merged consultation']);
            exit;
        }

        try {
            $db->beginTransaction();

            // Get first consultation details
            $first_id = $consultation_ids[0];
            try {
                $stmt = $db->prepare("SELECT creator_id, department FROM consultations WHERE id = ?");
                $stmt->execute([$first_id]);
                $first_consultation = $stmt->fetch(PDO::FETCH_ASSOC);
            } catch (Exception $e) {
                $db->rollBack();
                echo json_encode(['success' => false, 'error' => 'Error fetching first consultation: ' . $e->getMessage()]);
                exit;
            }

            // Create merged consultation
            try {
                $stmt = $db->prepare("INSERT INTO consultations (title, description, creator_id, department, consultation_type, max_participants, status, published, is_merged, staff_id) VALUES (?, ?, ?, ?, 'group', 10, 'open', 1, 1, ?)");
                $stmt->execute([$title, $description, $first_consultation['creator_id'], $first_consultation['department'], $user_id]);
                $merged_id = $db->lastInsertId();
            } catch (Exception $e) {
                $db->rollBack();
                echo json_encode(['success' => false, 'error' => 'Error creating merged consultation: ' . $e->getMessage()]);
                exit;
            }

            // Link original consultations to merged one
            try {
                $link_stmt = $db->prepare("INSERT INTO merged_consultations (merged_id, original_id) VALUES (?, ?)");
                foreach ($consultation_ids as $original_id) {
                    $link_stmt->execute([$merged_id, $original_id]);
                }
            } catch (Exception $e) {
                $db->rollBack();
                echo json_encode(['success' => false, 'error' => 'Error linking consultations: ' . $e->getMessage()]);
                exit;
            }

            // Close original consultations
            try {
                $close_placeholders = implode(',', array_fill(0, count($consultation_ids), '?'));
                $close_sql = "UPDATE consultations SET status = 'merged', merged_into = ? WHERE id IN ($close_placeholders)";
                $close_params = array_merge([$merged_id], $consultation_ids);
                $close_stmt = $db->prepare($close_sql);
                $close_stmt->execute($close_params);
            } catch (Exception $e) {
                $db->rollBack();
                echo json_encode(['success' => false, 'error' => 'Error closing consultations: ' . $e->getMessage()]);
                exit;
            }

            // Add participants to merged consultation
            try {
                $part_placeholders = implode(',', array_fill(0, count($consultation_ids), '?'));
                $part_sql = "INSERT INTO consultation_participants (consultation_id, user_id, role) SELECT ?, cp.user_id, CASE WHEN cp.role = 'creator' THEN 'participant' ELSE cp.role END FROM consultation_participants cp WHERE cp.consultation_id IN ($part_placeholders) AND cp.user_id NOT IN (SELECT user_id FROM consultation_participants WHERE consultation_id = ?)";
                $participant_params = array_merge([$merged_id], $consultation_ids, [$merged_id]);
                $participants_stmt = $db->prepare($part_sql);
                $participants_stmt->execute($participant_params);
            } catch (Exception $e) {
                $db->rollBack();
                echo json_encode(['success' => false, 'error' => 'Error adding participants: ' . $e->getMessage()]);
                exit;
            }

            // Notify participants
            try {
                $notif_placeholders = implode(',', array_fill(0, count($consultation_ids), '?'));
                $notif_sql = "INSERT INTO notifications (user_id, title, message, type, related_entity, entity_id) SELECT DISTINCT cp.user_id, 'Consultations Merged', 'Your consultation requests have been merged into a group session', 'info', 'consultation', ? FROM consultation_participants cp WHERE cp.consultation_id IN ($notif_placeholders)";
                $notif_params = array_merge([$merged_id], $consultation_ids);
                $notif_stmt = $db->prepare($notif_sql);
                $notif_stmt->execute($notif_params);
            } catch (Exception $e) {
                $db->rollBack();
                echo json_encode(['success' => false, 'error' => 'Error notifying participants: ' . $e->getMessage()]);
                exit;
            }

            $db->commit();
            echo json_encode(['success' => true, 'message' => 'Consultations merged successfully', 'merged_id' => $merged_id]);

        } catch (Exception $e) {
            $db->rollBack();
            echo json_encode(['success' => false, 'error' => 'Failed to merge consultations: ' . $e->getMessage()]);
        }
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>