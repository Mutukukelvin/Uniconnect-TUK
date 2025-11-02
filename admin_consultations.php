<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

require_once 'api/config.php';
require_once __DIR__ . '/admin_theme.php';

// Get all consultations
$sql = "SELECT c.*, 
               u1.username as student_name, 
               u2.username as staff_name,
               u1.email as student_email,
               u2.email as staff_email
        FROM consultations c 
        LEFT JOIN users u1 ON c.creator_id = u1.id 
        LEFT JOIN users u2 ON c.staff_id = u2.id 
        ORDER BY c.created_at DESC";
$result = $conn->query($sql);
$consultations = [];
while ($row = $result->fetch_assoc()) {
    $consultations[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultations - UniConnect TUK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="admin_dashboard.php" class="flex-shrink-0 flex items-center">
                        <i data-feather="arrow-left" class="h-5 w-5 text-gray-600 mr-2"></i>
                        <i data-feather="shield" class="h-8 w-8 text-blue-600"></i>
                        <span class="ml-2 text-xl font-bold text-gray-900">Consultations</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?></span>
                    <button onclick="toggleAdminDarkMode()" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                        <i id="darkModeIcon" data-feather="moon" class="h-5 w-5"></i>
                    </button>
                    <a href="admin_dashboard.php" class="text-blue-600 hover:text-blue-800">Dashboard</a>
                    <a href="logout.php" class="text-red-600 hover:text-red-800">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="message-square" class="h-8 w-8 text-blue-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Consultations</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo count($consultations); ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="clock" class="h-8 w-8 text-orange-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Pending</p>
                            <p class="text-2xl font-semibold text-gray-900">
                                <?php 
                                    $pending = array_filter($consultations, function($c) {
                                        return $c['status'] === 'open';
                                    });
                                    echo count($pending);
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="check-circle" class="h-8 w-8 text-green-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Accepted</p>
                            <p class="text-2xl font-semibold text-gray-900">
                                <?php 
                                    $accepted = array_filter($consultations, function($c) {
                                        return $c['status'] === 'accepted';
                                    });
                                    echo count($accepted);
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="x-circle" class="h-8 w-8 text-red-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Completed</p>
                            <p class="text-2xl font-semibold text-gray-900">
                                <?php 
                                    $completed = array_filter($consultations, function($c) {
                                        return $c['status'] === 'completed';
                                    });
                                    echo count($completed);
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Consultations Table -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h3 class="text-lg font-semibold text-gray-900">All Consultations</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Topic</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Staff</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($consultations as $consultation): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($consultation['topic']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($consultation['description'] ?? 'No description'); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($consultation['student_name']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($consultation['student_email']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php if ($consultation['staff_name']): ?>
                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($consultation['staff_name']); ?></div>
                                        <div class="text-sm text-gray-500"><?php echo htmlspecialchars($consultation['staff_email']); ?></div>
                                    <?php else: ?>
                                        <span class="text-sm text-gray-500">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($consultation['department']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php 
                                            switch($consultation['status']) {
                                                case 'open': echo 'bg-yellow-100 text-yellow-800'; break;
                                                case 'accepted': echo 'bg-blue-100 text-blue-800'; break;
                                                case 'in_progress': echo 'bg-purple-100 text-purple-800'; break;
                                                case 'completed': echo 'bg-green-100 text-green-800'; break;
                                                case 'cancelled': echo 'bg-red-100 text-red-800'; break;
                                                default: echo 'bg-gray-100 text-gray-800';
                                            }
                                        ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $consultation['status'])); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y', strtotime($consultation['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="viewConsultation(<?php echo $consultation['id']; ?>)" class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i data-feather="eye" class="h-4 w-4"></i>
                                    </button>
                                    <button onclick="editConsultation(<?php echo $consultation['id']; ?>)" class="text-green-600 hover:text-green-900 mr-3">
                                        <i data-feather="edit" class="h-4 w-4"></i>
                                    </button>
                                    <button onclick="deleteConsultation(<?php echo $consultation['id']; ?>)" class="text-red-600 hover:text-red-900">
                                        <i data-feather="trash-2" class="h-4 w-4"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        feather.replace();
        
        function viewConsultation(consultationId) {
            alert('View consultation: ' + consultationId);
            // Implement view functionality
        }
        
        function editConsultation(consultationId) {
            alert('Edit consultation: ' + consultationId);
            // Implement edit functionality
        }
        
        function deleteConsultation(consultationId) {
            if (confirm('Are you sure you want to delete this consultation?')) {
                alert('Delete consultation: ' + consultationId);
                // Implement delete functionality
            }
        }
    </script>
</body>
</html>