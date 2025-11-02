<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

require_once 'api/config.php';

// Get report data
$reports = [
    'users_by_type' => [
        'Student' => $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'student'")->fetch_assoc()['count'],
        'Staff' => $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'staff'")->fetch_assoc()['count'],
        'Admin' => $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'admin'")->fetch_assoc()['count']
    ],
    'consultations_by_status' => [
        'Open' => $conn->query("SELECT COUNT(*) as count FROM consultations WHERE status = 'open'")->fetch_assoc()['count'],
        'Accepted' => $conn->query("SELECT COUNT(*) as count FROM consultations WHERE status = 'accepted'")->fetch_assoc()['count'],
        'In Progress' => $conn->query("SELECT COUNT(*) as count FROM consultations WHERE status = 'in_progress'")->fetch_assoc()['count'],
        'Completed' => $conn->query("SELECT COUNT(*) as count FROM consultations WHERE status = 'completed'")->fetch_assoc()['count']
    ],
    'pools_by_department' => $conn->query("SELECT department, COUNT(*) as count FROM pools WHERE department IS NOT NULL GROUP BY department")->fetch_all(MYSQLI_ASSOC),
    'recent_activity' => $conn->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC)
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - UniConnect TUK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100 min-h-screen">
    <nav class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="admin_dashboard.php" class="flex-shrink-0 flex items-center">
                        <i data-feather="arrow-left" class="h-5 w-5 text-gray-600 mr-2"></i>
                        <i data-feather="shield" class="h-8 w-8 text-blue-600"></i>
                        <span class="ml-2 text-xl font-bold text-gray-900">System Reports</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?></span>
                    <a href="admin_dashboard.php" class="text-blue-600 hover:text-blue-800">Dashboard</a>
                    <a href="logout.php" class="text-red-600 hover:text-red-800">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Report Actions -->
            <div class="mb-6 bg-white rounded-lg shadow p-6">
                <div class="flex justify-between items-center">
                    <h3 class="text-lg font-semibold text-gray-900">Generate Reports</h3>
                    <div class="flex space-x-4">
                        <button class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors">
                            <i data-feather="download" class="h-4 w-4 inline mr-2"></i>
                            Export PDF
                        </button>
                        <button class="bg-green-600 text-white px-4 py-2 rounded-md hover:bg-green-700 transition-colors">
                            <i data-feather="file-text" class="h-4 w-4 inline mr-2"></i>
                            Generate Full Report
                        </button>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Users by Type Chart -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h4 class="text-lg font-semibold text-gray-900 mb-4">Users by Type</h4>
                    <canvas id="usersChart" width="400" height="200"></canvas>
                </div>

                <!-- Consultations by Status Chart -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h4 class="text-lg font-semibold text-gray-900 mb-4">Consultations by Status</h4>
                    <canvas id="consultationsChart" width="400" height="200"></canvas>
                </div>

                <!-- Pools by Department -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h4 class="text-lg font-semibold text-gray-900 mb-4">Study Pools by Department</h4>
                    <div class="space-y-3">
                        <?php foreach ($reports['pools_by_department'] as $dept): ?>
                        <div class="flex justify-between items-center">
                            <span class="text-sm text-gray-600"><?php echo htmlspecialchars($dept['department']); ?></span>
                            <span class="px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded-full"><?php echo $dept['count']; ?> pools</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h4 class="text-lg font-semibold text-gray-900 mb-4">Recent Activity</h4>
                    <div class="space-y-3">
                        <?php foreach ($reports['recent_activity'] as $activity): ?>
                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0 w-2 h-2 bg-blue-600 rounded-full mt-2"></div>
                            <div class="flex-1">
                                <p class="text-sm text-gray-900"><?php echo htmlspecialchars($activity['title']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo date('M j, Y g:i A', strtotime($activity['created_at'])); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Detailed Statistics -->
            <div class="mt-6 bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h3 class="text-lg font-semibold text-gray-900">Detailed Statistics</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div class="text-center p-4 border rounded-lg">
                            <i data-feather="trending-up" class="h-8 w-8 text-green-600 mx-auto mb-2"></i>
                            <p class="text-sm text-gray-600">New Users (7 days)</p>
                            <p class="text-2xl font-semibold text-gray-900">12</p>
                        </div>
                        <div class="text-center p-4 border rounded-lg">
                            <i data-feather="message-square" class="h-8 w-8 text-blue-600 mx-auto mb-2"></i>
                            <p class="text-sm text-gray-600">Consultations (30 days)</p>
                            <p class="text-2xl font-semibold text-gray-900">45</p>
                        </div>
                        <div class="text-center p-4 border rounded-lg">
                            <i data-feather="users" class="h-8 w-8 text-purple-600 mx-auto mb-2"></i>
                            <p class="text-sm text-gray-600">Active Pools</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo $reports['consultations_by_status']['In Progress']; ?></p>
                        </div>
                        <div class="text-center p-4 border rounded-lg">
                            <i data-feather="bar-chart" class="h-8 w-8 text-orange-600 mx-auto mb-2"></i>
                            <p class="text-sm text-gray-600">System Uptime</p>
                            <p class="text-2xl font-semibold text-gray-900">99.8%</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        feather.replace();

        // Users by Type Chart
        const usersCtx = document.getElementById('usersChart').getContext('2d');
        new Chart(usersCtx, {
            type: 'doughnut',
            data: {
                labels: ['Students', 'Staff', 'Admins'],
                datasets: [{
                    data: [<?php echo $reports['users_by_type']['Student']; ?>, <?php echo $reports['users_by_type']['Staff']; ?>, <?php echo $reports['users_by_type']['Admin']; ?>],
                    backgroundColor: ['#3B82F6', '#10B981', '#8B5CF6']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Consultations by Status Chart
        const consultationsCtx = document.getElementById('consultationsChart').getContext('2d');
        new Chart(consultationsCtx, {
            type: 'bar',
            data: {
                labels: ['Open', 'Accepted', 'In Progress', 'Completed'],
                datasets: [{
                    label: 'Consultations',
                    data: [<?php echo $reports['consultations_by_status']['Open']; ?>, <?php echo $reports['consultations_by_status']['Accepted']; ?>, <?php echo $reports['consultations_by_status']['In Progress']; ?>, <?php echo $reports['consultations_by_status']['Completed']; ?>],
                    backgroundColor: ['#F59E0B', '#3B82F6', '#8B5CF6', '#10B981']
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>