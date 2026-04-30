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
    <title>My Proposals - TaskConnect</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <link rel="stylesheet" href="../assets/css/handyman.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <style>
        .job-imgs-strip { display:flex; gap:6px; margin-top:.875rem; overflow-x:auto; padding-bottom:2px; }
        .job-img-th { width:68px; height:68px; border-radius:7px; object-fit:cover; flex-shrink:0; border:1.5px solid #e5e7eb; cursor:pointer; transition:transform .15s,border-color .15s; }
        .job-img-th:hover { transform:scale(1.06); border-color:#2F8F4E; }
        .job-img-more { width:68px; height:68px; border-radius:7px; background:#f3f4f6; border:1.5px dashed #d1d5db; display:flex; align-items:center; justify-content:center; font-size:.8125rem; font-weight:700; color:#6b7280; flex-shrink:0; cursor:pointer; }
        .job-img-more:hover { background:#e5e7eb; }
        .lb-ov { position:fixed; inset:0; background:rgba(0,0,0,.92); z-index:3000; display:flex; align-items:center; justify-content:center; padding:1rem; }
        .lb-ov img { max-width:90vw; max-height:85vh; border-radius:8px; object-fit:contain; }
        .lb-x { position:absolute; top:1rem; right:1rem; width:40px; height:40px; border-radius:50%; background:rgba(255,255,255,.15); border:none; color:#fff; font-size:1.25rem; cursor:pointer; display:flex; align-items:center; justify-content:center; }
        .lb-x:hover { background:rgba(255,255,255,.3); }
        .lb-arr { position:absolute; top:50%; transform:translateY(-50%); width:44px; height:44px; border-radius:50%; background:rgba(255,255,255,.15); border:none; color:#fff; font-size:1.5rem; cursor:pointer; display:flex; align-items:center; justify-content:center; }
        .lb-arr:hover { background:rgba(255,255,255,.3); }
        .lb-prev { left:1rem; } .lb-next { right:1rem; }
        .lb-ctr { position:absolute; bottom:1rem; left:50%; transform:translateX(-50%); color:rgba(255,255,255,.65); font-size:.875rem; }
        /* rate/total pills on proposal card */
        .proposal-financials { display:flex; gap:.75rem; flex-wrap:wrap; margin-top:.75rem; }
        .fin-pill { display:inline-flex; align-items:center; gap:4px; padding:4px 12px; border-radius:20px; font-size:.8125rem; font-weight:700; }
        .fin-rate  { background:#eff6ff; color:#1e40af; }
        .fin-hours { background:#f5f3ff; color:#5b21b6; }
        .fin-total { background:#f0fdf4; color:#166534; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="nav-container">
        <a href="home.php" class="nav-brand"><span class="brand-text"><span style="color:#3b82f6">Task</span>Connect</span></a>
        <button class="nav-toggle" id="navToggle"><span class="hamburger"></span></button>
        <div class="nav-menu" id="navMenu">
            <div class="nav-links">
                <a href="home.php"      class="nav-link"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg><span>Dashboard</span></a>
                <a href="jobs.php"      class="nav-link"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg><span>Browse Jobs</span></a>
                <a href="proposals.php" class="nav-link active"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg><span>Proposals</span><span class="nav-badge" id="notifBadge" style="display:none;"></span></a>
                <a href="active.php"    class="nav-link"><svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg><span>Active Jobs</span></a>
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
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title">My Proposals</h1>
            <p class="hero-subtitle">Track all your submitted proposals and their status</p>
        </div>
    </div>
</div>

<div id="app" class="container">
    <div class="tabs-container">
        <button v-for="f in filters" :key="f.v" :class="['tab-button',{active:tab===f.v,'tab-active':tab===f.v}]" @click="tab=f.v">
            {{ f.l }}<span v-if="count(f.v)>0" class="tab-count">{{ count(f.v) }}</span>
        </button>
    </div>

    <div v-if="loading" class="loading-state"><div class="spinner"></div><p>Loading proposals...</p></div>
    <div v-else-if="filtered.length===0" class="empty-state-card">
        <svg class="empty-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <h3>No {{ tab==='all'?'':tab }} proposals yet</h3>
        <p v-if="tab==='all'">Start by <a href="jobs.php">browsing available jobs</a></p>
    </div>

    <div v-else class="proposals-list">
        <div v-for="p in filtered" :key="p.proposal_id" class="proposal-card">

            <div class="proposal-header">
                <div class="proposal-title-section">
                    <h3 class="proposal-job-title">{{ p.job_title }}</h3>
                    <div class="proposal-badges">
                        <span class="status-badge" :class="`status-${p.proposal_status}`">{{ p.proposal_status }}</span>
                        <span class="status-badge" :class="`status-${p.job_status.replace('_','-')}`">Job: {{ p.job_status.replace('_',' ') }}</span>
                    </div>
                </div>
                <div class="proposal-meta">
                    <span class="meta-time">{{ ago(p.proposal_created_at) }}</span>
                </div>
            </div>

            <div class="job-info-section">
                <div class="info-row"><span class="info-label">Customer:</span><span class="info-value">{{ p.customer_name }}</span></div>
                <div class="info-row"><span class="info-label">Category:</span><span class="info-value">{{ p.job_category }}</span></div>
                <div class="info-row" v-if="p.job_location"><span class="info-label">Location:</span><span class="info-value">{{ p.job_location }}</span></div>
            </div>

            <div class="description-section">
                <h4 class="section-subtitle">Job Description</h4>
                <p class="description-text">{{ p.job_description }}</p>

                <!-- ── Job images ── -->
                <div v-if="p.images && p.images.length" class="job-imgs-strip">
                    <img v-for="(img,idx) in p.images.slice(0,4)" :key="img.id"
                        :src="img.url" :alt="img.original_name"
                        class="job-img-th"
                        @click="openLb(p.images,idx)">
                    <div v-if="p.images.length>4" class="job-img-more" @click="openLb(p.images,4)">+{{ p.images.length-4 }}</div>
                </div>
            </div>

            <div class="your-proposal-section">
                <h4 class="section-subtitle">Your Proposal</h4>
                <p class="proposal-message">{{ p.proposal_message }}</p>
                <div class="proposal-financials">
                    <span class="fin-pill fin-rate">€{{ parseFloat(p.proposed_rate).toFixed(2) }}/hr</span>
                    <span v-if="p.estimated_hours" class="fin-pill fin-hours">{{ p.estimated_hours }} hrs</span>
                    <span v-if="p.estimated_total" class="fin-pill fin-total">€{{ parseFloat(p.estimated_total).toFixed(2) }} total</span>
                </div>
            </div>

            <div v-if="p.proposal_status==='accepted'" class="status-alert status-success">
                <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div><p class="alert-title">Proposal accepted!</p><p class="alert-description">This job is now in your <a href="active.php">Active Jobs</a></p></div>
            </div>
            <div v-else-if="p.proposal_status==='rejected'" class="status-alert status-error">
                <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div><p class="alert-title">Proposal not selected</p><p class="alert-description">Keep bidding on other jobs!</p></div>
            </div>
            <div v-else-if="p.proposal_status==='pending'" class="status-alert status-pending">
                <svg class="alert-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div><p class="alert-title">Awaiting customer decision</p><p class="alert-description">The customer is reviewing your proposal</p></div>
            </div>
        </div>
    </div>

    <!-- Lightbox -->
    <div v-if="lb.open" class="lb-ov" @click.self="lb.open=false">
        <button class="lb-x" @click="lb.open=false">✕</button>
        <button v-if="lb.imgs.length>1" class="lb-arr lb-prev" @click="lbStep(-1)">‹</button>
        <img :src="lb.imgs[lb.idx].url" :alt="lb.imgs[lb.idx].original_name">
        <button v-if="lb.imgs.length>1" class="lb-arr lb-next" @click="lbStep(1)">›</button>
        <div v-if="lb.imgs.length>1" class="lb-ctr">{{ lb.idx+1 }} / {{ lb.imgs.length }}</div>
    </div>
</div>

<script>
document.getElementById('navToggle').addEventListener('click',()=>document.getElementById('navMenu').classList.toggle('active'));
const {createApp}=Vue;
createApp({
    data(){return{all:[],tab:'all',loading:true,filters:[{v:'all',l:'All'},{v:'pending',l:'Pending'},{v:'accepted',l:'Accepted'},{v:'rejected',l:'Rejected'}],lb:{open:false,imgs:[],idx:0}};},
    computed:{filtered(){return this.tab==='all'?this.all:this.all.filter(p=>p.proposal_status===this.tab);}},
    methods:{
        count(v){return v==='all'?this.all.length:this.all.filter(p=>p.proposal_status===v).length;},
        async load(){
            this.loading=true;
            try{
                const r=await fetch('../../api/jobs/get_handyman_proposals.php');
                const d=await r.json();
                if(d.success){
                    const proposals=d.proposals.sort((a,b)=>new Date(b.proposal_created_at)-new Date(a.proposal_created_at));
                    // Fetch images for each job in parallel
                    this.all=await Promise.all(proposals.map(async p=>{
                        p.images=await this.fetchImgs(p.job_id||p.job_request_id);
                        return p;
                    }));
                }
            }catch(e){console.error(e);}finally{this.loading=false;}
        },
        async fetchImgs(jobId){
            if(!jobId)return[];
            try{const r=await fetch(`../../api/jobs/get_job_images.php?job_id=${jobId}`);const d=await r.json();return d.success?d.images:[];}catch(e){return[];}
        },
        openLb(imgs,idx){this.lb={open:true,imgs,idx};document.body.style.overflow='hidden';},
        lbStep(dir){this.lb.idx=(this.lb.idx+dir+this.lb.imgs.length)%this.lb.imgs.length;},
        ago(s){const sec=Math.floor((new Date()-new Date(s))/1000);if(sec<60)return'just now';if(sec<3600)return Math.floor(sec/60)+'m ago';if(sec<86400)return Math.floor(sec/3600)+'h ago';return Math.floor(sec/86400)+'d ago';},
        async loadNotif(){try{const r=await fetch('../../api/jobs/get_notifications.php');const d=await r.json();if(d.success&&d.notifications.count>0){const b=document.getElementById('notifBadge');b.textContent=d.notifications.count;b.style.display='inline-flex';}}catch(e){}}
    },
    mounted(){
        this.load();this.loadNotif();setInterval(this.loadNotif,30000);
        document.addEventListener('keydown',e=>{if(!this.lb.open)return;if(e.key==='ArrowRight')this.lbStep(1);if(e.key==='ArrowLeft')this.lbStep(-1);if(e.key==='Escape'){this.lb.open=false;document.body.style.overflow='';}});
    }
}).mount('#app');
</script>
</body>
</html>