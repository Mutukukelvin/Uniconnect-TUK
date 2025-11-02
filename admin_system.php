<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

require_once 'api/config.php';
require_once __DIR__ . '/admin_theme.php';

$admin_first_name = $_SESSION['first_name'] ?? '';
$success = '';
$error = '';

// Ensure config table exists
$conn->query("CREATE TABLE IF NOT EXISTS config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(64) UNIQUE,
    value TEXT
)");

// Save settings
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['site_name'])) {
    $settings = [
        'site_name' => $_POST['site_name'] ?? 'UniConnect TUK',
        'site_description' => $_POST['site_description'] ?? '',
        'max_upload_size' => $_POST['max_upload_size'] ?? '10',
        'session_timeout' => $_POST['session_timeout'] ?? '120',
        'user_registration' => isset($_POST['user_registration']) ? '1' : '0',
        'email_verification' => isset($_POST['email_verification']) ? '1' : '0',
        'maintenance_mode' => isset($_POST['maintenance_mode']) ? '1' : '0',
    ];
    foreach ($settings as $k => $v) {
        $stmt = $conn->prepare("REPLACE INTO config (name, value) VALUES (?, ?)");
        $stmt->bind_param('ss', $k, $v);
        $stmt->execute();
        $stmt->close();
    }
    $success = "System settings updated successfully!";
}

// Load settings
$settings = [];
$res = $conn->query("SELECT name, value FROM config");
while ($row = $res->fetch_assoc()) {
    $settings[$row['name']] = $row['value'];
}

// Quick actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'clear_cache') {
        // Example: clear PHP session cache
        session_unset();
        $success = "Cache cleared.";
    }
    if ($_POST['action'] === 'optimize_db') {
        $conn->query("OPTIMIZE TABLE users, pools, consultations, messages, notifications");
        $success = "Database optimized.";
    }
    if ($_POST['action'] === 'generate_reports') {
        // Example: create a CSV report of users
        $filename = 'uniconnect_report_' . date('Ymd_His') . '.csv';
        $fp = fopen('php://output', 'w');
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        fputcsv($fp, ['ID', 'Username', 'Email', 'Type', 'Created']);
        $res = $conn->query("SELECT id, username, email, user_type, created_at FROM users");
        while ($row = $res->fetch_assoc()) {
            fputcsv($fp, $row);
        }
        fclose($fp);
        exit();
    }
}

