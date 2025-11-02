<?php
// This script handles dark mode functionality across admin pages

// Add dark mode CSS and JS. Should be included after session check in admin pages.
?>
<script>
// Check and apply dark mode on page load
document.addEventListener('DOMContentLoaded', function() {
    if (localStorage.getItem('adminDarkMode') === 'true') {
        document.documentElement.classList.add('dark');
    }
});

// Function to toggle dark mode
function toggleAdminDarkMode() {
    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('adminDarkMode', isDark);
    
    // Update the icon
    const moonIcon = document.getElementById('darkModeIcon');
    if (moonIcon) {
        moonIcon.setAttribute('data-feather', isDark ? 'sun' : 'moon');
        feather.replace();
    }
}
</script>

<style>
/* Dark mode overrides for Tailwind classes */
.dark body {
    background-color: #111827;
    color: #e5e7eb;
}

.dark .bg-white {
    background-color: #1f2937;
}

.dark .bg-gray-50 {
    background-color: #374151;
}

.dark .bg-gray-100 {
    background-color: #1f2937;
}

.dark .text-gray-900 {
    color: #f9fafb;
}

.dark .text-gray-700 {
    color: #d1d5db;
}

.dark .text-gray-600 {
    color: #9ca3af;
}

.dark .text-gray-500 {
    color: #6b7280;
}

.dark .border-gray-200 {
    border-color: #374151;
}

.dark .border-b {
    border-color: #374151;
}

.dark .shadow,
.dark .shadow-sm {
    --tw-shadow-color: rgba(0, 0, 0, 0.5);
}

.dark .divide-gray-200 > * + * {
    border-color: #374151;
}

/* Table specific dark mode */
.dark .bg-white.divide-y.divide-gray-200 > * + * {
    border-color: #374151;
}
</style>