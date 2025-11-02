<?php
ob_start();
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: app.php");
    exit();
}

$error = '';
$email = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Enhanced email normalization
    $email = trim($_POST['email'] ?? '');
    $email = strtolower($email);
    $email = filter_var($email, FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    // Basic validation
    if (empty($email) || empty($password)) {
        $error = "Please fill in both email and password fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            // Database connection
            require_once 'api/config.php';

            // Check connection
            if ($conn->connect_error) {
                throw new Exception("Database connection failed: " . $conn->connect_error);
            }

            // Use prepared statement
            $sql = "SELECT id, username, email, password_hash, user_type, first_name, last_name,
                           profile_picture, dark_mode, department, phone, is_active
                    FROM users WHERE email = ?";

            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("Database prepare error: " . $conn->error);
            }

            $stmt->bind_param("s", $email);

            if (!$stmt->execute()) {
                throw new Exception("Execute failed: " . $stmt->error);
            }

            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            if ($user) {
                // Check if account is active
                if (!$user['is_active']) {
                    $error = "Your account has been deactivated. Please contact administrator.";
                } 
                // Verify password
                elseif (password_verify($password, $user['password_hash'])) {
                    // Successful login
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_type'] = $user['user_type'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['first_name'] = $user['first_name'] ?? '';
                    $_SESSION['last_name'] = $user['last_name'] ?? '';
                    $_SESSION['profile_picture'] = $user['profile_picture'] ?? 'default_avatar.png';
                    $_SESSION['dark_mode'] = (bool)($user['dark_mode'] ?? false);
                    $_SESSION['department'] = $user['department'] ?? '';
                    $_SESSION['phone'] = $user['phone'] ?? '';
                    
                    // Regenerate session ID for security
                    session_regenerate_id(true);
                    
                    // Update last login time
                    $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    if ($update_stmt) {
                        $update_stmt->bind_param("i", $user['id']);
                        $update_stmt->execute();
                        $update_stmt->close();
                    }
                    
                    // Close statements and connection
                    $stmt->close();
                    $conn->close();
                    
                    // Redirect to app
                    header("Location: app.php");
                    exit();
                } else {
                    // Invalid password
                    $error = "Invalid email or password. Please try again.";
                }
            } else {
                // User not found
                $error = "Invalid email or password.";
            }
            
            $stmt->close();
            $conn->close();
            
        } catch (Exception $e) {
            // Log the error but don't expose details to user
            error_log("Login error: " . $e->getMessage());
            $error = "Login service temporarily unavailable. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo isset($_SESSION['dark_mode']) && $_SESSION['dark_mode'] ? 'dark' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | UniConnect TUK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 2s linear infinite;
            margin: 20px auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .loader.small {
            width: 20px;
            height: 20px;
            border-width: 2px;
        }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 transition-colors duration-300">
    <div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-md w-full space-y-8">
            <!-- Header -->
            <div class="text-center">
                <div class="flex items-center justify-center mb-4">
                    <div class="gradient-bg rounded-full p-3">
                        <i data-feather="book-open" class="h-8 w-8 text-white"></i>
                    </div>
                    <span class="ml-3 text-2xl font-bold text-gray-900 dark:text-white">UniConnect TUK</span>
                </div>
                <h2 class="text-3xl font-extrabold text-gray-900 dark:text-white">
                    Sign in to your account
                </h2>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    Or 
                    <a href="register.php" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                        create a new account
                    </a>
                </p>
            </div>
            
            <!-- Error Message -->
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg dark:bg-red-900 dark:border-red-700 dark:text-red-200 flex items-start">
                    <i data-feather="alert-triangle" class="h-5 w-5 mr-2 mt-0.5 flex-shrink-0"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Login Form -->
            <form class="mt-8 space-y-6" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST" id="loginForm">
                <div class="space-y-4">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Email Address
                        </label>
                        <input id="email" name="email" type="email" required 
                               class="appearance-none relative block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 placeholder-gray-500 dark:placeholder-gray-400 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 transition-colors"
                               placeholder="Enter your email"
                               value="mutukukelvin256@gmail.com"
                               autocomplete="email"
                               autofocus>
                    </div>
                    
                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Password
                        </label>
                        <input id="password" name="password" type="password" required 
                               class="appearance-none relative block w-full px-4 py-3 border border-gray-300 dark:border-gray-600 placeholder-gray-500 dark:placeholder-gray-400 text-gray-900 dark:text-white rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 transition-colors"
                               placeholder="Enter your password"
                               value="UniConnect2024!"
                               autocomplete="current-password">
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember_me" name="remember_me" type="checkbox" 
                               class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded dark:border-gray-600 dark:bg-gray-700">
                        <label for="remember_me" class="ml-2 block text-sm text-gray-900 dark:text-gray-300">
                            Remember me
                        </label>
                    </div>

                    <div class="text-sm">
                        <a href="forgot-password.php" class="font-medium text-blue-600 hover:text-blue-500 transition-colors">
                            Forgot your password?
                        </a>
                    </div>
                </div>

                <div>
                    <button type="submit" 
                            class="group relative w-full flex justify-center items-center py-3 px-4 border border-transparent text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                            id="submitBtn">
                        <span id="buttonText">Sign in</span>
                        <div id="loadingSpinner" class="hidden ml-2">
                            <div class="loader small"></div>
                        </div>
                    </button>
                </div>
            </form>

            <!-- Admin Login Link -->
            <div class="mt-6 text-center">
                <a href="admin_login.php" class="inline-flex items-center text-sm font-medium text-white bg-red-600 hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800 px-3 py-1.5 rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-red-500">
                    <i data-feather="shield" class="h-4 w-4 mr-2 text-white"></i>
                    Admin Login
                </a>
            </div>
        </div>
    </div>
    
    <script>
        // Form submission handling
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const buttonText = document.getElementById('buttonText');
            const loadingSpinner = document.getElementById('loadingSpinner');
            
            // Show loading state
            submitBtn.disabled = true;
            buttonText.textContent = 'Signing in...';
            loadingSpinner.classList.remove('hidden');
        });
        
        // Initialize feather icons
        feather.replace();
    </script>
</body>
</html>