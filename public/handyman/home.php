    <?php
    session_start();

    if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'handyman') {
        header('Location: ../login.php');
        exit();
    }

    require_once '../../config/database.php';

    $userId = $_SESSION['user_id'];
    $userName = $_SESSION['user_name'];

    // Get handyman profile data
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT skills, bio, hourly_rate, rating, completed_jobs FROM handyman_profiles WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $profile = $result->fetch_assoc();
    $conn->close();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dashboard - TaskConnect</title>
        <link rel="stylesheet" href="../assets/css/style.css">
        <link rel="stylesheet" href="../assets/css/handyman.css">
    </head>
    <body>
        <!-- nav -->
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
                        <a href="home.php" class="nav-link active" style="text-decoration: none;">
                            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                            </svg>
                            <span>Dashboard</span>
                        </a>
                        <a href="jobs.php" class="nav-link" style="text-decoration: none;">
                            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                            <span>Browse Jobs</span>
                        </a>
                        <a href="proposals.php" class="nav-link" style="text-decoration: none;">
                            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Proposals</span>
                            <span class="nav-badge" id="notifBadge" style="display:none;"></span>
                        </a>
                        <a href="active.php" class="nav-link" style="text-decoration: none;">
                            <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                            <span>Active Jobs</span>
                        </a>
                    </div>

                    <div class="nav-user">
                        <div class="user-info">
                            <div class="user-avatar"><?php echo strtoupper(substr($userName, 0, 1)); ?></div>
                            <div class="user-details">
                                <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                                <div class="user-role">Handyman</div>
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

        <!-- Hero  -->
        <div class="hero-section">
            <div class="container">
                <div class="hero-content">
                    <h1 class="hero-title">Welcome back, <?php echo htmlspecialchars(explode(' ', $userName)[0]); ?>! 👋</h1>
                    <p class="hero-subtitle">Here's what's happening with your jobs today</p>
                </div>
            </div>
        </div>

        <!-- Main  -->
        <div class="container">
            <!-- Stats  -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon stat-icon-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo $profile['completed_jobs']; ?></div>
                        <div class="stat-label">Completed Jobs</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-warning">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value"><?php echo number_format($profile['rating'], 1); ?></div>
                        <div class="stat-label">Average Rating</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-success">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value">€<?php echo number_format($profile['hourly_rate'], 0); ?></div>
                        <div class="stat-label">Hourly Rate</div>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon stat-icon-info">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <div class="stat-content">
                        <div class="stat-value" id="activeJobsCount">0</div>
                        <div class="stat-label">Active Jobs</div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="actions-section">
                <h2 class="section-title">Quick Actions</h2>
                <div class="action-cards">
                    <a href="jobs.php" style="text-decoration: none;" class="action-card action-card-primary">
                        <div class="action-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <div class="action-content">
                            <h3 class="action-title">Browse Jobs</h3>
                            <p class="action-description">Find new opportunities to bid on</p>
                        </div>
                        <svg class="action-arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>

                    <a href="proposals.php" style="text-decoration: none;" class="action-card action-card-secondary">
                        <div class="action-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div class="action-content">
                            <h3 class="action-title">My Proposals</h3>
                            <p class="action-description">Track your submitted bids</p>
                        </div>
                        <svg class="action-arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>

                    <a href="active.php" style="text-decoration: none;" class="action-card action-card-success">
                        <div class="action-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </div>
                        <div class="action-content">
                            <h3 class="action-title">Active Jobs</h3>
                            <p class="action-description">Manage ongoing work</p>
                        </div>
                        <svg class="action-arrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                        </svg>
                    </a>
                </div>
            </div>

            <!-- Profile Overview -->
            <div class="profile-section">
                <div class="profile-card">
                    <div class="profile-header">
                        <h2 class="section-title">Your Profile</h2>
                        <button class="btn-outline-small">Edit Profile</button>
                    </div>
                    <div class="profile-content">
                        <div class="profile-field">
                            <div class="field-label">Skills</div>
                            <div class="field-value"><?php echo htmlspecialchars($profile['skills']); ?></div>
                        </div>
                        <div class="profile-field">
                            <div class="field-label">About Me</div>
                            <div class="field-value"><?php echo htmlspecialchars($profile['bio']); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Opportunities -->
            <div class="opportunities-section">
                <div class="section-header">
                    <h2 class="section-title">Recent Opportunities</h2>
                    <a href="jobs.php" style="text-decoration:none;" class="section-link">View all →</a>
                </div>
                <div id="recentJobsContainer">
                    <div class="loading-state">
                        <div class="spinner"></div>
                        <p>Loading opportunities...</p>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // nav toggle 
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

            
            async function loadRecentJobs() {
                try {
                    const response = await fetch('../../api/jobs/my_jobs.php');
                    const data = await response.json();
                    
                    if (data.success) {
                        const openJobs = data.jobs.filter(j => j.status === 'open' && j.my_proposal_count === 0);
                        const activeJobs = data.jobs.filter(j => j.assigned_handyman_id == <?php echo $userId; ?>);
                        
                        document.getElementById('activeJobsCount').textContent = activeJobs.length;
                        displayRecentJobs(openJobs.slice(0, 3));
                    } else {
                        showEmptyState();
                    }
                } catch (error) {
                    showEmptyState();
                }
            }

            function displayRecentJobs(jobs) {
                const container = document.getElementById('recentJobsContainer');
                
                if (jobs.length === 0) {
                    showEmptyState();
                    return;
                }

                container.innerHTML = `
                    <div class="jobs-grid">
                        ${jobs.map(job => `
                            <div class="opportunity-card">
                                <div class="opportunity-header">
                                    <h3 class="opportunity-title">${job.title}</h3>
                                    <span class="opportunity-badge">${job.category}</span>
                                </div>
                                <p class="opportunity-description">${job.description.substring(0, 120)}${job.description.length > 120 ? '...' : ''}</p>
                                <div class="opportunity-footer">
                                    <div class="opportunity-meta">
                                        ${job.budget > 0 ? `<span class="meta-item">€${parseFloat(job.budget).toFixed(0)} budget</span>` : ''}
                                        <span class="meta-item">${getTimeAgo(job.created_at)}</span>
                                    </div>
                                    <a href="jobs.php" style="text-decoration: none " class="btn-text">View Details →</a>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                `;
            }

            function showEmptyState() {
                document.getElementById('recentJobsContainer').innerHTML = `
                    <div class="empty-state-card">
                        <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                        </svg>
                        <h3>No new opportunities</h3>
                        <p>Check back later for new job postings</p>
                    </div>
                `;
            }

            function getTimeAgo(dateString) {
                const date = new Date(dateString);
                const now = new Date();
                const seconds = Math.floor((now - date) / 1000);
                
                if (seconds < 60) return 'just now';
                if (seconds < 3600) return Math.floor(seconds / 60) + 'm ago';
                if (seconds < 86400) return Math.floor(seconds / 3600) + 'h ago';
                if (seconds < 604800) return Math.floor(seconds / 86400) + 'd ago';
                return date.toLocaleDateString();
            }

            async function loadNotifications() {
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

            loadRecentJobs();
            loadNotifications();
            setInterval(loadNotifications, 30000);
        </script>
    </body>
    </html>