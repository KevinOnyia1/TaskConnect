<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    header('Location: ../login.php');
    exit();
}

$userName = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - TaskConnect</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <link rel="stylesheet" href="../assets/css/customer.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
</head>
<body>
    <!-- Nav -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="home.php" class="nav-brand">
                
            <span class="brand-text"><span style="color:#3b82f6">Task</span>Connect</span>
            </a>

            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
                <span class="hamburger"></span>
            </button>

            <div class="nav-menu" id="navMenu">
                <div class="nav-links">
                    <a href="home.php" class="nav-link active">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="create.php" class="nav-link">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span>Post Job</span>
                    </a>
                    <a href="requests.php" class="nav-link">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <span>My Requests</span>
                        <span class="nav-badge" id="notifBadge" style="display:none;"></span>
                    </a>
                </div>

                <div class="nav-user">
                    <div class="user-info">
                        <div class="user-avatar"><?php echo strtoupper(substr($userName, 0, 1)); ?></div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                            <div class="user-role">Customer</div>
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

    <!-- Hero -->
    <div class="hero-section">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Welcome back, <?php echo htmlspecialchars(explode(' ', $userName)[0]); ?>! 👋</h1>
                <p class="hero-subtitle">Your one-stop marketplace for home services</p>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div id="app" class="container">
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-icon-primary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value">{{ stats.total }}</div>
                    <div class="stat-label">Total Requests</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-icon-info">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value">{{ stats.open }}</div>
                    <div class="stat-label">Open Requests</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon stat-icon-success">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="stat-content">
                    <div class="stat-value">{{ stats.completed }}</div>
                    <div class="stat-label">Completed Jobs</div>
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="actions-section">
            <h2 class="section-title">Quick Actions</h2>
            <div class="action-cards">
                <a href="create.php" class="action-card action-card-primary">
                    <div class="action-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </div>
                    <div class="action-content">
                        <h3 class="action-title">Post New Job</h3>
                        <p class="action-description">Create a job request and receive proposals</p>
                    </div>
                    <svg class="action-arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>

                <a href="requests.php" class="action-card action-card-secondary">
                    <div class="action-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </div>
                    <div class="action-content">
                        <h3 class="action-title">My Requests</h3>
                        <p class="action-description">View and manage your job requests</p>
                    </div>
                    <svg class="action-arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="recent-activity-section">
            <div class="section-header">
                <h2 class="section-title">Recent Activity</h2>
                <a href="requests.php" class="section-link">View all →</a>
            </div>
            
            <div v-if="loading" class="loading-state">
                <div class="spinner"></div>
                <p>Loading recent activity...</p>
            </div>
            
            <div v-else-if="recentActivity.length === 0" class="empty-state-card">
                <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
                <h3>No recent activity</h3>
                <p>Post your first job request to get started!</p>
            </div>
            
            <div v-else class="activity-list">
                <div v-for="job in recentActivity" :key="job.id" class="activity-card">
                    <div class="activity-header">
                        <h3 class="activity-title">{{ job.title }}</h3>
                        <span class="status-badge" :class="`status-${job.status.replace('_', '-')}`">
                            {{ job.status.replace('_', ' ') }}
                        </span>
                    </div>
                    <p class="activity-description">{{ job.description.substring(0, 100) }}{{ job.description.length > 100 ? '...' : '' }}</p>
                    <div class="activity-meta">
                        <span class="meta-item">
                            <svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            {{ getTimeAgo(job.created_at) }}
                        </span>
                        <span class="meta-item">
                            <svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                            </svg>
                            {{ job.category }}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        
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

        
        const { createApp } = Vue;

        createApp({
            data() {
                return {
                    stats: {
                        total: 0,
                        open: 0,
                        completed: 0
                    },
                    recentActivity: [],
                    loading: true
                };
            },
            methods: {
                async loadStats() {
                    this.loading = true;
                    try {
                        const response = await fetch('../../api/jobs/my_requests.php');
                        const data = await response.json();
                        
                        if (data.success) {
                            const jobs = data.jobs;
                            this.stats.total = jobs.length;
                            this.stats.open = jobs.filter(j => j.status === 'open').length;
                            this.stats.completed = jobs.filter(j => j.status === 'completed').length;
                            
                            this.recentActivity = jobs.slice(0, 3);
                        }
                    } catch (error) {
                        console.error('Failed to load stats:', error);
                    } finally {
                        this.loading = false;
                    }
                },
                getTimeAgo(dateString) {
                    const date = new Date(dateString);
                    const now = new Date();
                    const seconds = Math.floor((now - date) / 1000);
                    
                    if (seconds < 60) return 'just now';
                    if (seconds < 3600) return Math.floor(seconds / 60) + 'm ago';
                    if (seconds < 86400) return Math.floor(seconds / 3600) + 'h ago';
                    if (seconds < 604800) return Math.floor(seconds / 86400) + 'd ago';
                    return date.toLocaleDateString();
                },
                async loadNotifications() {
                    try {
                        const response = await fetch('../../api/jobs/get_notifications.php');
                        const data = await response.json();
                        
                        if (data.success && data.notifications.count > 0) {
                            const badge = document.getElementById('notifBadge');
                            badge.textContent = data.notifications.count;
                            badge.style.display = 'inline-flex';
                        }
                    } catch (error) {
                        console.error('Failed to load notifications');
                    }
                }
            },
            mounted() {
                this.loadStats();
                this.loadNotifications();
                
                setInterval(() => {
                    this.loadNotifications();
                }, 30000);
            }
        }).mount('#app');
    </script>
</body>
</html> 