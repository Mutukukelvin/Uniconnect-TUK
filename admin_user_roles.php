<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

require_once 'api/config.php';
require_once __DIR__ . '/admin_theme.php';

// Handle role updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $user_id = $_POST['user_id'];
    $new_role = $_POST['user_type'];
    
    $sql = "UPDATE users SET user_type = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $new_role, $user_id);
    
    if ($stmt->execute()) {
        $success = "User role updated successfully!";
    } else {
        $error = "Error updating user role: " . $stmt->error;
    }
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $user_id = $_POST['user_id'];
    $new_status = $_POST['is_active'];
    
    $sql = "UPDATE users SET is_active = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $new_status, $user_id);
    
    if ($stmt->execute()) {
        $success = "User status updated successfully!";
    } else {
        $error = "Error updating user status: " . $stmt->error;
    }
}

// Get all users with their roles
$sql = "SELECT id, username, email, user_type, first_name, last_name, department, is_active, created_at 
        FROM users 
        ORDER BY user_type, first_name";
$result = $conn->query($sql);
$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}

// Group users by type for statistics
$user_stats = [
    'admin' => 0,
    'staff' => 0,
    'student' => 0,
    'active' => 0,
    'inactive' => 0
];

foreach ($users as $user) {
    $user_stats[$user['user_type']]++;
    if ($user['is_active']) {
        $user_stats['active']++;
    } else {
        $user_stats['inactive']++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Roles - UniConnect TUK</title>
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
                        <span class="ml-2 text-xl font-bold text-gray-900">User Roles & Permissions</span>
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
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="users" class="h-8 w-8 text-blue-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Users</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo count($users); ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="user-check" class="h-8 w-8 text-green-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Active Users</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $user_stats['active']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="user-plus" class="h-8 w-8 text-purple-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Admins</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $user_stats['admin']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="user" class="h-8 w-8 text-orange-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Staff</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $user_stats['staff']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="book" class="h-8 w-8 text-indigo-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Students</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $user_stats['student']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Users Table -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h3 class="text-lg font-semibold text-gray-900">Manage User Roles & Status</h3>
                    <p class="text-sm text-gray-600 mt-1">Update user roles and activation status</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Current Role</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Update Role</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Update Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Joined</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="flex-shrink-0 h-10 w-10 bg-gray-300 rounded-full flex items-center justify-center">
                                            <i data-feather="user" class="h-5 w-5 text-gray-600"></i>
                                        </div>
                                        <div class="ml-4">
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo htmlspecialchars($user['email']); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $user['user_type'] === 'admin' ? 'bg-purple-100 text-purple-800' : 
                                               ($user['user_type'] === 'staff' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800'); ?>">
                                        <?php echo ucfirst($user['user_type']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $user['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <form method="post" class="flex space-x-2">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <select name="user_type" class="text-sm border border-gray-300 rounded px-2 py-1">
                                            <option value="student" <?php echo $user['user_type'] === 'student' ? 'selected' : ''; ?>>Student</option>
                                            <option value="staff" <?php echo $user['user_type'] === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                            <option value="admin" <?php echo $user['user_type'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                        <button type="submit" name="update_role" class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">
                                            Update
                                        </button>
                                    </form>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <form method="post" class="flex space-x-2">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <select name="is_active" class="text-sm border border-gray-300 rounded px-2 py-1">
                                            <option value="1" <?php echo $user['is_active'] ? 'selected' : ''; ?>>Active</option>
                                            <option value="0" <?php echo !$user['is_active'] ? 'selected' : ''; ?>>Inactive</option>
                                        </select>
                                        <button type="submit" name="update_status" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                                            Update
                                        </button>
                                    </form>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y', strtotime($user['created_at'])); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Role Permissions Info -->
            <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center mb-4">
                        <i data-feather="user-plus" class="h-6 w-6 text-purple-600 mr-2"></i>
                        <h4 class="text-lg font-semibold text-gray-900">Admin Permissions</h4>
                    </div>
                    <ul class="text-sm text-gray-600 space-y-2">
                        <li class="flex items-center">
                            <i data-feather="check" class="h-4 w-4 text-green-500 mr-2"></i>
                            Full system access
                        </li>
                        <li class="flex items-center">
                            <i data-feather="check" class="h-4 w-4 text-green-500 mr-2"></i>
                            User management
                        </li>
                        <li class="flex items-center">
                            <i data-feather="check" class="h-4 w-4 text-green-500 mr-2"></i>
                            System configuration
                        </li>
                    </ul>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center mb-4">
                        <i data-feather="user" class="h-6 w-6 text-orange-600 mr-2"></i>
                        <h4 class="text-lg font-semibold text-gray-900">Staff Permissions</h4>
                    </div>
                    <ul class="text-sm text-gray-600 space-y-2">
                        <li class="flex items-center">
                            <i data-feather="check" class="h-4 w-4 text-green-500 mr-2"></i>
                            Consultation management
                        </li>
                        <li class="flex items-center">
                            <i data-feather="check" class="h-4 w-4 text-green-500 mr-2"></i>
                            Student interactions
                        </li>
                        <li class="flex items-center">
                            <i data-feather="x" class="h-4 w-4 text-red-500 mr-2"></i>
                            No user management
                        </li>
                    </ul>
                </div>

                <div class="bg-white rounded-lg shadow p-6">
                    <div class="flex items-center mb-4">
                        <i data-feather="book" class="h-6 w-6 text-indigo-600 mr-2"></i>
                        <h4 class="text-lg font-semibold text-gray-900">Student Permissions</h4>
                    </div>
                    <ul class="text-sm text-gray-600 space-y-2">
                        <li class="flex items-center">
                            <i data-feather="check" class="h-4 w-4 text-green-500 mr-2"></i>
                            Join study pools
                        </li>
                        <li class="flex items-center">
                            <i data-feather="check" class="h-4 w-4 text-green-500 mr-2"></i>
                            Request consultations
                        </li>
                        <li class="flex items-center">
                            <i data-feather="x" class="h-4 w-4 text-red-500 mr-2"></i>
                            Limited access only
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script>
        feather.replace();
    </script>
</body>
</html>