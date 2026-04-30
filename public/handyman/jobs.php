<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'handyman') {
    header('Location: ../login.php'); exit();
}
require_once '../../config/database.php';
$userId   = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT hourly_rate FROM handyman_profiles WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$conn->close();
$defaultRate = floatval($profile['hourly_rate'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Jobs - TaskConnect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/handyman.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <style>
        /* ── Image strip on job card ── */
        .job-images-strip {
            display: flex;
            gap: 6px;
            margin-top: 0.875rem;
            overflow-x: auto;
            padding-bottom: 2px;
        }
        .job-img-thumb {
            width: 72px;
            height: 72px;
            border-radius: 7px;
            object-fit: cover;
            flex-shrink: 0;
            border: 1.5px solid #e5e7eb;
            cursor: pointer;
            transition: transform 0.15s, border-color 0.15s;
        }
        .job-img-thumb:hover { transform: scale(1.06); border-color: #2F8F4E; }
        .job-img-more {
            width: 72px; height: 72px;
            border-radius: 7px;
            background: #f3f4f6;
            border: 1.5px dashed #d1d5db;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.8125rem; font-weight: 700; color: #6b7280;
            flex-shrink: 0; cursor: pointer;
        }
        .job-img-more:hover { background: #e5e7eb; }

        /* ── Modal image gallery ── */
        .modal-img-section { margin-bottom: 1.25rem; }
        .modal-img-label {
            font-size: 0.8125rem; font-weight: 700; color: #6b7280;
            text-transform: uppercase; letter-spacing: .05em; margin-bottom: 0.5rem;
            display: flex; align-items: center; gap: 5px;
        }
        .modal-img-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(88px, 1fr));
            gap: 6px;
        }
        .modal-img-thumb {
            aspect-ratio: 1; border-radius: 8px; object-fit: cover; width: 100%;
            border: 1.5px solid #e5e7eb; cursor: pointer;
            transition: transform 0.15s, border-color 0.15s;
        }
        .modal-img-thumb:hover { transform: scale(1.04); border-color: #2F8F4E; }

        /* ── Lightbox ── */
        .lightbox {
            position: fixed; inset: 0; background: rgba(0,0,0,0.92);
            z-index: 3000; display: flex; align-items: center; justify-content: center;
            padding: 1rem;
        }
        .lightbox img {
            max-width: 90vw; max-height: 85vh;
            border-radius: 8px; object-fit: contain; display: block;
        }
        .lb-close {
            position: absolute; top: 1rem; right: 1rem;
            width: 40px; height: 40px; border-radius: 50%;
            background: rgba(255,255,255,.15); border: none; color: #fff;
            font-size: 1.25rem; cursor: pointer; display: flex;
            align-items: center; justify-content: center;
            transition: background 0.15s;
        }
        .lb-close:hover { background: rgba(255,255,255,.3); }
        .lb-nav {
            position: absolute; top: 50%; transform: translateY(-50%);
            width: 44px; height: 44px; border-radius: 50%;
            background: rgba(255,255,255,.15); border: none; color: #fff;
            font-size: 1.5rem; cursor: pointer; display: flex;
            align-items: center; justify-content: center;
            transition: background 0.15s;
        }
        .lb-nav:hover { background: rgba(255,255,255,.3); }
        .lb-prev { left: 1rem; }
        .lb-next { right: 1rem; }
        .lb-counter {
            position: absolute; bottom: 1rem; left: 50%;
            transform: translateX(-50%);
            color: rgba(255,255,255,.65); font-size: 0.875rem;
        }

        /* ── Proposal form elements ── */
        .rate-row {
            display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;
            margin-bottom: 1rem;
        }
        .rate-group label {
            display: block; font-size: 0.875rem; font-weight: 600;
            color: #374151; margin-bottom: 5px;
        }
        .rate-wrap {
            display: flex; align-items: center;
            border: 1.5px solid #d1d5db; border-radius: 8px; overflow: hidden;
            transition: border-color 0.15s;
        }
        .rate-wrap:focus-within { border-color: #2F8F4E; }
        .rate-pre, .rate-suf {
            padding: 8px 10px; background: #f9fafb;
            color: #6b7280; font-size: 0.875rem; font-weight: 600;
            white-space: nowrap; border: none; flex-shrink: 0;
        }
        .rate-inp {
            flex: 1; border: none; padding: 8px 8px;
            font-size: 0.9375rem; font-family: inherit;
            min-width: 0; outline: none; background: #fff;
        }
        .total-box {
            background: linear-gradient(135deg,#f0fdf4,#dcfce7);
            border: 1.5px solid #86efac; border-radius: 10px;
            padding: 0.875rem 1.25rem;
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 1rem;
        }
        .total-label { font-size: 0.875rem; font-weight: 600; color: #166534; }
        .total-val   { font-size: 1.375rem; font-weight: 800; color: #166534; }
        .over-budget {
            background: #fffbeb; border: 1px solid #fcd34d;
            border-radius: 8px; padding: 0.625rem 1rem;
            font-size: 0.8125rem; color: #92400e; margin-bottom: 1rem;
            display: flex; align-items: center; gap: 6px;
        }
        .over-budget svg { flex-shrink: 0; width: 16px; height: 16px; }
    </style>
</head>
<body>

<!-- ── Navbar ── -->
<nav class="navbar">
    <div class="nav-container">
        <a href="home.php" class="nav-brand">
            <span class="brand-text"><span style="color:#3b82f6">Task</span>Connect</span>
        </a>
        <button class="nav-toggle" id="navToggle"><span class="hamburger"></span></button>
        <div class="nav-menu" id="navMenu">
            <div class="nav-links">
                <a href="home.php"      class="nav-link" style="text-decoration:none;">
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Dashboard</span>
                </a>
                <a href="jobs.php"      class="nav-link active" style="text-decoration:none;">
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <span>Browse Jobs</span>
                </a>
                <a href="proposals.php" class="nav-link" style="text-decoration:none;">
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Proposals</span>
                    <span class="nav-badge" id="notifBadge" style="display:none;"></span>
                </a>
                <a href="active.php"    class="nav-link" style="text-decoration:none;">
                    <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>Active Jobs</span>
                </a>
            </div>
            <div class="nav-user">
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($userName,0,1)); ?></div>
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                        <div class="user-role">Handyman</div>
                    </div>
                </div>
                <a href="../logout.php" class="nav-logout">
                    <svg class="logout-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    Logout
                </a>
            </div>
        </div>
    </div>
</nav>

<!-- ── Hero ── -->
<div class="hero-section hero-section-compact">
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title">Browse Available Jobs</h1>
            <p class="hero-subtitle">Find opportunities that match your skills and submit proposals</p>
        </div>
    </div>
</div>

<!-- ── App ── -->
<div id="app" class="container">

    <!-- Search & filter -->
    <div class="filter-section">
        <div class="search-wrapper">
            <svg class="search-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input v-model="search" type="text" class="search-input-modern" placeholder="Search jobs by title, description or location...">
        </div>
        <div class="filter-row">
            <select v-model="catFilter" class="filter-select">
                <option value="">All Categories</option>
                <option v-for="c in categories" :key="c.id" :value="c.name">{{ c.icon }} {{ c.name }}</option>
            </select>
            <div class="results-count">{{ filtered.length }} {{ filtered.length === 1 ? 'job' : 'jobs' }} found</div>
        </div>
    </div>

    <!-- Alert -->
    <div v-if="msg" class="alert" :class="msg.t==='s'?'alert-success':'alert-error'">{{ msg.text }}</div>

    <!-- Loading -->
    <div v-if="loading" class="loading-state">
        <div class="spinner"></div>
        <p>Loading available jobs...</p>
    </div>

    <!-- Empty -->
    <div v-else-if="filtered.length===0" class="empty-state-card">
        <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <h3>No matching jobs</h3>
        <p>Try a different search or category filter</p>
    </div>

    <!-- Jobs grid -->
    <div v-else class="jobs-list">
        <div v-for="job in filtered" :key="job.id" class="job-card-enhanced">

            <div class="job-card-header">
                <div class="job-card-title-section">
                    <h3 class="job-card-title">{{ job.title }}</h3>
                    <span class="category-badge">{{ job.category_icon || '📋' }} {{ job.category }}</span>
                </div>
                <div class="job-card-meta">
                    <span class="meta-item">
                        <svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ timeAgo(job.created_at) }}
                    </span>
                    <span v-if="job.location" class="meta-item">
                        <svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        {{ job.location }}
                    </span>
                </div>
            </div>

            <div class="job-card-body">
                <p class="job-description-text">{{ job.description }}</p>
                <div class="job-details-grid">
                    <div class="detail-item">
                        <span class="detail-label">Customer</span>
                        <span class="detail-value">{{ job.customer_name }}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Budget</span>
                        <span v-if="job.budget > 0" class="detail-value budget-value">€{{ parseFloat(job.budget).toFixed(2) }}</span>
                        <span v-else class="detail-value detail-muted">Open to proposals</span>
                    </div>
                </div>

                <!-- ── Image thumbnails on card ── -->
                <div v-if="job.images && job.images.length" class="job-images-strip">
                    <img v-for="(img, idx) in job.images.slice(0,4)" :key="img.id"
                        :src="img.url" :alt="img.original_name"
                        class="job-img-thumb"
                        @click="openLightbox(job.images, idx)">
                    <div v-if="job.images.length > 4" class="job-img-more"
                        @click="openLightbox(job.images, 4)">
                        +{{ job.images.length - 4 }}
                    </div>
                </div>
            </div>

            <div class="job-card-footer">
                <span v-if="job.my_proposal_count > 0" class="btn-submitted">
                    <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Proposal Submitted
                </span>
                <button v-else class="btn-submit-proposal" @click="openModal(job)">
                    <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Submit Proposal
                </button>
            </div>
        </div>
    </div>

    <!-- ══ PROPOSAL MODAL ══ -->
    <div v-if="modal.open" class="modal-overlay" @click.self="closeModal">
        <div class="modal-container">
            <div class="modal-header">
                <h2 class="modal-title">Submit Proposal</h2>
                <button class="modal-close" @click="closeModal">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="modal-body">

                <!-- Job context -->
                <div class="modal-job-title">
                    <svg class="title-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    {{ modal.job && modal.job.title }}
                </div>

                <!-- ── Customer photos in modal ── -->
                <div v-if="modal.loadingImgs" style="font-size:0.8125rem;color:#9ca3af;margin-bottom:1rem;">
                    Loading customer photos...
                </div>
                <div v-else-if="modal.images && modal.images.length" class="modal-img-section">
                    <div class="modal-img-label">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Customer Photos ({{ modal.images.length }}) — click to enlarge
                    </div>
                    <div class="modal-img-grid">
                        <img v-for="(img, idx) in modal.images" :key="img.id"
                            :src="img.url" :alt="img.original_name"
                            class="modal-img-thumb"
                            @click="openLightbox(modal.images, idx)">
                    </div>
                </div>

                <form @submit.prevent="submitProposal">
                    <!-- Message -->
                    <div class="form-group">
                        <label class="form-label">Your Proposal Message *</label>
                        <textarea v-model="modal.message" class="form-textarea" required rows="5"
                            placeholder="Describe your approach, relevant experience, and any questions you have about the job."></textarea>
                    </div>

                    <!-- Rate + Hours side by side -->
                    <div class="rate-row">
                        <div class="rate-group">
                            <label>Your Rate (€/hr) *</label>
                            <div class="rate-wrap">
                                <span class="rate-pre">€</span>
                                <input v-model.number="modal.rate" type="number" class="rate-inp" step="0.01" min="0.01" required>
                                <span class="rate-suf">/hr</span>
                            </div>
                        </div>
                        <div class="rate-group">
                            <label>Estimated Hours *</label>
                            <div class="rate-wrap">
                                <input v-model.number="modal.hours" type="number" class="rate-inp" step="0.5" min="0.5" required placeholder="e.g. 3">
                                <span class="rate-suf">hrs</span>
                            </div>
                        </div>
                    </div>

                    <!-- Live estimated total -->
                    <div v-if="modal.rate > 0 && modal.hours > 0" class="total-box">
                        <span class="total-label">Estimated Total for Customer</span>
                        <span class="total-val">€{{ (modal.rate * modal.hours).toFixed(2) }}</span>
                    </div>

                    <!-- Over-budget warning -->
                    <div v-if="isOverBudget" class="over-budget">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Your estimate (€{{ (modal.rate * modal.hours).toFixed(2) }}) exceeds the customer's budget of €{{ parseFloat(modal.job.budget).toFixed(2) }}. You can still submit.
                    </div>

                    <!-- Actions -->
                    <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:0.75rem;border-top:1px solid #f3f4f6;">
                        <button type="button" @click="closeModal"
                            style="padding:8px 18px;background:#f3f4f6;color:#374151;border:1px solid #d1d5db;border-radius:6px;font-size:14px;cursor:pointer;">
                            Cancel
                        </button>
                        <button type="submit" :disabled="submitting"
                            style="display:flex;align-items:center;gap:6px;padding:8px 20px;background:#16a34a;color:#fff;border:none;border-radius:6px;font-size:14px;font-weight:600;cursor:pointer;"
                            :style="submitting?'opacity:0.65;cursor:not-allowed;':''">
                            <span v-if="submitting" class="spinner-small"></span>
                            {{ submitting ? 'Submitting...' : 'Submit Proposal' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ══ LIGHTBOX ══ -->
    <div v-if="lb.open" class="lightbox" @click.self="closeLb()">
        <button class="lb-close" @click="closeLb()">✕</button>
        <button v-if="lb.imgs.length>1" class="lb-nav lb-prev" @click="lbStep(-1)">‹</button>
        <img :src="lb.imgs[lb.idx].url" :alt="lb.imgs[lb.idx].original_name">
        <button v-if="lb.imgs.length>1" class="lb-nav lb-next" @click="lbStep(1)">›</button>
        <div v-if="lb.imgs.length>1" class="lb-counter">{{ lb.idx+1 }} / {{ lb.imgs.length }}</div>
    </div>

</div><!-- /app -->

<script>
document.getElementById('navToggle').addEventListener('click', () => {
    document.getElementById('navMenu').classList.toggle('active');
});

const { createApp } = Vue;
createApp({
    data() {
        return {
            allJobs:    [],
            categories: [],
            search:     '',
            catFilter:  '',
            loading:    true,
            submitting: false,
            msg:        null,
            defaultRate: <?php echo $defaultRate; ?>,
            modal: { open:false, job:null, message:'', rate:<?php echo $defaultRate; ?>, hours:'', images:[], loadingImgs:false },
            lb:    { open:false, imgs:[], idx:0 },
        };
    },
    computed: {
        filtered() {
            let jobs = this.allJobs;
            if (this.search) {
                const t = this.search.toLowerCase();
                jobs = jobs.filter(j =>
                    j.title.toLowerCase().includes(t) ||
                    j.description.toLowerCase().includes(t) ||
                    (j.location||'').toLowerCase().includes(t) ||
                    j.customer_name.toLowerCase().includes(t)
                );
            }
            if (this.catFilter) jobs = jobs.filter(j => j.category === this.catFilter);
            return jobs;
        },
        isOverBudget() {
            return this.modal.job && this.modal.job.budget > 0
                && this.modal.rate > 0 && this.modal.hours > 0
                && (this.modal.rate * this.modal.hours) > parseFloat(this.modal.job.budget);
        }
    },
    methods: {
        async loadCategories() {
            try {
                const r = await fetch('../../api/services/get_services.php');
                const d = await r.json();
                if (d.success) this.categories = d.categories;
            } catch(e) {}
        },

        async loadJobs() {
            this.loading = true;
            try {
                const r    = await fetch('../../api/jobs/my_jobs.php');
                const text = await r.text();
                let d;
                try { d = JSON.parse(text); }
                catch(e) { console.error('Parse error:', text.substring(0,200)); return; }

                if (d.success) {
                    const open = d.jobs.filter(j => j.status === 'open');
                    // Fetch images for all open jobs in parallel
                    this.allJobs = await Promise.all(open.map(async job => {
                        job.images = await this.fetchImgs(job.id);
                        return job;
                    }));
                }
            } catch(e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        },

        async fetchImgs(jobId) {
            try {
                const r = await fetch(`../../api/jobs/get_job_images.php?job_id=${jobId}`);
                const d = await r.json();
                return d.success ? d.images : [];
            } catch(e) { return []; }
        },

        async openModal(job) {
            this.modal = {
                open:        true,
                job,
                message:     '',
                rate:        this.defaultRate,
                hours:       '',
                images:      job.images || [],
                loadingImgs: false,
            };
            // If not yet loaded, fetch now
            if (!this.modal.images.length) {
                this.modal.loadingImgs = true;
                this.modal.images      = await this.fetchImgs(job.id);
                this.modal.loadingImgs = false;
            }
            document.body.style.overflow = 'hidden';
        },

        closeModal() { 
            this.modal.open = false;
            document.body.style.overflow = '';
        },

        async submitProposal() {
            this.submitting = true;
            try {
                const fd = new FormData();
                fd.append('job_request_id',  this.modal.job.id);
                fd.append('proposal_message', this.modal.message);
                fd.append('proposed_rate',    this.modal.rate);
                fd.append('estimated_hours',  this.modal.hours);

                const r    = await fetch('../../api/jobs/submit_proposal.php', { method:'POST', body:fd });
                const text = await r.text();
                let d;
                try { d = JSON.parse(text); }
                catch(e) { this.showMsg('e','Server error: '+text.substring(0,100)); return; }

                if (d.success) {
                    this.showMsg('s', d.message);
                    this.closeModal();
                    this.loadJobs();
                } else {
                    this.showMsg('e', d.message);
                }
            } catch(e) {
                this.showMsg('e', 'Request failed.');
            } finally {
                this.submitting = false;
            }
        },

        openLightbox(imgs, idx) {
            this.lb = { open:true, imgs, idx };
            document.body.style.overflow = 'hidden';
        },
        closeLb() {
            this.lb.open = false;
            document.body.style.overflow = '';
        },
        lbStep(dir) {
            this.lb.idx = (this.lb.idx + dir + this.lb.imgs.length) % this.lb.imgs.length;
        },

        showMsg(t, text) {
            this.msg = { t, text };
            setTimeout(() => this.msg = null, 5000);
        },
        timeAgo(s) {
            const sec = Math.floor((new Date() - new Date(s)) / 1000);
            if (sec < 60)    return 'just now';
            if (sec < 3600)  return Math.floor(sec/60)+'m ago';
            if (sec < 86400) return Math.floor(sec/3600)+'h ago';
            return Math.floor(sec/86400)+'d ago';
        },
        async loadNotifications() {
            try {
                const r = await fetch('../../api/jobs/get_notifications.php');
                const d = await r.json();
                if (d.success && d.notifications.count > 0) {
                    const b = document.getElementById('notifBadge');
                    b.textContent    = d.notifications.count;
                    b.style.display  = 'inline-flex';
                }
            } catch(e) {}
        }
    },
    mounted() {
        this.loadCategories();
        this.loadJobs();
        this.loadNotifications();
        setInterval(this.loadNotifications, 30000);

        // Keyboard nav for lightbox
        document.addEventListener('keydown', e => {
            if (!this.lb.open) return;
            if (e.key === 'ArrowRight') this.lbStep(1);
            if (e.key === 'ArrowLeft')  this.lbStep(-1);
            if (e.key === 'Escape') this.closeLb();
        });
    }
}).mount('#app');
</script>
</body>
</html>