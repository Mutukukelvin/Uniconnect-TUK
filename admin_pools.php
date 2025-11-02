<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

require_once 'api/config.php';

// Get all study pools
$sql = "SELECT p.*, u.username as creator_name, 
               (SELECT COUNT(*) FROM pool_members pm WHERE pm.pool_id = p.id AND pm.status = 'joined') as member_count
        FROM pools p 
        LEFT JOIN users u ON p.creator_id = u.id 
        ORDER BY p.created_at DESC";
$result = $conn->query($sql);
$pools = [];
while ($row = $result->fetch_assoc()) {
    $pools[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Pools - UniConnect TUK</title>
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
                        <span class="ml-2 text-xl font-bold text-gray-900">Study Pools</span>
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
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="layers" class="h-8 w-8 text-blue-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Pools</p>
                            <p class="text-2xl font-semibold text-gray-900"><?php echo count($pools); ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="users" class="h-8 w-8 text-green-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Active Pools</p>
                            <p class="text-2xl font-semibold text-gray-900">
                                <?php 
                                    $active_pools = array_filter($pools, function($pool) {
                                        return $pool['status'] === 'active';
                                    });
                                    echo count($active_pools);
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="eye-off" class="h-8 w-8 text-orange-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Private Pools</p>
                            <p class="text-2xl font-semibold text-gray-900">
                                <?php 
                                    $private_pools = array_filter($pools, function($pool) {
                                        return $pool['is_private'] == 1;
                                    });
                                    echo count($private_pools);
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center">
                        <i data-feather="user-plus" class="h-8 w-8 text-purple-600 mr-3"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Members</p>
                            <p class="text-2xl font-semibold text-gray-900">
                                <?php 
                                    $total_members = array_sum(array_column($pools, 'member_count'));
                                    echo $total_members;
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pools Table -->
            <div class="bg-white rounded-lg shadow">
                <div class="p-6 border-b">
                    <h3 class="text-lg font-semibold text-gray-900">All Study Pools</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pool Name</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Creator</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Members</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Visibility</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($pools as $pool): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($pool['name']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($pool['description'] ?? 'No description'); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($pool['creator_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($pool['department'] ?? 'N/A'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $pool['member_count']; ?> members
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $pool['is_private'] ? 'bg-orange-100 text-orange-800' : 'bg-green-100 text-green-800'; ?>">
                                        <?php echo $pool['is_private'] ? 'Private' : 'Public'; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                        <?php echo $pool['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                        <?php echo ucfirst($pool['status']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo date('M j, Y', strtotime($pool['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick="viewPool(<?php echo $pool['id']; ?>)" class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i data-feather="eye" class="h-4 w-4"></i>
                                    </button>
                                    <button onclick="editPool(<?php echo $pool['id']; ?>)" class="text-green-600 hover:text-green-900 mr-3">
                                        <i data-feather="edit" class="h-4 w-4"></i>
                                    </button>
                                    <button onclick="deletePool(<?php echo $pool['id']; ?>)" class="text-red-600 hover:text-red-900">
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
        
        function viewPool(poolId) {
            alert('View pool: ' + poolId);
            // Implement view functionality
        }
        
        function editPool(poolId) {
            alert('Edit pool: ' + poolId);
            // Implement edit functionality
        }
        
        function deletePool(poolId) {
            if (confirm('Are you sure you want to delete this pool?')) {
                alert('Delete pool: ' + poolId);
                // Implement delete functionality
            }
        }
    </script>
</body>
</html>