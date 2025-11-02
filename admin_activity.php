<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}

require_once 'api/config.php';
require_once __DIR__ . '/admin_theme.php';

$admin_first_name = $_SESSION['first_name'] ?? '';

// Handle actions: delete single, delete all, mark as read
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id']) && is_numeric($_POST['delete_id'])) {
        $stmt = $conn->prepare("DELETE FROM notifications WHERE id = ?");
        $stmt->bind_param('i', $_POST['delete_id']);
        $stmt->execute();
        $stmt->close();
    }

    if (isset($_POST['delete_all']) && $_POST['delete_all'] == '1') {
        $conn->query("TRUNCATE TABLE notifications");
    }

    if (isset($_POST['mark_read']) && is_numeric($_POST['mark_read'])) {
        $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
        $stmt->bind_param('i', $_POST['mark_read']);
        $stmt->execute();
        $stmt->close();
    }

    header('Location: admin_activity.php');
    exit();
}

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$totalRes = $conn->query("SELECT COUNT(*) as cnt FROM notifications");
$totalRow = $totalRes->fetch_assoc();
$total = (int)$totalRow['cnt'];
$totalPages = max(1, ceil($total / $limit));

$stmt = $conn->prepare("SELECT n.id, n.type, n.message, n.created_at, n.is_read, u.username FROM notifications n LEFT JOIN users u ON n.user_id = u.id ORDER BY n.created_at DESC LIMIT ?, ?");
$stmt->bind_param('ii', $offset, $limit);
$stmt->execute();
$result = $stmt->get_result();
$notifications = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity - UniConnect TUK</title>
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
                        <span class="ml-2 text-xl font-bold text-gray-900">Activity</span>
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

            <div class="mb-4 flex justify-between items-center">
                <h2 class="text-xl font-semibold">Recent Activity</h2>
                <form method="post" onsubmit="return confirm('Are you sure you want to delete all notifications?');">
                    <input type="hidden" name="delete_all" value="1">
                    <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded">Clear All</button>
                </form>
            </div>

            <div class="bg-white shadow rounded-lg overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">When</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($notifications as $n): ?>
                            <tr class="<?php echo $n['is_read'] ? '' : 'bg-yellow-50'; ?>">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900"><?php echo htmlspecialchars($n['id']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($n['type']); ?></td>
                                <td class="px-6 py-4 text-sm text-gray-700 line-clamp-2"><?php echo htmlspecialchars($n['message']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($n['username'] ?? 'System'); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($n['created_at']); ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="mark_read" value="<?php echo (int)$n['id']; ?>">
                                        <button type="submit" class="text-green-600 hover:text-green-900 mr-3">Mark read</button>
                                    </form>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('Delete this notification?');">
                                        <input type="hidden" name="delete_id" value="<?php echo (int)$n['id']; ?>">
                                        <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-4 flex justify-between items-center">
                <div>
                    Showing page <?php echo $page; ?> of <?php echo $totalPages; ?> (<?php echo $total; ?> records)
                </div>
                <div class="space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>" class="px-3 py-1 bg-gray-200 rounded">Previous</a>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>" class="px-3 py-1 bg-gray-200 rounded">Next</a>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>

    <script>
        feather.replace();
    </script>
</body>
</html>