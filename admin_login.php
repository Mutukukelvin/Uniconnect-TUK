<?php
session_start();

// Redirect if already logged in
if (!empty($_SESSION['user_id']) && $_SESSION['user_type'] === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $pass  = $_POST['password'];

    require_once 'api/config.php';

    $stmt = $conn->prepare("SELECT id, username, password_hash FROM users WHERE email = ? AND user_type = 'admin' AND is_active = 1");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        if (password_verify($pass, $user['password_hash'])) {
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_type']  = 'admin';
            $_SESSION['username']   = $user['username'];
            $_SESSION['email']      = $email;

            // Update last login
            $conn->query("UPDATE users SET last_login = NOW() WHERE id = " . $user['id']);

            $stmt->close();
            $conn->close();
            header('Location: admin_dashboard.php');
            exit;
        }
    }
    $error = 'Invalid email or password';
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login – UniConnect TUK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen flex items-center justify-center p-4">
<div class="max-w-md w-full bg-white dark:bg-gray-800 rounded-lg shadow-md p-6">
    <div class="text-center mb-6">
        <i data-feather="shield" class="h-12 w-12 text-red-600 mx-auto mb-4"></i>
        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Admin Login</h2>
        <p class="text-gray-600 dark:text-gray-400 mt-2">Access the admin dashboard</p>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-100 dark:bg-red-900 border border-red-400 dark:border-red-700 text-red-700 dark:text-red-200 px-4 py-3 rounded mb-4 flex items-center">
            <i data-feather="alert-triangle" class="w-5 h-5 mr-2"></i>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="post" class="space-y-5">
        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
            <input type="email" name="email" required value="superadmin@tuk.ac.ke"
                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-red-500">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password</label>
            <input type="password" name="password" required value="admin"
                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-red-500">
        </div>

        <button type="submit"
                class="w-full bg-red-600 hover:bg-red-700 text-white py-2 rounded-md transition">
            Sign in as Admin
        </button>
    </form>

    <div class="mt-4 text-center">
        <a href="login.php" class="text-blue-600 dark:text-blue-400 hover:underline text-sm">
            ← Back to regular login
        </a>
    </div>
</div>
<script>feather.replace();</script>
</body>
</html>