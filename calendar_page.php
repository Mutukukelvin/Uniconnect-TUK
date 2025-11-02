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
    <title>Calendar - UniConnect TUK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <script>
        tailwind.config = { darkMode: 'class' }
    </script>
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
                        <a href="#" class="text-white hover:text-gray-200 px-3 py-2 text-sm font-medium" onclick="window.location='app.php'">
                            <i data-feather="home" class="w-4 h-4 inline mr-1"></i> Dashboard
                        </a>
                        <a href="#" class="text-white hover:text-gray-200 px-3 py-2 text-sm font-medium" onclick="window.location='app.php?pools'">
                            <i data-feather="users" class="w-4 h-4 inline mr-1"></i> Study Pools
                        </a>
                        <a href="#" class="text-white hover:text-gray-200 px-3 py-2 text-sm font-medium" onclick="window.location='app.php?consultations'">
                            <i data-feather="message-circle" class="w-4 h-4 inline mr-1"></i> Consultations
                        </a>
                        <a href="calendar_page.php" class="text-white border-b-2 border-white px-3 py-2 text-sm font-medium">
                            <i data-feather="calendar" class="w-4 h-4 inline mr-1"></i> Calendar
                        </a>
                        <?php if ($user_type === 'admin'): ?>
                            <a href="#" class="text-white hover:text-gray-200 px-3 py-2 text-sm font-medium" onclick="window.location='app.php?users'">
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
                        <div id="notification-dropdown" class="hidden absolute right-0 mt-2 w-80 bg-white dark:bg-gray-800 rounded-md shadow-lg z-50 border dark:border-gray-700 max-h-96 overflow-y-auto">
                            <div class="p-4 border-b dark:border-gray-700">
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white">Notifications</h3>
                            </div>
                            <div id="notification-list" class="p-2"></div>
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
            <button class="flex flex-col items-center text-blue-600 dark:text-blue-400" onclick="window.location='app.php'">
                <i data-feather="home" class="h-5 w-5"></i>
                <span class="text-xs mt-1">Home</span>
            </button>
            <button class="flex flex-col items-center text-gray-600 dark:text-gray-400" onclick="window.location='app.php?pools'">
                <i data-feather="users" class="h-5 w-5"></i>
                <span class="text-xs mt-1">Pools</span>
            </button>
            <button class="flex flex-col items-center text-gray-600 dark:text-gray-400" onclick="window.location='app.php?consultations'">
                <i data-feather="message-circle" class="h-5 w-5"></i>
                <span class="text-xs mt-1">Consult</span>
            </button>
            <a href="calendar_page.php" class="flex flex-col items-center text-gray-600 dark:text-gray-400">
                <i data-feather="calendar" class="h-5 w-5"></i>
                <span class="text-xs mt-1">Calendar</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-6">Calendar</h2>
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
            <div id="calendar-grid" class="grid grid-cols-7 gap-px bg-gray-200 dark:bg-gray-700"></div>
            <div id="calendar-activity" class="mt-6"></div>
        </div>
    </div>
    <script>
    let currentMonth = (new Date()).getMonth();
    let currentYear = (new Date()).getFullYear();
    let calendarEvents = [];

    function fetchCalendarEvents(year, month) {
        fetch(`api/calendar.php?action=events&year=${year}&month=${month+1}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    calendarEvents = data.events;
                    renderCalendar(year, month);
                }
            });
    }

    function renderCalendar(year, month) {
        const monthNames = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
        document.getElementById('calendar-month').textContent = `${monthNames[month]} ${year}`;
        const firstDay = new Date(year, month, 1).getDay();
        const lastDay = new Date(year, month + 1, 0).getDate();
        const todayStr = (new Date()).toISOString().split('T')[0];
        let html = '';
        for (let i = 0; i < firstDay; i++) {
            html += '<div class="bg-gray-50 dark:bg-gray-800 p-4 min-h-[80px]"></div>';
        }
        for (let day = 1; day <= lastDay; day++) {
            const dateObj = new Date(year, month, day);
            const dateStr = dateObj.toISOString().split('T')[0];
            const dayEvents = calendarEvents.filter(ev => ev.start_time.startsWith(dateStr));
            const highlight = dayEvents.length > 0 ? 'ring-2 ring-blue-500 cursor-pointer group' : '';
            html += `<div class="bg-white dark:bg-gray-800 p-4 min-h-[80px] ${highlight}" data-date="${dateStr}" tabindex="0">
                <span class="text-sm font-medium ${dateStr === todayStr ? 'text-blue-600 dark:text-blue-400' : 'text-gray-900 dark:text-white'}">${day}</span>
                ${dayEvents.length > 0 ? `<span class="block mt-1 text-xs text-blue-600 dark:text-blue-400">${dayEvents.length} event${dayEvents.length>1?'s':''}</span>` : ''}
            </div>`;
        }
        document.getElementById('calendar-grid').innerHTML = html;
        Array.from(document.querySelectorAll('#calendar-grid > div')).forEach(cell => {
            cell.addEventListener('mouseenter', showActivity);
            cell.addEventListener('focus', showActivity);
            cell.addEventListener('click', showActivity);
        });
    }

    function showActivity(e) {
        const date = e.currentTarget.getAttribute('data-date');
        const events = calendarEvents.filter(ev => ev.start_time.startsWith(date));
        if (events.length === 0) {
            document.getElementById('calendar-activity').innerHTML = '';
            return;
        }
        document.getElementById('calendar-activity').innerHTML = `
            <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Activities for ${date}</h4>
            ${events.map(ev => `
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4 border border-gray-200 dark:border-gray-700 mb-2">
                    <h5 class="font-semibold text-gray-900 dark:text-white">${ev.title}</h5>
                    <p class="text-sm text-gray-600 dark:text-gray-400">${ev.description || 'No description'}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                        ${new Date(ev.start_time).toLocaleString()} - ${new Date(ev.end_time).toLocaleTimeString()}
                    </p>
                    ${ev.location ? `<p class="text-sm text-gray-500 dark:text-gray-400"><i data-feather='map-pin' class='w-4 h-4 inline mr-1'></i> ${ev.location}</p>` : ''}
                    <span class="px-2 py-1 text-xs rounded-full ${getEventTypeColor(ev.event_type)}">${formatEventType(ev.event_type)}</span>
                    ${ev.meeting_link ? `<a href="${ev.meeting_link}" target="_blank" class="mt-2 inline-flex items-center text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300"><i data-feather='video' class='w-4 h-4 mr-1'></i> Join Meeting</a>` : ''}
                </div>
            `).join('')}
        `;
        feather.replace();
    }

    function getEventTypeColor(type) {
        switch (type) {
            case 'consultation': return 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200';
            case 'pool_meeting': return 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200';
            default: return 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200';
        }
    }
    function formatEventType(type) {
        switch (type) {
            case 'consultation': return 'Consultation';
            case 'pool_meeting': return 'Study Pool';
            default: return 'Personal';
        }
    }
    document.getElementById('prev-month').onclick = function() {
        currentMonth--;
        if (currentMonth < 0) { currentMonth = 11; currentYear--; }
        fetchCalendarEvents(currentYear, currentMonth);
    };
    document.getElementById('next-month').onclick = function() {
        currentMonth++;
        if (currentMonth > 11) { currentMonth = 0; currentYear++; }
        fetchCalendarEvents(currentYear, currentMonth);
    };
    fetchCalendarEvents(currentYear, currentMonth);
    </script>
</body>
</html>
