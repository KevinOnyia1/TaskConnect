<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$handymanId = intval($_GET['id'] ?? 0);

if (empty($handymanId)) {
    header('Location: home.php');
    exit();
}

require_once '../../config/database.php';

$conn = getDBConnection();

// Get handyman details
$stmt = $conn->prepare("
    SELECT 
        u.name,
        u.email,
        u.created_at,
        hp.skills,
        hp.bio,
        hp.hourly_rate,
        hp.rating,
        hp.completed_jobs
    FROM users u
    INNER JOIN handyman_profiles hp ON u.id = hp.user_id
    WHERE u.id = ? AND u.user_type = 'handyman'
");
$stmt->bind_param("i", $handymanId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: home.php');
    exit();
}

$handyman = $result->fetch_assoc();

// Get completed jobs for this handyman
$stmt = $conn->prepare("
    SELECT 
        jr.title,
        jr.category,
        jr.created_at,
        u.name as customer_name
    FROM job_requests jr
    INNER JOIN users u ON jr.customer_id = u.id
    WHERE jr.assigned_handyman_id = ? AND jr.status = 'completed'
    ORDER BY jr.created_at DESC
    LIMIT 10
");
$stmt->bind_param("i", $handymanId);
$stmt->execute();
$completedJobs = $stmt->get_result();

$conn->close();

$userName = $_SESSION['user_name'];
$userType = $_SESSION['user_type'];
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($handyman['name']); ?> - Profile</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <link rel="stylesheet" href="../assets/css/customer.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
</head>
<body>
    <!-- Responsive Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="<?php echo $userType === 'customer' ? 'home.php' : '../handyman/home.php'; ?>" class="nav-brand">
                <span class="brand-text"><span style="color:#3b82f6">Task</span>Connect</span>
            </a>

            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
                <span class="hamburger"></span>
            </button>

            <div class="nav-menu" id="navMenu">
                <div class="nav-links">
                    <a href="<?php echo $userType === 'customer' ? 'home.php' : '../handyman/home.php'; ?>" class="nav-link">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span>Go Back</span>
                    </a>
                </div>

                <div class="nav-user">
                    <div class="user-info">
                        <div class="user-avatar"><?php echo strtoupper(substr($userName, 0, 1)); ?></div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                            <div class="user-role"><?php echo ucfirst($userType); ?></div>
                        </div>
                    </div>
                    <a href="../logout.php" class="nav-logout">
                        <svg class="logout-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-section hero-section-compact">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Handyman Profile</h1>
                <p class="hero-subtitle">View professional details and reviews</p>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div id="app" class="container">
        <!-- Profile Header -->
        <div class="profile-header-card">
            <div class="profile-header-content">
                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($handyman['name']); ?></h1>
                    <p class="profile-subtitle">Professional Handyman</p>
                    <p class="member-since">
                        <svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: inline; vertical-align: middle;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        Member since <?php echo date('F Y', strtotime($handyman['created_at'])); ?>
                    </p>
                </div>
                <div class="profile-rating">
                    <div class="rating-value">
                        <?php echo number_format($handyman['rating'], 1); ?>⭐
                    </div>
                    <div class="rating-details">
                        {{ totalRatings }} rating{{ totalRatings !== 1 ? 's' : '' }}
                    </div>
                    <div class="rating-details">
                        <?php echo $handyman['completed_jobs']; ?> jobs completed
                    </div>
                </div>
            </div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-icon-success">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $handyman['completed_jobs']; ?></div>
                    <div class="stat-label">Completed Jobs</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-icon-primary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo number_format($handyman['rating'], 1); ?>⭐</div>
                    <div class="stat-label">Average Rating</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-icon-info">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value">€<?php echo number_format($handyman['hourly_rate'], 2); ?></div>
                    <div class="stat-label">Hourly Rate</div>
                </div>
            </div>
        </div>

        <!-- About Section -->
        <div class="section-card">
            <h2>About</h2>
            <p><strong>Skills:</strong> <?php echo htmlspecialchars($handyman['skills']); ?></p>
            <p style="margin-top: 1.25rem;"><strong>Bio:</strong></p>
            <p style="color: #6b7280; line-height: 1.8; margin-top: 0.5rem;">
                <?php echo nl2br(htmlspecialchars($handyman['bio'])); ?>
            </p>
        </div>

        <!-- Ratings & Reviews -->
        <div class="section-card">
            <h2>Customer Reviews</h2>
            
            <div v-if="loadingRatings" class="loading-state">
                <div class="spinner"></div>
                <p>Loading reviews...</p>
            </div>
            
            <div v-else-if="ratings.length === 0" class="empty-state-card">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                </svg>
                <h3>No reviews yet</h3>
                <p>This handyman hasn't received any reviews yet.</p>
            </div>
            
            <div v-else class="reviews-list">
                <div v-for="rating in ratings" :key="rating.created_at" class="review-card">
                    <div class="review-header">
                        <div>
                            <div class="review-author">{{ rating.customer_name }}</div>
                            <div class="review-rating">
                                {{ '⭐'.repeat(rating.rating) }}
                            </div>
                        </div>
                        <div class="review-date">
                            {{ getTimeAgo(rating.created_at) }}
                        </div>
                    </div>
                    <p class="review-job-info">
                        <strong>Job:</strong> {{ rating.job_title }} ({{ rating.job_category }})
                    </p>
                    <p v-if="rating.review" class="review-text">
                        {{ rating.review }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Work History -->
        <div class="section-card">
            <h2>Recent Completed Jobs</h2>
            <?php if ($completedJobs->num_rows > 0): ?>
                <div class="activity-list" style="margin-top: 1.5rem;">
                    <?php while ($job = $completedJobs->fetch_assoc()): ?>
                        <div class="activity-card">
                            <div class="activity-header">
                                <h3 class="activity-title"><?php echo htmlspecialchars($job['title']); ?></h3>
                                <span class="status-badge status-completed">COMPLETED</span>
                            </div>
                            <div class="activity-meta">
                                <span class="meta-item">
                                    <svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                    </svg>
                                    <?php echo htmlspecialchars($job['category']); ?>
                                </span>
                                <span class="meta-item">
                                    <svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <?php echo date('M Y', strtotime($job['created_at'])); ?>
                                </span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty-state-card" style="margin-top: 1.5rem;">
                    <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                    <h3>No completed jobs yet</h3>
                    <p>This handyman is new to the platform.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Contact -->
        <div class="contact-card">
            <h3>
                <svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: inline; vertical-align: middle; width: 20px; height: 20px; margin-right: 0.5rem;">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                Contact Information
            </h3>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($handyman['email']); ?></p>
            <p style="margin-top: 1rem; color: #065f46;">
                You can contact this handyman through the proposal system or directly via email.
            </p>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        const navToggle = document.getElementById('navToggle');
        const navMenu = document.getElementById('navMenu');
        
        navToggle.addEventListener('click', () => {
            navMenu.classList.toggle('active');
            navToggle.classList.toggle('active');
        });

        document.addEventListener('click', (e) => {
            if (!navToggle.contains(e.target) && !navMenu.contains(e.target)) {
                navMenu.classList.remove('active');
                navToggle.classList.remove('active');
            }
        });

        // Vue App
        const { createApp } = Vue;

        createApp({
            data() {
                return {
                    ratings: [],
                    loadingRatings: true,
                    totalRatings: 0,
                    handymanId: <?php echo $handymanId; ?>
                };
            },
            methods: {
                async loadRatings() {
                    this.loadingRatings = true;
                    try {
                        const response = await fetch(`../../api/jobs/get_ratings.php?handyman_id=${this.handymanId}`);
                        const data = await response.json();
                        
                        if (data.success) {
                            this.ratings = data.ratings;
                            this.totalRatings = data.total_ratings;
                        }
                    } catch (error) {
                        console.error('Failed to load ratings:', error);
                    } finally {
                        this.loadingRatings = false;
                    }
                },
                getTimeAgo(dateString) {
                    const date = new Date(dateString);
                    const now = new Date();
                    const seconds = Math.floor((now - date) / 1000);
                    
                    if (seconds < 60) return 'just now';
                    if (seconds < 3600) return Math.floor(seconds / 60) + ' min ago';
                    if (seconds < 86400) return Math.floor(seconds / 3600) + ' hours ago';
                    if (seconds < 604800) return Math.floor(seconds / 86400) + ' days ago';
                    return date.toLocaleDateString();
                }
            },
            mounted() {
                this.loadRatings();
            }
        }).mount('#app');
    </script>
</body>
</html>