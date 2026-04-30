<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'handyman') {
    header('Location: ../login.php'); exit();
}
$userName = $_SESSION['user_name'];
$userId   = $_SESSION['user_id'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Jobs - TaskConnect</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/handyman.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <style>
        .job-imgs-strip{display:flex;gap:6px;margin-top:.875rem;overflow-x:auto;padding-bottom:2px;}
        .job-img-th{width:68px;height:68px;border-radius:7px;object-fit:cover;flex-shrink:0;border:1.5px solid #e5e7eb;cursor:pointer;transition:transform .15s,border-color .15s;}
        .job-img-th:hover{transform:scale(1.06);border-color:#2F8F4E;}
        .job-img-more{width:68px;height:68px;border-radius:7px;background:#f3f4f6;border:1.5px dashed #d1d5db;display:flex;align-items:center;justify-content:center;font-size:.8125rem;font-weight:700;color:#6b7280;flex-shrink:0;cursor:pointer;}
        .job-img-more:hover{background:#e5e7eb;}
        .lb-ov{position:fixed;inset:0;background:rgba(0,0,0,.92);z-index:3000;display:flex;align-items:center;justify-content:center;padding:1rem;}
        .lb-ov img{max-width:90vw;max-height:85vh;border-radius:8px;object-fit:contain;}
        .lb-x{position:absolute;top:1rem;right:1rem;width:40px;height:40px;border-radius:50%;background:rgba(255,255,255,.15);border:none;color:#fff;font-size:1.25rem;cursor:pointer;display:flex;align-items:center;justify-content:center;}
        .lb-x:hover{background:rgba(255,255,255,.3);}
        .lb-arr{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.15);border:none;color:#fff;font-size:1.5rem;cursor:pointer;display:flex;align-items:center;justify-content:center;}
        .lb-arr:hover{background:rgba(255,255,255,.3);}
        .lb-prev{left:1rem;}.lb-next{right:1rem;}
        .lb-ctr{position:absolute;bottom:1rem;left:50%;transform:translateX(-50%);color:rgba(255,255,255,.65);font-size:.875rem;}
        /* dispute / flag styles */
        .disputed-banner{background:#fef2f2;border:1px solid #fca5a5;border-left:4px solid #ef4444;border-radius:8px;padding:1rem 1.25rem;margin-bottom:1rem;}
        .disputed-banner-title{font-weight:700;color:#991b1b;margin-bottom:4px;display:flex;align-items:center;gap:6px;}
        .disputed-banner-text{font-size:.875rem;color:#b91c1c;}
        .flag-detail-card{background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:1rem 1.25rem;margin-bottom:1rem;}
        .flag-detail-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.5rem;}
        .flag-cat-badge{display:inline-flex;align-items:center;padding:3px 10px;background:#ffedd5;color:#9a3412;border-radius:20px;font-size:.75rem;font-weight:700;text-transform:capitalize;}
        .flag-deadline{font-size:.8125rem;font-weight:600;}
        .flag-deadline.urgent{color:#dc2626;}.flag-deadline.ok{color:#d97706;}.flag-deadline.expired{color:#dc2626;font-weight:700;}
        .flag-description{font-size:.9375rem;color:#1a1a1a;margin:.5rem 0;line-height:1.55;}
        .flag-responded-box{background:#f0fdf4;border:1px solid #86efac;border-radius:6px;padding:.75rem 1rem;margin-top:.75rem;font-size:.875rem;color:#166534;}
        .modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;z-index:1000;padding:1rem;}
        .modal-box{background:#fff;border-radius:12px;padding:1.75rem;width:100%;max-width:540px;box-shadow:0 20px 60px rgba(0,0,0,.25);}
        .modal-title{font-size:1.125rem;font-weight:700;color:#1a1a1a;margin-bottom:.25rem;}
        .modal-subtitle{font-size:.875rem;color:#6b7280;margin-bottom:1.25rem;}
        .modal-textarea{width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:8px;font-size:.9375rem;font-family:inherit;resize:vertical;min-height:110px;}
        .modal-textarea:focus{outline:none;border-color:#2563eb;}
        .flag-select{width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:8px;font-size:.9375rem;font-family:inherit;background:#fff;margin-bottom:.75rem;}
        .ext-input{width:100%;padding:10px 12px;border:1.5px solid #d1d5db;border-radius:8px;font-size:.9375rem;font-family:inherit;margin-bottom:.75rem;}
        .modal-actions{display:flex;gap:.75rem;margin-top:1.25rem;flex-wrap:wrap;}
        .btn-blue{flex:1;padding:.625rem 1.25rem;background:#2563eb;color:#fff;border:none;border-radius:8px;font-size:.9375rem;font-weight:600;cursor:pointer;}
        .btn-blue:hover{background:#1d4ed8;}
        .btn-blue:disabled{opacity:.6;cursor:not-allowed;}
        .btn-red-outline{padding:.625rem 1.25rem;background:#fff;color:#dc2626;border:1.5px solid #fca5a5;border-radius:8px;font-size:.9375rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;}
        .btn-red-outline:hover{background:#fef2f2;}
        .btn-amber-outline{padding:.625rem 1.25rem;background:#fff;color:#d97706;border:1.5px solid #fcd34d;border-radius:8px;font-size:.9375rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;}
        .btn-amber-outline:hover{background:#fffbeb;}
        .btn-withdraw{padding:.625rem 1.25rem;background:#fff;color:#d97706;border:1.5px solid #fcd34d;border-radius:8px;font-size:.9375rem;font-weight:600;cursor:pointer;}
        .btn-cancel-m{padding:.625rem 1.25rem;background:#f3f4f6;color:#374151;border:1px solid #d1d5db;border-radius:8px;font-size:.9375rem;font-weight:600;cursor:pointer;}
        .btn-complete{flex:1;padding:.625rem 1.25rem;background:linear-gradient(135deg,#16a34a,#15803d);color:#fff;border:none;border-radius:8px;font-size:.9375rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;justify-content:center;}
        .btn-complete:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(22,163,74,.3);}
        .active-job-footer{display:flex;gap:.75rem;padding-top:1rem;border-top:1px solid #f3f4f6;flex-wrap:wrap;align-items:center;}
        .ext-pending{background:#fffbeb;border:1px solid #fcd34d;border-left:4px solid #f59e0b;border-radius:8px;padding:.875rem 1.25rem;margin-bottom:1rem;font-size:.875rem;color:#92400e;}
    </style>
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <a href="home.php" class="nav-brand"><span class="brand-text"><span style="color:#3b82f6">Task</span>Connect</span></a>
        <button class="nav-toggle" id="navToggle"><span class="hamburger"></span></button>
        <div class="nav-menu" id="navMenu">
            <div class="nav-links">
                <a href="home.php"      class="nav-link" style="text-decoration:none;"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg><span>Dashboard</span></a>
                <a href="jobs.php"      class="nav-link" style="text-decoration:none;"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg><span>Browse Jobs</span></a>
                <a href="proposals.php" class="nav-link" style="text-decoration:none;"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg><span>Proposals</span><span class="nav-badge" id="notifBadge" style="display:none;"></span></a>
                <a href="active.php"    class="nav-link active" style="text-decoration:none;"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg><span>Active Jobs</span></a>
            </div>
            <div class="nav-user">
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($userName,0,1)); ?></div>
                    <div class="user-details"><div class="user-name"><?php echo htmlspecialchars($userName); ?></div><div class="user-role">Handyman</div></div>
                </div>
                <a href="../logout.php" class="nav-logout"><svg class="logout-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="hero-section hero-section-compact">
    <div class="container"><div class="hero-content"><h1 class="hero-title">Active Jobs</h1><p class="hero-subtitle">Manage your ongoing and completed work</p></div></div>
</div>

<div id="app" class="container">

    <div class="tabs-container">
        <button v-for="f in filters" :key="f.v" :class="['tab-button',{'tab-active':tab===f.v}]" @click="tab=f.v">
            {{ f.l }}<span v-if="cnt(f.v)>0" class="tab-count">{{ cnt(f.v) }}</span>
        </button>
    </div>

    <div v-if="msg" class="alert" :class="msg.t==='s'?'alert-success':'alert-error'">{{ msg.text }}</div>
    <div v-if="loading" class="loading-state"><div class="spinner"></div><p>Loading your active jobs...</p></div>
    <div v-else-if="filtered.length===0" class="empty-state-card">
        <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
        <h3>No {{ tab==='all'?'':tab.replace('_',' ') }} jobs</h3>
        <p v-if="tab==='all'">Start by <a href="jobs.php">browsing jobs</a> and submitting proposals</p>
    </div>

    <div v-else class="active-jobs-list">
        <div v-for="job in filtered" :key="job.id" class="active-job-card">

            <div class="active-job-header">
                <div class="job-title-row">
                    <h3 class="active-job-title">{{ job.title }}</h3>
                    <span class="status-badge-large" :class="`status-${job.status.replace('_','-')}`">{{ job.status.replace('_',' ') }}</span>
                </div>
                <div class="job-meta-row">
                    <span class="meta-item"><svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>{{ job.customer_name }}</span>
                    <span class="meta-item">{{ job.category }}</span>
                    <span class="meta-item">{{ ago(job.created_at) }}</span>
                </div>
            </div>

            <div class="active-job-body">
                <p class="job-description-text">{{ job.description }}</p>
                <div class="job-details-grid">
                    <div class="detail-item" v-if="job.budget>0"><span class="detail-label">Budget</span><span class="detail-value budget-value">€{{ parseFloat(job.budget).toFixed(2) }}</span></div>
                    <div class="detail-item" v-if="job.location"><span class="detail-label">Location</span><span class="detail-value">{{ job.location }}</span></div>
                    <div class="detail-item"><span class="detail-label">Contact</span><span class="detail-value">{{ job.customer_email }}</span></div>
                    <div class="detail-item" v-if="job.estimated_hours>0"><span class="detail-label">Agreed Hours</span><span class="detail-value" style="color:#7c3aed;font-weight:600;">{{ job.estimated_hours }} hrs</span></div>
                    <div class="detail-item" v-if="job.proposed_rate>0"><span class="detail-label">Your Rate</span><span class="detail-value" style="color:#059669;font-weight:600;">€{{ parseFloat(job.proposed_rate).toFixed(2) }}/hr</span></div>
                    <div class="detail-item" v-if="job.estimated_total>0"><span class="detail-label">Est. Total</span><span class="detail-value" style="color:#059669;font-weight:700;">€{{ parseFloat(job.estimated_total).toFixed(2) }}</span></div>
                </div>

                <!-- ── Job images ── -->
                <div v-if="job.images && job.images.length" class="job-imgs-strip">
                    <img v-for="(img,idx) in job.images.slice(0,4)" :key="img.id"
                        :src="img.url" :alt="img.original_name"
                        class="job-img-th" @click="openLb(job.images,idx)">
                    <div v-if="job.images.length>4" class="job-img-more" @click="openLb(job.images,4)">+{{ job.images.length-4 }}</div>
                </div>
            </div>

            <!-- ── DISPUTED ── -->
            <template v-if="job.status==='disputed'">
                <div class="disputed-banner">
                    <div class="disputed-banner-title"><svg style="width:18px;height:18px;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>This job is paused due to a dispute</div>
                    <div class="disputed-banner-text">You cannot mark this job as completed until the dispute is resolved.</div>
                </div>
                <div v-if="job.flag_id" class="flag-detail-card">
                    <div class="flag-detail-header">
                        <div>
                            <span class="flag-cat-badge">🚩 {{ job.flag_category?job.flag_category.replace(/_/g,' '):'Issue raised' }}</span>
                            <div style="font-size:.8125rem;color:#6b7280;margin-top:4px;">Raised by: <strong>{{ job.flag_flagged_by==handymanId?'You':job.customer_name }}</strong></div>
                        </div>
                        <div v-if="job.response_deadline"><span class="flag-deadline" :class="dlClass(job.response_deadline)">⏱ {{ dlLabel(job.response_deadline) }}</span></div>
                    </div>
                    <p class="flag-description">{{ job.flag_description }}</p>
                    <div v-if="job.flag_status==='responded'" class="flag-responded-box">✓ You have responded. An admin will review both sides.</div>
                    <div v-else-if="job.flag_flagged_by==handymanId && job.flag_status==='open'" style="margin-top:.75rem;">
                        <p style="font-size:.875rem;color:#6b7280;margin-bottom:.5rem;">You raised this flag. Withdraw it if the issue has been resolved directly.</p>
                        <button class="btn-withdraw" @click="doWithdraw(job)">Withdraw My Flag</button>
                    </div>
                    <div v-else-if="job.flag_flagged_by!=handymanId && job.flag_status==='open'" style="margin-top:.75rem;">
                        <p style="font-size:.875rem;color:#9a3412;font-weight:600;margin-bottom:.5rem;">⚠ The customer raised this flag. Please respond to provide your side.</p>
                        <button class="btn-blue" style="max-width:200px;" @click="openRespond(job)">Respond to Flag</button>
                    </div>
                </div>
            </template>

            <!-- ── IN PROGRESS ── -->
            <template v-else-if="job.status==='in_progress'">
                <div v-if="job.pending_extension_id" class="ext-pending"><strong>⏳ Extension request pending</strong> — waiting for customer approval.</div>
                <div v-else class="status-alert status-info">
                    <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div><p class="alert-title">Job in progress</p><p class="alert-description">Contact the customer to coordinate and complete the work</p></div>
                </div>
                <div class="active-job-footer">
                    <button v-if="!job.pending_extension_id" class="btn-amber-outline" @click="openExt(job)"><svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Request More Time</button>
                    <button class="btn-red-outline" @click="openFlag(job)"><svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/></svg>Flag Issue</button>
                    <button class="btn-complete" @click="complete(job.id)"><svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Mark as Completed</button>
                </div>
            </template>

            <!-- ── COMPLETED ── -->
            <div v-else-if="job.status==='completed'" class="status-alert status-success">
                <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div><p class="alert-title">Job completed!</p><p class="alert-description">The customer may leave a rating for you.</p></div>
            </div>
        </div>
    </div>

    <!-- Respond modal -->
    <div v-if="respondM.open" class="modal-overlay" @click.self="respondM.open=false">
        <div class="modal-box">
            <div class="modal-title">Respond to Flag</div>
            <div class="modal-subtitle">Your response for: <strong>{{ respondM.job&&respondM.job.title }}</strong></div>
            <div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:6px;padding:.75rem 1rem;margin-bottom:1rem;font-size:.875rem;color:#92400e;"><strong>Customer's concern:</strong> {{ respondM.job&&respondM.job.flag_description }}</div>
            <textarea class="modal-textarea" v-model="respondM.text" placeholder="Explain what happened from your perspective. Be factual and professional."></textarea>
            <div class="modal-actions">
                <button class="btn-blue" @click="submitRespond" :disabled="respondM.sub||!respondM.text.trim()">{{ respondM.sub?'Submitting...':'Submit Response' }}</button>
                <button class="btn-cancel-m" @click="respondM.open=false">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Flag modal -->
    <div v-if="flagM.open" class="modal-overlay" @click.self="flagM.open=false">
        <div class="modal-box">
            <div class="modal-title">🚩 Flag an Issue</div>
            <div class="modal-subtitle">Raise a concern about: <strong>{{ flagM.job&&flagM.job.title }}</strong>. The job will be paused.</div>
            <select class="flag-select" v-model="flagM.cat">
                <option value="">Select a category...</option>
                <option value="scope_dispute">Scope Dispute — work differs from agreed</option>
                <option value="payment_issue">Payment Issue</option>
                <option value="unsafe_behavior">Unsafe Behaviour</option>
                <option value="job_abandoned">Customer unresponsive / job abandoned</option>
                <option value="poor_quality">Disputed quality expectations</option>
                <option value="other">Other</option>
            </select>
            <textarea class="modal-textarea" v-model="flagM.desc" placeholder="Describe the issue clearly. Include relevant dates, amounts, or what was agreed vs what happened."></textarea>
            <div class="modal-actions">
                <button class="btn-blue" style="background:#dc2626;" @click="submitFlag" :disabled="flagM.sub||!flagM.cat||!flagM.desc.trim()">{{ flagM.sub?'Submitting...':'Submit Flag & Pause Job' }}</button>
                <button class="btn-cancel-m" @click="flagM.open=false">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Extension modal -->
    <div v-if="extM.open" class="modal-overlay" @click.self="extM.open=false">
        <div class="modal-box">
            <div class="modal-title">⏳ Request More Time</div>
            <div class="modal-subtitle">For: <strong>{{ extM.job&&extM.job.title }}</strong></div>
            <label style="display:block;font-size:.875rem;font-weight:600;color:#374151;margin-bottom:5px;">Additional Hours Needed *</label>
            <input type="number" class="ext-input" v-model.number="extM.hours" min="0.5" step="0.5" placeholder="e.g. 2.5">
            <label style="display:block;font-size:.875rem;font-weight:600;color:#374151;margin-bottom:5px;">Reason *</label>
            <textarea class="modal-textarea" v-model="extM.reason" placeholder="Explain why you need more time."></textarea>
            <div class="modal-actions">
                <button class="btn-blue" style="background:#f59e0b;" @click="submitExt" :disabled="extM.sub||!extM.hours||!extM.reason.trim()">{{ extM.sub?'Sending...':'Send Request' }}</button>
                <button class="btn-cancel-m" @click="extM.open=false">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Lightbox -->
    <div v-if="lb.open" class="lb-ov" @click.self="closeLb()">
        <button class="lb-x" @click="closeLb()">✕</button>
        <button v-if="lb.imgs.length>1" class="lb-arr lb-prev" @click="lbStep(-1)">‹</button>
        <img :src="lb.imgs[lb.idx].url" :alt="lb.imgs[lb.idx].original_name">
        <button v-if="lb.imgs.length>1" class="lb-arr lb-next" @click="lbStep(1)">›</button>
        <div v-if="lb.imgs.length>1" class="lb-ctr">{{ lb.idx+1 }} / {{ lb.imgs.length }}</div>
    </div>
</div>

<script>
document.getElementById('navToggle').addEventListener('click',()=>document.getElementById('navMenu').classList.toggle('active'));
const{createApp}=Vue;
createApp({
    data(){return{
        all:[],tab:'all',loading:true,msg:null,
        handymanId:<?php echo $userId;?>,
        filters:[{v:'all',l:'All Jobs'},{v:'in_progress',l:'In Progress'},{v:'disputed',l:'Disputed'},{v:'completed',l:'Completed'}],
        respondM:{open:false,job:null,text:'',sub:false},
        flagM:{open:false,job:null,cat:'',desc:'',sub:false},
        extM:{open:false,job:null,hours:'',reason:'',sub:false},
        lb:{open:false,imgs:[],idx:0},
    };},
    computed:{
        filtered(){
            const mine=this.all.filter(j=>j.assigned_handyman_id==this.handymanId);
            return this.tab==='all'?mine:mine.filter(j=>j.status===this.tab);
        }
    },
    methods:{
        cnt(v){const m=this.all.filter(j=>j.assigned_handyman_id==this.handymanId);return v==='all'?m.length:m.filter(j=>j.status===v).length;},
        async load(){
            this.loading=true;
            try{
                const r=await fetch('../../api/jobs/my_jobs.php');
                const text=await r.text();let d;
                try{d=JSON.parse(text);}catch(e){console.error('Parse:',text.substring(0,200));return;}
                if(d.success){
                    const mine=d.jobs.filter(j=>j.assigned_handyman_id==this.handymanId);
                    this.all=await Promise.all(mine.map(async job=>{
                        // Fetch images
                        job.images=await this.fetchImgs(job.id);
                        // Fetch flag details if disputed
                        if(job.status==='disputed'){
                            const fd=await this.fetchFlag(job.id);
                            Object.assign(job,fd);
                        }
                        return job;
                    }));
                }
            }catch(e){console.error(e);}finally{this.loading=false;}
        },
        async fetchImgs(jobId){
            try{const r=await fetch(`../../api/jobs/get_job_images.php?job_id=${jobId}`);const d=await r.json();return d.success?d.images:[];}catch(e){return[];}
        },
        async fetchFlag(jobId){
            try{
                const r=await fetch(`../../api/jobs/get_flags.php?job_id=${jobId}`);
                const d=await r.json();
                if(d.success&&d.flags&&d.flags.length){
                    const a=d.flags.find(f=>f.status==='open'||f.status==='responded')||d.flags[0];
                    return{flag_id:a.id,flag_status:a.status,flag_category:a.flag_category,flag_description:a.description,flag_flagged_by:a.flagged_by,response_deadline:a.response_deadline};
                }
            }catch(e){}
            return{};
        },
        async complete(id){
            if(!confirm('Mark this job as completed?'))return;
            const fd=new FormData();fd.append('job_id',id);
            const r=await fetch('../../api/jobs/complete_job.php',{method:'POST',body:fd});
            const d=await r.json();
            if(d.success){this.showMsg('s',d.message);this.load();}else this.showMsg('e',d.message);
        },
        openRespond(job){this.respondM={open:true,job,text:'',sub:false};},
        async submitRespond(){
            if(!this.respondM.text.trim())return;
            this.respondM.sub=true;
            const fd=new FormData();fd.append('flag_id',this.respondM.job.flag_id);fd.append('response',this.respondM.text.trim());
            const r=await fetch('../../api/jobs/respond_flag.php',{method:'POST',body:fd});
            const d=await r.json();
            if(d.success){this.showMsg('s','Response submitted. An admin will review both sides.');this.respondM.open=false;this.load();}
            else this.showMsg('e',d.message);
            this.respondM.sub=false;
        },
        async doWithdraw(job){
            if(!confirm('Withdraw your flag? The job will resume if no other flags are active.'))return;
            const fd=new FormData();fd.append('flag_id',job.flag_id);
            const r=await fetch('../../api/jobs/withdraw_flag.php',{method:'POST',body:fd});
            const d=await r.json();
            if(d.success){this.showMsg('s',d.message);this.load();}else this.showMsg('e',d.message);
        },
        openFlag(job){this.flagM={open:true,job,cat:'',desc:'',sub:false};},
        async submitFlag(){
            if(!this.flagM.cat||!this.flagM.desc.trim())return;
            this.flagM.sub=true;
            const fd=new FormData();fd.append('job_id',this.flagM.job.id);fd.append('flag_category',this.flagM.cat);fd.append('description',this.flagM.desc.trim());
            const r=await fetch('../../api/jobs/flag_job.php',{method:'POST',body:fd});
            const d=await r.json();
            if(d.success){this.showMsg('s',d.message);this.flagM.open=false;this.load();}else this.showMsg('e',d.message);
            this.flagM.sub=false;
        },
        openExt(job){this.extM={open:true,job,hours:'',reason:'',sub:false};},
        async submitExt(){
            if(!this.extM.hours||!this.extM.reason.trim())return;
            this.extM.sub=true;
            const fd=new FormData();fd.append('job_id',this.extM.job.id);fd.append('requested_duration',this.extM.hours);fd.append('reason',this.extM.reason.trim());
            const r=await fetch('../../api/jobs/request_extension.php',{method:'POST',body:fd});
            const d=await r.json();
            if(d.success){this.showMsg('s','Extension request sent.');this.extM.open=false;this.load();}else this.showMsg('e',d.message);
            this.extM.sub=false;
        },
        openLb(imgs,idx){this.lb={open:true,imgs,idx};document.body.style.overflow='hidden';},
        closeLb(){this.lb.open=false;document.body.style.overflow='';},
        lbStep(dir){this.lb.idx=(this.lb.idx+dir+this.lb.imgs.length)%this.lb.imgs.length;},
        dlLabel(s){const diff=new Date(s)-new Date();if(diff<=0)return'Deadline passed';const h=Math.floor(diff/3600000);if(h<1)return'<1 hour left';if(h<24)return h+'h left';return Math.floor(h/24)+'d '+h%24+'h left';},
        dlClass(s){const diff=new Date(s)-new Date();if(diff<=0)return'expired';if(diff<3600000*6)return'urgent';return'ok';},
        ago(s){const sec=Math.floor((new Date()-new Date(s))/1000);if(sec<60)return'just now';if(sec<3600)return Math.floor(sec/60)+'m ago';if(sec<86400)return Math.floor(sec/3600)+'h ago';return Math.floor(sec/86400)+'d ago';},
        showMsg(t,text){this.msg={t,text};setTimeout(()=>this.msg=null,5000);},
        async loadNotif(){try{const r=await fetch('../../api/jobs/get_notifications.php');const d=await r.json();if(d.success&&d.notifications.count>0){const b=document.getElementById('notifBadge');b.textContent=d.notifications.count;b.style.display='inline-flex';}}catch(e){}}
    },
    mounted(){
        this.load();this.loadNotif();setInterval(this.loadNotif,30000);
        document.addEventListener('keydown',e=>{if(!this.lb.open)return;if(e.key==='ArrowRight')this.lbStep(1);if(e.key==='ArrowLeft')this.lbStep(-1);if(e.key==='Escape')this.closeLb();});
    }
}).mount('#app');
</script>
</body>
</html>