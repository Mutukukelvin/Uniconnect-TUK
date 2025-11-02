<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: admin_login.php');
    exit();
}
require_once 'api/config.php';
require_once __DIR__ . '/admin_theme.php';

$admin_first_name = $_SESSION['first_name'] ?? '';

// Handle backup generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'backup') {
    $tables = $_POST['tables'] ?? [];
    if (!is_array($tables) || empty($tables)) {
        // default to all tables
        $tables = [];
        $res = $conn->query("SHOW TABLES");
        while ($r = $res->fetch_array()) {
            $tables[] = $r[0];
        }
    }

    $sqlDump = "-- UniConnect TUK database backup\n";
    $sqlDump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";

    foreach ($tables as $table) {
        // Get CREATE TABLE
        $row = $conn->query("SHOW CREATE TABLE `" . $conn->real_escape_string($table) . "`")->fetch_assoc();
        if (!isset($row['Create Table'])) continue;
        $sqlDump .= "DROP TABLE IF EXISTS `" . $table . "`;\n";
        $sqlDump .= $row['Create Table'] . ";\n\n";

        // Dump data
        $res = $conn->query("SELECT * FROM `" . $conn->real_escape_string($table) . "`");
        if ($res && $res->num_rows > 0) {
            $cols = [];
            while ($finfo = $res->fetch_field()) $cols[] = '`' . $finfo->name . '`';
            $colList = implode(', ', $cols);

            while ($r = $res->fetch_assoc()) {
                $vals = [];
                foreach ($r as $v) {
                    if (is_null($v)) {
                        $vals[] = 'NULL';
                    } else {
                        $vals[] = "'" . $conn->real_escape_string($v) . "'";
                    }
                }
                $sqlDump .= "INSERT INTO `" . $table . "` (" . $colList . ") VALUES (" . implode(', ', $vals) . ");\n";
            }
            $sqlDump .= "\n";
        }
    }

    $filename = 'uniconnect_backup_' . date('Ymd_His') . '.sql';
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $sqlDump;
    exit();
}

// Get list of tables for UI
$tables = [];
$res = $conn->query("SHOW TABLES");
while ($r = $res->fetch_array()) {
    $tables[] = $r[0];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Backup - UniConnect TUK</title>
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
                        <span class="ml-2 text-xl font-bold text-gray-900">System Backup</span>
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
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-lg font-semibold mb-4">Create Database Backup</h2>
                <p class="text-sm text-gray-600 mb-4">Select tables to include in the backup. Leave none selected to include all tables.</p>

                <form method="post">
                    <input type="hidden" name="action" value="backup">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 max-h-64 overflow-auto mb-4">
                        <?php foreach ($tables as $t): ?>
                            <label class="flex items-center">
                                <input type="checkbox" name="tables[]" value="<?php echo htmlspecialchars($t); ?>" class="mr-2">
                                <span class="text-sm text-gray-800"><?php echo htmlspecialchars($t); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="flex items-center space-x-3">
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded">Download Backup</button>
                        <a href="admin_dashboard.php" class="text-gray-600 hover:underline">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        feather.replace();
    </script>
</body>
</html>