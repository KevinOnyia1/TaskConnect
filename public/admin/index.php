<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../login.php'); exit();
}
$adminName = $_SESSION['user_name'];
require_once '../../config/database.php';
$conn = getDBConnection();

$stats = [];
$stats['users']     = $conn->query("SELECT COUNT(*) as c FROM users WHERE user_type != 'admin'")->fetch_assoc()['c'];
$stats['customers'] = $conn->query("SELECT COUNT(*) as c FROM users WHERE user_type='customer'")->fetch_assoc()['c'];
$stats['handymen']  = $conn->query("SELECT COUNT(*) as c FROM users WHERE user_type='handyman'")->fetch_assoc()['c'];
$stats['jobs']      = $conn->query("SELECT COUNT(*) as c FROM job_requests")->fetch_assoc()['c'];
$stats['open_jobs'] = $conn->query("SELECT COUNT(*) as c FROM job_requests WHERE status='open'")->fetch_assoc()['c'];
$stats['disputes']  = $conn->query("SELECT COUNT(*) as c FROM job_flags WHERE status IN ('open','responded')")->fetch_assoc()['c'];
$stats['completed'] = $conn->query("SELECT COUNT(*) as c FROM job_requests WHERE status='completed'")->fetch_assoc()['c'];
$ratingRow          = $conn->query("SELECT ROUND(AVG(rating),1) as avg FROM ratings")->fetch_assoc();
$stats['ratings']   = $ratingRow['avg'] ?? '—';
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — TaskConnect</title>
<script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#f1f5f9;color:#1e293b;line-height:1.6;min-height:100vh;}
a{text-decoration:none;color:inherit;}

/* ── Layout ── */
.layout{display:flex;min-height:100vh;}

