<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    header('Location: ../login.php'); exit();
}
$userName = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests - TaskConnect</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <link rel="stylesheet" href="../assets/css/customer.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <style>
        /* Proposal card */
        .proposal-card-new {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: box-shadow 0.15s;
        }
        .proposal-card-new:hover { box-shadow: 0 4px 16px rgba(0,0,0,.08); }
        .proposal-card-new.over-budget { border-color: #fcd34d; border-left: 4px solid #f59e0b; }

        /* Handyman row */
        .hw-row { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:.75rem; gap:1rem; }
        .hw-name { font-size:1rem; font-weight:700; color:#1a1a1a; margin-bottom:3px; }
        .hw-meta { display:flex; flex-wrap:wrap; gap:.5rem; }
        .hw-meta-pill { display:inline-flex; align-items:center; gap:3px; padding:2px 8px; background:#f3f4f6; border-radius:20px; font-size:.75rem; color:#6b7280; }

        /* Rate grid */
        .rate-grid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:.625rem; margin:.875rem 0; }
        .rate-cell { background:#f9fafb; border:1px solid #e5e7eb; border-radius:8px; padding:.625rem .875rem; text-align:center; }
        .rate-cell-label { font-size:.6875rem; text-transform:uppercase; letter-spacing:.05em; color:#9ca3af; font-weight:700; margin-bottom:2px; }
        .rate-cell-value { font-size:1.125rem; font-weight:800; color:#1a1a1a; }
        .rate-cell-value.green { color:#16a34a; }
        .over-budget-tag { display:inline-flex; align-items:center; gap:4px; padding:2px 8px; background:#fef3c7; color:#92400e; border-radius:20px; font-size:.75rem; font-weight:700; margin-left:.5rem; }

        /* Proposal message */
        .prop-msg { font-size:.9375rem; color:#374151; line-height:1.6; margin:.75rem 0; padding:.875rem; background:#f9fafb; border-radius:8px; border-left:3px solid #e5e7eb; }

        /* Market avg banner */
        .market-banner { background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:.75rem 1rem; margin-bottom:1.25rem; font-size:.875rem; color:#1e40af; display:flex; align-items:flex-start; gap:.5rem; }
        .market-banner svg { flex-shrink:0; width:18px; height:18px; margin-top:1px; }

        /* Proposal modal layout */
        .proposals-modal-wrap { max-height: 75vh; overflow-y: auto; padding-right: 2px; }

        /* Star rating */
        .star-row { display:inline-flex; gap:4px; font-size:1.5rem; cursor:pointer; }
        .star-item { color:#d1d5db; transition:color .15s; }
        .star-item.lit { color:#f59e0b; }

        /* Status tabs */
        .status-tabs { display:flex; gap:.5rem; margin-bottom:1.25rem; flex-wrap:wrap; }
        .status-tab { padding:.5rem 1rem; border:1.5px solid #e5e7eb; border-radius:8px; background:#fff; font-size:.875rem; font-weight:600; color:#6b7280; cursor:pointer; transition:all .15s; }
        .status-tab:hover { border-color:#9ca3af; }
        .status-tab.active { border-color:#2F8F4E; background:#2F8F4E; color:#fff; }
        .status-tab .cnt { display:inline-flex; align-items:center; justify-content:center; min-width:18px; height:18px; padding:0 4px; border-radius:9px; font-size:.6875rem; margin-left:.375rem; background:rgba(0,0,0,.1); }

        /* Disputed / extension banners */
        .disputed-banner { background:#fef2f2; border:1px solid #fca5a5; border-left:4px solid #ef4444; border-radius:8px; padding:.875rem 1rem; margin-top:.75rem; }
        .disputed-title { font-weight:700; color:#991b1b; margin-bottom:3px; }
        .disputed-text  { font-size:.875rem; color:#b91c1c; }
        .ext-banner { background:#fffbeb; border:1px solid #fcd34d; border-left:4px solid #f59e0b; border-radius:8px; padding:.875rem 1rem; margin-top:.75rem; }
        .ext-title  { font-weight:700; color:#92400e; margin-bottom:3px; }
        .ext-text   { font-size:.875rem; color:#92400e; margin-bottom:.625rem; }
        .ext-actions { display:flex; gap:.625rem; }
        .btn-approve { padding:.5rem 1rem; background:#16a34a; color:#fff; border:none; border-radius:6px; font-size:.875rem; font-weight:600; cursor:pointer; }
        .btn-decline { padding:.5rem 1rem; background:#fff; color:#dc2626; border:1px solid #fca5a5; border-radius:6px; font-size:.875rem; font-weight:600; cursor:pointer; }

        /* Flag respond */
        .flag-banner { background:#fff7ed; border:1px solid #fed7aa; border-left:4px solid #f97316; border-radius:8px; padding:.875rem 1rem; margin-top:.75rem; }
        .flag-title { font-weight:700; color:#9a3412; margin-bottom:3px; }
        .flag-text  { font-size:.875rem; color:#92400e; margin-bottom:.625rem; }
        .flag-respond-textarea { width:100%; padding:8px 10px; border:1.5px solid #d1d5db; border-radius:6px; font-size:.875rem; font-family:inherit; resize:vertical; min-height:80px; margin:.5rem 0; }
        .flag-respond-textarea:focus { outline:none; border-color:#2563eb; }
        .btn-flag-respond { padding:.5rem 1rem; background:#2563eb; color:#fff; border:none; border-radius:6px; font-size:.875rem; font-weight:600; cursor:pointer; }

        /* Flag Issue button */
        .btn-flag-issue { display:inline-flex; align-items:center; gap:6px; padding:.5rem 1rem; background:#fff; color:#dc2626; border:1.5px solid #fca5a5; border-radius:8px; font-size:.875rem; font-weight:600; cursor:pointer; transition:all .15s; }
        .btn-flag-issue:hover { background:#fef2f2; border-color:#ef4444; }

        /* Flag modal */
        .flag-select { width:100%; padding:10px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:.9375rem; font-family:inherit; background:#fff; margin-bottom:.75rem; }
        .flag-select:focus { outline:none; border-color:#ef4444; }
        .flag-modal-textarea { width:100%; padding:10px 12px; border:1.5px solid #d1d5db; border-radius:8px; font-size:.9375rem; font-family:inherit; resize:vertical; min-height:110px; box-sizing:border-box; }
        .flag-modal-textarea:focus { outline:none; border-color:#ef4444; }
        .btn-submit-flag { flex:1; padding:.625rem 1.25rem; background:#dc2626; color:#fff; border:none; border-radius:8px; font-size:.9375rem; font-weight:600; cursor:pointer; }
        .btn-submit-flag:hover { background:#b91c1c; }
        .btn-submit-flag:disabled { opacity:.6; cursor:not-allowed; }

        /* Withdraw flag button */
        .btn-withdraw-flag { padding:.5rem 1rem; background:#fff; color:#d97706; border:1.5px solid #fcd34d; border-radius:6px; font-size:.875rem; font-weight:600; cursor:pointer; margin-top:.5rem; }
        .btn-withdraw-flag:hover { background:#fffbeb; }

        /* Generic modal helper */
        .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,.55); display:flex; align-items:center; justify-content:center; z-index:1000; padding:1rem; }
        .modal-box-lg { background:#fff; border-radius:14px; padding:0; width:100%; max-width:640px; max-height:90vh; display:flex; flex-direction:column; box-shadow:0 24px 64px rgba(0,0,0,.2); }
        .modal-hd { padding:1.25rem 1.5rem; border-bottom:1px solid #f3f4f6; display:flex; justify-content:space-between; align-items:center; flex-shrink:0; }
        .modal-hd-title { font-size:1.125rem; font-weight:700; color:#1a1a1a; }
        .modal-hd-sub { font-size:.875rem; color:#6b7280; margin-top:2px; }
        .modal-hd-close { width:32px; height:32px; border-radius:50%; border:none; background:#f3f4f6; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:1rem; }
        .modal-hd-close:hover { background:#e5e7eb; }
        .modal-bd { padding:1.25rem 1.5rem; overflow-y:auto; flex:1; }
        .modal-ft { padding:1rem 1.5rem; border-top:1px solid #f3f4f6; display:flex; justify-content:flex-end; gap:.75rem; flex-shrink:0; }
        .btn-close-modal { padding:.625rem 1.25rem; background:#f3f4f6; color:#374151; border:1px solid #e5e7eb; border-radius:8px; font-size:.875rem; font-weight:600; cursor:pointer; }
        .btn-accept { padding:.625rem 1.25rem; background:#16a34a; color:#fff; border:none; border-radius:8px; font-size:.875rem; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:5px; }
        .btn-accept:hover { background:#15803d; }

        /* Flag modal header accent */
        .modal-hd-flag { border-top:4px solid #ef4444; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <a href="home.php" class="nav-brand"><span class="brand-text"><span style="color:#3b82f6">Task</span>Connect</span></a>
        <button class="nav-toggle" id="navToggle"><span class="hamburger"></span></button>
        <div class="nav-menu" id="navMenu">
            <div class="nav-links">
                <a href="home.php"     class="nav-link"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg><span>Dashboard</span></a>
                <a href="create.php"   class="nav-link"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg><span>Post Job</span></a>
                <a href="requests.php" class="nav-link active"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg><span>My Requests</span><span class="nav-badge" id="notifBadge" style="display:none;"></span></a>
            </div>
            <div class="nav-user">
                <div class="user-info">
                    <div class="user-avatar"><?php echo strtoupper(substr($userName,0,1)); ?></div>
                    <div class="user-details"><div class="user-name"><?php echo htmlspecialchars($userName); ?></div><div class="user-role">Customer</div></div>
                </div>
                <a href="../logout.php" class="nav-logout"><svg class="logout-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>Logout</a>
            </div>
        </div>
    </div>
</nav>

<div class="hero-section hero-section-compact">
    <div class="container"><div class="hero-content"><h1 class="hero-title">My Job Requests</h1><p class="hero-subtitle">View and manage your posted jobs</p></div></div>
</div>

<div id="app" class="container">

    <div v-if="msg" class="alert" :class="msg.t==='s'?'alert-success':'alert-error'">{{ msg.text }}</div>

    <!-- Status tabs -->
    <div class="status-tabs">
        <button v-for="f in filters" :key="f.v" :class="['status-tab',{active:tab===f.v}]" @click="tab=f.v">
            {{ f.l }}<span class="cnt">{{ cnt(f.v) }}</span>
        </button>
    </div>

    <div v-if="loading" class="loading-state"><div class="spinner"></div><p>Loading your job requests...</p></div>

    <div v-else-if="filtered.length===0" class="empty-state-card">
        <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        <h3>No {{ tab==='all'?'':tab.replace('_',' ') }} requests yet</h3>
        <p v-if="tab==='all'"><a href="create.php">Post your first job</a> to get started</p>
    </div>

    <div v-else class="activity-list">
        <div v-for="job in filtered" :key="job.id" class="job-request-card">

            <div class="activity-header">
                <h3 class="activity-title">{{ job.title }}</h3>
                <span class="status-badge" :class="`status-${job.status.replace('_','-')}`">{{ job.status.replace('_',' ') }}</span>
            </div>

            <p class="activity-description">{{ job.description }}</p>

            <div class="activity-meta">
                <span class="meta-item"><svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>{{ job.category }}</span>
                <span v-if="job.location" class="meta-item"><svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/></svg>{{ job.location }}</span>
                <span class="meta-item"><svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>{{ ago(job.created_at) }}</span>
                <span v-if="job.budget>0" class="meta-item"><svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>€{{ parseFloat(job.budget).toFixed(2) }}</span>
                <span v-if="job.assigned_handyman_name" class="meta-item"><svg class="meta-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>{{ job.assigned_handyman_name }}</span>
            </div>

            <!-- Extension request banner -->
            <div v-if="job.extension_id && job.extension_status==='pending'" class="ext-banner">
                <div class="ext-title">⏳ Handyman requested more time</div>
                <div class="ext-text">{{ job.assigned_handyman_name }} needs {{ job.extension_requested_hours }} more hours — {{ job.extension_reason }}</div>
                <div class="ext-actions">
                    <button class="btn-approve" @click="respondExt(job.extension_id,'approved',job.id)">Approve</button>
                    <button class="btn-decline" @click="respondExt(job.extension_id,'declined',job.id)">Decline</button>
                </div>
            </div>

            <!-- Dispute / flag banner -->
            <div v-if="job.flag_id && (job.flag_status==='open'||job.flag_status==='responded')" class="flag-banner">
                <div class="flag-title">🚩 {{ job.flag_flagged_by==job.customer_id?'You raised a flag':'Handyman raised a flag' }}</div>
                <div class="flag-text">{{ job.flag_category?job.flag_category.replace(/_/g,' '):'Dispute' }}</div>
                <template v-if="job.flag_flagged_by!=job.customer_id && job.flag_status==='open'">
                    <p style="font-size:.8125rem;font-weight:600;color:#9a3412;margin-bottom:.5rem;">Please respond to the handyman's concern:</p>
                    <textarea class="flag-respond-textarea" v-model="flagResponses[job.flag_id]" placeholder="Write your response..."></textarea>
                    <button class="btn-flag-respond" @click="submitFlagResponse(job.flag_id,job.id)">Submit Response</button>
                </template>
                <template v-else-if="job.flag_status==='responded'">
                    <p style="font-size:.8125rem;color:#92400e;">Response submitted. Awaiting admin review.</p>
                </template>
            </div>

            <!-- Actions -->
            <div class="job-actions">
                <button v-if="job.status==='open'" class="btn-primary" @click="openProposals(job)">
                    <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    View Proposals
                </button>
                <button v-if="job.status==='in_progress'" class="btn-success" @click="markComplete(job.id)">
                    <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Mark as Completed
                </button>
                <!-- FLAG ISSUE button — only show if no active flag already exists -->
                <button v-if="job.status==='in_progress' && !job.flag_id" class="btn-flag-issue" @click="openFlagModal(job)">
                    <svg style="width:15px;height:15px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/></svg>
                    Flag Issue
                </button>
                <!-- Withdraw flag: only if customer raised it and it's still open -->
                <button v-if="job.status==='disputed' && job.flag_flagged_by==job.customer_id && job.flag_status==='open'" class="btn-withdraw-flag" @click="withdrawFlag(job.flag_id, job.id)">
                    Withdraw My Flag
                </button>
                <button v-if="job.status==='completed'&&!job.rating" class="btn-primary" @click="openRating(job)">
                    <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                    Rate Handyman
                </button>
                <span v-if="job.status==='completed'&&job.rating" class="completed-badge">
                    <svg class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Completed & Rated {{ '⭐'.repeat(job.rating) }}
                </span>
            </div>
        </div>
    </div>

    <!-- ══ PROPOSALS MODAL ══ -->
    <div v-if="pModal.open" class="modal-overlay" @click.self="pModal.open=false">
        <div class="modal-box-lg">
            <div class="modal-hd">
                <div>
                    <div class="modal-hd-title">Proposals Received</div>
                    <div class="modal-hd-sub">{{ pModal.jobTitle }}</div>
                </div>
                <button class="modal-hd-close" @click="pModal.open=false">✕</button>
            </div>
            <div class="modal-bd">
                <div v-if="pModal.loading" class="loading-state"><div class="spinner"></div><p>Loading proposals...</p></div>

                <div v-else-if="pModal.proposals.length===0" class="empty-state-card">
                    <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                    <h3>No proposals yet</h3>
                    <p>Check back soon — handymen will submit proposals to your job.</p>
                </div>

                <template v-else>
                    <!-- Market avg -->
                    <div v-if="pModal.marketData" class="market-banner">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Market average for this category: <strong>€{{ pModal.marketData.avg_rate }}/hr</strong> × {{ pModal.marketData.avg_hours }}hrs = <strong>€{{ pModal.marketData.avg_total }} typical total</strong> ({{ pModal.marketData.sample_size }} recent jobs)</span>
                    </div>

                    <p style="font-size:.8125rem;color:#6b7280;margin-bottom:1rem;">{{ pModal.proposals.length }} proposal{{ pModal.proposals.length!==1?'s':'' }} — sorted cheapest first</p>

                    <div v-for="p in pModal.proposals" :key="p.id" class="proposal-card-new" :class="{'over-budget':p.over_budget}">
                        <!-- Handyman info row -->
                        <div class="hw-row">
                            <div>
                                <div class="hw-name">
                                    {{ p.handyman_name }}
                                    <span v-if="p.over_budget" class="over-budget-tag">⚠ Over budget</span>
                                </div>
                                <div class="hw-meta">
                                    <span class="hw-meta-pill">⭐ {{ parseFloat(p.rating||0).toFixed(1) }}</span>
                                    <span class="hw-meta-pill">✓ {{ p.completed_jobs||0 }} jobs</span>
                                    <span class="hw-meta-pill">{{ ago(p.created_at) }}</span>
                                </div>
                            </div>
                            <span class="status-badge" :class="`status-${p.status}`">{{ p.status }}</span>
                        </div>

                        <!-- Rate / Hours / Total grid -->
                        <div class="rate-grid">
                            <div class="rate-cell">
                                <div class="rate-cell-label">Rate</div>
                                <div class="rate-cell-value">€{{ parseFloat(p.proposed_rate).toFixed(2) }}<span style="font-size:.75rem;font-weight:400;color:#6b7280;">/hr</span></div>
                            </div>
                            <div class="rate-cell">
                                <div class="rate-cell-label">Est. Hours</div>
                                <div class="rate-cell-value">{{ parseFloat(p.estimated_hours||0).toFixed(1) }}<span style="font-size:.75rem;font-weight:400;color:#6b7280;"> hrs</span></div>
                            </div>
                            <div class="rate-cell">
                                <div class="rate-cell-label">Est. Total</div>
                                <div class="rate-cell-value green">€{{ parseFloat(p.estimated_total||0).toFixed(2) }}</div>
                            </div>
                        </div>

                        <!-- Cover message -->
                        <div class="prop-msg">{{ p.proposal_message }}</div>

                        <!-- Skills -->
                        <div v-if="p.skills" style="font-size:.8125rem;color:#6b7280;margin-bottom:.875rem;">
                            <strong>Skills:</strong> {{ p.skills }}
                        </div>

                        <!-- Actions -->
                        <div style="display:flex;gap:.625rem;flex-wrap:wrap;">
                            <a :href="`view-handyman.php?id=${p.handyman_id}`" class="btn-secondary" target="_blank" style="display:inline-flex;align-items:center;gap:5px;padding:.5rem 1rem;font-size:.875rem;text-decoration:none;">
                                <svg style="width:15px;height:15px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                View Profile
                            </a>
                            <button v-if="p.status==='pending'" class="btn-accept" @click="acceptProposal(p.id)">
                                <svg style="width:15px;height:15px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                Accept This Proposal
                            </button>
                        </div>
                    </div>
                </template>
            </div>
            <div class="modal-ft">
                <button class="btn-close-modal" @click="pModal.open=false">Close</button>
            </div>
        </div>
    </div>

    <!-- ══ RATING MODAL ══ -->
    <div v-if="rModal.open" class="modal-overlay" @click.self="rModal.open=false">
        <div class="modal-box-lg" style="max-width:440px;">
            <div class="modal-hd">
                <div><div class="modal-hd-title">Rate Your Experience</div><div class="modal-hd-sub">{{ rModal.job&&rModal.job.assigned_handyman_name }}</div></div>
                <button class="modal-hd-close" @click="rModal.open=false">✕</button>
            </div>
            <div class="modal-bd">
                <div class="form-group">
                    <label class="form-label">Your Rating *</label>
                    <div class="star-row">
                        <span v-for="s in 5" :key="s" class="star-item" :class="{lit: s<=rModal.hover||(rModal.hover===0&&s<=rModal.rating)}" @click="rModal.rating=s" @mouseenter="rModal.hover=s" @mouseleave="rModal.hover=0">⭐</span>
                    </div>
                    <p v-if="rModal.rating>0" style="font-size:.875rem;color:#6b7280;margin-top:4px;">{{ rModal.rating }} star{{ rModal.rating!==1?'s':'' }}</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Review (Optional)</label>
                    <textarea v-model="rModal.review" class="form-textarea" rows="4" placeholder="Share your experience..."></textarea>
                </div>
            </div>
            <div class="modal-ft">
                <button class="btn-close-modal" @click="rModal.open=false">Cancel</button>
                <button class="btn-accept" @click="submitRating" :disabled="rModal.rating===0||rModal.sub">
                    <span v-if="rModal.sub" class="spinner-small"></span>
                    {{ rModal.sub?'Submitting...':'Submit Rating' }}
                </button>
            </div>
        </div>
    </div>

    <!-- ══ FLAG ISSUE MODAL ══ -->
    <div v-if="fModal.open" class="modal-overlay" @click.self="fModal.open=false">
        <div class="modal-box-lg" style="max-width:500px;">
            <div class="modal-hd modal-hd-flag">
                <div>
                    <div class="modal-hd-title">🚩 Flag an Issue</div>
                    <div class="modal-hd-sub" v-if="fModal.job">{{ fModal.job.title }}</div>
                </div>
                <button class="modal-hd-close" @click="fModal.open=false">✕</button>
            </div>
            <div class="modal-bd">
                <p style="font-size:.875rem;color:#6b7280;margin-bottom:1.25rem;">
                    Flagging an issue will notify our admin team to review this job. Please describe the problem clearly.
                </p>
                <div class="form-group">
                    <label class="form-label">Issue Category *</label>
                    <select class="flag-select" v-model="fModal.category">
                        <option value="" disabled>Select a category...</option>
                        <option value="work_quality">Work Quality</option>
                        <option value="no_show">No Show / Abandoned Job</option>
                        <option value="overcharging">Overcharging / Billing Dispute</option>
                        <option value="unsafe_behaviour">Unsafe Behaviour</option>
                        <option value="property_damage">Property Damage</option>
                        <option value="communication">Poor Communication</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Description *</label>
                    <textarea
                        class="flag-modal-textarea"
                        v-model="fModal.description"
                        placeholder="Describe the issue in detail..."
                        maxlength="1000"
                    ></textarea>
                    <p style="font-size:.75rem;color:#9ca3af;margin-top:4px;text-align:right;">{{ fModal.description.length }}/1000</p>
                </div>
            </div>
            <div class="modal-ft">
                <button class="btn-close-modal" @click="fModal.open=false">Cancel</button>
                <button
                    class="btn-submit-flag"
                    @click="submitFlag"
                    :disabled="!fModal.category||!fModal.description.trim()||fModal.sub"
                >
                    <span v-if="fModal.sub">Submitting...</span>
                    <span v-else>Submit Flag</span>
                </button>
            </div>
        </div>
    </div>

</div><!-- /app -->

<script>
document.getElementById('navToggle').addEventListener('click',()=>document.getElementById('navMenu').classList.toggle('active'));

const{createApp}=Vue;
createApp({
    data(){return{
        allJobs:[],
        tab:'all',
        loading:true,
        msg:null,
        filters:[
            {v:'all',l:'All'},{v:'open',l:'Open'},{v:'in_progress',l:'In Progress'},
            {v:'disputed',l:'Disputed'},{v:'completed',l:'Completed'}
        ],
        flagResponses:{},
        // Proposals modal
        pModal:{open:false,loading:false,jobId:null,jobTitle:'',proposals:[],marketData:null,budget:null},
        // Rating modal
        rModal:{open:false,job:null,rating:0,hover:0,review:'',sub:false},
        // Flag Issue modal
        fModal:{open:false,job:null,category:'',description:'',sub:false},
    };},
    computed:{
        filtered(){
            if(this.tab==='all')return this.allJobs;
            return this.allJobs.filter(j=>j.status===this.tab);
        }
    },
    methods:{
        cnt(v){return v==='all'?this.allJobs.length:this.allJobs.filter(j=>j.status===v).length;},

        async loadJobs(){
            this.loading=true;
            try{
                const r=await fetch('../../api/jobs/my_requests.php');
                const text=await r.text();
                let d;try{d=JSON.parse(text);}catch(e){console.error('Parse:',text.substring(0,200));return;}
                if(d.success)this.allJobs=d.jobs;
            }catch(e){console.error(e);}finally{this.loading=false;}
        },

        async openProposals(job){
            this.pModal={open:true,loading:true,jobId:job.id,jobTitle:job.title,proposals:[],marketData:null,budget:job.budget};
            try{
                const r=await fetch(`../../api/jobs/get_proposals.php?job_request_id=${job.id}`);
                const text=await r.text();
                let d;
                try{d=JSON.parse(text);}
                catch(e){
                    console.error('Proposals parse error. Raw response:',text.substring(0,300));
                    this.pModal.loading=false;
                    return;
                }
                if(d.success){
                    this.pModal.proposals  =d.proposals;
                    this.pModal.marketData =d.market_data||null;
                    this.pModal.budget     =d.job_budget;
                }else{
                    console.error('API error:',d.message);
                }
            }catch(e){console.error('Fetch error:',e);}
            finally{this.pModal.loading=false;}
        },

        async acceptProposal(proposalId){
            if(!confirm('Accept this proposal? All other proposals will be rejected and the job will start.'))return;
            try{
                const fd=new FormData();fd.append('proposal_id',proposalId);
                const r=await fetch('../../api/jobs/accept_proposal.php',{method:'POST',body:fd});
                const d=await r.json();
                if(d.success){
                    this.showMsg('s','✓ Proposal accepted! The job is now in progress.');
                    this.pModal.open=false;
                    this.loadJobs();
                }else this.showMsg('e',d.message);
            }catch(e){this.showMsg('e','Request failed.');}
        },

        async markComplete(jobId){
            if(!confirm('Mark this job as completed?'))return;
            try{
                const fd=new FormData();fd.append('job_id',jobId);
                const r=await fetch('../../api/jobs/complete_job.php',{method:'POST',body:fd});
                const d=await r.json();
                if(d.success){this.showMsg('s','✓ '+d.message);this.loadJobs();}
                else this.showMsg('e',d.message);
            }catch(e){this.showMsg('e','Request failed.');}
        },

        openRating(job){this.rModal={open:true,job,rating:0,hover:0,review:'',sub:false};},
        async submitRating(){
            if(!this.rModal.rating)return;
            this.rModal.sub=true;
            try{
                const fd=new FormData();
                fd.append('job_id',this.rModal.job.id);
                fd.append('rating',this.rModal.rating);
                fd.append('review',this.rModal.review);
                const r=await fetch('../../api/jobs/submit_rating.php',{method:'POST',body:fd});
                const d=await r.json();
                if(d.success){this.showMsg('s','✓ '+d.message);this.rModal.open=false;this.loadJobs();}
                else this.showMsg('e',d.message);
            }catch(e){this.showMsg('e','Request failed.');}
            finally{this.rModal.sub=false;}
        },

        async respondExt(extId,decision,jobId){
            try{
                const fd=new FormData();fd.append('extension_id',extId);fd.append('decision',decision);
                const r=await fetch('../../api/jobs/respond_extension.php',{method:'POST',body:fd});
                const d=await r.json();
                if(d.success){this.showMsg('s',d.message);this.loadJobs();}
                else this.showMsg('e',d.message);
            }catch(e){this.showMsg('e','Request failed.');}
        },

        async submitFlagResponse(flagId,jobId){
            const response=this.flagResponses[flagId];
            if(!response||!response.trim()){this.showMsg('e','Please write a response first.');return;}
            try{
                const fd=new FormData();fd.append('flag_id',flagId);fd.append('response',response.trim());
                const r=await fetch('../../api/jobs/respond_flag.php',{method:'POST',body:fd});
                const d=await r.json();
                if(d.success){this.showMsg('s','Response submitted. An admin will review both sides.');this.loadJobs();}
                else this.showMsg('e',d.message);
            }catch(e){this.showMsg('e','Request failed.');}
        },

        // ── Flag Issue modal ──────────────────────────────────────────────
        openFlagModal(job){
            this.fModal={open:true,job,category:'',description:'',sub:false};
        },

        async submitFlag(){
            if(!this.fModal.category||!this.fModal.description.trim())return;
            this.fModal.sub=true;
            try{
                const fd=new FormData();
                fd.append('job_id',   this.fModal.job.id);
                fd.append('category', this.fModal.category);
                fd.append('description', this.fModal.description.trim());
                const r=await fetch('../../api/jobs/flag_issue.php',{method:'POST',body:fd});
                const d=await r.json();
                if(d.success){
                    this.showMsg('s','🚩 Issue flagged. Our admin team will review it shortly.');
                    this.fModal.open=false;
                    this.loadJobs();
                }else{
                    this.showMsg('e',d.message||'Failed to submit flag.');
                }
            }catch(e){this.showMsg('e','Request failed.');}
            finally{this.fModal.sub=false;}
        },

        // ── Withdraw flag ─────────────────────────────────────────────────
        async withdrawFlag(flagId, jobId){
            if(!confirm('Withdraw your flag? This will remove the dispute and return the job to in-progress.'))return;
            try{
                const fd=new FormData();
                fd.append('flag_id', flagId);
                const r=await fetch('../../api/jobs/withdraw_flag.php',{method:'POST',body:fd});
                const d=await r.json();
                if(d.success){
                    this.showMsg('s','Flag withdrawn. Job is back in progress.');
                    this.loadJobs();
                }else{
                    this.showMsg('e',d.message||'Failed to withdraw flag.');
                }
            }catch(e){this.showMsg('e','Request failed.');}
        },

        showMsg(t,text){this.msg={t,text};setTimeout(()=>this.msg=null,5000);},
        ago(s){const sec=Math.floor((new Date()-new Date(s))/1000);if(sec<60)return'just now';if(sec<3600)return Math.floor(sec/60)+'m ago';if(sec<86400)return Math.floor(sec/3600)+'h ago';return Math.floor(sec/86400)+'d ago';},

        async loadNotif(){
            try{const r=await fetch('../../api/jobs/get_notifications.php');const d=await r.json();if(d.success&&d.notifications.count>0){const b=document.getElementById('notifBadge');b.textContent=d.notifications.count;b.style.display='inline-flex';}}catch(e){}
        }
    },
    mounted(){this.loadJobs();this.loadNotif();setInterval(this.loadNotif,30000);}
}).mount('#app');
</script>
</body>
</html>