<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: app.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UniConnect TUK - Collaborative Learning Platform</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <i data-feather="book-open" class="h-8 w-8 text-blue-600"></i>
                        <span class="ml-2 text-xl font-bold text-blue-600">UniConnect TUK</span>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="login.php" class="text-gray-700 hover:text-blue-600 px-3 py-2 text-sm font-medium">Login</a>
                    <a href="register.php" class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-blue-700">Register</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="bg-gradient-to-r from-blue-600 to-purple-600 text-white py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-4xl md:text-6xl font-bold mb-6">Connect. Collaborate. Succeed.</h1>
            <p class="text-xl md:text-2xl mb-8 max-w-3xl mx-auto">
                The premier collaborative platform for students and staff of the Technical University of Kenya.
            </p>
            <div class="space-x-4">
                <a href="register.php" class="bg-white text-blue-600 px-8 py-3 rounded-lg font-bold text-lg hover:bg-gray-100">
                    Get Started
                </a>
                <a href="login.php" class="border-2 border-white text-white px-8 py-3 rounded-lg font-bold text-lg hover:bg-white/10">
                    Sign In
                </a>
            </div>
        </div>
    </div>

    <!-- Features -->
    <div class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">Platform Features</h2>
                <p class="text-lg text-gray-600">Everything you need for collaborative learning</p>
            </div>
            
            <div class="grid grid-cols
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center p-6">
                    <div class="bg-blue-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-feather="users" class="h-8 w-8 text-blue-600"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Study Pools</h3>
                    <p class="text-gray-600">Create or join study groups for collaborative learning and knowledge sharing.</p>
                </div>
                
                <div class="text-center p-6">
                    <div class="bg-green-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-feather="message-circle" class="h-8 w-8 text-green-600"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Academic Consultations</h3>
                    <p class="text-gray-600">Get help from academic staff and schedule one-on-one consultations.</p>
                </div>
                
                <div class="text-center p-6">
                    <div class="bg-purple-100 w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i data-feather="calendar" class="h-8 w-8 text-purple-600"></i>
                    </div>
                    <h3 class="text-xl font-semibold mb-2">Real-time Collaboration</h3>
                    <p class="text-gray-600">Interactive features for seamless communication and scheduling.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- How It Works -->
    <div class="py-16 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12">
                <h2 class="text-3xl font-bold text-gray-900 mb-4">How It Works</h2>
                <p class="text-lg text-gray-600">Get started in three simple steps</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="bg-blue-600 text-white w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4 text-xl font-bold">1</div>
                    <h3 class="text-xl font-semibold mb-2">Create Account</h3>
                    <p class="text-gray-600">Register as a student or staff member with your TUK credentials.</p>
                </div>
                
                <div class="text-center">
                    <div class="bg-blue-600 text-white w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4 text-xl font-bold">2</div>
                    <h3 class="text-xl font-semibold mb-2">Join or Create</h3>
                    <p class="text-gray-600">Participate in existing study pools or create your own.</p>
                </div>
                
                <div class="text-center">
                    <div class="bg-blue-600 text-white w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-4 text-xl font-bold">3</div>
                    <h3 class="text-xl font-semibold mb-2">Collaborate</h3>
                    <p class="text-gray-600">Engage with peers and staff for academic success.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="py-16 bg-blue-600 text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <div class="text-4xl font-bold mb-2" id="usersCount">1000+</div>
                    <div class="text-blue-200">Active Users</div>
                </div>
                <div>
                    <div class="text-4xl font-bold mb-2" id="poolsCount">200+</div>
                    <div class="text-blue-200">Study Pools</div>
                </div>
                <div>
                    <div class="text-4xl font-bold mb-2" id="consultationsCount">500+</div>
                    <div class="text-blue-200">Consultations</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <div class="flex items-center mb-4">
                        <i data-feather="book-open" class="h-6 w-6 text-blue-400"></i>
                        <span class="ml-2 text-xl font-bold">UniConnect TUK</span>
                    </div>
                    <p class="text-gray-400">The collaborative learning platform for the Technical University of Kenya community.</p>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-4">Quick Links</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li><a href="login.php" class="hover:text-white">Login</a></li>
                        <li><a href="register.php" class="hover:text-white">Register</a></li>
                        <li><a href="#" class="hover:text-white">About</a></li>
                        <li><a href="#" class="hover:text-white">Contact</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="text-lg font-semibold mb-4">Contact Info</h4>
                    <div class="text-gray-400 space-y-2">
                        <div class="flex items-center">
                            <i data-feather="map-pin" class="h-4 w-4 mr-2"></i>
                            <span>Technical University of Kenya</span>
                        </div>
                        <div class="flex items-center">
                            <i data-feather="mail" class="h-4 w-4 mr-2"></i>
                            <span>support@uniconnect.tuk.ac.ke</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2024 UniConnect TUK. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        feather.replace();
        
        // Animate stats counters
        function animateCounter(element, target) {
            let current = 0;
            const increment = target / 50;
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    element.textContent = target + '+';
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current) + '+';
                }
            }, 50);
        }
        
        // Start animations when page loads
        document.addEventListener('DOMContentLoaded', function() {
            animateCounter(document.getElementById('usersCount'), 1000);
            animateCounter(document.getElementById('poolsCount'), 200);
            animateCounter(document.getElementById('consultationsCount'), 500);
        });
    </script>
</body>
</html>            