/* ── Sidebar ── */
.sidebar{width:250px;flex-shrink:0;background:linear-gradient(180deg,#1e293b 0%,#0f172a 100%);color:#cbd5e1;display:flex;flex-direction:column;position:fixed;top:0;left:0;height:100vh;overflow-y:auto;z-index:100;}
.sb-brand{padding:1.5rem 1.25rem 1rem;border-bottom:1px solid rgba(255,255,255,.08);}
.sb-brand h1{font-size:1.125rem;font-weight:800;color:#fff;letter-spacing:-.02em;}
.sb-brand span{font-size:.75rem;color:#64748b;margin-top:2px;display:block;}
.sb-nav{flex:1;padding:.75rem 0;}
.sb-section{padding:.625rem 1.25rem .25rem;font-size:.6875rem;font-weight:700;text-transform:uppercase;letter-spacing:.1em;color:#475569;}
.sb-btn{display:flex;align-items:center;gap:.625rem;width:100%;padding:.7rem 1.25rem;background:none;border:none;color:#94a3b8;font-size:.875rem;font-weight:500;cursor:pointer;text-align:left;transition:all .15s;border-right:3px solid transparent;}
.sb-btn:hover{background:rgba(255,255,255,.05);color:#e2e8f0;}
.sb-btn.active{background:rgba(59,130,246,.15);color:#60a5fa;border-right-color:#3b82f6;}
.sb-btn svg{width:17px;height:17px;flex-shrink:0;}
.sb-badge{margin-left:auto;background:#ef4444;color:#fff;font-size:.6875rem;padding:2px 7px;border-radius:10px;font-weight:700;}
.sb-footer{padding:1.25rem;border-top:1px solid rgba(255,255,255,.08);}
.sb-user{display:flex;align-items:center;gap:.625rem;margin-bottom:.875rem;}
.sb-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#8b5cf6);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.875rem;flex-shrink:0;}
.sb-user-name{font-size:.875rem;font-weight:600;color:#e2e8f0;}
.sb-user-role{font-size:.75rem;color:#64748b;}
.sb-logout{display:block;padding:.5rem;background:rgba(255,255,255,.05);border-radius:6px;font-size:.8125rem;color:#94a3b8;text-align:center;transition:all .15s;}
.sb-logout:hover{background:rgba(255,255,255,.1);color:#e2e8f0;}

/* ── Main ── */
.main{margin-left:250px;flex:1;display:flex;flex-direction:column;min-height:100vh;}
.topbar{background:#fff;border-bottom:1px solid #e2e8f0;padding:.875rem 2rem;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50;}
.topbar-title{font-size:1.125rem;font-weight:700;color:#1e293b;}
.topbar-date{font-size:.8125rem;color:#94a3b8;}
.content{padding:2rem;flex:1;}

/* ── Stats ── */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:1.25rem;margin-bottom:2rem;}
.stat{background:#fff;border-radius:12px;padding:1.5rem;border:1px solid #e2e8f0;display:flex;align-items:center;gap:1rem;}
.stat-icon{width:48px;height:48px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.stat-icon svg{width:24px;height:24px;}
.si-blue{background:#dbeafe;color:#2563eb;}
.si-green{background:#dcfce7;color:#16a34a;}
.si-red{background:#fee2e2;color:#dc2626;}
.si-yellow{background:#fef9c3;color:#ca8a04;}
.stat-val{font-size:1.875rem;font-weight:800;color:#1e293b;line-height:1;}
.stat-lbl{font-size:.8125rem;color:#64748b;margin-top:.25rem;}
.stat-sub{font-size:.75rem;color:#94a3b8;margin-top:.375rem;}

/* ── Alert ── */
.alert{padding:.875rem 1.25rem;border-radius:8px;margin-bottom:1.5rem;font-size:.875rem;font-weight:500;border-left:4px solid;}
.alert-s{background:#dcfce7;color:#166534;border-color:#22c55e;}
.alert-e{background:#fee2e2;color:#991b1b;border-color:#ef4444;}

/* ── Dispute banner ── */
.dispute-banner{background:#fef2f2;border:1px solid #fca5a5;border-radius:10px;padding:1rem 1.5rem;margin-bottom:1.5rem;display:flex;justify-content:space-between;align-items:center;cursor:pointer;transition:all .15s;}
.dispute-banner:hover{background:#fee2e2;}
.dispute-banner-left{display:flex;align-items:center;gap:.75rem;}
.dispute-banner-text strong{font-weight:700;color:#991b1b;display:block;}
.dispute-banner-text span{font-size:.875rem;color:#b91c1c;}

/* ── Tabs ── */
.tabs{display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap;}
.tab{padding:.5rem 1rem;border:1.5px solid #e2e8f0;border-radius:8px;background:#fff;font-size:.875rem;font-weight:600;color:#64748b;cursor:pointer;transition:all .15s;}
.tab:hover{border-color:#94a3b8;}
.tab.active{border-color:#3b82f6;background:#3b82f6;color:#fff;}
.tab-count{display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;padding:0 4px;border-radius:9px;font-size:.6875rem;margin-left:.375rem;background:rgba(0,0,0,.08);}
.tab.active .tab-count{background:rgba(255,255,255,.25);}

/* ── Dispute cards ── */
.dispute-card{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:1.5rem;margin-bottom:1rem;border-left:4px solid #e2e8f0;}
.dispute-card.open{border-left-color:#ef4444;}
.dispute-card.responded{border-left-color:#f59e0b;}
.dispute-card.resolved{border-left-color:#22c55e;opacity:.85;}
.dispute-card.withdrawn{border-left-color:#94a3b8;opacity:.75;}
.dc-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:1rem;gap:1rem;}
.dc-title{font-size:1rem;font-weight:700;color:#1e293b;}
.dc-meta{font-size:.8125rem;color:#64748b;margin-top:.25rem;}
.dc-parties{display:grid;grid-template-columns:1fr 1fr;gap:.875rem;margin-bottom:1rem;}
.party-box{background:#f8fafc;border-radius:8px;padding:.875rem;}
.party-lbl{font-size:.6875rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:.375rem;}
.party-name{font-size:.9375rem;font-weight:700;color:#1e293b;margin-bottom:.25rem;}
.party-msg{font-size:.875rem;color:#475569;line-height:1.5;}
.dc-actions{display:flex;gap:.625rem;padding-top:1rem;border-top:1px solid #f1f5f9;flex-wrap:wrap;align-items:center;}
.deadline-tag{display:inline-flex;align-items:center;gap:.375rem;padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;background:#fef3c7;color:#92400e;}
.deadline-tag.expired{background:#fee2e2;color:#991b1b;}

/* Resolve form */
.resolve-box{background:#f0fdf4;border:1px solid #86efac;border-radius:8px;padding:.875rem;margin-bottom:.875rem;font-size:.875rem;color:#166534;}
.resolve-note{width:100%;padding:.625rem .875rem;border:1.5px solid #d1d5db;border-radius:6px;font-size:.875rem;font-family:inherit;resize:vertical;min-height:75px;margin:.625rem 0 .5rem;}
.resolve-note:focus{outline:none;border-color:#3b82f6;}

/* ── Buttons ── */
.btn{display:inline-flex;align-items:center;gap:.375rem;padding:.5rem 1rem;border-radius:7px;font-size:.875rem;font-weight:600;cursor:pointer;border:none;transition:all .15s;white-space:nowrap;}
.btn svg{width:14px;height:14px;}
.btn-green{background:#16a34a;color:#fff;} .btn-green:hover{background:#15803d;}
.btn-blue{background:#2563eb;color:#fff;} .btn-blue:hover{background:#1d4ed8;}
.btn-purple{background:#7c3aed;color:#fff;} .btn-purple:hover{background:#6d28d9;}
.btn-ghost{background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;} .btn-ghost:hover{background:#e2e8f0;}
.btn-red{background:#dc2626;color:#fff;} .btn-red:hover{background:#b91c1c;}
.btn:disabled{opacity:.6;cursor:not-allowed;}

/* ── Table card ── */
.table-card{background:#fff;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden;margin-bottom:1.5rem;}
.tc-header{padding:1.125rem 1.5rem;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;}
.tc-title{font-size:.9375rem;font-weight:700;color:#1e293b;}
.tc-sub{font-size:.8125rem;color:#64748b;margin-top:2px;}
table{width:100%;border-collapse:collapse;}
thead tr{background:#f8fafc;}
th{padding:.75rem 1rem;text-align:left;font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#64748b;border-bottom:1px solid #e2e8f0;}
td{padding:.8rem 1rem;font-size:.875rem;color:#334155;border-bottom:1px solid #f1f5f9;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#f8fafc;}

/* Badges */
.badge{display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:.75rem;font-weight:600;text-transform:capitalize;}
.b-open{background:#dbeafe;color:#1e40af;}
.b-pending{background:#fef3c7;color:#92400e;}
.b-responded{background:#ffedd5;color:#c2410c;}
.b-resolved{background:#dcfce7;color:#166534;}
.b-withdrawn{background:#f1f5f9;color:#64748b;}
.b-in-progress,.b-in_progress{background:#e0e7ff;color:#4338ca;}
.b-completed{background:#dcfce7;color:#166534;}
.b-disputed{background:#fee2e2;color:#dc2626;}
.b-customer{background:#dbeafe;color:#1e40af;}
.b-handyman{background:#dcfce7;color:#166534;}

/* Filter bar */
.filter-bar{display:flex;gap:.75rem;margin-bottom:1.25rem;flex-wrap:wrap;}
.fi{padding:.6rem 1rem;border:1.5px solid #e2e8f0;border-radius:8px;font-size:.875rem;background:#fff;color:#334155;}
.fi:focus{outline:none;border-color:#3b82f6;}

/* Empty / Loading */
.empty{text-align:center;padding:3rem;color:#94a3b8;}
.empty svg{width:44px;height:44px;margin:0 auto 1rem;opacity:.35;}
.spinner-wrap{text-align:center;padding:2.5rem;}
.spinner{width:36px;height:36px;border:3px solid #e2e8f0;border-top-color:#3b82f6;border-radius:50%;animation:spin 1s linear infinite;margin:0 auto 1rem;}
@keyframes spin{to{transform:rotate(360deg);}}

/* Avatar chip */
.av-chip{display:flex;align-items:center;gap:.5rem;}
.av{width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#059669,#047857);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.75rem;font-weight:700;flex-shrink:0;}

@media(max-width:768px){
    .sidebar{width:200px;}
    .main{margin-left:200px;}
    .dc-parties{grid-template-columns:1fr;}
    .stats-grid{grid-template-columns:1fr 1fr;}
}
</style>
</head>
<body>
<div class="layout">

<!-- ══ SIDEBAR ══ -->
<aside class="sidebar">
    <div class="sb-brand">
        <h1>TaskConnect</h1>
        <span>Admin Panel</span>
    </div>
    <nav class="sb-nav" id="sidebar-nav">
        <div class="sb-section">Overview</div>
        <button class="sb-btn active" data-page="dashboard" onclick="setPage('dashboard')">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Dashboard
        </button>
        <div class="sb-section">Moderation</div>
        <button class="sb-btn" data-page="disputes" onclick="setPage('disputes')">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/></svg>
            Disputes
            <?php if ($stats['disputes'] > 0): ?>
            <span class="sb-badge"><?php echo $stats['disputes']; ?></span>
            <?php endif; ?>
        </button>
        <div class="sb-section">Management</div>
        <button class="sb-btn" data-page="users" onclick="setPage('users')">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            Users
        </button>
        <button class="sb-btn" data-page="jobs" onclick="setPage('jobs')">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            Jobs
        </button>
    </nav>
    <div class="sb-footer">
        <div class="sb-user">
            <div class="sb-avatar"><?php echo strtoupper(substr($adminName,0,1)); ?></div>
            <div>
                <div class="sb-user-name"><?php echo htmlspecialchars($adminName); ?></div>
                <div class="sb-user-role">Administrator</div>
            </div>
        </div>
        <a href="../logout.php" class="sb-logout">Sign out</a>
    </div>
</aside>

<!-- ══ MAIN ══ -->
<div class="main" id="app">
    <div class="topbar">
        <span class="topbar-title" id="page-title">Dashboard</span>
        <span class="topbar-date">{{ today }}</span>
    </div>

    <div class="content">
        <div v-if="msg" class="alert" :class="msg.t==='s'?'alert-s':'alert-e'">{{ msg.text }}</div>

        <!-- ══ DASHBOARD ══ -->
        <div v-show="page==='dashboard'">
            <div class="stats-grid">
                <div class="stat">
                    <div class="stat-icon si-blue"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg></div>
                    <div><div class="stat-val"><?php echo $stats['users']; ?></div><div class="stat-lbl">Total Users</div><div class="stat-sub"><?php echo $stats['customers']; ?> customers · <?php echo $stats['handymen']; ?> handymen</div></div>
                </div>
                <div class="stat">
                    <div class="stat-icon si-green"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg></div>
                    <div><div class="stat-val"><?php echo $stats['jobs']; ?></div><div class="stat-lbl">Total Jobs</div><div class="stat-sub"><?php echo $stats['open_jobs']; ?> open · <?php echo $stats['completed']; ?> completed</div></div>
                </div>
                <div class="stat">
                    <div class="stat-icon si-red"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9"/></svg></div>
                    <div><div class="stat-val" :style="'<?php echo $stats['disputes']; ?>'>'0'?'color:#dc2626':''""><?php echo $stats['disputes']; ?></div><div class="stat-lbl">Active Disputes</div><div class="stat-sub">Require admin review</div></div>
                </div>
                <div class="stat">
                    <div class="stat-icon si-yellow"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg></div>
                    <div><div class="stat-val"><?php echo $stats['ratings']; ?>⭐</div><div class="stat-lbl">Avg Rating</div><div class="stat-sub">Across all handymen</div></div>
                </div>
            </div>

            <?php if ($stats['disputes'] > 0): ?>
            <div class="dispute-banner" onclick="setPage('disputes')">
                <div class="dispute-banner-left">
                    <span style="font-size:1.5rem;">🚩</span>
                    <div class="dispute-banner-text">
                        <strong><?php echo $stats['disputes']; ?> active dispute<?php echo $stats['disputes']!=1?'s':''; ?> need attention</strong>
                        <span>Click to review and resolve →</span>
                    </div>
                </div>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:20px;height:20px;color:#dc2626;flex-shrink:0;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </div>
            <?php endif; ?>
        </div>

        <!-- ══ DISPUTES ══ -->
        <div v-show="page==='disputes'">
            <div class="tabs">
                <button v-for="t in dTabs" :key="t.v" :class="['tab',{active:dTab===t.v}]" @click="dTab=t.v">
                    {{ t.l }}<span class="tab-count">{{ disputes.filter(d=>d.status===t.v).length }}</span>
                </button>
            </div>

            <div v-if="dLoading" class="spinner-wrap"><div class="spinner"></div><p style="color:#64748b;">Loading disputes...</p></div>
            <div v-else-if="disputes.filter(d=>d.status===dTab).length===0" class="empty">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p>No {{ dTab }} disputes</p>
            </div>
            <div v-else>
                <div v-for="d in disputes.filter(x=>x.status===dTab)" :key="d.id" class="dispute-card" :class="d.status">
                    <div class="dc-header">
                        <div>
                            <div class="dc-title">{{ d.job_title }}</div>
                            <div class="dc-meta">
                                Flag #{{ d.id }} · <strong>{{ d.flag_category.replace(/_/g,' ') }}</strong> · {{ ago(d.created_at) }}
                                <span class="badge" :class="`b-${d.status}`" style="margin-left:.5rem;">{{ d.status }}</span>
                            </div>
                        </div>
                        <div v-if="d.response_deadline">
                            <span class="deadline-tag" :class="{expired: isExpired(d.response_deadline)}">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:12px;height:12px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ isExpired(d.response_deadline) ? 'Deadline passed' : fmtDeadline(d.response_deadline) }}
                            </span>
                        </div>
                    </div>

                    <div class="dc-parties">
                        <div class="party-box">
                            <div class="party-lbl">🚩 Flagged by — {{ d.flagged_by_type }}</div>
                            <div class="party-name">{{ d.flagged_by_name }}</div>
                            <div class="party-msg">{{ d.description }}</div>
                        </div>
                        <div class="party-box" :style="!d.response?'opacity:.55':''">
                            <div class="party-lbl">💬 Response{{ d.response ? ' — '+d.responded_by_name : '' }}</div>
                            <div class="party-name" v-if="d.response">{{ d.responded_by_name }}</div>
                            <div class="party-msg">{{ d.response || 'Awaiting response...' }}</div>
                        </div>
                    </div>

                    <!-- Resolve form inline -->
                    <div v-if="resolvingId===d.id && d.status!=='resolved' && d.status!=='withdrawn'">
                        <div class="resolve-box">Choose a resolution. The job will resume after this action.</div>
                        <textarea class="resolve-note" v-model="note" placeholder="Admin note (optional)..."></textarea>
                        <div class="dc-actions">
                            <button class="btn btn-green" @click="resolve(d.id,'resolved','neutral')">✓ Resolved — Neutral</button>
                            <button class="btn btn-blue" @click="resolve(d.id,'resolved','favor_customer')">👤 Favour Customer</button>
                            <button class="btn btn-purple" @click="resolve(d.id,'resolved','favor_handyman')">🔧 Favour Handyman</button>
                            <button class="btn btn-red" @click="resolve(d.id,'withdrawn','dismissed')">Dismiss</button>
                            <button class="btn btn-ghost" @click="resolvingId=null">Cancel</button>
                        </div>
                    </div>
                    <div v-else-if="d.status==='open'||d.status==='responded'" class="dc-actions">
                        <button class="btn btn-green" @click="resolvingId=d.id;note=''">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Resolve Dispute
                        </button>
                    </div>
                    <div v-else class="dc-actions" style="color:#94a3b8;font-size:.875rem;">
                        Closed · {{ ago(d.resolved_at||d.created_at) }}
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ USERS ══ -->
        <div v-show="page==='users'">
            <div class="filter-bar">
                <input class="fi" v-model="uSearch" placeholder="Search name or email...">
                <select class="fi" v-model="uType">
                    <option value="">All Types</option>
                    <option value="customer">Customers</option>
                    <option value="handyman">Handymen</option>
                </select>
            </div>
            <div class="table-card">
                <div class="tc-header">
                    <div><div class="tc-title">Users ({{ uFiltered.length }})</div><div class="tc-sub">All registered users</div></div>
                </div>
                <div v-if="uLoading" class="spinner-wrap"><div class="spinner"></div></div>
                <div v-else-if="uFiltered.length===0" class="empty"><p>No users found</p></div>
                <table v-else>
                    <thead><tr><th>Name</th><th>Email</th><th>Type</th><th>Joined</th><th>Jobs</th><th>Rating</th></tr></thead>
                    <tbody>
                        <tr v-for="u in uFiltered" :key="u.id">
                            <td><div class="av-chip"><div class="av">{{ u.name.charAt(0).toUpperCase() }}</div><span style="font-weight:600;">{{ u.name }}</span></div></td>
                            <td style="color:#64748b;">{{ u.email }}</td>
                            <td><span class="badge" :class="`b-${u.user_type}`">{{ u.user_type }}</span></td>
                            <td style="color:#64748b;">{{ fmtDate(u.created_at) }}</td>
                            <td>{{ u.job_count||0 }}</td>
                            <td>{{ u.avg_rating ? parseFloat(u.avg_rating).toFixed(1)+'⭐' : '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ══ JOBS ══ -->
        <div v-show="page==='jobs'">
            <div class="filter-bar">
                <input class="fi" v-model="jSearch" placeholder="Search job title...">
                <select class="fi" v-model="jStatus">
                    <option value="">All Statuses</option>
                    <option value="open">Open</option>
                    <option value="in_progress">In Progress</option>
                    <option value="disputed">Disputed</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
            <div class="table-card">
                <div class="tc-header">
                    <div><div class="tc-title">Jobs ({{ jFiltered.length }})</div><div class="tc-sub">All job requests</div></div>
                </div>
                <div v-if="jLoading" class="spinner-wrap"><div class="spinner"></div></div>
                <div v-else-if="jFiltered.length===0" class="empty"><p>No jobs found</p></div>
                <table v-else>
                    <thead><tr><th>Title</th><th>Customer</th><th>Category</th><th>Handyman</th><th>Status</th><th>Budget</th><th>Posted</th></tr></thead>
                    <tbody>
                        <tr v-for="j in jFiltered" :key="j.id">
                            <td style="font-weight:600;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ j.title }}</td>
                            <td style="color:#64748b;">{{ j.customer_name }}</td>
                            <td>{{ j.category }}</td>
                            <td style="color:#64748b;">{{ j.handyman_name||'—' }}</td>
                            <td><span class="badge" :class="`b-${j.status.replace('_','-')}`">{{ j.status.replace('_',' ') }}</span></td>
                            <td>{{ j.budget ? '€'+parseFloat(j.budget).toFixed(2) : '—' }}</td>
                            <td style="color:#64748b;">{{ fmtDate(j.created_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /content -->
</div><!-- /main -->
</div><!-- /layout -->

<script>
// Sidebar page switching (vanilla — no Vue dependency on sidebar)
function setPage(p) {
    document.querySelectorAll('.sb-btn').forEach(b => b.classList.toggle('active', b.dataset.page===p));
    const titles = {dashboard:'Dashboard',disputes:'Dispute Management',users:'User Management',jobs:'Job Management'};
    document.getElementById('page-title').textContent = titles[p]||p;
    window.__vueApp && window.__vueApp.setPage(p);
}

const {createApp} = Vue;
const app = createApp({
    data(){
        return {
            page:'dashboard', today: new Date().toLocaleDateString('en-GB',{weekday:'long',year:'numeric',month:'long',day:'numeric'}),
            msg: null,
            disputes:[], dLoading:false, dTab:'open',
            dTabs:[{v:'open',l:'Needs Response'},{v:'responded',l:'Responded'},{v:'resolved',l:'Resolved'},{v:'withdrawn',l:'Withdrawn'}],
            resolvingId:null, note:'',
            users:[], uLoading:false, uSearch:'', uType:'',
            jobs:[], jLoading:false, jSearch:'', jStatus:''
        };
    },
    computed:{
        uFiltered(){let u=this.users;if(this.uSearch){const s=this.uSearch.toLowerCase();u=u.filter(x=>x.name.toLowerCase().includes(s)||x.email.toLowerCase().includes(s));}if(this.uType)u=u.filter(x=>x.user_type===this.uType);return u;},
        jFiltered(){let j=this.jobs;if(this.jSearch){const s=this.jSearch.toLowerCase();j=j.filter(x=>x.title.toLowerCase().includes(s));}if(this.jStatus)j=j.filter(x=>x.status===this.jStatus);return j;}
    },
    methods:{
        setPage(p){
            this.page=p;
            if(p==='disputes'&&!this.disputes.length)this.loadDisputes();
            if(p==='users'&&!this.users.length)this.loadUsers();
            if(p==='jobs'&&!this.jobs.length)this.loadJobs();
        },
        async loadDisputes(){
            this.dLoading=true;
            try{const r=await fetch('api/admin_get_disputes.php');const d=await r.json();if(d.success)this.disputes=d.disputes;}
            catch(e){}finally{this.dLoading=false;}
        },
        async resolve(flagId,status,decision){
            try{
                const fd=new FormData();fd.append('flag_id',flagId);fd.append('status',status);fd.append('decision',decision);fd.append('note',this.note);
                const r=await fetch('api/admin_resolve_dispute.php',{method:'POST',body:fd});
                const d=await r.json();
                if(d.success){this.msg={t:'s',text:'✓ '+d.message};this.resolvingId=null;await this.loadDisputes();}
                else this.msg={t:'e',text:d.message};
                setTimeout(()=>this.msg=null,4000);
            }catch(e){this.msg={t:'e',text:'Request failed.'};}
        },
        async loadUsers(){
            this.uLoading=true;
            try{const r=await fetch('api/admin_get_users.php');const d=await r.json();if(d.success)this.users=d.users;}
            catch(e){}finally{this.uLoading=false;}
        },
        async loadJobs(){
            this.jLoading=true;
            try{const r=await fetch('api/admin_get_jobs.php');const d=await r.json();if(d.success)this.jobs=d.jobs;}
            catch(e){}finally{this.jLoading=false;}
        },
        ago(s){const sec=Math.floor((new Date()-new Date(s))/1000);if(sec<60)return'just now';if(sec<3600)return Math.floor(sec/60)+'m ago';if(sec<86400)return Math.floor(sec/3600)+'h ago';if(sec<604800)return Math.floor(sec/86400)+'d ago';return new Date(s).toLocaleDateString();},
        fmtDate(s){return new Date(s).toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'});},
        fmtDeadline(s){return new Date(s).toLocaleString('en-GB',{day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'});},
        isExpired(s){return new Date(s)<new Date();}
    },
    mounted(){this.loadDisputes();}
}).mount('#app');
window.__vueApp = app;
</script>
</body>
</html>