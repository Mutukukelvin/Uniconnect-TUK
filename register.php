<?php
/* register.php – UniConnect TUK registration page */
session_start();
if (!empty($_SESSION['user_id'])) {
    header('Location: app.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <title>Register | UniConnect TUK</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
    <style>
        .animate-spin { animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen flex items-center justify-center p-4">
<div class="max-w-4xl w-full space-y-6">
    <!-- Header -->
    <div class="text-center">
        <i data-feather="book-open" class="h-12 w-12 text-blue-600 mx-auto"></i>
        <h2 class="mt-2 text-3xl font-bold text-gray-900 dark:text-white">UniConnect TUK</h2>
        <p class="text-sm text-gray-600 dark:text-gray-400">Create your account</p>
    </div>

    <!-- Message container -->
    <div id="msg" class="hidden"></div>

    <!-- Registration form -->
    <form id="regForm" class="grid md:grid-cols-2 gap-6">
        <!-- LEFT – BASIC INFO -->
        <div class="space-y-4">
            <input type="text" name="username" required placeholder="Username *"
                   class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700 focus:ring-2 focus:ring-blue-500">
            <input type="email" name="email" required placeholder="Email *"
                   class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700 focus:ring-2 focus:ring-blue-500">

            <div class="grid grid-cols-2 gap-4">
                <input type="text" name="first_name" required placeholder="First name *"
                       class="px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
                <input type="text" name="last_name" required placeholder="Last name *"
                       class="px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
            </div>

            <input type="tel" name="phone" placeholder="Phone (optional)"
                   class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
        </div>

        <!-- RIGHT – TYPE & ACADEMIC -->
        <div class="space-y-4">
            <select name="user_type" required
                    class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
                <option value="">Account type *</option>
                <option value="student">Student</option>
                <option value="staff">Staff / Lecturer</option>
            </select>

            <!-- STUDENT FIELDS -->
            <div id="student_fields" class="hidden space-y-3">
                <input type="text" name="student_id" placeholder="Student ID (auto if empty)"
                       class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
                <select name="year_of_study"
                        class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
                    <option value="">Year of Study</option>
                    <?php for ($i = 1; $i <= 6; $i++) echo "<option value='$i'>Year $i</option>"; ?>
                </select>
                <select name="course"
                        class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
                    <option value="">Course</option>
                    <?php
                    $courses = [
                        'Computer Science','Software Engineering','Information Technology',
                        'Computer Technology','Business Information Technology',
                        'Electrical Engineering','Mechanical Engineering','Civil Engineering',
                        'Commerce','Economics','Hospitality Management','Journalism'
                    ];
                    foreach ($courses as $c) echo "<option value='$c'>$c</option>";
                    ?>
                </select>
            </div>

            <!-- STAFF FIELDS -->
            <div id="staff_fields" class="hidden space-y-3">
                <input type="text" name="staff_id" placeholder="Staff ID (auto if empty)"
                       class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
                <input type="text" name="specialization" placeholder="Specialization (e.g. AI, Networks)"
                       class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
            </div>

            <select name="department" required
                    class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
                <option value="">Department *</option>
                <?php
                $depts = [
                    'Computing and Information Technology','Engineering','Business and Economics',
                    'Applied Sciences','Social Sciences','Hospitality and Tourism',
                    'Media and Communication'
                ];
                foreach ($depts as $d) echo "<option value='$d'>$d</option>";
                ?>
            </select>

            <input type="password" name="password1" required placeholder="Password *"
                   class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
            <input type="password" name="password2" required placeholder="Confirm Password *"
                   class="w-full px-4 py-3 rounded-lg border dark:bg-gray-800 dark:border-gray-700">
        </div>

        <!-- INTERESTS -->
        <div class="md:col-span-2 space-y-3">
            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Academic Interests (select any)</p>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <?php
                $interests = [
                    'Programming','Web Development','Mobile Development','Data Science','Machine Learning',
                    'AI','Database Systems','Networking','Cybersecurity','Software Engineering',
                    'Mathematics','Statistics','Physics','Chemistry','Biology',
                    'Business','Economics','Marketing','Finance','Entrepreneurship'
                ];
                foreach ($interests as $i): ?>
                    <label class="flex items-center space-x-2 text-sm">
                        <input type="checkbox" name="interests[]" value="<?= $i ?>"
                               class="rounded text-blue-600 focus:ring-blue-500">
                        <span class="text-gray-700 dark:text-gray-300"><?= $i ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- SUBMIT -->
        <div class="md:col-span-2">
            <button type="submit" id="btn"
                    class="w-full bg-blue-600 text-white py-3 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition flex items-center justify-center">
                <span id="txt">Create Account</span>
                <div id="spin" class="hidden ml-2 w-5 h-5 border-2 border-t-transparent border-white rounded-full animate-spin"></div>
            </button>
        </div>
    </form>

    <p class="text-center text-sm text-gray-600 dark:text-gray-400">
        Already have an account? <a href="login.php" class="text-blue-600 hover:text-blue-500">Sign in</a>
    </p>
</div>

<script>
feather.replace();

/* ---------- TOGGLE STUDENT / STAFF FIELDS ---------- */
document.querySelector('[name=user_type]').addEventListener('change', function () {
    const student = this.value === 'student';
    const staff   = this.value === 'staff';
    document.getElementById('student_fields').classList.toggle('hidden', !student);
    document.getElementById('staff_fields').classList.toggle('hidden', !staff);
});

/* ---------- FORM SUBMIT ---------- */
document.getElementById('regForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const btn  = document.getElementById('btn');
    const txt  = document.getElementById('txt');
    const spin = document.getElementById('spin');
    const msg  = document.getElementById('msg');

    btn.disabled = true;
    txt.textContent = 'Creating account...';
    spin.classList.remove('hidden');
    msg.classList.add('hidden');

    const fd = new FormData(this);
    const data = Object.fromEntries(fd.entries());
    data.interests = fd.getAll('interests[]');
    if (data.year_of_study) data.year_of_study = parseInt(data.year_of_study, 10);

    console.log('Sending to API:', data); // DEBUG

    try {
        // ROOT-RELATIVE PATH — WORKS FROM ANY PAGE
        const apiUrl = '/Uniconnect-TUK/api/auth.php?action=register';

        const res = await fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });

        const raw = await res.text();
        console.log('Status:', res.status);
        console.log('Raw Response:', raw);

        // Check if response is JSON
        if (!raw.trim().startsWith('{') && !raw.trim().startsWith('[')) {
            showError('Server sent HTML instead of JSON. Check path.');
            return;
        }

        let json;
        try {
            json = JSON.parse(raw);
        } catch (e) {
            showError('Invalid JSON: ' + raw.substring(0, 200));
            return;
        }

        if (json.success) {
            localStorage.setItem('csrf_token', json.data.csrf_token);
            location.href = 'app.php';
        } else {
            showError(json.error || 'Registration failed');
        }
    } catch (err) {
        console.error('Network error:', err);
        showError('Cannot reach server: ' + err.message);
    } finally {
        btn.disabled = false;
        txt.textContent = 'Create Account';
        spin.classList.add('hidden');
    }
});

/* ---------- SHOW ERROR ---------- */
function showError(text) {
    const msg = document.getElementById('msg');
    msg.innerHTML = `<i data-feather="alert-triangle" class="inline w-5 h-5 mr-2"></i>${text}`;
    msg.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg flex items-center';
    msg.classList.remove('hidden');
    feather.replace();
}
</script>
</body>
</html>