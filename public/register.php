<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - TaskConnect</title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>

    <style>
        /* ── Category Dropdown ─────────────────────────────────── */
        .cat-dropdown { position: relative; }

        .cat-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: #fff;
            cursor: pointer;
            min-height: 42px;
            gap: 8px;
            transition: border-color 0.15s;
        }
        .cat-trigger:hover { border-color: #aaa; }

        .cat-pills { display: flex; flex-wrap: wrap; gap: 4px; flex: 1; }

        .cat-pill {
            display: flex;
            align-items: center;
            gap: 4px;
            background: #e8f0fe;
            color: #1a56db;
            border-radius: 99px;
            padding: 2px 10px;
            font-size: 12px;
            font-weight: 500;
        }
        .cat-pill-x {
            cursor: pointer;
            font-size: 15px;
            line-height: 1;
            opacity: 0.6;
            margin-left: 2px;
        }
        .cat-pill-x:hover { opacity: 1; }

        .cat-placeholder { color: #aaa; font-size: 14px; }

        .cat-chevron {
            font-size: 11px;
            color: #888;
            flex-shrink: 0;
            transition: transform 0.15s;
        }
        .cat-chevron.open { transform: rotate(180deg); }

        .cat-panel {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 8px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            z-index: 200;
            overflow: hidden;
        }

        .cat-search { padding: 8px; border-bottom: 1px solid #eee; }
        .cat-search input {
            width: 100%;
            box-sizing: border-box;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            padding: 7px 10px;
            font-size: 13px;
            outline: none;
            background: #f9f9f9;
            transition: border-color 0.15s;
        }
        .cat-search input:focus { border-color: #1a56db; background: #fff; }

        .cat-list { max-height: 230px; overflow-y: auto; padding: 4px; }

        .cat-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            color: #222;
            transition: background 0.1s;
            user-select: none;
        }
        .cat-item:hover { background: #f5f5f5; }
        .cat-item.checked { background: #eef2ff; color: #1a56db; }

        .cat-check {
            width: 17px;
            height: 17px;
            border: 1.5px solid #ccc;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            background: #fff;
            flex-shrink: 0;
            transition: background 0.1s, border-color 0.1s;
        }
        .cat-item.checked .cat-check {
            background: #1a56db;
            border-color: #1a56db;
            color: #fff;
        }

        .cat-item-icon { font-size: 16px; width: 22px; text-align: center; }

        .cat-empty { padding: 16px; text-align: center; color: #aaa; font-size: 13px; }

        .cat-footer {
            padding: 8px 12px;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #888;
        }
        .cat-footer button {
            background: none;
            border: none;
            color: #1a56db;
            cursor: pointer;
            font-size: 12px;
            padding: 0;
        }
        .cat-footer button:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div id="app" class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">TaskConnect</h1>
                <p class="auth-subtitle">Create your account</p>
            </div>

            <div v-if="message" class="alert" :class="message.type === 'success' ? 'alert-success' : 'alert-error'">
                {{ message.text }}
            </div>

            <form @submit.prevent="register">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input v-model="form.name" type="text" class="form-input" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input v-model="form.email" type="email" class="form-input" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input v-model="form.password" type="password" class="form-input" required>
                </div>

                <div class="form-group">
                    <label class="form-label">I am a</label>
                    <select v-model="form.userType" class="form-select" required>
                        <option value="">Select type</option>
                        <option value="customer">Customer — I need work done</option>
                        <option value="handyman">Handyman — I provide services</option>
                    </select>
                </div>

                <!-- Handyman fields -->
                <template v-if="form.userType === 'handyman'">
                    <div class="form-group">
                        <label class="form-label">Bio</label>
                        <textarea v-model="form.bio" class="form-textarea"
                            placeholder="Tell customers about your experience..."></textarea>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Base Hourly Rate (€)</label>
                        <input v-model.number="form.hourlyRate" type="number"
                            class="form-input" step="0.01" min="0" placeholder="e.g. 25.00">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Service Categories *</label>
                        <small style="display:block;color:#666;font-size:0.8125rem;margin-bottom:6px;">
                            Select all categories you work in.
                        </small>

                        <div v-if="loadingCategories" style="padding:10px;color:#666;font-size:14px;">
                            Loading categories...
                        </div>
                        <div v-else-if="catError" style="padding:10px;color:#dc3545;font-size:14px;">
                            {{ catError }}
                        </div>

                        <!-- Dropdown -->
                        <div v-else class="cat-dropdown" v-click-outside="closeCatDropdown">

                            <!-- Trigger -->
                            <div class="cat-trigger" @click="catOpen = !catOpen">
                                <div class="cat-pills">
                                    <span v-if="form.categoryIds.length === 0" class="cat-placeholder">
                                        Select categories...
                                    </span>
                                    <span v-for="id in form.categoryIds" :key="id" class="cat-pill">
                                        {{ categories.find(c => c.id === id)?.icon }}
                                        {{ categories.find(c => c.id === id)?.name }}
                                        <span class="cat-pill-x" @click.stop="toggleCat(id)">×</span>
                                    </span>
                                </div>
                                <span class="cat-chevron" :class="{ open: catOpen }">▼</span>
                            </div>

                            <!-- Panel -->
                            <div v-if="catOpen" class="cat-panel">
                                <div class="cat-search">
                                    <input
                                        v-model="catQuery"
                                        type="text"
                                        placeholder="Search categories..."
                                        @click.stop
                                        ref="catSearchInput"
                                    >
                                </div>
                                <div class="cat-list">
                                    <div v-if="filteredCats.length === 0" class="cat-empty">
                                        No categories found
                                    </div>
                                    <div
                                        v-for="cat in filteredCats"
                                        :key="cat.id"
                                        class="cat-item"
                                        :class="{ checked: form.categoryIds.includes(cat.id) }"
                                        @click.prevent="toggleCat(cat.id)"
                                    >
                                        <span class="cat-check">{{ form.categoryIds.includes(cat.id) ? '✓' : '' }}</span>
                                        <span class="cat-item-icon">{{ cat.icon }}</span>
                                        <span>{{ cat.name }}</span>
                                    </div>
                                </div>
                                <div class="cat-footer">
                                    <span>{{ form.categoryIds.length }} selected</span>
                                    <button type="button" @click="form.categoryIds = []">Clear all</button>
                                </div>
                            </div>
                        </div>
                        <!-- end dropdown -->

                    </div>
                </template>

                <div class="form-group">
                    <label class="form-label">Profile Image (Optional)</label>
                    <input @change="handleFile" type="file" class="form-input" accept="image/*">
                </div>

                <button type="submit" class="btn btn-primary btn-full" :disabled="submitting">
                    {{ submitting ? 'Registering...' : 'Register' }}
                </button>
            </form>

            <div class="auth-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>

    <script>
        const { createApp } = Vue;

        const app = createApp({
            data() {
                return {
                    form: {
                        name: '', email: '', password: '',
                        userType: '', bio: '', hourlyRate: '',
                        categoryIds: [], profileImage: null
                    },
                    categories: [],
                    loadingCategories: false,
                    catError: null,
                    catOpen: false,
                    catQuery: '',
                    submitting: false,
                    message: null
                };
            },
            computed: {
                filteredCats() {
                    return this.categories.filter(c =>
                        c.name.toLowerCase().includes(this.catQuery.toLowerCase())
                    );
                }
            },
            watch: {
                'form.userType'(val) {
                    if (val === 'handyman' && this.categories.length === 0) {
                        this.loadCategories();
                    }
                },
                catOpen(val) {
                    if (val) {
                        this.$nextTick(() => {
                            this.$refs.catSearchInput?.focus();
                        });
                    }
                }
            },
            methods: {
                async loadCategories() {
                    this.loadingCategories = true;
                    this.catError = null;
                    try {
                        const r = await fetch('../api/services/get_services.php');
                        const text = await r.text();
                        let d;
                        try { d = JSON.parse(text); }
                        catch(e) {
                            this.catError = 'Could not load categories (server error). You can still register and add categories later.';
                            return;
                        }
                        if (d.success) {
                            this.categories = d.categories;
                        } else {
                            this.catError = 'Could not load categories: ' + (d.message || 'Unknown error');
                        }
                    } catch (e) {
                        this.catError = 'Network error loading categories: ' + e.message;
                    } finally {
                        this.loadingCategories = false;
                    }
                },
                toggleCat(id) {
                    const i = this.form.categoryIds.indexOf(id);
                    if (i === -1) {
                        this.form.categoryIds.push(id);
                    } else {
                        this.form.categoryIds.splice(i, 1);
                    }
                },
                closeCatDropdown() {
                    this.catOpen = false;
                },
                handleFile(event) {
                    this.form.profileImage = event.target.files[0];
                },
                async register() {
                    if (this.form.userType === 'handyman' && this.form.categoryIds.length === 0) {
                        this.message = { type: 'error', text: 'Please select at least one service category.' };
                        return;
                    }
                    this.submitting = true;
                    this.message = null;
                    try {
                        const fd = new FormData();
                        fd.append('name', this.form.name);
                        fd.append('email', this.form.email);
                        fd.append('password', this.form.password);
                        fd.append('user_type', this.form.userType);

                        if (this.form.userType === 'handyman') {
                            fd.append('bio', this.form.bio);
                            fd.append('hourly_rate', this.form.hourlyRate || 0);
                            fd.append('category_ids', JSON.stringify(this.form.categoryIds));
                        }

                        if (this.form.profileImage) {
                            fd.append('profile_image', this.form.profileImage);
                        }

                        const r = await fetch('../api/auth/register.php', { method: 'POST', body: fd });
                        const text = await r.text();
                        let d;
                        try { d = JSON.parse(text); }
                        catch(e) {
                            this.message = { type: 'error', text: 'Server error: ' + text.substring(0, 150) };
                            this.submitting = false;
                            return;
                        }

                        if (d.success) {
                            this.message = { type: 'success', text: d.message };
                            setTimeout(() => { window.location.href = 'login.php'; }, 1500);
                        } else {
                            this.message = { type: 'error', text: d.message };
                            this.submitting = false;
                        }
                    } catch (e) {
                        this.message = { type: 'error', text: 'Network error: ' + e.message };
                        this.submitting = false;
                    }
                }
            }
        });

        /* v-click-outside directive */
        app.directive('click-outside', {
            mounted(el, binding) {
                el._clickOutside = e => {
                    if (!el.contains(e.target)) binding.value();
                };
                document.addEventListener('click', el._clickOutside);
            },
            unmounted(el) {
                document.removeEventListener('click', el._clickOutside);
            }
        });

        app.mount('#app');
    </script>
</body>
</html>