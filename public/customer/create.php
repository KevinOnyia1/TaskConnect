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
    <title>Post Job Request - TaskConnect</title>
    <link rel="stylesheet" href="../assets/css/global.css">
    <link rel="stylesheet" href="../assets/css/customer.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <style>
        /* ── Image uploader ── */
        .upload-zone {
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            padding: 2rem 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            background: #fafafa;
            position: relative;
        }
        .upload-zone:hover,
        .upload-zone.dragover {
            border-color: #2F8F4E;
            background: #f0fdf4;
        }
        .upload-zone input[type="file"] {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .upload-icon {
            width: 44px;
            height: 44px;
            color: #9ca3af;
            margin: 0 auto 0.75rem;
        }
        .upload-zone.dragover .upload-icon { color: #2F8F4E; }
        .upload-title {
            font-size: 0.9375rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 4px;
        }
        .upload-hint {
            font-size: 0.8125rem;
            color: #6b7280;
        }
        .upload-limit {
            font-size: 0.75rem;
            color: #9ca3af;
            margin-top: 4px;
        }

        /* ── Preview grid ── */
        .preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 0.75rem;
            margin-top: 1rem;
        }
        .preview-item {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 1;
            background: #f3f4f6;
            border: 1.5px solid #e5e7eb;
        }
        .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .preview-remove {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 22px;
            height: 22px;
            background: rgba(0,0,0,0.65);
            color: #fff;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            line-height: 1;
            transition: background 0.15s;
        }
        .preview-remove:hover { background: #ef4444; }
        .preview-name {
            position: absolute;
            bottom: 0; left: 0; right: 0;
            background: rgba(0,0,0,0.5);
            color: #fff;
            font-size: 0.6875rem;
            padding: 3px 6px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ── Error item ── */
        .upload-error-list {
            margin-top: 0.75rem;
        }
        .upload-error-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.8125rem;
            color: #dc2626;
            padding: 4px 0;
        }

        /* ── Market avg banner ── */
        .market-hint {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: #1e40af;
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
        }
        .market-hint svg { flex-shrink: 0; width: 18px; height: 18px; margin-top: 1px; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="home.php" class="nav-brand">
                <span class="brand-text"><span style="color:#3b82f6">Task</span>Connect</span>
            </a>
            <button class="nav-toggle" id="navToggle"><span class="hamburger"></span></button>
            <div class="nav-menu" id="navMenu">
                <div class="nav-links">
                    <a href="home.php" class="nav-link">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>
                    <a href="create.php" class="nav-link active">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Post Job</span>
                    </a>
                    <a href="requests.php" class="nav-link">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        <span>My Requests</span>
                        <span class="nav-badge" id="notifBadge" style="display:none;"></span>
                    </a>
                </div>
                <div class="nav-user">
                    <div class="user-info">
                        <div class="user-avatar"><?php echo strtoupper(substr($userName,0,1)); ?></div>
                        <div class="user-details">
                            <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                            <div class="user-role">Customer</div>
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

    <!-- Hero -->
    <div class="hero-section hero-section-compact">
        <div class="container">
            <div class="hero-content">
                <h1 class="hero-title">Post a New Job Request</h1>
                <p class="hero-subtitle">Describe what you need and handymen will send you proposals</p>
            </div>
        </div>
    </div>

    <!-- App -->
    <div id="app" class="container">
        <div class="form-container">
            <div class="form-card">

                <div v-if="message" class="alert" :class="message.type === 'success' ? 'alert-success' : 'alert-error'">
                    {{ message.text }}
                </div>

                <form @submit.prevent="createJob">

                    <!-- Title -->
                    <div class="form-group">
                        <label class="form-label">
                            <svg class="label-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Job Title *
                        </label>
                        <input v-model="form.title" type="text" class="form-input"
                            placeholder="e.g., Fix Leaking Kitchen Sink" required>
                        <small class="form-hint">Be specific and clear about what you need</small>
                    </div>

                    <!-- Description -->
                    <div class="form-group">
                        <label class="form-label">
                            <svg class="label-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                            Description *
                        </label>
                        <textarea v-model="form.description" class="form-textarea"
                            placeholder="Describe the work in detail — what's the problem, when do you need it done, any specific requirements?"
                            required rows="6"></textarea>
                        <small class="form-hint">More detail = better proposals</small>
                    </div>

                    <!-- Category -->
                    <div class="form-group">
                        <label class="form-label">
                            <svg class="label-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            Category *
                        </label>
                        <select v-model="form.category_id" class="form-select" @change="onCategoryChange" required>
                            <option value="">Select a category</option>
                            <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                                {{ cat.icon }} {{ cat.name }}
                            </option>
                        </select>
                    </div>

                    <!-- Location -->
                    <div class="form-group">
                        <label class="form-label">
                            <svg class="label-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            Location
                        </label>
                        <input v-model="form.location" type="text" class="form-input"
                            placeholder="e.g., Pembroke, Malta">
                        <small class="form-hint">Help handymen know if they can reach you</small>
                    </div>

                    <!-- Budget -->
                    <div class="form-group">
                        <label class="form-label">
                            <svg class="label-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Budget (€)
                        </label>
                        <div class="input-with-prefix">
                            <span class="input-prefix">€</span>
                            <input v-model.number="form.budget" type="number"
                                class="form-input-with-prefix" step="0.01" min="0" placeholder="0.00">
                        </div>
                        <!-- Market average hint -->
                        <div v-if="loadingMarket" class="market-hint" style="margin-top:0.5rem;">
                            <span style="color:#6b7280;font-size:0.8125rem;">Loading market data...</span>
                        </div>
                        <div v-else-if="marketAvg" class="market-hint">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>
                                Based on <strong>{{ marketAvg.sample_size }} recent jobs</strong> in this category —
                                avg €{{ marketAvg.avg_rate }}/hr × {{ marketAvg.avg_hours }}hrs =
                                <strong>€{{ marketAvg.avg_total }} typical total</strong>. Use this as a guide.
                            </span>
                        </div>
                        <small class="form-hint">Optional — leave blank to accept open proposals</small>
                    </div>

                    <!-- ── IMAGE UPLOAD ── -->
                    <div class="form-group">
                        <label class="form-label">
                            <svg class="label-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            Photos <span style="color:#6b7280;font-weight:400;">(Optional — up to 5 images)</span>
                        </label>

                        <!-- Drop zone -->
                        <div class="upload-zone"
                            :class="{ dragover: isDragging }"
                            @dragover.prevent="isDragging = true"
                            @dragleave.prevent="isDragging = false"
                            @drop.prevent="onDrop">
                            <input type="file" accept="image/*" multiple ref="fileInput" @change="onFileSelect">
                            <svg class="upload-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <div class="upload-title">
                                {{ isDragging ? 'Drop photos here' : 'Click or drag & drop photos here' }}
                            </div>
                            <div class="upload-hint">Show handymen exactly what needs fixing</div>
                            <div class="upload-limit">JPG, PNG, GIF, WebP · Max 5MB per image · Up to 5 images</div>
                        </div>

                        <!-- Upload errors -->
                        <div v-if="uploadErrors.length" class="upload-error-list">
                            <div v-for="err in uploadErrors" :key="err" class="upload-error-item">
                                <svg style="width:14px;height:14px;flex-shrink:0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ err }}
                            </div>
                        </div>

                        <!-- Preview grid -->
                        <div v-if="previews.length" class="preview-grid">
                            <div v-for="(p, idx) in previews" :key="idx" class="preview-item">
                                <img :src="p.url" :alt="p.name">
                                <button type="button" class="preview-remove" @click="removeImage(idx)" title="Remove">×</button>
                                <div class="preview-name">{{ p.name }}</div>
                            </div>
                            <!-- "Add more" slot if under 5 -->
                            <div v-if="previews.length < 5" class="preview-item"
                                style="cursor:pointer;display:flex;align-items:center;justify-content:center;border:2px dashed #d1d5db;"
                                @click="$refs.fileInput.click()">
                                <svg style="width:28px;height:28px;color:#9ca3af;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="form-actions">
                        <button type="submit" class="btn-primary" :disabled="submitting">
                            <svg v-if="!submitting" class="btn-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            <span v-if="submitting" class="spinner-small"></span>
                            {{ submitting ? 'Posting...' : 'Post Job Request' }}
                        </button>
                        <a href="home.php" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </div><!-- /form-card -->

            <!-- Tips -->
            <div class="tips-card">
                <h3 class="tips-title">
                    <svg class="tips-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                    Tips for Getting Better Proposals
                </h3>
                <ul class="tips-list">
                    <li class="tip-item">
                        <svg class="tip-check" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span><strong>Add photos:</strong> Pictures of the problem get faster, more accurate proposals</span>
                    </li>
                    <li class="tip-item">
                        <svg class="tip-check" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span><strong>Be specific:</strong> Include exact details about the work needed</span>
                    </li>
                    <li class="tip-item">
                        <svg class="tip-check" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span><strong>Set a budget:</strong> Use the market average hint as a starting point</span>
                    </li>
                    <li class="tip-item">
                        <svg class="tip-check" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span><strong>Respond quickly:</strong> Reply to proposals within 24–48 hours</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <script>
    document.getElementById('navToggle').addEventListener('click', () => {
        document.getElementById('navMenu').classList.toggle('active');
    });

    const { createApp } = Vue;
    createApp({
        data() {
            return {
                form: { title:'', description:'', category_id:'', location:'', budget:'' },
                categories:    [],
                marketAvg:     null,
                loadingMarket: false,
                // Image state
                selectedFiles: [],   // actual File objects
                previews:      [],   // { url, name } for display
                uploadErrors:  [],
                isDragging:    false,
                submitting:    false,
                message:       null,
            };
        },
        methods: {
            // ── Load categories from master list ───────────────────
            async loadCategories() {
                try {
                    const r = await fetch('../../api/services/get_services.php');
                    const d = await r.json();
                    if (d.success) this.categories = d.categories;
                } catch(e) { console.error('Failed to load categories'); }
            },

            // ── Market average when category changes ───────────────
            async onCategoryChange() {
                this.marketAvg = null;
                if (!this.form.category_id) return;
                this.loadingMarket = true;
                try {
                    const r = await fetch(`../../api/jobs/get_market_avg.php?category_id=${this.form.category_id}`);
                    const d = await r.json();
                    if (d.success && d.market_data) this.marketAvg = d.market_data;
                } catch(e) {} finally { this.loadingMarket = false; }
            },

            // ── Image selection (file input) ───────────────────────
            onFileSelect(event) {
                this.addFiles(Array.from(event.target.files));
                // Reset input so same file can be re-selected if removed
                event.target.value = '';
            },

            // ── Drag and drop ──────────────────────────────────────
            onDrop(event) {
                this.isDragging = false;
                const files = Array.from(event.dataTransfer.files).filter(f => f.type.startsWith('image/'));
                this.addFiles(files);
            },

            // ── Core: validate and add files ───────────────────────
            addFiles(files) {
                this.uploadErrors = [];
                const maxSize = 5 * 1024 * 1024;
                const slots   = 5 - this.selectedFiles.length;

                if (files.length > slots) {
                    this.uploadErrors.push(`You can only add ${slots} more image${slots===1?'':'s'} (max 5 total)`);
                    files = files.slice(0, slots);
                }

                files.forEach(file => {
                    if (!file.type.startsWith('image/')) {
                        this.uploadErrors.push(`${file.name} is not an image`);
                        return;
                    }
                    if (file.size > maxSize) {
                        this.uploadErrors.push(`${file.name} is too large (max 5MB)`);
                        return;
                    }
                    this.selectedFiles.push(file);
                    this.previews.push({
                        url:  URL.createObjectURL(file),
                        name: file.name,
                    });
                });
            },

            // ── Remove a specific image ────────────────────────────
            removeImage(idx) {
                URL.revokeObjectURL(this.previews[idx].url);
                this.selectedFiles.splice(idx, 1);
                this.previews.splice(idx, 1);
            },

            // ── Submit ─────────────────────────────────────────────
            async createJob() {
                this.submitting = true;
                this.message    = null;

                try {
                    const fd = new FormData();
                    fd.append('title',       this.form.title);
                    fd.append('description', this.form.description);
                    fd.append('category_id', this.form.category_id);
                    fd.append('location',    this.form.location);
                    fd.append('budget',      this.form.budget);

                    // Append each image under the key images[]
                    this.selectedFiles.forEach(file => fd.append('images[]', file));

                    const r    = await fetch('../../api/jobs/create.php', { method:'POST', body:fd });
                    const text = await r.text();
                    let d;
                    try { d = JSON.parse(text); }
                    catch(e) {
                        this.message = { type:'error', text:'Server error: ' + text.substring(0,120) };
                        this.submitting = false;
                        return;
                    }

                    if (d.success) {
                        const imgText = d.images_uploaded > 0 ? ` (${d.images_uploaded} photo${d.images_uploaded>1?'s':''} uploaded)` : '';
                        this.message  = { type:'success', text: d.message + imgText + ' Redirecting...' };
                        if (d.warnings && d.warnings.length) {
                            this.uploadErrors = d.warnings;
                        }
                        setTimeout(() => { window.location.href = 'requests.php'; }, 2000);
                    } else {
                        this.message   = { type:'error', text: d.message };
                        this.submitting = false;
                    }
                } catch(e) {
                    this.message   = { type:'error', text:'Network error: ' + e.message };
                    this.submitting = false;
                }
            },

            async loadNotifications() {
                try {
                    const r = await fetch('../../api/jobs/get_notifications.php');
                    const d = await r.json();
                    if (d.success && d.notifications.count > 0) {
                        const b = document.getElementById('notifBadge');
                        b.textContent = d.notifications.count;
                        b.style.display = 'inline-flex';
                    }
                } catch(e) {}
            }
        },
        mounted() {
            this.loadCategories();
            this.loadNotifications();
        },
        beforeUnmount() {
            // Clean up object URLs to avoid memory leaks
            this.previews.forEach(p => URL.revokeObjectURL(p.url));
        }
    }).mount('#app');
    </script>
</body>
</html>