<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

require_once 'api/config.php';

// Handle dark mode toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_dark_mode'])) {
    $_SESSION['dark_mode'] = !($_SESSION['dark_mode'] ?? false);
    
    // Update database if needed
    $dark_mode = $_SESSION['dark_mode'] ? 1 : 0;
    $update_sql = "UPDATE users SET dark_mode = ? WHERE id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ii", $dark_mode, $_SESSION['user_id']);
    $stmt->execute();
    $stmt->close();
}

// Get stats
$stats = [];
$queries = [
    'total_users' => "SELECT COUNT(*) as count FROM users",
    'total_staff' => "SELECT COUNT(*) as count FROM users WHERE user_type = 'staff'",
    'total_students' => "SELECT COUNT(*) as count FROM users WHERE user_type = 'student'",
    'total_pools' => "SELECT COUNT(*) as count FROM pools",
    'total_consultations' => "SELECT COUNT(*) as count FROM consultations",
    'pending_consultations' => "SELECT COUNT(*) as count FROM consultations WHERE status = 'open'"
];

foreach ($queries as $key => $sql) {
    $result = $conn->query($sql);
    if ($result) {
        $stats[$key] = $result->fetch_assoc()['count'];
    } else {
        $stats[$key] = 0;
    }
}

// Get user's dark mode preference
if (!isset($_SESSION['dark_mode'])) {
    $user_sql = "SELECT dark_mode FROM users WHERE id = ?";
    $user_stmt = $conn->prepare($user_sql);
    $user_stmt->bind_param("i", $_SESSION['user_id']);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    $user_data = $user_result->fetch_assoc();
    $_SESSION['dark_mode'] = (bool)$user_data['dark_mode'];
    $user_stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo $_SESSION['dark_mode'] ? 'dark' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - UniConnect TUK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen transition-colors duration-300">
    <!-- Navigation -->
    <nav class="bg-white dark:bg-gray-800 shadow-sm transition-colors duration-300">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <i data-feather="shield" class="h-8 w-8 text-blue-600 dark:text-blue-400"></i>
                        <span class="ml-2 text-xl font-bold text-gray-900 dark:text-white">UniConnect Admin</span>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700 dark:text-gray-300">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?></span>
                    
                    <!-- Dark Mode Toggle -->
                    <form method="post" class="flex items-center">
                        <input type="hidden" name="toggle_dark_mode" value="1">
                        <button type="submit" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors duration-200">
                            <?php if ($_SESSION['dark_mode']): ?>
                                <i data-feather="sun" class="h-5 w-5 text-yellow-500"></i>
                            <?php else: ?>
                                <i data-feather="moon" class="h-5 w-5 text-gray-600"></i>
                            <?php endif; ?>
                        </button>
                    </form>
                    
                    <a href="app.php" class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 transition-colors">Main App</a>
                    <a href="logout.php" class="text-red-600 dark:text-red-400 hover:text-red-800 dark:hover:text-red-300 transition-colors">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 transition-colors duration-300">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900 text-blue-600 dark:text-blue-400 mr-4 transition-colors duration-300">
                            <i data-feather="users" class="h-6 w-6"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Users</p>
                            <p class="text-2xl font-semibold text-gray-900 dark:text-white"><?php echo $stats['total_users']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 transition-colors duration-300">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-green-100 dark:bg-green-900 text-green-600 dark:text-green-400 mr-4 transition-colors duration-300">
                            <i data-feather="user-check" class="h-6 w-6"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Staff Members</p>
                            <p class="text-2xl font-semibold text-gray-900 dark:text-white"><?php echo $stats['total_staff']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 transition-colors duration-300">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-purple-100 dark:bg-purple-900 text-purple-600 dark:text-purple-400 mr-4 transition-colors duration-300">
                            <i data-feather="book" class="h-6 w-6"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Students</p>
                            <p class="text-2xl font-semibold text-gray-900 dark:text-white"><?php echo $stats['total_students']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 transition-colors duration-300">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-orange-100 dark:bg-orange-900 text-orange-600 dark:text-orange-400 mr-4 transition-colors duration-300">
                            <i data-feather="message-circle" class="h-6 w-6"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending Consultations</p>
                            <p class="text-2xl font-semibold text-gray-900 dark:text-white"><?php echo $stats['pending_consultations']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Additional Stats -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 transition-colors duration-300">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-indigo-100 dark:bg-indigo-900 text-indigo-600 dark:text-indigo-400 mr-4 transition-colors duration-300">
                            <i data-feather="layers" class="h-6 w-6"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Study Pools</p>
                            <p class="text-2xl font-semibold text-gray-900 dark:text-white"><?php echo $stats['total_pools']; ?></p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 transition-colors duration-300">
                    <div class="flex items-center">
                        <div class="p-3 rounded-full bg-red-100 dark:bg-red-900 text-red-600 dark:text-red-400 mr-4 transition-colors duration-300">
                            <i data-feather="message-square" class="h-6 w-6"></i>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Total Consultations</p>
                            <p class="text-2xl font-semibold text-gray-900 dark:text-white"><?php echo $stats['total_consultations']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Management Sections -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Users Management -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow transition-colors duration-300">
                    <div class="p-6 border-b dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">User Management</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <a href="admin_users.php" class="block w-full text-left p-4 border dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h4 class="font-medium text-gray-900 dark:text-white">View All Users</h4>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Manage all system users</p>
                                    </div>
                                    <i data-feather="chevron-right" class="h-5 w-5 text-gray-400 dark:text-gray-500"></i>
                                </div>
                            </a>

                            <a href="admin_add_user.php" class="block w-full text-left p-4 border dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h4 class="font-medium text-gray-900 dark:text-white">Add New User</h4>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Create new staff or student accounts</p>
                                    </div>
                                    <i data-feather="chevron-right" class="h-5 w-5 text-gray-400 dark:text-gray-500"></i>
                                </div>
                            </a>

                            <a href="admin_user_roles.php" class="block w-full text-left p-4 border dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h4 class="font-medium text-gray-900 dark:text-white">Manage Roles</h4>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Update user permissions and roles</p>
                                    </div>
                                    <i data-feather="chevron-right" class="h-5 w-5 text-gray-400 dark:text-gray-500"></i>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- System Management -->
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow transition-colors duration-300">
                    <div class="p-6 border-b dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">System Management</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-4">
                            <a href="admin_pools.php" class="block w-full text-left p-4 border dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h4 class="font-medium text-gray-900 dark:text-white">Study Pools</h4>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Manage all study pools</p>
                                    </div>
                                    <i data-feather="chevron-right" class="h-5 w-5 text-gray-400 dark:text-gray-500"></i>
                                </div>
                            </a>

                            <a href="admin_consultations.php" class="block w-full text-left p-4 border dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h4 class="font-medium text-gray-900 dark:text-white">Consultations</h4>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">View and manage consultations</p>
                                    </div>
                                    <i data-feather="chevron-right" class="h-5 w-5 text-gray-400 dark:text-gray-500"></i>
                                </div>
                            </a>

                            <a href="admin_system.php" class="block w-full text-left p-4 border dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <h4 class="font-medium text-gray-900 dark:text-white">System Settings</h4>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">Configure system preferences</p>
                                    </div>
                                    <i data-feather="chevron-right" class="h-5 w-5 text-gray-400 dark:text-gray-500"></i>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="mt-8 bg-white dark:bg-gray-800 rounded-lg shadow transition-colors duration-300">
                <div class="p-6 border-b dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Quick Actions</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <a href="admin_reports.php" class="flex items-center p-4 border dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                            <i data-feather="bar-chart" class="h-6 w-6 text-blue-600 dark:text-blue-400 mr-3"></i>
                            <span class="font-medium text-gray-900 dark:text-white">View Reports</span>
                        </a>
                        
                        <a href="admin_backup.php" class="flex items-center p-4 border dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                            <i data-feather="download" class="h-6 w-6 text-green-600 dark:text-green-400 mr-3"></i>
                            <span class="font-medium text-gray-900 dark:text-white">Backup Data</span>
                        </a>
                        
                        <a href="admin_activity.php" class="flex items-center p-4 border dark:border-gray-700 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-200">
                            <i data-feather="activity" class="h-6 w-6 text-purple-600 dark:text-purple-400 mr-3"></i>
                            <span class="font-medium text-gray-900 dark:text-white">System Activity</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        feather.replace();
        
        // Initialize dark mode based on session
        document.addEventListener('DOMContentLoaded', function() {
            const html = document.documentElement;
            const darkMode = <?php echo $_SESSION['dark_mode'] ? 'true' : 'false'; ?>;
            
            if (darkMode) {
                html.classList.add('dark');
            } else {
                html.classList.remove('dark');
            }
        });
    </script>
</body>
</html>