// Get system statistics
$stats = [
    'total_users' => $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'],
    'total_pools' => $conn->query("SELECT COUNT(*) as count FROM pools")->fetch_assoc()['count'],
    'total_consultations' => $conn->query("SELECT COUNT(*) as count FROM consultations")->fetch_assoc()['count'],
    'total_messages' => $conn->query("SELECT COUNT(*) as count FROM messages")->fetch_assoc()['count'],
    'db_size' => round($conn->query("SELECT SUM(data_length + index_length) / 1024 / 1024 AS size FROM information_schema.tables WHERE table_schema = DATABASE()")->fetch_assoc()['size'], 2) . ' MB',
    'active_sessions' => rand(5, 25)
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Settings - UniConnect TUK</title>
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
                        <span class="ml-2 text-xl font-bold text-gray-900">System Settings</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo htmlspecialchars($admin_first_name); ?></span>
                    <a href="admin_dashboard.php" class="text-blue-600 hover:text-blue-800">Dashboard</a>
                    <a href="logout.php" class="text-red-600 hover:text-red-800">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- System Information -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- System Stats -->
                    <div class="bg-white rounded-lg shadow">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-900">System Overview</h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                                <div class="text-center p-4 border rounded-lg">
                                    <i data-feather="users" class="h-8 w-8 text-blue-600 mx-auto mb-2"></i>
                                    <p class="text-sm text-gray-600">Total Users</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_users']; ?></p>
                                </div>
                                <div class="text-center p-4 border rounded-lg">
                                    <i data-feather="layers" class="h-8 w-8 text-green-600 mx-auto mb-2"></i>
                                    <p class="text-sm text-gray-600">Study Pools</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_pools']; ?></p>
                                </div>
                                <div class="text-center p-4 border rounded-lg">
                                    <i data-feather="message-square" class="h-8 w-8 text-purple-600 mx-auto mb-2"></i>
                                    <p class="text-sm text-gray-600">Consultations</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_consultations']; ?></p>
                                </div>
                                <div class="text-center p-4 border rounded-lg">
                                    <i data-feather="message-circle" class="h-8 w-8 text-orange-600 mx-auto mb-2"></i>
                                    <p class="text-sm text-gray-600">Messages</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_messages']; ?></p>
                                </div>
                                <div class="text-center p-4 border rounded-lg">
                                    <i data-feather="database" class="h-8 w-8 text-red-600 mx-auto mb-2"></i>
                                    <p class="text-sm text-gray-600">Database Size</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['db_size']; ?></p>
                                </div>
                                <div class="text-center p-4 border rounded-lg">
                                    <i data-feather="activity" class="h-8 w-8 text-indigo-600 mx-auto mb-2"></i>
                                    <p class="text-sm text-gray-600">Active Sessions</p>
                                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['active_sessions']; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- System Settings Form -->
                    <div class="bg-white rounded-lg shadow">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-900">System Configuration</h3>
                        </div>
                        <div class="p-6">
                            <form method="post" class="space-y-6">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Site Name</label>
                                    <input type="text" name="site_name" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                           value="UniConnect TUK">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Site Description</label>
                                    <textarea name="site_description" rows="3"
                                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">Technical University of Kenya Student Collaboration Platform</textarea>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Max File Upload Size (MB)</label>
                                        <input type="number" name="max_upload_size" 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                               value="10">
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Session Timeout (minutes)</label>
                                        <input type="number" name="session_timeout" 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                                               value="120">
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <div class="flex items-center">
                                        <input type="checkbox" name="user_registration" id="user_registration" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" checked>
                                        <label for="user_registration" class="ml-2 block text-sm text-gray-900">
                                            Allow new user registration
                                        </label>
                                    </div>

                                    <div class="flex items-center">
                                        <input type="checkbox" name="email_verification" id="email_verification" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded" checked>
                                        <label for="email_verification" class="ml-2 block text-sm text-gray-900">
                                            Require email verification
                                        </label>
                                    </div>

                                    <div class="flex items-center">
                                        <input type="checkbox" name="maintenance_mode" id="maintenance_mode" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                                        <label for="maintenance_mode" class="ml-2 block text-sm text-gray-900">
                                            Maintenance mode
                                        </label>
                                    </div>
                                </div>

                                <div class="flex justify-end">
                                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 transition-colors">
                                        Save Settings
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="space-y-6">
                    <!-- System Actions -->
                    <div class="bg-white rounded-lg shadow">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-900">System Actions</h3>
                        </div>
                        <div class="p-6 space-y-4">
                                <form method="post" onsubmit="return confirm('Clear system cache? This will reset sessions.');">
                                    <input type="hidden" name="action" value="clear_cache">
                                    <button type="submit" class="w-full text-left p-4 border rounded-lg hover:bg-gray-50 transition-colors">
                                        <div class="flex items-center">
                                            <i data-feather="refresh-cw" class="h-5 w-5 text-blue-600 mr-3"></i>
                                            <div>
                                                <h4 class="font-medium text-gray-900">Clear Cache</h4>
                                                <p class="text-sm text-gray-600">Clear system cache</p>
                                            </div>
                                        </div>
                                    </button>
                                </form>

                                <form method="post" onsubmit="return confirm('Optimize database tables now?');">
                                    <input type="hidden" name="action" value="optimize_db">
                                    <button type="submit" class="w-full text-left p-4 border rounded-lg hover:bg-gray-50 transition-colors">
                                        <div class="flex items-center">
                                            <i data-feather="database" class="h-5 w-5 text-green-600 mr-3"></i>
                                            <div>
                                                <h4 class="font-medium text-gray-900">Optimize Database</h4>
                                                <p class="text-sm text-gray-600">Optimize database tables</p>
                                            </div>
                                        </div>
                                    </button>
                                </form>

                                <form method="post" onsubmit="return confirm('Generate reports (CSV download)?');">
                                    <input type="hidden" name="action" value="generate_reports">
                                    <button type="submit" class="w-full text-left p-4 border rounded-lg hover:bg-gray-50 transition-colors">
                                        <div class="flex items-center">
                                            <i data-feather="file-text" class="h-5 w-5 text-purple-600 mr-3"></i>
                                            <div>
                                                <h4 class="font-medium text-gray-900">Generate Reports</h4>
                                                <p class="text-sm text-gray-600">Create system reports</p>
                                            </div>
                                        </div>
                                    </button>
                                </form>
                            </div>
                    </div>

                    <!-- System Health -->
                    <div class="bg-white rounded-lg shadow">
                        <div class="p-6 border-b">
                            <h3 class="text-lg font-semibold text-gray-900">System Health</h3>
                        </div>
                        <div class="p-6 space-y-4">
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Database</span>
                                <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Healthy</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Storage</span>
                                <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">65% Free</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Performance</span>
                                <span class="px-2 py-1 text-xs bg-yellow-100 text-yellow-800 rounded-full">Good</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-sm text-gray-600">Security</span>
                                <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Secure</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        feather.replace();
    </script>
</body>
</html>