<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_type = $_SESSION['user_type'] ?? '';
$username = $_SESSION['username'] ?? '';
$first_name = $_SESSION['first_name'] ?? '';
$last_name = $_SESSION['last_name'] ?? '';
$profile_picture = $_SESSION['profile_picture'] ?? 'default_avatar.png';
$dark_mode = $_SESSION['dark_mode'] ?? false;
$department = $_SESSION['department'] ?? '';
$phone = $_SESSION['phone'] ?? '';

// Properly encode the user data for JavaScript using sanitized variables
$user_data = json_encode([
    'id' => $_SESSION['user_id'] ?? null,
    'type' => $user_type,
    'username' => $username,
    'first_name' => $first_name,
    'last_name' => $last_name,
    'department' => $department,
    'phone' => $phone
]);
?>
<!DOCTYPE html>
<html lang="en" class="<?php echo $dark_mode ? 'dark' : ''; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniConnect TUK - Dashboard</title>
    <!-- Use proper Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
    <style>
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .student-bg { background: linear-gradient(135deg, #B71C1C 0%, #880E4F 50%, #4A148C 100%); }
        .staff-bg { background: linear-gradient(135deg, #3B82F6 0%, #10B981 100%); }
        .admin-bg { background: linear-gradient(135deg, #F59E0B 0%, #EF4444 100%); }
        .loader {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 2s linear infinite;
            margin: 20px auto;
        }
        .loader.small {
            width: 20px;
            height: 20px;
            border-width: 2px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .clickable-card {
            transition: all 0.2s ease-in-out;
            cursor: pointer;
        }
        .clickable-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .icon-tooltip {
            position: relative;
        }
        .icon-tooltip::after {
            content: attr(data-tooltip);
            position: absolute;
            bottom: -30px;
            left: 50%;
            transform: translateX(-50%);
            background-color: rgba(0, 0, 0, 0.8);
            color: white;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s, visibility 0.2s;
            z-index: 1000;
        }
        .icon-tooltip:hover::after {
            opacity: 1;
            visibility: visible;
        }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 transition-colors duration-300">
    <!-- Navigation -->
    <nav class="bg-white dark:bg-gray-800 shadow-sm <?php echo $user_type; ?>-bg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <i data-feather="book-open" class="h-8 w-8 text-white"></i>
                        <span class="ml-2 text-xl font-bold text-white">UniConnect TUK</span>
                    </div>
                    <div class="hidden md:ml-6 md:flex md:items-center md:space-x-4">
                        <a href="#" class="px-3 py-2 text-sm font-medium <?php echo ($user_type === 'staff') ? 'text-gray-900 dark:text-white' : 'text-white border-b-2 border-white'; ?>" onclick="loadDashboard()">
                            <i data-feather="home" class="w-4 h-4 inline mr-1"></i> Dashboard
                        </a>
                        <a href="#" class="hover:text-blue-700 dark:hover:text-blue-300 px-3 py-2 text-sm font-medium <?php echo ($user_type === 'staff') ? 'text-gray-900 dark:text-white' : 'text-white'; ?>" onclick="loadPage('pools')">
                            <i data-feather="users" class="w-4 h-4 inline mr-1"></i> Study Pools
                        </a>
                        <a href="#" class="hover:text-blue-700 dark:hover:text-blue-300 px-3 py-2 text-sm font-medium <?php echo ($user_type === 'staff') ? 'text-gray-900 dark:text-white' : 'text-white'; ?>" onclick="loadPage('consultations')">
                            <i data-feather="message-circle" class="w-4 h-4 inline mr-1"></i> Consultations
                        </a>
                        <a href="#" class="hover:text-blue-700 dark:hover:text-blue-300 px-3 py-2 text-sm font-medium <?php echo ($user_type === 'staff') ? 'text-gray-900 dark:text-white' : 'text-white'; ?>" onclick="loadPage('calendar')">
                            <i data-feather="calendar" class="w-4 h-4 inline mr-1"></i> Calendar
                        </a>
                        <?php if ($user_type === 'admin'): ?>
                            <a href="#" class="hover:text-blue-700 dark:hover:text-blue-300 px-3 py-2 text-sm font-medium text-white" onclick="loadPage('users')">
                                <i data-feather="settings" class="w-4 h-4 inline mr-1"></i> Admin
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <!-- Dark Mode Toggle -->
                    <button class="text-white hover:text-gray-200 icon-tooltip" data-tooltip="Toggle Dark Mode" onclick="toggleDarkMode()">
                        <i data-feather="moon" class="h-6 w-6"></i>
                    </button>

                    <!-- Notifications -->
                    <div class="relative">
                        <button class="text-white hover:text-gray-200 relative icon-tooltip" data-tooltip="Notifications" onclick="toggleNotifications()">
                            <i data-feather="bell" class="h-6 w-6"></i>
                            <span id="notification-badge" class="absolute -top-1 -right-1 bg-red-500 text-white rounded-full text-xs w-5 h-5 flex items-center justify-center hidden">0</span>
                        </button>
                        <!-- Notification Dropdown -->
                        <div id="notification-dropdown" class="hidden absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 rounded-md shadow-lg z-50 border dark:border-gray-700 max-h-96 overflow-y-auto">
                            <div class="p-4 border-b dark:border-gray-700">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white">Notifications</h3>
                            </div>
                            <div id="notification-list" class="p-2">
                                <!-- Notifications will be loaded here -->
                            </div>
                        </div>
                    </div>
                    
                    <!-- User Menu -->
                    <div class="relative">
                        <button class="flex items-center space-x-2 text-white hover:text-gray-200" onclick="toggleUserMenu()">
                            <div class="h-8 w-8 rounded-full border-2 border-white bg-gray-300 flex items-center justify-center text-gray-600 text-sm font-bold">
                                <?php echo strtoupper(substr($first_name ?: $username, 0, 1)); ?>
                            </div>
                            <span class="text-sm"><?php echo htmlspecialchars($first_name ?: $username); ?></span>
                            <i data-feather="chevron-down" class="h-4 w-4"></i>
                        </button>
                        <div id="user-menu" class="hidden absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-md shadow-lg py-1 z-50 border dark:border-gray-700">
                            <a href="#" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700" onclick="openProfileModal()">
                                <i data-feather="user" class="w-4 h-4 mr-2"></i> Profile
                            </a>
                            <a href="#" class="flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700" onclick="openSettingsModal()">
                                <i data-feather="settings" class="w-4 h-4 mr-2"></i> Settings
                            </a>
                            <a href="logout.php" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-red-400">
                                   <i data-feather="log-out" class="w-4 h-4 mr-2"></i> Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Mobile Navigation -->
    <div class="md:hidden bg-white dark:bg-gray-800 border-t dark:border-gray-700">
        <div class="flex justify-around py-2">
            <button class="flex flex-col items-center text-blue-600 dark:text-blue-400" onclick="loadDashboard()">
                <i data-feather="home" class="h-5 w-5"></i>
                <span class="text-xs mt-1">Home</span>
            </button>
            <button class="flex flex-col items-center text-gray-600 dark:text-gray-400" onclick="loadPage('pools')">
                <i data-feather="users" class="h-5 w-5"></i>
                <span class="text-xs mt-1">Pools</span>
            </button>
            <button class="flex flex-col items-center text-gray-600 dark:text-gray-400" onclick="loadPage('consultations')">
                <i data-feather="message-circle" class="h-5 w-5"></i>
                <span class="text-xs mt-1">Consult</span>
            </button>
            <button class="flex flex-col items-center text-gray-600 dark:text-gray-400" onclick="loadPage('calendar')">
                <i data-feather="calendar" class="h-5 w-5"></i>
                <span class="text-xs mt-1">Calendar</span>
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Dashboard Stats -->
            <div id="dashboard-stats" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Stats will be loaded here -->
            </div>

            <!-- Loading Indicator -->
            <div id="loading-indicator" class="hidden">
                <div class="loader"></div>
                <p class="text-center text-gray-600 dark:text-gray-400 mt-2">Loading...</p>
            </div>

            <!-- Main Content Area -->
            <div id="content" class="bg-white dark:bg-gray-800 shadow overflow-hidden sm:rounded-lg">
                <div id="page-content">
                    <!-- Content will be loaded here -->
                    <script>
                        // Load dashboard by default when page loads
                        document.addEventListener('DOMContentLoaded', function() {
                            loadDashboard();
                        });
                    </script>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals Section -->
    <div id="modal-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden transition-opacity duration-300"></div>

    <!-- Calendar Modal -->
    <div id="calendar-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-6xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Calendar</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('calendar-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <div class="p-6">
                <div id="calendar-container" class="bg-white dark:bg-gray-800 rounded-lg shadow">
                    <div class="grid grid-cols-7 gap-px bg-gray-200 dark:bg-gray-700 border-b dark:border-gray-600">
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Sun</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Mon</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Tue</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Wed</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Thu</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Fri</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Sat</div>
                    </div>
                    <div id="calendar-grid" class="grid grid-cols-7 gap-px bg-gray-200 dark:bg-gray-700">
                        <!-- Calendar days will be rendered here -->
                    </div>
                </div>
                <div id="calendar-events-list" class="mt-6 space-y-4">
                    <!-- Calendar events will be loaded here -->
                </div>
                <div id="calendar-loading" class="text-center py-4 hidden">
                    <div class="loader small"></div>
                    <p class="text-gray-600 dark:text-gray-400 mt-2">Loading events...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Profile Modal -->
    <div id="profile-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Profile Settings</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('profile-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <form id="profile-form" class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">First Name *</label>
                        <input type="text" id="profile-first-name" required
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Last Name *</label>
                        <input type="text" id="profile-last-name" required
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                        <input type="tel" id="profile-phone"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Department</label>
                        <input type="text" id="profile-department"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bio</label>
                    <textarea id="profile-bio" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Tell us about yourself..."></textarea>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('profile-modal')">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 transition-colors flex items-center">
                        <i data-feather="save" class="h-4 w-4 mr-2"></i>
                        Update Profile
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Settings Modal -->
    <div id="settings-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Account Settings</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('settings-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <form id="settings-form" class="p-6 space-y-6">
                <div>
                    <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Preferences</h4>
                    <div class="space-y-4">
                        <label class="flex items-center">
                            <input type="checkbox" id="settings-dark-mode"
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Enable Dark Mode</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" id="settings-email-notifications"
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Email Notifications</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" id="settings-push-notifications"
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Push Notifications</span>
                        </label>
                    </div>
                </div>

                <div>
                    <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-4">Privacy</h4>
                    <div class="space-y-4">
                        <label class="flex items-center">
                            <input type="checkbox" id="settings-profile-visible"
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Make Profile Visible to Others</span>
                        </label>
                        <label class="flex items-center">
                            <input type="checkbox" id="settings-show-online-status"
                                   class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Show Online Status</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('settings-modal')">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 transition-colors flex items-center">
                        <i data-feather="save" class="h-4 w-4 mr-2"></i>
                        Save Settings
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Pool Modal -->
    <div id="create-pool-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Create Study Pool</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('create-pool-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <form id="create-pool-form" class="p-6 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Pool Title *</label>
                        <input type="text" name="title" required 
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="Enter pool title">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category</label>
                        <select name="category" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                            <option value="academic">Academic</option>
                            <option value="project">Project</option>
                            <option value="research">Research</option>
                            <option value="exam_prep">Exam Preparation</option>
                            <option value="general">General Study</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description *</label>
                    <textarea name="description" required rows="3"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Describe the purpose of this study pool"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Capacity *</label>
                        <input type="number" name="capacity" min="2" max="20" value="5" required
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Subject</label>
                        <input type="text" name="subject"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Computer Science">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Department</label>
                        <input type="text" name="department"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Computing and IT">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Pool Type</label>
                        <div class="space-y-2">
                            <label class="flex items-center">
                                <input type="radio" name="is_private" value="0" checked 
                                       class="text-blue-600 focus:ring-blue-500">
                                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Public (Anyone can join)</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="is_private" value="1"
                                       class="text-blue-600 focus:ring-blue-500">
                                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Private (Requires approval)</span>
                            </label>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Meeting Frequency</label>
                        <select name="meeting_frequency" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                            <option value="weekly">Weekly</option>
                            <option value="biweekly">Bi-weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="as_needed">As Needed</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="published" checked
                           class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                    <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Publish pool for others to see</label>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('create-pool-modal')">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 transition-colors flex items-center">
                        <i data-feather="plus" class="h-4 w-4 mr-2"></i>
                        Create Pool
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Pool Modal -->
    <div id="edit-pool-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-2xl w-full">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Study Pool</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('edit-pool-modal')">
                    <i data-feather="x"></i>
                </button>
            </div>
            <form id="edit-pool-form" onsubmit="event.preventDefault(); updatePool(new FormData(this));">
                <div class="p-6 space-y-4">
                    <input type="hidden" id="edit-pool-id" name="pool_id">
                    
                    <div>
                        <label for="edit-pool-title" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Title</label>
                        <input type="text" id="edit-pool-title" name="title" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm dark:bg-gray-700 dark:text-white" required>
                    </div>
                    
                    <div>
                        <label for="edit-pool-description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <textarea id="edit-pool-description" name="description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm dark:bg-gray-700 dark:text-white" required></textarea>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="edit-pool-category" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category</label>
                            <select id="edit-pool-category" name="category" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm dark:bg-gray-700 dark:text-white" required>
                                <option value="academic">Academic</option>
                                <option value="research">Research</option>
                                <option value="project">Project</option>
                                <option value="study">Study Group</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="edit-pool-capacity" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Capacity</label>
                            <input type="number" id="edit-pool-capacity" name="capacity" min="2" max="100" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm dark:bg-gray-700 dark:text-white" required>
                        </div>
                        
                        <div>
                            <label for="edit-pool-subject" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Subject</label>
                            <input type="text" id="edit-pool-subject" name="subject" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm dark:bg-gray-700 dark:text-white">
                        </div>
                        
                        <div>
                            <label for="edit-pool-department" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Department</label>
                            <input type="text" id="edit-pool-department" name="department" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm dark:bg-gray-700 dark:text-white">
                        </div>
                        
                        <div>
                            <label for="edit-pool-meeting-frequency" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Meeting Frequency</label>
                            <select id="edit-pool-meeting-frequency" name="meeting_frequency" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm dark:bg-gray-700 dark:text-white">
                                <option value="daily">Daily</option>
                                <option value="weekly">Weekly</option>
                                <option value="biweekly">Bi-weekly</option>
                                <option value="monthly">Monthly</option>
                                <option value="as_needed">As Needed</option>
                            </select>
                        </div>
                        
                        <div class="flex items-center">
                            <input type="checkbox" id="edit-pool-is-private" name="is_private" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="edit-pool-is-private" class="ml-2 block text-sm text-gray-700 dark:text-gray-300">Private Pool</label>
                        </div>
                    </div>
                </div>
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700 flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('edit-pool-modal')">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 transition-colors">
                        Update Pool
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Consultation Modal - ONLY FOR STUDENTS -->
    <?php if ($user_type === 'student'): ?>
    <div id="create-consultation-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Create Consultation Request</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('create-consultation-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <form id="create-consultation-form" class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Title *</label>
                    <input type="text" name="title" required
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                           placeholder="Enter consultation title">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description *</label>
                    <textarea name="description" required rows="4"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Describe what you need help with"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Department *</label>
                        <input type="text" name="department" required
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Computing and IT">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Course</label>
                        <input type="text" name="course"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Computer Science">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Topic *</label>
                        <input type="text" name="topic" required
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Database Design">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Priority</label>
                        <select name="priority" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Consultation Type</label>
                    <div class="space-y-2">
                        <label class="flex items-center">
                            <input type="radio" name="consultation_type" value="individual" checked
                                   class="text-green-600 focus:ring-green-500">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Individual (One-on-one)</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" name="consultation_type" value="group"
                                   class="text-green-600 focus:ring-green-500">
                            <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Group (Multiple participants)</span>
                        </label>
                    </div>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="published" checked
                           class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                    <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Publish consultation for staff to see</label>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('create-consultation-modal')">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-md hover:bg-green-700 transition-colors flex items-center">
                        <i data-feather="message-circle" class="h-4 w-4 mr-2"></i>
                        Create Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Consultation Modal - ONLY FOR STUDENTS -->
    <div id="edit-consultation-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Edit Consultation Request</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('edit-consultation-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <form id="edit-consultation-form" class="p-6 space-y-4">
                <input type="hidden" name="consultation_id" id="edit-consultation-id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Title *</label>
                    <input type="text" name="title" required id="edit-consultation-title"
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                           placeholder="Enter consultation title">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description *</label>
                    <textarea name="description" required rows="4" id="edit-consultation-description"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Describe what you need help with"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Department *</label>
                        <input type="text" name="department" required id="edit-consultation-department"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Computing and IT">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Course</label>
                        <input type="text" name="course" id="edit-consultation-course"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Computer Science">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Topic *</label>
                        <input type="text" name="topic" required id="edit-consultation-topic"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white"
                               placeholder="e.g., Database Design">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Priority</label>
                        <select name="priority" id="edit-consultation-priority" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:text-white">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" name="published" id="edit-consultation-published"
                           class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                    <label class="ml-2 text-sm text-gray-700 dark:text-gray-300">Publish consultation for staff to see</label>
                </div>

                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('edit-consultation-modal')">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-md hover:bg-green-700 transition-colors flex items-center">
                        <i data-feather="save" class="h-4 w-4 mr-2"></i>
                        Update Request
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Schedule Consultation Modal - FOR STAFF -->
    <?php if ($user_type === 'staff'): ?>
    <div id="schedule-consultation-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-2xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Schedule Consultation</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('schedule-consultation-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <form id="schedule-consultation-form" class="p-6 space-y-4">
                <input type="hidden" name="consultation_id" id="schedule-consultation-id">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Date *</label>
                        <input type="date" name="scheduled_date" required id="schedule-date"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Time *</label>
                        <input type="time" name="scheduled_time" required id="schedule-time"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Duration (minutes) *</label>
                    <select name="duration_minutes" id="schedule-duration" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white">
                        <option value="30">30 minutes</option>
                        <option value="45">45 minutes</option>
                        <option value="60">60 minutes</option>
                        <option value="90">90 minutes</option>
                        <option value="120">2 hours</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Meeting Notes (Optional)</label>
                    <textarea name="notes" rows="3" id="schedule-notes"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Add any additional notes for the consultation..."></textarea>
                </div>
                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('schedule-consultation-modal')">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 transition-colors flex items-center">
                        <i data-feather="calendar" class="h-4 w-4 mr-2"></i>
                        Schedule Consultation
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Merge Consultations Modal - FOR STAFF -->
    <div id="merge-consultations-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Merge Consultations</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('merge-consultations-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <div class="p-6">
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Select consultations to merge:</label>
                    <div id="merge-consultations-list" class="space-y-2 max-h-60 overflow-y-auto border border-gray-300 dark:border-gray-600 rounded-md p-4">
                        <!-- Consultations will be loaded here -->
                    </div>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">New Consultation Title *</label>
                    <input type="text" id="merged-consultation-title" required
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                           placeholder="Enter title for merged consultation">
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                    <textarea id="merged-consultation-description" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                              placeholder="Describe the merged consultation..."></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('merge-consultations-modal')">
                        Cancel
                    </button>
                    <button type="button" class="px-4 py-2 text-sm font-medium text-white bg-purple-600 rounded-md hover:bg-purple-700 transition-colors flex items-center" onclick="mergeSelectedConsultations()">
                        <i data-feather="git-merge" class="h-4 w-4 mr-2"></i>
                        Merge Consultations
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Consultation Details Modal -->
    <div id="consultation-details-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white" id="consultation-details-title">Consultation Details</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('consultation-details-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <div class="p-6">
                <div id="consultation-details-content">
                    <!-- Consultation details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Pool Details Modal -->
    <div id="pool-details-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-4xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between p-6 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white" id="pool-details-title">Pool Details</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeModal('pool-details-modal')">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <div class="p-6">
                <div id="pool-details-content">
                    <!-- Pool details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Consultation Chat Modal -->
    <div id="consultation-chat-modal" class="fixed inset-0 flex items-center justify-center z-50 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-xl w-full max-w-2xl mx-4 h-[80vh] flex flex-col">
            <div class="flex items-center justify-between p-4 border-b dark:border-gray-700">
                <h3 class="text-xl font-semibold text-gray-900 dark:text-white">Consultation Chat</h3>
                <button class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300" onclick="closeChat()">
                    <i data-feather="x" class="h-6 w-6"></i>
                </button>
            </div>
            <div id="chat-messages" class="flex-1 overflow-y-auto p-4 space-y-4">
                <!-- Chat messages will be loaded here -->
            </div>
            <div class="p-4 border-t dark:border-gray-700">
                <div class="flex space-x-2">
                    <input type="text" id="chat-message-input" 
                           class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                           placeholder="Type your message..." 
                           onkeypress="if(event.key === 'Enter') sendChatMessage()">
                    <button class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition-colors" onclick="sendChatMessage()">
                        <i data-feather="send" class="h-4 w-4"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Global variables
        let currentUser = <?php echo $user_data; ?>;
        let darkMode = <?php echo $dark_mode ? 'true' : 'false'; ?>;
        let selectedConsultations = [];
        let currentChatConsultationId = null;
        let chatInterval = null;

        // Suppress Tailwind CSS warning
        const originalWarn = console.warn;
        console.warn = function(...args) {
            if (args[0] && args[0].includes('cdn.tailwindcss.com')) {
                return;
            }
            originalWarn.apply(console, args);
        };

        // ========== INITIALIZATION ==========
        document.addEventListener('DOMContentLoaded', function() {
            feather.replace();
            loadDashboardStats();
            loadNotifications();
            
            // Check for unread notifications every 30 seconds
            setInterval(loadNotifications, 30000);
            
            // Initialize form handlers
            const createPoolForm = document.getElementById('create-pool-form');
            if (createPoolForm) {
                createPoolForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    createPool(new FormData(this));
                });
            }

            // Initialize edit pool form
            const editPoolForm = document.getElementById('edit-pool-form');
            if (editPoolForm) {
                editPoolForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    updatePool(new FormData(this));
                });
            }

            // Only initialize consultation form for students
            if (currentUser.type === 'student') {
                const createConsultationForm = document.getElementById('create-consultation-form');
                if (createConsultationForm) {
                    createConsultationForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        createConsultation(new FormData(this));
                    });
                }

                const editConsultationForm = document.getElementById('edit-consultation-form');
                if (editConsultationForm) {
                    editConsultationForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        updateConsultation(new FormData(this));
                    });
                }
            }

            // Initialize staff forms
            if (currentUser.type === 'staff') {
                const scheduleConsultationForm = document.getElementById('schedule-consultation-form');
                if (scheduleConsultationForm) {
                    scheduleConsultationForm.addEventListener('submit', function(e) {
                        e.preventDefault();
                        scheduleConsultation(new FormData(this));
                    });
                }
            }

            // Initialize profile and settings forms
            const profileForm = document.getElementById('profile-form');
            if (profileForm) {
                profileForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    updateProfile();
                });
            }

            const settingsForm = document.getElementById('settings-form');
            if (settingsForm) {
                settingsForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    updateSettings();
                });
            }
        });

        // ========== NOTIFICATION FUNCTIONS ==========
        async function loadNotifications() {
            try {
                const response = await fetch('api/notifications.php?action=count');
                const data = await response.json();
                
                if (data.success) {
                    const badge = document.getElementById('notification-badge');
                    const count = data.count || 0;
                    
                    if (count > 0) {
                        badge.textContent = count > 99 ? '99+' : count;
                        badge.classList.remove('hidden');
                    } else {
                        badge.classList.add('hidden');
                    }
                }
            } catch (error) {
                console.error('Error loading notifications:', error);
            }
        }

        async function loadNotificationList() {
            try {
                const response = await fetch('api/notifications.php?action=list');
                const data = await response.json();
                
                const listDiv = document.getElementById('notification-list');
                
                if (data.success && data.notifications && data.notifications.length > 0) {
                    listDiv.innerHTML = data.notifications.map(notification => `
                        <div class="p-3 border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer ${notification.is_read ? '' : 'bg-blue-50 dark:bg-blue-900'}">
                            <p class="text-sm font-medium text-gray-900 dark:text-white">${notification.title}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">${notification.message}</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">${new Date(notification.created_at).toLocaleString()}</p>
                        </div>
                    `).join('');
                } else {
                    listDiv.innerHTML = '<p class="text-center text-gray-500 dark:text-gray-400 py-4">No notifications</p>';
                }
            } catch (error) {
                console.error('Error loading notification list:', error);
            }
        }

        function toggleNotifications() {
            const dropdown = document.getElementById('notification-dropdown');
            if (dropdown) {
                dropdown.classList.toggle('hidden');
                loadNotificationList();
            }
        }

        // ========== MODAL MANAGEMENT ==========
        function showModal(modalId) {
            const overlay = document.getElementById('modal-overlay');
            const modal = document.getElementById(modalId);
            
            if (overlay && modal) {
                overlay.classList.remove('hidden');
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeModal(modalId) {
            const overlay = document.getElementById('modal-overlay');
            const modal = document.getElementById(modalId);
            
            if (overlay && modal) {
                overlay.classList.add('hidden');
                modal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }

        function showCreatePoolModal() {
            showModal('create-pool-modal');
        }

        // Calendar Functions
        async function loadCalendarEvents() {
            try {
                document.getElementById('calendar-loading').classList.remove('hidden');
                const response = await fetch('api/calendar.php?action=events');
                const data = await response.json();

                if (data.success) {
                    renderCalendar(data.events);
                } else {
                    showError('Error loading calendar events: ' + data.error);
                }
            } catch (error) {
                console.error('Error loading calendar events:', error);
                showError('Error loading calendar events: ' + error.message);
            } finally {
                document.getElementById('calendar-loading').classList.add('hidden');
            }
        }

        function renderCalendar(events) {
            const today = new Date();
            const currentMonth = today.getMonth();
            const currentYear = today.getFullYear();
            
            // Get first day of the month
            const firstDay = new Date(currentYear, currentMonth, 1);
            const startingDay = firstDay.getDay(); // 0 = Sunday
            
            // Get last day of the month
            const lastDay = new Date(currentYear, currentMonth + 1, 0);
            const totalDays = lastDay.getDate();
            
            const calendarGrid = document.getElementById('calendar-grid');
            const eventsList = document.getElementById('calendar-events-list');
            let calendarHTML = '';
            
            // Add empty cells for days before the first of the month
            for (let i = 0; i < startingDay; i++) {
                calendarHTML += '<div class="bg-gray-50 dark:bg-gray-800 p-4 min-h-[100px]"></div>';
            }
            
            // Add cells for each day of the month
            for (let day = 1; day <= totalDays; day++) {
                const date = new Date(currentYear, currentMonth, day);
                const dateStr = date.toISOString().split('T')[0];
                const dayEvents = events.filter(event => event.start_time.startsWith(dateStr));
                const isToday = today.toISOString().split('T')[0] === dateStr;
                
                calendarHTML += `
                    <div class="bg-white dark:bg-gray-800 p-4 min-h-[100px] ${isToday ? 'ring-2 ring-blue-500' : ''}">
                        <div class="flex justify-between items-start">
                            <span class="text-sm font-medium ${isToday ? 'text-blue-600 dark:text-blue-400' : (dayEvents.length > 0 ? 'bg-blue-500 text-white dark:bg-blue-400 dark:text-gray-900 px-2 py-1 rounded-full' : 'text-gray-900 dark:text-white')}">${day}</span>
                            ${dayEvents.length > 0 ? `
                                <span class="px-2 py-1 text-xs bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 rounded-full">
                                    ${dayEvents.length} event${dayEvents.length > 1 ? 's' : ''}
                                </span>
                            ` : ''}
                        </div>
                        ${dayEvents.length > 0 ? `
                            <div class="mt-2 space-y-1">
                                ${dayEvents.slice(0, 2).map(event => `
                                    <div class="text-xs truncate ${event.event_type === 'consultation' ? 'text-green-600 dark:text-green-400' : 'text-blue-600 dark:text-blue-400'}">
                                        ${event.title}
                                    </div>
                                `).join('')}
                                ${dayEvents.length > 2 ? `
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        +${dayEvents.length - 2} more
                                    </div>
                                ` : ''}
                            </div>
                        ` : ''}
                    </div>
                `;
            }
            
            calendarGrid.innerHTML = calendarHTML;
            
            // Render events list
            const upcomingEvents = events
                .filter(event => new Date(event.start_time) >= today)
                .sort((a, b) => new Date(a.start_time) - new Date(b.start_time))
                .slice(0, 5);
            
            eventsList.innerHTML = `
                <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Upcoming Events</h4>
                ${upcomingEvents.length > 0 ? upcomingEvents.map(event => `
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4 border border-gray-200 dark:border-gray-700">
                        <div class="flex items-start justify-between">
                            <div>
                                <h5 class="font-semibold text-gray-900 dark:text-white">${event.title}</h5>
                                <p class="text-sm text-gray-600 dark:text-gray-400">${event.description || 'No description'}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                                    ${new Date(event.start_time).toLocaleString()} - ${new Date(event.end_time).toLocaleTimeString()}
                                </p>
                                ${event.location ? `
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        <i data-feather="map-pin" class="w-4 h-4 inline mr-1"></i> ${event.location}
                                    </p>
                                ` : ''}
                            </div>
                            <span class="px-2 py-1 text-xs rounded-full ${getEventTypeColor(event.event_type)}">
                                ${formatEventType(event.event_type)}
                            </span>
                        </div>
                        ${event.meeting_link ? `
                            <a href="${event.meeting_link}" target="_blank" class="mt-2 inline-flex items-center text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300">
                                <i data-feather="video" class="w-4 h-4 mr-1"></i> Join Meeting
                            </a>
                        ` : ''}
                    </div>
                `).join('') : `
                    <p class="text-gray-500 dark:text-gray-400 text-center py-4">No upcoming events</p>
                `}
            `;
            
            // Refresh Feather icons
            feather.replace();
        }

        function getEventTypeColor(type) {
            switch (type) {
                case 'consultation':
                    return 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200';
                case 'pool_meeting':
                    return 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200';
                default:
                    return 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200';
            }
        }

        function formatEventType(type) {
            switch (type) {
                case 'consultation':
                    return 'Consultation';
                case 'pool_meeting':
                    return 'Study Pool';
                default:
                    return 'Personal';
            }
        }

        // Load and render the full calendar for the page (month/year navigation)
        async function loadCalendarPage(month, year) {
            try {
                const grid = document.getElementById('calendar-grid-page');
                const monthLabel = document.getElementById('calendar-month');
                const activityDiv = document.getElementById('calendar-activity-page');

                if (!grid || !monthLabel || !activityDiv) return;

                // Update month label
                monthLabel.textContent = new Date(year, month).toLocaleString(undefined, { month: 'long', year: 'numeric' });

                // Show a lightweight loading state
                grid.innerHTML = '<div class="col-span-7 p-6 text-center text-gray-600 dark:text-gray-300">Loading calendar...</div>';
                activityDiv.innerHTML = '';

                const response = await fetch('api/calendar.php?action=events');
                const data = await response.json();
                const events = data.success ? data.events : [];

                // Group events by date (ISO yyyy-mm-dd) for the requested month/year
                const eventsByDate = {};
                events.forEach(ev => {
                    const d = new Date(ev.start_time);
                    if (d.getMonth() === month && d.getFullYear() === year) {
                        const key = d.toISOString().split('T')[0];
                        eventsByDate[key] = eventsByDate[key] || [];
                        eventsByDate[key].push(ev);
                    }
                });

                // Build calendar grid
                const firstDay = new Date(year, month, 1);
                const startingDay = firstDay.getDay();
                const lastDay = new Date(year, month + 1, 0);
                const totalDays = lastDay.getDate();

                let calendarHTML = '';

                // Empty cells before month start
                for (let i = 0; i < startingDay; i++) {
                    calendarHTML += '<div class="bg-gray-50 dark:bg-gray-800 p-4 min-h-[100px]"></div>';
                }

                const today = new Date();

                for (let day = 1; day <= totalDays; day++) {
                    const date = new Date(year, month, day);
                    const dateStr = date.toISOString().split('T')[0];
                    const dayEvents = eventsByDate[dateStr] || [];
                    const isToday = today.toISOString().split('T')[0] === dateStr;

                    calendarHTML += `
                        <div class="bg-white dark:bg-gray-800 p-4 min-h-[100px] ${isToday ? 'ring-2 ring-blue-500' : ''}">
                            <div class="flex justify-between items-start">
                                <span class="text-sm font-medium ${isToday ? 'text-blue-600 dark:text-blue-400' : (dayEvents.length > 0 ? 'bg-blue-500 text-white dark:bg-blue-400 dark:text-gray-900 px-2 py-1 rounded-full' : 'text-gray-900 dark:text-white')}">${day}</span>
                                ${dayEvents.length > 0 ? `
                                    <span class="px-2 py-1 text-xs bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 rounded-full">
                                        ${dayEvents.length} event${dayEvents.length > 1 ? 's' : ''}
                                    </span>
                                ` : ''}
                            </div>
                            ${dayEvents.length > 0 ? `
                                <div class="mt-2 space-y-1">
                                    ${dayEvents.slice(0, 3).map(event => `
                                        <div class="text-xs truncate ${event.event_type === 'consultation' ? 'text-green-600 dark:text-green-400' : 'text-blue-600 dark:text-blue-400'}">
                                            ${event.title}
                                        </div>
                                    `).join('')}
                                    ${dayEvents.length > 3 ? `
                                        <div class="text-xs text-gray-500 dark:text-gray-400">+${dayEvents.length - 3} more</div>
                                    ` : ''}
                                </div>
                            ` : ''}
                        </div>
                    `;
                }

                grid.innerHTML = calendarHTML;

                // Render monthly activity list
                const monthEvents = events
                    .filter(ev => {
                        const d = new Date(ev.start_time);
                        return d.getMonth() === month && d.getFullYear() === year;
                    })
                    .sort((a, b) => new Date(a.start_time) - new Date(b.start_time));

                if (monthEvents.length > 0) {
                    activityDiv.innerHTML = `
                        <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Events for ${new Date(year, month).toLocaleString(undefined, { month: 'long', year: 'numeric' })}</h4>
                        ${monthEvents.map(event => `
                            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4 border border-gray-200 dark:border-gray-700">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <h5 class="font-semibold text-gray-900 dark:text-white">${event.title}</h5>
                                        <p class="text-sm text-gray-600 dark:text-gray-400">${event.description || 'No description'}</p>
                                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">${new Date(event.start_time).toLocaleString()} - ${new Date(event.end_time).toLocaleTimeString()}</p>
                                    </div>
                                    <span class="px-2 py-1 text-xs rounded-full ${getEventTypeColor(event.event_type)}">${formatEventType(event.event_type)}</span>
                                </div>
                            </div>
                        `).join('')}
                    `;
                } else {
                    activityDiv.innerHTML = '<p class="text-gray-500 dark:text-gray-400">No events this month.</p>';
                }

                feather.replace();
            } catch (error) {
                console.error('Error loading calendar page:', error);
                showError('Error loading calendar: ' + error.message);
            }
        }

        function showCalendarModal() {
            showModal('calendar-modal');
            loadCalendarEvents();
        }

        function showCreateConsultationModal() {
            if (currentUser.type !== 'student') {
                showError('Only students can create consultation requests');
                return;
            }
            showModal('create-consultation-modal');
        }

        function showEditConsultationModal(consultationId) {
            if (currentUser.type !== 'student') {
                showError('Only students can edit consultation requests');
                return;
            }
            closeModal('consultation-details-modal');
            // Use a short timeout to ensure the modal closes before opening the next
            setTimeout(() => {
                loadConsultationForEdit(consultationId);
            }, 200);
        }

        function showScheduleConsultationModal(consultationId) {
            if (currentUser.type !== 'staff') {
                showError('Only staff can schedule consultations');
                return;
            }
            document.getElementById('schedule-consultation-id').value = consultationId;
            // Set default date to tomorrow
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            document.getElementById('schedule-date').value = tomorrow.toISOString().split('T')[0];
            // Set default time to 9:00 AM
            document.getElementById('schedule-time').value = '09:00';
            showModal('schedule-consultation-modal');
        }

        function showMergeConsultationsModal() {
            if (currentUser.type !== 'staff') {
                showError('Only staff can merge consultations');
                return;
            }
            loadConsultationsForMerge();
        }

        function showCalendarModal() {
            showModal('calendar-modal');
            loadCalendarEvents();
        }

        function openProfileModal() {
            showModal('profile-modal');
            loadProfile();
        }

        function openSettingsModal() {
            showModal('settings-modal');
            loadSettings();
        }

        function toggleUserMenu() {
            const menu = document.getElementById('user-menu');
            if (menu) {
                menu.classList.toggle('hidden');
            }
        }

        // ========== UI HELPER FUNCTIONS ==========
        function showLoading() {
            const indicator = document.getElementById('loading-indicator');
            const content = document.getElementById('content');
            
            if (indicator && content) {
                indicator.classList.remove('hidden');
                content.classList.add('hidden');
            }
        }

        function hideLoading() {
            const indicator = document.getElementById('loading-indicator');
            const content = document.getElementById('content');
            
            if (indicator && content) {
                indicator.classList.add('hidden');
                content.classList.remove('hidden');
            }
        }

        function showError(message) {
            const errorDiv = document.createElement('div');
            errorDiv.className = 'fixed top-4 right-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded shadow-lg z-50';
            errorDiv.innerHTML = `
                <div class="flex items-center">
                    <i data-feather="alert-triangle" class="h-5 w-5 mr-2"></i>
                    <span>${message}</span>
                    <button class="ml-4 text-red-700 hover:text-red-900" onclick="this.parentElement.parentElement.remove()">
                        <i data-feather="x" class="h-4 w-4"></i>
                    </button>
                </div>
            `;
            document.body.appendChild(errorDiv);
            feather.replace();
            
            setTimeout(() => {
                if (errorDiv.parentElement) {
                    errorDiv.remove();
                }
            }, 5000);
        }

        function showSuccessMessage(message) {
            const successDiv = document.createElement('div');
            successDiv.className = 'fixed top-4 right-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded shadow-lg z-50';
            successDiv.innerHTML = `
                <div class="flex items-center">
                    <i data-feather="check-circle" class="h-5 w-5 mr-2"></i>
                    <span>${message}</span>
                    <button class="ml-4 text-green-700 hover:text-green-900" onclick="this.parentElement.parentElement.remove()">
                        <i data-feather="x" class="h-4 w-4"></i>
                    </button>
                </div>
            `;
            document.body.appendChild(successDiv);
            feather.replace();
            
            setTimeout(() => {
                if (successDiv.parentElement) {
                    successDiv.remove();
                }
            }, 3000);
        }

        // ========== NAVIGATION FUNCTIONS ==========
        function loadDashboard() {
            loadPage('dashboard');
        }

        async function loadPage(page) {
            try {
                showLoading();
                // Calendar is a special page that uses its own events API and client-side rendering.
                if (page === 'calendar') {
                    // Render the calendar page shell and set active nav — detailed data is fetched by loadCalendarPage
                    displayPageContent(page, {});
                    updateActiveNav(page);
                } else {
                    let apiUrl = `api/${page}.php?action=list`;

                    const response = await fetch(apiUrl);

                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }

                    // Check if response is JSON
                    const contentType = response.headers.get('content-type');
                    if (!contentType || !contentType.includes('application/json')) {
                        const text = await response.text();
                        throw new Error(`Server returned non-JSON response: ${text.substring(0, 100)}`);
                    }

                    const data = await response.json();

                    if (data.success) {
                        displayPageContent(page, data.data || data);
                        updateActiveNav(page);
                    } else {
                        showError('Error: ' + (data.error || 'Unknown error'));
                    }
                }
            } catch (error) {
                console.error('Error loading page:', error);
                showError('Error loading page: ' + error.message);
            } finally {
                hideLoading();
            }
        }

        function displayPageContent(page, data) {
            const contentDiv = document.getElementById('page-content');
            if (!contentDiv) return;
            
            let contentHTML = '';
            
            switch(page) {
                case 'pools':
                    contentHTML = renderPoolsPage(data);
                    break;
                case 'consultations':
                    contentHTML = renderConsultationsPage(data);
                    break;
                case 'dashboard':
                    contentHTML = renderDashboard(data);
                    break;
                case 'calendar':
                    contentHTML = renderCalendarPage();
                    break;
                default:
                    contentHTML = `<div class="p-6"><h2 class="text-xl font-semibold mb-4">${page.charAt(0).toUpperCase() + page.slice(1)}</h2><p>Content for ${page} will be displayed here.</p></div>`;
        // Calendar Page Renderer
        function renderCalendarPage() {
            return `
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <button id="prev-month" class="px-3 py-1 rounded bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">&lt; Prev</button>
                        <span id="calendar-month" class="text-lg font-semibold text-gray-900 dark:text-white"></span>
                        <button id="next-month" class="px-3 py-1 rounded bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">Next &gt;</button>
                    </div>
                    <div class="grid grid-cols-7 gap-px bg-gray-200 dark:bg-gray-700 border-b dark:border-gray-600">
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Sun</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Mon</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Tue</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Wed</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Thu</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Fri</div>
                        <div class="bg-gray-50 dark:bg-gray-800 p-2 text-center text-sm font-medium text-gray-900 dark:text-white">Sat</div>
                    </div>
                    <div id="calendar-grid-page" class="grid grid-cols-7 gap-px bg-gray-200 dark:bg-gray-700"></div>
                    <div id="calendar-activity-page" class="mt-6"></div>
                </div>
            `;
        }
            }
            
            // Safely replace content
            contentDiv.innerHTML = contentHTML;
            feather.replace();

            // Initialize calendar page interactions after content is injected
            if (page === 'calendar') {
                window.calendarPageMonth = window.calendarPageMonth ?? (new Date()).getMonth();
                window.calendarPageYear = window.calendarPageYear ?? (new Date()).getFullYear();
                // Load the current month
                if (typeof loadCalendarPage === 'function') {
                    loadCalendarPage(window.calendarPageMonth, window.calendarPageYear);
                }

                const prevBtn = document.getElementById('prev-month');
                const nextBtn = document.getElementById('next-month');
                if (prevBtn) {
                    prevBtn.addEventListener('click', () => {
                        let m = window.calendarPageMonth;
                        let y = window.calendarPageYear;
                        m -= 1;
                        if (m < 0) { m = 11; y -= 1; }
                        window.calendarPageMonth = m; window.calendarPageYear = y;
                        loadCalendarPage(m, y);
                    });
                }
                if (nextBtn) {
                    nextBtn.addEventListener('click', () => {
                        let m = window.calendarPageMonth;
                        let y = window.calendarPageYear;
                        m += 1;
                        if (m > 11) { m = 0; y += 1; }
                        window.calendarPageMonth = m; window.calendarPageYear = y;
                        loadCalendarPage(m, y);
                    });
                }
            }
        }

        function updateActiveNav(page) {
            document.querySelectorAll('nav a, .mobile-nav button').forEach(element => {
                element.classList.remove('text-blue-600', 'dark:text-blue-400', 'border-blue-600');
                element.classList.add('text-gray-600', 'dark:text-gray-400');
            });
            
            const activeElement = document.querySelector(`[onclick="loadPage('${page}')"]`);
            if (activeElement) {
                activeElement.classList.remove('text-gray-600', 'dark:text-gray-400');
                activeElement.classList.add('text-blue-600', 'dark:text-blue-400');
            }
        }

        // ========== CALENDAR FUNCTIONS ==========
        async function loadCalendarEvents() {
            try {
                const loading = document.getElementById('calendar-loading');
                const eventsList = document.getElementById('calendar-events-list');
                
                loading.classList.remove('hidden');
                eventsList.innerHTML = '';
                
                const response = await fetch('api/calendar.php?action=events');
                const data = await response.json();
                
                if (data.success) {
                    const events = data.events || data.data || [];
                    
                    if (events.length === 0) {
                        eventsList.innerHTML = `
                            <div class="text-center py-8">
                                <i data-feather="calendar" class="h-12 w-12 text-gray-400 mx-auto mb-4"></i>
                                <p class="text-gray-500 dark:text-gray-400">No upcoming events</p>
                            </div>
                        `;
                    } else {
                        eventsList.innerHTML = events.map(event => `
                            <div class="bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg p-4">
                                <div class="flex justify-between items-start mb-2">
                                    <h4 class="font-semibold text-gray-900 dark:text-white">${event.title}</h4>
                                    <span class="px-2 py-1 text-xs rounded-full ${getEventTypeColor(event.type)}">
                                        ${event.type || 'Event'}
                                    </span>
                                </div>
                                <p class="text-sm text-gray-600 dark:text-gray-400 mb-2">${event.description || 'No description'}</p>
                                <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
                                    <span>
                                        <i data-feather="calendar" class="h-3 w-3 inline mr-1"></i>
                                        ${new Date(event.start_time).toLocaleDateString()}
                                    </span>
                                    <span>
                                        <i data-feather="clock" class="h-3 w-3 inline mr-1"></i>
                                        ${new Date(event.start_time).toLocaleTimeString()} - ${new Date(event.end_time).toLocaleTimeString()}
                                    </span>
                                </div>
                            </div>
                        `).join('');
                    }
                } else {
                    eventsList.innerHTML = `
                        <div class="text-center py-8 text-red-600">
                            <p>Failed to load events: ${data.error || 'Unknown error'}</p>
                        </div>
                    `;
                }
            } catch (error) {
                console.error('Error loading calendar events:', error);
                document.getElementById('calendar-events-list').innerHTML = `
                    <div class="text-center py-8 text-red-600">
                        <p>Error loading events: ${error.message}</p>
                    </div>
                `;
            } finally {
                document.getElementById('calendar-loading').classList.add('hidden');
                feather.replace();
            }
        }

        function getEventTypeColor(type) {
            const colors = {
                consultation: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
                study_pool: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
                exam: 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200',
                lecture: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
                default: 'bg-gray-100 text-gray-800 dark:bg-gray-900 dark:text-gray-200'
            };
            return colors[type] || colors.default;
        }

        // ========== PROFILE FUNCTIONS ==========
        async function loadProfile() {
            try {
                const response = await fetch('api/profile.php?action=get');
                const data = await response.json();
                
                if (data.success) {
                    const profile = data.profile || data.data;
                    document.getElementById('profile-first-name').value = profile.first_name || '';
                    document.getElementById('profile-last-name').value = profile.last_name || '';
                    document.getElementById('profile-phone').value = profile.phone || '';
                    document.getElementById('profile-department').value = profile.department || '';
                    document.getElementById('profile-bio').value = profile.bio || '';
                } else {
                    showError('Error loading profile: ' + data.error);
                }
            } catch (error) {
                console.error('Error loading profile:', error);
                showError('Error loading profile: ' + error.message);
            }
        }

        async function updateProfile() {
            try {
                const formData = {
                    first_name: document.getElementById('profile-first-name').value,
                    last_name: document.getElementById('profile-last-name').value,
                    phone: document.getElementById('profile-phone').value,
                    department: document.getElementById('profile-department').value,
                    bio: document.getElementById('profile-bio').value
                };

                const response = await fetch('api/profile.php?action=update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (data.success) {
                    showSuccessMessage('Profile updated successfully!');
                    closeModal('profile-modal');
                    // Update session data if needed
                    if (data.user) {
                        currentUser = { ...currentUser, ...data.user };
                    }
                } else {
                    showError('Failed to update profile: ' + data.error);
                }
            } catch (error) {
                console.error('Error updating profile:', error);
                showError('Error updating profile: ' + error.message);
            }
        }

        // ========== SETTINGS FUNCTIONS ==========
        async function loadSettings() {
            try {
                const response = await fetch('api/settings.php?action=get');
                const data = await response.json();
                
                if (data.success) {
                    const settings = data.settings || data.data;
                    document.getElementById('settings-dark-mode').checked = settings.dark_mode || false;
                    document.getElementById('settings-email-notifications').checked = settings.email_notifications || false;
                    document.getElementById('settings-push-notifications').checked = settings.push_notifications || false;
                    document.getElementById('settings-profile-visible').checked = settings.profile_visible || false;
                    document.getElementById('settings-show-online-status').checked = settings.show_online_status || false;
                } else {
                    showError('Error loading settings: ' + data.error);
                }
            } catch (error) {
                console.error('Error loading settings:', error);
                showError('Error loading settings: ' + error.message);
            }
        }

        async function updateSettings() {
            try {
                const formData = {
                    dark_mode: document.getElementById('settings-dark-mode').checked,
                    email_notifications: document.getElementById('settings-email-notifications').checked,
                    push_notifications: document.getElementById('settings-push-notifications').checked,
                    profile_visible: document.getElementById('settings-profile-visible').checked,
                    show_online_status: document.getElementById('settings-show-online-status').checked
                };

                const response = await fetch('api/settings.php?action=update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (data.success) {
                    showSuccessMessage('Settings updated successfully!');
                    closeModal('settings-modal');
                    
                    // Apply dark mode immediately
                    if (formData.dark_mode) {
                        document.documentElement.classList.add('dark');
                        darkMode = true;
                    } else {
                        document.documentElement.classList.remove('dark');
                        darkMode = false;
                    }
                } else {
                    showError('Failed to update settings: ' + data.error);
                }
            } catch (error) {
                console.error('Error updating settings:', error);
                showError('Error updating settings: ' + error.message);
            }
        }

        function toggleDarkMode() {
            const newDarkMode = !darkMode;
            
            // Update UI immediately
            if (newDarkMode) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
            
            darkMode = newDarkMode;
            
            // Save to server
            fetch('api/settings.php?action=update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ dark_mode: newDarkMode })
            }).then(response => response.json())
              .then(data => {
                  if (data.success) {
                      showSuccessMessage('Theme updated!');
                  }
              })
              .catch(error => {
                  console.error('Error updating dark mode:', error);
              });
        }

        // ========== POOL FUNCTIONS ==========
        async function createPool(formData) {
            try {
                const data = {
                    title: formData.get('title'),
                    description: formData.get('description'),
                    capacity: parseInt(formData.get('capacity')),
                    is_private: formData.get('is_private') === '1',
                    category: formData.get('category'),
                    subject: formData.get('subject'),
                    department: formData.get('department'),
                    meeting_frequency: formData.get('meeting_frequency'),
                    published: formData.get('published') === 'on'
                };

                const response = await fetch('api/pools.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showSuccessMessage('Pool created successfully!');
                    closeModal('create-pool-modal');
                    document.getElementById('create-pool-form').reset();
                    loadPage('pools');
                } else {
                    showError('Failed to create pool: ' + result.error);
                }
            } catch (error) {
                showError('Error creating pool: ' + error.message);
            }
        }

        async function deletePool(poolId) {
            if (!confirm('Are you sure you want to delete this pool?')) {
                return;
            }

            try {
                const response = await fetch(`api/pools.php?action=delete`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ pool_id: poolId })
                });

                const result = await response.json();

                if (result.success) {
                    showSuccessMessage('Pool deleted successfully!');
                    closeModal('pool-details-modal');
                    loadPage('pools');
                } else {
                    showError('Failed to delete pool: ' + result.error);
                }
            } catch (error) {
                showError('Error deleting pool: ' + error.message);
            }
        }

        async function editPool(poolId) {
            try {
                const response = await fetch(`api/pools.php?action=details&pool_id=${poolId}`);
                const data = await response.json();

                if (data.success) {
                    const payload = data.data || {};
                    const pool = data.pool || payload.pool || payload;
                    
                    // Populate the edit form
                    document.getElementById('edit-pool-id').value = pool.id;
                    document.getElementById('edit-pool-title').value = pool.title;
                    document.getElementById('edit-pool-description').value = pool.description;
                    document.getElementById('edit-pool-capacity').value = pool.capacity;
                    document.getElementById('edit-pool-category').value = pool.category;
                    document.getElementById('edit-pool-subject').value = pool.subject;
                    document.getElementById('edit-pool-department').value = pool.department;
                    document.getElementById('edit-pool-meeting-frequency').value = pool.meeting_frequency;
                    document.getElementById('edit-pool-is-private').checked = pool.is_private;
                    
                    closeModal('pool-details-modal');
                    showModal('edit-pool-modal');
                } else {
                    showError('Error loading pool details: ' + data.error);
                }
            } catch (error) {
                showError('Error loading pool: ' + error.message);
            }
        }

        async function updatePool(formData) {
            try {
                const poolId = formData.get('pool_id');
                const data = {
                    pool_id: poolId,
                    title: formData.get('title'),
                    description: formData.get('description'),
                    capacity: parseInt(formData.get('capacity')),
                    category: formData.get('category'),
                    subject: formData.get('subject'),
                    department: formData.get('department'),
                    meeting_frequency: formData.get('meeting_frequency'),
                    is_private: formData.get('is_private') === 'on'
                };

                const response = await fetch('api/pools.php?action=update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showSuccessMessage('Pool updated successfully!');
                    closeModal('edit-pool-modal');
                    loadPage('pools');
                } else {
                    showError('Failed to update pool: ' + result.error);
                }
            } catch (error) {
                showError('Error updating pool: ' + error.message);
            }
        }

        async function viewPool(poolId) {
            try {
                showLoading();
                const response = await fetch(`api/pools.php?action=details&pool_id=${poolId}`);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success) {
                    const payload = data.data || {};
                    const pool = data.pool || payload.pool || payload;
                    const titleElement = document.getElementById('pool-details-title');
                    const contentElement = document.getElementById('pool-details-content');
                    
                    if (titleElement) titleElement.textContent = pool.title;
                    if (contentElement) {
                        contentElement.innerHTML = `
                            <div class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <h4 class="font-semibold text-gray-900 dark:text-white mb-2">Basic Information</h4>
                                        <dl class="space-y-2">
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Title:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${pool.title}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Category:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white capitalize">${pool.category || 'General'}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Type:</dt>
                                                <dd class="text-sm ${pool.is_private ? 'text-purple-600 dark:text-purple-400' : 'text-green-600 dark:text-green-400'}">
                                                    ${pool.is_private ? 'Private' : 'Public'}
                                                </dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Capacity:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${pool.current_members || 0}/${pool.capacity} members</dd>
                                            </div>
                                        </dl>
                                    </div>
                                    
                                    <div>
                                        <h4 class="font-semibold text-gray-900 dark:text-white mb-2">Details</h4>
                                        <dl class="space-y-2">
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Subject:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${pool.subject || 'Not specified'}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Department:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${pool.department || 'Not specified'}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Meeting Frequency:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white capitalize">${pool.meeting_frequency || 'As needed'}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Created:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${new Date(pool.created_at).toLocaleDateString()}</dd>
                                            </div>
                                        </dl>
                                    </div>
                                </div>
                                
                                <div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white mb-2">Description</h4>
                                    <p class="text-gray-600 dark:text-gray-400 text-sm">${pool.description}</p>
                                </div>
                                
                                <div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white mb-4">Members (${pool.current_members || 0})</h4>
                                    <div class="space-y-2">
                                        ${pool.members && pool.members.length > 0 ? 
                                            pool.members.map(member => `
                                                <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                                    <div class="flex items-center">
                                                        <div class="h-8 w-8 rounded-full bg-blue-100 dark:bg-blue-900 flex items-center justify-center text-blue-600 dark:text-blue-400 text-sm font-bold mr-3">
                                                            ${member.first_name ? member.first_name.charAt(0).toUpperCase() : member.username.charAt(0).toUpperCase()}
                                                        </div>
                                                        <div>
                                                            <p class="text-sm font-medium text-gray-900 dark:text-white">
                                                                ${member.first_name && member.last_name ? `${member.first_name} ${member.last_name}` : member.username}
                                                            </p>
                                                            <p class="text-xs text-gray-500 dark:text-gray-400 capitalize">${member.role}</p>
                                                        </div>
                                                    </div>
                                                    ${member.role === 'creator' ? 
                                                        '<span class="px-2 py-1 text-xs bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 rounded-full">Creator</span>' : 
                                                        ''
                                                    }
                                                </div>
                                            `).join('') : 
                                            '<p class="text-gray-500 dark:text-gray-400 text-center py-4">No members yet</p>'
                                        }
                                    </div>
                                </div>
                                
                                <div class="flex justify-end space-x-3 pt-4 border-t dark:border-gray-700">
                                    ${pool.is_creator ? `
                                        <button class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 transition-colors" onclick="editPool(${pool.id})">
                                            Edit Pool
                                        </button>
                                        <button class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 transition-colors" onclick="deletePool(${pool.id})">
                                            Delete Pool
                                        </button>
                                    ` : ''}
                                    <button class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('pool-details-modal')">
                                        Close
                                    </button>
                                </div>
                            </div>
                        `;
                    }
                    
                    showModal('pool-details-modal');
                } else {
                    showError('Error loading pool details: ' + data.error);
                }
            } catch (error) {
                console.error('Error loading pool details:', error);
                showError('Error loading pool details: ' + error.message);
            } finally {
                hideLoading();
            }
        }

        // ========== CONSULTATION FUNCTIONS ==========
        async function createConsultation(formData) {
            try {
                const data = {
                    title: formData.get('title'),
                    description: formData.get('description'),
                    department: formData.get('department'),
                    course: formData.get('course'),
                    topic: formData.get('topic'),
                    priority: formData.get('priority'),
                    consultation_type: formData.get('consultation_type'),
                    published: formData.get('published') === 'on'
                };

                const response = await fetch('api/consultations.php?action=create', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showSuccessMessage('Consultation request created successfully!');
                    closeModal('create-consultation-modal');
                    document.getElementById('create-consultation-form').reset();
                    loadPage('consultations');
                } else {
                    showError('Failed to create consultation: ' + result.error);
                }
            } catch (error) {
                showError('Error creating consultation: ' + error.message);
            }
        }

        async function updateConsultation(formData) {
            try {
                const consultationId = formData.get('consultation_id');
                const data = {
                    consultation_id: consultationId,
                    title: formData.get('title'),
                    description: formData.get('description'),
                    department: formData.get('department'),
                    course: formData.get('course'),
                    topic: formData.get('topic'),
                    priority: formData.get('priority'),
                    published: formData.get('published') === 'on'
                };
                console.log('Update consultation payload:', data);

                const response = await fetch('api/consultations.php?action=update', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showSuccessMessage('Consultation request updated successfully!');
                    closeModal('edit-consultation-modal');
                    loadPage('consultations');
                } else {
                    showError('Failed to update consultation: ' + result.error);
                }
            } catch (error) {
                showError('Error updating consultation: ' + error.message);
            }
        }

        async function deleteConsultation(consultationId) {
            if (!confirm('Are you sure you want to delete this consultation request?')) {
                return;
            }

            try {
                const response = await fetch(`api/consultations.php?action=delete&consultation_id=${consultationId}`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' }
                });

                const result = await response.json();

                if (result.success) {
                    showSuccessMessage('Consultation request deleted successfully!');
                    loadPage('consultations');
                } else {
                    showError('Failed to delete consultation: ' + result.error);
                }
            } catch (error) {
                showError('Error deleting consultation: ' + error.message);
            }
        }

        async function loadConsultationForEdit(consultationId) {
            try {
                const response = await fetch(`api/consultations.php?action=details&consultation_id=${consultationId}`);
                const data = await response.json();

                    if (data.success) {
                    const payload = data.data || {};
                    const consultation = data.consultation || payload.consultation || payload;
                    
                    document.getElementById('edit-consultation-id').value = consultation.id;
                    document.getElementById('edit-consultation-title').value = consultation.title;
                    document.getElementById('edit-consultation-description').value = consultation.description;
                    document.getElementById('edit-consultation-department').value = consultation.department;
                    document.getElementById('edit-consultation-course').value = consultation.course || '';
                    document.getElementById('edit-consultation-topic').value = consultation.topic;
                    document.getElementById('edit-consultation-priority').value = consultation.priority;
                    document.getElementById('edit-consultation-published').checked = consultation.published;
                    
                    showModal('edit-consultation-modal');
                } else {
                    showError('Error loading consultation details: ' + data.error);
                }
            } catch (error) {
                showError('Error loading consultation: ' + error.message);
            }
        }

        async function viewConsultation(consultationId) {
            try {
                showLoading();
                const response = await fetch(`api/consultations.php?action=details&consultation_id=${consultationId}`);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success) {
                    const payload = data.data || {};
                    const consultation = data.consultation || payload.consultation || payload;
                    const titleElement = document.getElementById('consultation-details-title');
                    const contentElement = document.getElementById('consultation-details-content');
                    
                    if (titleElement) titleElement.textContent = consultation.title;
                    if (contentElement) {
                        contentElement.innerHTML = `
                            <div class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <h4 class="font-semibold text-gray-900 dark:text-white mb-2">Basic Information</h4>
                                        <dl class="space-y-2">
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Title:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${consultation.title}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Department:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${consultation.department}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Course:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${consultation.course || 'Not specified'}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Topic:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${consultation.topic}</dd>
                                            </div>
                                        </dl>
                                    </div>
                                    
                                    <div>
                                        <h4 class="font-semibold text-gray-900 dark:text-white mb-2">Details</h4>
                                        <dl class="space-y-2">
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Priority:</dt>
                                                <dd class="text-sm ${getPriorityColor(consultation.priority)} capitalize">${consultation.priority}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Type:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white capitalize">${consultation.consultation_type}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Status:</dt>
                                                <dd class="text-sm ${getStatusColor(consultation.status)} capitalize">${consultation.status}</dd>
                                            </div>
                                            <div class="flex justify-between">
                                                <dt class="text-sm text-gray-600 dark:text-gray-400">Created:</dt>
                                                <dd class="text-sm text-gray-900 dark:text-white">${new Date(consultation.created_at).toLocaleDateString()}</dd>
                                            </div>
                                        </dl>
                                    </div>
                                </div>
                                
                                <div>
                                    <h4 class="font-semibold text-gray-900 dark:text-white mb-2">Description</h4>
                                    <p class="text-gray-600 dark:text-gray-400 text-sm">${consultation.description}</p>
                                </div>
                                
                                ${consultation.scheduled_date ? `
                                    <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg">
                                        <h4 class="font-semibold text-blue-900 dark:text-blue-100 mb-2">Scheduled Meeting</h4>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <p class="text-sm text-blue-800 dark:text-blue-200">
                                                    <strong>Date & Time:</strong> ${new Date(consultation.scheduled_date).toLocaleString()}
                                                </p>
                                                <p class="text-sm text-blue-800 dark:text-blue-200">
                                                    <strong>Duration:</strong> ${consultation.duration_minutes || 30} minutes
                                                </p>
                                            </div>
                                            ${consultation.meeting_link ? `
                                                <div>
                                                    <p class="text-sm text-blue-800 dark:text-blue-200">
                                                        <strong>Meeting Link:</strong> 
                                                        <a href="${consultation.meeting_link}" target="_blank" class="underline hover:text-blue-600">
                                                            Join Meeting
                                                        </a>
                                                    </p>
                                                </div>
                                            ` : ''}
                                        </div>
                                    </div>
                                ` : ''}
                                
                                <div class="flex justify-end space-x-3 pt-4 border-t dark:border-gray-700">
                                    ${currentUser.type === 'student' && consultation.creator_id === currentUser.id && consultation.status === 'open' ? `
                                        <button class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 transition-colors" onclick="showEditConsultationModal(${consultation.id})">
                                            Edit
                                        </button>
                                        <button class="px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 transition-colors" onclick="deleteConsultation(${consultation.id})">
                                            Delete
                                        </button>
                                    ` : ''}
                                    ${currentUser.type === 'staff' && consultation.status === 'accepted' && consultation.staff_id === currentUser.id ? `
                                        <button class="px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-md hover:bg-green-700 transition-colors" onclick="showScheduleConsultationModal(${consultation.id})">
                                            Schedule
                                        </button>
                                    ` : ''}
                                    ${(consultation.status === 'in_progress' || consultation.status === 'accepted') ? `
                                        <button class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700 transition-colors" onclick="openChat(${consultation.id})">
                                            Chat
                                        </button>
                                    ` : ''}
                                    <button class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-md hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors" onclick="closeModal('consultation-details-modal')">
                                        Close
                                    </button>
                                </div>
                            </div>
                        `;
                    }
                    
                    showModal('consultation-details-modal');
                } else {
                    showError('Error loading consultation details: ' + data.error);
                }
            } catch (error) {
                console.error('Error loading consultation details:', error);
                showError('Error loading consultation details: ' + error.message);
            } finally {
                hideLoading();
            }
        }

        // ========== STAFF CONSULTATION FUNCTIONS ==========
        async function acceptConsultation(consultationId) {
            try {
                const response = await fetch('api/consultations.php?action=accept', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ consultation_id: consultationId })
                });

                const data = await response.json();

                if (data.success) {
                    showSuccessMessage('Consultation accepted successfully!');
                    loadPage('consultations');
                } else {
                    showError('Failed to accept consultation: ' + data.error);
                }
            } catch (error) {
                showError('Error accepting consultation: ' + error.message);
            }
        }

        async function scheduleConsultation(formData) {
            try {
                const consultationId = formData.get('consultation_id');
                const scheduledDate = formData.get('scheduled_date');
                const scheduledTime = formData.get('scheduled_time');
                const durationMinutes = formData.get('duration_minutes');
                const notes = formData.get('notes');
                
                // Combine date and time
                const scheduledDateTime = `${scheduledDate} ${scheduledTime}:00`;

                const data = {
                    consultation_id: consultationId,
                    scheduled_date: scheduledDateTime,
                    duration_minutes: parseInt(durationMinutes),
                    notes: notes
                };

                const response = await fetch('api/consultations.php?action=schedule', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showSuccessMessage('Consultation scheduled successfully!');
                    closeModal('schedule-consultation-modal');
                    loadPage('consultations');
                } else {
                    showError('Failed to schedule consultation: ' + result.error);
                }
            } catch (error) {
                showError('Error scheduling consultation: ' + error.message);
            }
        }

        // ========== MERGE CONSULTATIONS FUNCTIONS ==========
        async function loadConsultationsForMerge() {
            try {
                console.log('Loading consultations for merge...');
                const response = await fetch('api/consultations.php?action=list&filter=accepted');
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const responseText = await response.text();
                console.log('Raw API response:', responseText);
                
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (parseError) {
                    console.error('Failed to parse JSON:', parseError);
                    showError('Invalid response from server');
                    return;
                }
                
                console.log('Parsed data:', data);
                
                if (data.success) {
                    // The consultations should now be in data.data.consultations
                    const consultations = data.data?.consultations || [];
                    console.log('Consultations array:', consultations);
                    
                    // Ensure it's an array
                    if (!Array.isArray(consultations)) {
                        console.error('Consultations is not an array:', consultations);
                        showError('Invalid data format received from server');
                        return;
                    }
                    
                    // Filter consultations that are accepted by current staff and not already merged
                    const availableConsultations = consultations.filter(c => 
                        c && c.status === 'accepted' && c.staff_id === currentUser.id && !c.is_merged
                    );

                    console.log('Available consultations for merge:', availableConsultations);

                    const mergeList = document.getElementById('merge-consultations-list');
                    if (availableConsultations.length > 0) {
                        mergeList.innerHTML = availableConsultations.map(consultation => `
                            <div class="flex items-center space-x-3 p-3 border border-gray-200 dark:border-gray-600 rounded-lg">
                                <input type="checkbox" value="${consultation.id}" 
                                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                                       onchange="toggleConsultationSelection(${consultation.id}, this.checked)">
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">${consultation.title}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        By: ${consultation.student_first_name || consultation.creator_name || 'Unknown'} - ${consultation.topic}
                                    </p>
                                </div>
                            </div>
                        `).join('');
                    } else {
                        mergeList.innerHTML = '<p class="text-center text-gray-500 dark:text-gray-400 py-4">No accepted consultations available for merging</p>';
                    }

                    selectedConsultations = [];
                    showModal('merge-consultations-modal');
                } else {
                    showError('Error loading consultations: ' + (data.error || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error loading consultations:', error);
                showError('Error loading consultations: ' + error.message);
            }
        }

        function toggleConsultationSelection(consultationId, isSelected) {
            if (isSelected) {
                if (!selectedConsultations.includes(consultationId)) {
                    selectedConsultations.push(consultationId);
                }
            } else {
                selectedConsultations = selectedConsultations.filter(id => id !== consultationId);
            }
        }

        async function mergeSelectedConsultations() {
            if (selectedConsultations.length < 2) {
                showError('Please select at least 2 consultations to merge');
                return;
            }

            const title = document.getElementById('merged-consultation-title').value;
            const description = document.getElementById('merged-consultation-description').value;

            if (!title) {
                showError('Please enter a title for the merged consultation');
                return;
            }

            try {
                const data = {
                    consultation_ids: selectedConsultations,
                    title: title,
                    description: description
                };

                const response = await fetch('api/consultations.php?action=merge', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });

                const result = await response.json();

                if (result.success) {
                    showSuccessMessage('Consultations merged successfully!');
                    closeModal('merge-consultations-modal');
                    loadPage('consultations');
                } else {
                    showError('Failed to merge consultations: ' + result.error);
                }
            } catch (error) {
                showError('Error merging consultations: ' + error.message);
            }
        }

        // ========== CHAT FUNCTIONS ==========
        function openChat(consultationId) {
            currentChatConsultationId = consultationId;
            loadChatMessages(consultationId);
            showModal('consultation-chat-modal');
            
            // Start polling for new messages
            if (chatInterval) {
                clearInterval(chatInterval);
            }
            chatInterval = setInterval(() => {
                if (currentChatConsultationId) {
                    loadChatMessages(currentChatConsultationId, true);
                }
            }, 3000);
        }

        function closeChat() {
            currentChatConsultationId = null;
            if (chatInterval) {
                clearInterval(chatInterval);
                chatInterval = null;
            }
            closeModal('consultation-chat-modal');
        }

        async function loadChatMessages(consultationId, silent = false) {
            try {
                if (!silent) {
                    document.getElementById('chat-messages').innerHTML = '<div class="text-center py-4"><div class="loader small"></div></div>';
                }
                
                const response = await fetch(`api/consultations.php?action=chat_messages&consultation_id=${consultationId}&limit=100`);
                const data = await response.json();
                
                if (data.success) {
                    const messages = data.messages || [];
                    const chatMessages = document.getElementById('chat-messages');
                    
                    if (messages.length > 0) {
                        chatMessages.innerHTML = messages.map(message => `
                            <div class="flex ${message.user_id === currentUser.id ? 'justify-end' : 'justify-start'} mb-4">
                                <div class="max-w-xs lg:max-w-md ${message.user_id === currentUser.id ? 'bg-blue-100 dark:bg-blue-900' : message.message_type === 'system' ? 'bg-gray-100 dark:bg-gray-800 italic' : 'bg-white dark:bg-gray-700'} rounded-lg px-4 py-2 shadow">
                                    ${message.message_type !== 'system' ? `
                                        <div class="flex items-center space-x-2 mb-1">
                                            <div class="h-6 w-6 rounded-full bg-blue-100 dark:bg-blue-900 flex items-center justify-center text-blue-600 dark:text-blue-400 text-xs font-bold">
                                                ${(message.first_name || message.username).charAt(0).toUpperCase()}
                                            </div>
                                            <span class="text-xs font-medium text-gray-700 dark:text-gray-300">
                                                ${message.first_name || message.username}
                                            </span>
                                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                                ${new Date(message.created_at).toLocaleTimeString()}
                                            </span>
                                        </div>
                                    ` : ''}
                                    <p class="text-sm ${message.message_type === 'system' ? 'text-gray-600 dark:text-gray-400 text-center' : 'text-gray-800 dark:text-gray-200'}">
                                        ${message.message}
                                    </p>
                                </div>
                            </div>
                        `).join('');
                        
                        // Scroll to bottom
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    } else {
                        chatMessages.innerHTML = '<div class="text-center py-8 text-gray-500 dark:text-gray-400">No messages yet. Start the conversation!</div>';
                    }
                } else if (!silent) {
                    showError('Error loading messages: ' + data.error);
                }
            } catch (error) {
                if (!silent) {
                    console.error('Error loading chat messages:', error);
                    showError('Error loading messages: ' + error.message);
                }
            }
        }

        async function sendChatMessage() {
            const messageInput = document.getElementById('chat-message-input');
            const message = messageInput.value.trim();
            
            if (!message || !currentChatConsultationId) {
                return;
            }
            
            try {
                const response = await fetch('api/consultations.php?action=chat_send', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        consultation_id: currentChatConsultationId,
                        message: message
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    messageInput.value = '';
                    loadChatMessages(currentChatConsultationId, true);
                } else {
                    showError('Failed to send message: ' + data.error);
                }
            } catch (error) {
                console.error('Error sending message:', error);
                showError('Error sending message: ' + error.message);
            }
        }

        // ========== RENDER FUNCTIONS ==========
        function renderPoolsPage(data) {
            const pools = data.pools || data;
            
            return `
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Study Pools</h2>
                        <button class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors flex items-center" onclick="showCreatePoolModal()">
                            <i data-feather="plus" class="h-4 w-4 mr-2"></i>
                            Create Pool
                        </button>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        ${pools && pools.length > 0 ? pools.map(pool => `
                            <div class="bg-white dark:bg-gray-800 rounded-lg shadow border border-gray-200 dark:border-gray-700 overflow-hidden clickable-card" onclick="viewPool(${pool.id})">
                                <div class="p-6">
                                    <div class="flex justify-between items-start mb-4">
                                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">${pool.title}</h3>
                                        <span class="px-2 py-1 text-xs rounded-full ${pool.is_private ? 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200' : 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200'}">
                                            ${pool.is_private ? 'Private' : 'Public'}
                                        </span>
                                    </div>
                                    
                                    <p class="text-gray-600 dark:text-gray-400 text-sm mb-4 line-clamp-2">${pool.description}</p>
                                    
                                    <div class="space-y-2 mb-4">
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-500 dark:text-gray-400">Category:</span>
                                            <span class="text-gray-900 dark:text-white capitalize">${pool.category}</span>
                                        </div>
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-500 dark:text-gray-400">Members:</span>
                                            <span class="text-gray-900 dark:text-white">${pool.current_members || 0}/${pool.capacity}</span>
                                        </div>
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-500 dark:text-gray-400">Subject:</span>
                                            <span class="text-gray-900 dark:text-white">${pool.subject || 'Not specified'}</span>
                                        </div>
                                    </div>
                                    
                                    <div class="flex justify-between items-center mt-4 pt-4 border-t dark:border-gray-700">
                                        <span class="text-xs text-gray-500 dark:text-gray-400">
                                            Created by ${pool.creator_name}
                                        </span>
                                        <span class="text-xs text-blue-600 dark:text-blue-400 font-medium">
                                            Click to view details
                                        </span>
                                    </div>
                                </div>
                            </div>
                        `).join('') : `
                            <div class="col-span-3 text-center py-12">
                                <i data-feather="users" class="h-16 w-16 text-gray-400 dark:text-gray-600 mx-auto mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Study Pools Yet</h3>
                                <p class="text-gray-500 dark:text-gray-400 mb-6">Create your first study pool to start collaborating with others</p>
                                <button class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition-colors" onclick="showCreatePoolModal()">
                                    Create Your First Pool
                                </button>
                            </div>
                        `}
                    </div>
                </div>
            `;
        }

        function renderConsultationsPage(data) {
            const isStaff = currentUser.type === 'staff';
            
            if (isStaff) {
                return renderStaffConsultationsPage(data);
            } else {
                return renderStudentConsultationsPage(data);
            }
        }

        function renderStaffConsultationsPage(data) {
            // Extract consultations from the response
            const consultationsData = Array.isArray(data) ? data : 
                                    (data.data?.consultations || data.consultations || []);
            console.log('Raw consultations data:', consultationsData);
            
            // Ensure we have an array to work with
            const consultationsArray = Array.isArray(consultationsData) ? consultationsData : [];
            
            // Debug logging
            console.log('Processing consultations:', {
                total: consultationsArray.length,
                statuses: consultationsArray.map(c => c.status),
                staffIds: consultationsArray.map(c => c.staff_id)
            });
            
            // Filter consultations for different sections
            const pendingRequests = consultationsArray.filter(c => 
                (c.status === 'open' || c.status === 'pending') && 
                (!c.staff_id || parseInt(c.staff_id) === 0 || c.staff_id === null)
            );
            
            const acceptedRequests = consultationsArray.filter(c => 
                c.status === 'accepted' && 
                (parseInt(c.staff_id) === currentUser.id || c.staff_id === currentUser.id.toString()) && 
                !c.is_merged
            );
            
            const scheduledRequests = consultationsArray.filter(c => 
                (c.status === 'in_progress' || c.status === 'scheduled') && 
                (parseInt(c.staff_id) === currentUser.id || c.staff_id === currentUser.id.toString())
            );
            
            const mergedConsultations = consultationsArray.filter(c => 
                c.is_merged && 
                (parseInt(c.staff_id) === currentUser.id || c.staff_id === currentUser.id.toString())
            );
            
            // Debug logging for filtered results
            console.log('Filtered consultations:', {
                pending: pendingRequests.length,
                accepted: acceptedRequests.length,
                scheduled: scheduledRequests.length,
                merged: mergedConsultations.length
            });
            
            return `
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">Consultations</h2>
                        <div class="flex space-x-3">
                            <button class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors flex items-center" onclick="showMergeConsultationsModal()">
                                <i data-feather="git-merge" class="h-4 w-4 mr-2"></i>
                                Merge Requests
                            </button>
                            <select class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white" onchange="filterStaffConsultations(this.value)">
                                <option value="all">All Consultations</option>
                                <option value="my">My Department</option>
                                <option value="other">Other Departments</option>
                                <option value="accepted">My Accepted</option>
                                <option value="merged">Merged</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 mb-8">
                        <!-- Pending Requests -->
                        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-6">
                            <h3 class="text-lg font-semibold text-yellow-800 dark:text-yellow-200 mb-4 flex items-center">
                                <i data-feather="clock" class="h-5 w-5 mr-2"></i>
                                Pending Requests (${pendingRequests.length})
                            </h3>
                            <div class="space-y-4">
                                ${pendingRequests.length > 0 ? 
                                    pendingRequests.map(consultation => `
                                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                                            <h4 class="font-semibold text-gray-900 dark:text-white">${consultation.title}</h4>
                                            <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2">${consultation.description || 'No description'}</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                                By ${consultation.student_first_name || consultation.creator_name || 'Unknown'} (${consultation.student_course || 'Unknown'})
                                            </p>
                                            <div class="flex space-x-2 mt-3">
                                                <button class="flex-1 bg-green-600 text-white px-3 py-2 rounded text-sm hover:bg-green-700 transition-colors" onclick="acceptConsultation(${consultation.id})">
                                                    Accept
                                                </button>
                                                <button class="flex-1 bg-gray-600 text-white px-3 py-2 rounded text-sm hover:bg-gray-700 transition-colors" onclick="viewConsultation(${consultation.id})">
                                                    Details
                                                </button>
                                            </div>
                                        </div>
                                    `).join('') : 
                                    '<p class="text-gray-500 dark:text-gray-400 text-center py-4">No pending requests</p>'
                                }
                            </div>
                        </div>
                        
                        <!-- Accepted Requests -->
                        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-6">
                            <h3 class="text-lg font-semibold text-blue-800 dark:text-blue-200 mb-4 flex items-center">
                                <i data-feather="user-check" class="h-5 w-5 mr-2"></i>
                                Accepted Requests (${acceptedRequests.length})
                            </h3>
                            <div class="space-y-4">
                                ${acceptedRequests.length > 0 ? 
                                    acceptedRequests.map(consultation => `
                                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                                            <h4 class="font-semibold text-gray-900 dark:text-white">${consultation.title}</h4>
                                            <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2">${consultation.description || 'No description'}</p>
                                            <div class="flex space-x-2 mt-3">
                                                <button class="flex-1 bg-green-600 text-white px-3 py-2 rounded text-sm hover:bg-green-700 transition-colors" onclick="showScheduleConsultationModal(${consultation.id})">
                                                    Schedule
                                                </button>
                                                <button class="flex-1 bg-gray-600 text-white px-3 py-2 rounded text-sm hover:bg-gray-700 transition-colors" onclick="viewConsultation(${consultation.id})">
                                                    Details
                                                </button>
                                            </div>
                                        </div>
                                    `).join('') : 
                                    '<p class="text-gray-500 dark:text-gray-400 text-center py-4">No accepted requests</p>'
                                }
                            </div>
                        </div>
                        
                        <!-- Scheduled Consultations -->
                        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-6">
                            <h3 class="text-lg font-semibold text-green-800 dark:text-green-200 mb-4 flex items-center">
                                <i data-feather="calendar" class="h-5 w-5 mr-2"></i>
                                Scheduled (${scheduledRequests.length})
                            </h3>
                            <div class="space-y-4">
                                ${scheduledRequests.length > 0 ? 
                                    scheduledRequests.map(consultation => `
                                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                                            <h4 class="font-semibold text-gray-900 dark:text-white">${consultation.title}</h4>
                                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                                ${consultation.scheduled_date ? new Date(consultation.scheduled_date).toLocaleString() : 'Not scheduled'}
                                            </p>
                                            ${consultation.meeting_link ? `
                                                <a href="${consultation.meeting_link}" target="_blank" class="text-blue-600 hover:text-blue-700 text-sm block mt-2">
                                                    Join Meeting
                                                </a>
                                            ` : ''}
                                            <div class="flex space-x-2 mt-2">
                                                <button class="flex-1 bg-gray-600 text-white px-3 py-2 rounded text-sm hover:bg-gray-700 transition-colors" onclick="viewConsultation(${consultation.id})">
                                                    Details
                                                </button>
                                                <button class="flex-1 bg-purple-600 text-white px-3 py-2 rounded text-sm hover:bg-purple-700 transition-colors" onclick="openChat(${consultation.id})">
                                                    Chat
                                                </button>
                                            </div>
                                        </div>
                                    `).join('') : 
                                    '<p class="text-gray-500 dark:text-gray-400 text-center py-4">No scheduled consultations</p>'
                                }
                            </div>
                        </div>

                        <!-- Merged Consultations -->
                        <div class="bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800 rounded-lg p-6">
                            <h3 class="text-lg font-semibold text-purple-800 dark:text-purple-200 mb-4 flex items-center">
                                <i data-feather="git-merge" class="h-5 w-5 mr-2"></i>
                                Merged (${mergedConsultations.length})
                            </h3>
                            <div class="space-y-4">
                                ${mergedConsultations.length > 0 ? 
                                    mergedConsultations.map(consultation => `
                                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                                            <h4 class="font-semibold text-gray-900 dark:text-white">${consultation.title}</h4>
                                            <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2">${consultation.description || 'No description'}</p>
                                            <div class="flex space-x-2 mt-3">
                                                <button class="flex-1 bg-gray-600 text-white px-3 py-2 rounded text-sm hover:bg-gray-700 transition-colors" onclick="viewConsultation(${consultation.id})">
                                                    Details
                                                </button>
                                                <button class="flex-1 bg-purple-600 text-white px-3 py-2 rounded text-sm hover:bg-purple-700 transition-colors" onclick="openChat(${consultation.id})">
                                                    Chat
                                                </button>
                                            </div>
                                        </div>
                                    `).join('') : 
                                    '<p class="text-gray-500 dark:text-gray-400 text-center py-4">No merged consultations</p>'
                                }
                            </div>
                        </div>
                    </div>

                    <!-- All Consultations Table -->
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
                        <div class="p-6 border-b dark:border-gray-700">
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">All Consultation Requests (${consultationsArray.length})</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full">
                                <thead class="bg-gray-50 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Title</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Student</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Department</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Status</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Type</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                    ${consultationsArray.length > 0 ? consultationsArray.map(consultation => `
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-medium text-gray-900 dark:text-white">${consultation.title}</div>
                                                <div class="text-sm text-gray-500 dark:text-gray-400">${consultation.topic}</div>
                                                ${consultation.is_merged ? '<span class="px-2 py-1 text-xs bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 rounded-full">Merged</span>' : ''}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm text-gray-900 dark:text-white">${consultation.student_first_name || consultation.creator_name || 'Unknown'} ${consultation.student_last_name || ''}</div>
                                                <div class="text-sm text-gray-500 dark:text-gray-400">${consultation.student_course || 'Unknown'}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                                ${consultation.department}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 py-1 text-xs rounded-full ${getStatusColor(consultation.status)} bg-opacity-20 capitalize">
                                                    ${consultation.status}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                                ${consultation.is_merged ? 'Group (Merged)' : consultation.consultation_type}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                                <button class="text-blue-600 hover:text-blue-900 dark:text-blue-400 dark:hover:text-blue-300" onclick="viewConsultation(${consultation.id})">
                                                    View
                                                </button>
                                                ${consultation.status === 'open' && (!consultation.staff_id || consultation.staff_id === 0) ? `
                                                    <button class="text-green-600 hover:text-green-900 dark:text-green-400 dark:hover:text-green-300" onclick="acceptConsultation(${consultation.id})">
                                                        Accept
                                                    </button>
                                                ` : ''}
                                                ${consultation.status === 'accepted' && consultation.staff_id === currentUser.id && !consultation.is_merged ? `
                                                    <button class="text-purple-600 hover:text-purple-900 dark:text-purple-400 dark:hover:text-purple-300" onclick="showScheduleConsultationModal(${consultation.id})">
                                                        Schedule
                                                    </button>
                                                ` : ''}
                                                ${(consultation.status === 'in_progress' || consultation.status === 'accepted') && consultation.staff_id === currentUser.id ? `
                                                    <button class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300" onclick="openChat(${consultation.id})">
                                                        Chat
                                                    </button>
                                                ` : ''}
                                            </td>
                                        </tr>
                                    `).join('') : `
                                        <tr>
                                            <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                                No consultation requests found
                                            </td>
                                        </tr>
                                    `}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderStudentConsultationsPage(data) {
            console.log('Consultations data received:', data);
            
            // Handle different data structures
            let consultations = [];
            if (data && data.consultations) {
                consultations = data.consultations;
            } else if (data && data.data && data.data.consultations) {
                consultations = data.data.consultations;
            } else if (Array.isArray(data)) {
                consultations = data;
            } else if (data && Array.isArray(data.data)) {
                consultations = data.data;
            }
            
            console.log('Processed consultations:', consultations);
            
            // Filter consultations for stats - only show user's own consultations
            const userConsultations = consultations.filter(c => 
                c.creator_id === currentUser.id || c.user_id === currentUser.id
            );
            
            const pendingConsultations = userConsultations.filter(c => c.status === 'open');
            const acceptedConsultations = userConsultations.filter(c => c.status === 'accepted');
            const scheduledConsultations = userConsultations.filter(c => c.status === 'in_progress');
            const mergedConsultations = userConsultations.filter(c => c.is_merged);
            
            console.log('User consultations stats:', {
                total: userConsultations.length,
                pending: pendingConsultations.length,
                accepted: acceptedConsultations.length,
                scheduled: scheduledConsultations.length,
                merged: mergedConsultations.length
            });

            return `
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">My Consultations</h2>
                        <button class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors flex items-center" onclick="showCreateConsultationModal()">
                            <i data-feather="message-circle" class="h-4 w-4 mr-2"></i>
                            Request Consultation
                        </button>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                        <!-- Stats Cards -->
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                            <div class="flex items-center">
                                <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900 text-blue-600 dark:text-blue-400 mr-4">
                                    <i data-feather="clock" class="h-6 w-6"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending</p>
                                    <p class="text-2xl font-semibold text-gray-900 dark:text-white">
                                        ${pendingConsultations.length}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                            <div class="flex items-center">
                                <div class="p-3 rounded-full bg-green-100 dark:bg-green-900 text-green-600 dark:text-green-400 mr-4">
                                    <i data-feather="user-check" class="h-6 w-6"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Accepted</p>
                                    <p class="text-2xl font-semibold text-gray-900 dark:text-white">
                                        ${acceptedConsultations.length}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                            <div class="flex items-center">
                                <div class="p-3 rounded-full bg-purple-100 dark:bg-purple-900 text-purple-600 dark:text-purple-400 mr-4">
                                    <i data-feather="calendar" class="h-6 w-6"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Scheduled</p>
                                    <p class="text-2xl font-semibold text-gray-900 dark:text-white">
                                        ${scheduledConsultations.length}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                            <div class="flex items-center">
                                <div class="p-3 rounded-full bg-indigo-100 dark:bg-indigo-900 text-indigo-600 dark:text-indigo-400 mr-4">
                                    <i data-feather="git-merge" class="h-6 w-6"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Merged</p>
                                    <p class="text-2xl font-semibold text-gray-900 dark:text-white">
                                        ${mergedConsultations.length}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-4">
                        ${userConsultations.length > 0 ? userConsultations.map(consultation => `
                            <div class="bg-white dark:bg-gray-800 rounded-lg shadow border border-gray-200 dark:border-gray-700 p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div class="flex-1">
                                        <h4 class="font-semibold text-gray-900 dark:text-white">${consultation.title}</h4>
                                        <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">${consultation.topic} • ${consultation.department}</p>
                                        ${consultation.is_merged ? `
                                            <span class="inline-block mt-1 px-2 py-1 text-xs bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200 rounded-full">
                                                Merged Group Consultation
                                            </span>
                                        ` : ''}
                                    </div>
                                    <div class="flex items-center space-x-2">
                                        <span class="px-2 py-1 text-xs rounded-full ${getStatusColor(consultation.status)} bg-opacity-20 capitalize">
                                            ${consultation.status}
                                        </span>
                                        ${consultation.staff_name ? `
                                            <span class="px-2 py-1 text-xs bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200 rounded-full">
                                                ${consultation.staff_name}
                                            </span>
                                        ` : ''}
                                    </div>
                                </div>
                                
                                <p class="text-gray-600 dark:text-gray-400 text-sm mb-4 line-clamp-2">${consultation.description || 'No description'}</p>
                                
                                ${consultation.scheduled_date ? `
                                    <div class="bg-blue-50 dark:bg-blue-900/20 p-3 rounded-lg mb-4">
                                        <p class="text-sm text-blue-800 dark:text-blue-200">
                                            <strong>Scheduled:</strong> ${new Date(consultation.scheduled_date).toLocaleString()}
                                        </p>
                                        ${consultation.meeting_link ? `
                                            <p class="text-sm text-blue-800 dark:text-blue-200 mt-1">
                                                <strong>Meeting:</strong> 
                                                <a href="${consultation.meeting_link}" target="_blank" class="underline hover:text-blue-600">
                                                    Join Meeting
                                                </a>
                                            </p>
                                        ` : ''}
                                    </div>
                                ` : ''}
                                
                                <div class="flex justify-between items-center">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">
                                        Created ${new Date(consultation.created_at).toLocaleDateString()}
                                        ${consultation.is_merged ? ' • Merged' : ''}
                                    </span>
                                    <div class="flex space-x-2">
                                        <button class="bg-gray-600 text-white px-3 py-1 rounded text-sm hover:bg-gray-700 transition-colors" onclick="viewConsultation(${consultation.id})">
                                            Details
                                        </button>
                                        ${consultation.status === 'open' && !consultation.is_merged ? `
                                            <button class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700 transition-colors" onclick="loadConsultationForEdit(${consultation.id})">
                                                Edit
                                            </button>
                                            <button class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700 transition-colors" onclick="deleteConsultation(${consultation.id})">
                                                Delete
                                            </button>
                                        ` : ''}
                                        ${(consultation.status === 'in_progress' || consultation.status === 'accepted') ? `
                                            <button class="bg-indigo-600 text-white px-3 py-1 rounded text-sm hover:bg-indigo-700 transition-colors" onclick="openChat(${consultation.id})">
                                                Chat
                                            </button>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        `).join('') : `
                            <div class="text-center py-12">
                                <i data-feather="message-circle" class="h-16 w-16 text-gray-400 dark:text-gray-600 mx-auto mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Consultation Requests Yet</h3>
                                <p class="text-gray-500 dark:text-gray-400 mb-6">Request a consultation to get help from staff</p>
                                <button class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition-colors" onclick="showCreateConsultationModal()">
                                    Request Consultation
                                </button>
                            </div>
                        `}
                    </div>
                </div>
            `;
        }

        function renderDashboard(data) {
            return `
                <div class="p-6">
                    <div class="mb-8">
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">Welcome back, ${currentUser.first_name || currentUser.username}!</h2>
                        <p class="text-gray-600 dark:text-gray-400">Here's what's happening with your studies today.</p>
                    </div>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="lg:col-span-2">
                            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-6">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Recent Activity</h3>
                                <div class="space-y-4">
                                    ${data.recent_activity && data.recent_activity.length > 0 ? data.recent_activity.map(activity => `
                                        <div class="flex items-center space-x-3 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                            <div class="h-8 w-8 rounded-full bg-blue-100 dark:bg-blue-900 flex items-center justify-center text-blue-600 dark:text-blue-400">
                                                <i data-feather="${activity.icon}" class="h-4 w-4"></i>
                                            </div>
                                            <div class="flex-1">
                                                <p class="text-sm text-gray-900 dark:text-white">${activity.message}</p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">${new Date(activity.created_at).toLocaleString()}</p>
                                            </div>
                                        </div>
                                    `).join('') : `
                                        <p class="text-gray-500 dark:text-gray-400 text-center py-4">No recent activity</p>
                                    `}
                                </div>
                            </div>
                        </div>
                        
                        <div>
                            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Quick Actions</h3>
                                <div class="space-y-3">
                                    <button class="w-full flex items-center space-x-3 p-3 text-left bg-blue-50 dark:bg-blue-900 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-800 transition-colors clickable-card" onclick="showCreatePoolModal()">
                                        <div class="h-8 w-8 rounded-full bg-blue-100 dark:bg-blue-800 flex items-center justify-center text-blue-600 dark:text-blue-400 mr-4">
                                            <i data-feather="users" class="h-4 w-4"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">Create Study Pool</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Start a new study group</p>
                                        </div>
                                    </button>
                                    
                                    ${currentUser.type === 'student' ? `
                                        <button class="w-full flex items-center space-x-3 p-3 text-left bg-green-50 dark:bg-green-900 rounded-lg hover:bg-green-100 dark:hover:bg-green-800 transition-colors clickable-card" onclick="showCreateConsultationModal()">
                                            <div class="h-8 w-8 rounded-full bg-green-100 dark:bg-green-800 flex items-center justify-center text-green-600 dark:text-green-400 mr-4">
                                                <i data-feather="message-circle" class="h-4 w-4"></i>
                                            </div>
                                            <div>
                                                <p class="text-sm font-medium text-gray-900 dark:text-white">Request Consultation</p>
                                                <p class="text-xs text-gray-500 dark:text-gray-400">Get help from staff</p>
                                        </div>
                                        </button>
                                    ` : ''}
                                    
                                    <button class="w-full flex items-center space-x-3 p-3 text-left bg-purple-50 dark:bg-purple-900 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-800 transition-colors clickable-card" onclick="loadPage('calendar')">
                                        <div class="h-8 w-8 rounded-full bg-purple-100 dark:bg-purple-800 flex items-center justify-center text-purple-600 dark:text-purple-400 mr-4">
                                            <i data-feather="calendar" class="h-4 w-4"></i>
                                        </div>
                                        <div>
                                            <p class="text-sm font-medium text-gray-900 dark:text-white">View Calendar</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Check your schedule</p>
                                        </div>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        // ========== HELPER FUNCTIONS ==========
        function getPriorityColor(priority) {
            switch(priority) {
                case 'high': return 'text-red-600 dark:text-red-400';
                case 'medium': return 'text-yellow-600 dark:text-yellow-400';
                case 'low': return 'text-green-600 dark:text-green-400';
                default: return 'text-gray-600 dark:text-gray-400';
            }
        }

        function getStatusColor(status) {
            switch(status) {
                case 'open': return 'text-yellow-600 dark:text-yellow-400';
                case 'accepted': return 'text-green-600 dark:text-green-400';
                case 'in_progress': return 'text-blue-600 dark:text-blue-400';
                case 'completed': return 'text-gray-600 dark:text-gray-400';
                case 'merged': return 'text-purple-600 dark:text-purple-400';
                default: return 'text-gray-600 dark:text-gray-400';
            }
        }

        // ========== DASHBOARD FUNCTIONS ==========
        async function loadDashboardStats() {
            try {
                const response = await fetch('api/dashboard.php');
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                // Check if response is JSON
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Server returned non-JSON response');
                }
                
                const data = await response.json();
                
                if (data.success) {
                    displayDashboardStats(data.data || data);
                } else {
                    console.error('Dashboard API error:', data.error);
                    // Try to load consultations separately for stats
                    loadConsultationStatsForDashboard();
                }
            } catch (error) {
                console.error('Error loading dashboard stats:', error);
                // Try to load consultations separately for stats
                loadConsultationStatsForDashboard();
            }
        }

        function getFallbackStats() {
            const isStaff = currentUser.type === 'staff';
            if (isStaff) {
                return {
                    pools_count: 0,
                    consultations_count: 0,
                    pending_requests: 0,
                    my_consultations: 0
                };
            } else {
                return {
                    pools_count: 0,
                    consultations_count: 0,
                    recent_activity: []
                };
            }
        }

        async function loadConsultationStatsForDashboard() {
            try {
                const response = await fetch('api/consultations.php?action=list');
                const data = await response.json();

                if (data.success) {
                    const consultations = data.data?.consultations || data.consultations || [];
                    const userConsultations = consultations.filter(c => 
                        c.creator_id === currentUser.id || c.user_id === currentUser.id
                    );

                    const stats = {
                        consultations_count: userConsultations.length,
                        pools_count: 0, // You might want to load this separately
                        recent_activity: []
                    };

                    displayDashboardStats(stats);
                } else {
                    displayDashboardStats(getFallbackStats());
                }
            } catch (error) {
                console.error('Error loading consultation stats:', error);
                displayDashboardStats(getFallbackStats());
            }
        }

        function displayDashboardStats(stats) {
            const statsDiv = document.getElementById('dashboard-stats');
            if (!statsDiv) return;
            
            const isStaff = currentUser.type === 'staff';
            
            let statsHTML = '';
            
            if (isStaff) {
                statsHTML = `
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 clickable-card" onclick="loadPage('pools')">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900 text-blue-600 dark:text-blue-400 mr-4">
                                <i data-feather="users" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Managed Pools</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-white">${stats.pools_count || 0}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 clickable-card" onclick="loadPage('consultations')">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 dark:bg-green-900 text-green-600 dark:text-green-400 mr-4">
                                <i data-feather="message-circle" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Department Requests</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-white">${stats.consultations_count || 0}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 clickable-card" onclick="loadPage('consultations')">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-yellow-100 dark:bg-yellow-900 text-yellow-600 dark:text-yellow-400 mr-4">
                                <i data-feather="clock" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Pending Requests</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-white">${stats.pending_requests || 0}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 clickable-card" onclick="loadPage('consultations')">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 dark:bg-purple-900 text-purple-600 dark:text-purple-400 mr-4">
                                <i data-feather="user-check" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">My Consultations</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-white">${stats.my_consultations || 0}</p>
                            </div>
                        </div>
                    </div>
                `;
            } else {
                // Student dashboard
                statsHTML = `
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 clickable-card" onclick="loadPage('pools')">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 dark:bg-blue-900 text-blue-600 dark:text-blue-400 mr-4">
                                <i data-feather="users" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">Study Pools</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-white">${stats.pools_count || 0}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 clickable-card" onclick="loadPage('consultations')">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 dark:bg-green-900 text-green-600 dark:text-green-400 mr-4">
                                <i data-feather="message-circle" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">My Consultations</p>
                                <p class="text-2xl font-semibold text-gray-900 dark:text-white">${stats.consultations_count || 0}</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 clickable-card" onclick="loadPage('calendar')">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 dark:bg-purple-900 text-purple-600 dark:text-purple-400 mr-4">
                                <i data-feather="calendar" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">View Calendar</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Check your schedule</p>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 clickable-card" onclick="openProfileModal()">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-orange-100 dark:bg-orange-900 text-orange-600 dark:text-orange-400 mr-4">
                                <i data-feather="user" class="h-6 w-6"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">My Profile</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Update your information</p>
                            </div>
                        </div>
                    </div>
                `;
            }
            
            statsDiv.innerHTML = statsHTML;
            feather.replace();
        }

        // Staff consultation filtering
        async function filterStaffConsultations(filterType) {
            try {
                showLoading();
                
                let apiUrl = `api/consultations.php?action=list&filter=${filterType}`;
                const response = await fetch(apiUrl);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (data.success) {
                    displayPageContent('consultations', data.data || data);
                } else {
                    showError('Error: ' + (data.error || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error filtering consultations:', error);
                showError('Error filtering consultations: ' + error.message);
            } finally {
                hideLoading();
            }
        }
    </script>
</body>
</html>