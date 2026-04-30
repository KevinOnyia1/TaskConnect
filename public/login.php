<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TaskConnect</title>
    <link rel="stylesheet" href="assets/css/auth.css">
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
</head>
<body>
    <div id="app" class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1 class="auth-title">TaskConnect</h1>
                <p class="auth-subtitle">Welcome back!</p>
            </div>

            <div v-if="message" class="alert" :class="message.type === 'success' ? 'alert-success' : 'alert-error'">
                {{ message.text }}
            </div>

            <form @submit.prevent="login">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input v-model="form.email" type="email" class="form-input" required autocomplete="email">
                </div>
                <div class="form-group">
                    <label class="form-label">Password</label>
                    <input v-model="form.password" type="password" class="form-input" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary btn-full" :disabled="submitting">
                    {{ submitting ? 'Logging in...' : 'Login' }}
                </button>
            </form>

            <div class="auth-link">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
    </div>

    <script>
        const { createApp } = Vue;
        createApp({
            data() {
                return {
                    form: { email: '', password: '' },
                    submitting: false,
                    message: null
                };
            },
            methods: {
                async login() {
                    this.submitting = true;
                    this.message = null;
                    try {
                        const fd = new FormData();
                        fd.append('email', this.form.email);
                        fd.append('password', this.form.password);

                        // Path: public/login.php -> ../api/auth/login.php
                        const r = await fetch('../api/auth/login.php', { method: 'POST', body: fd });

                        const text = await r.text();
                        let d;
                        try {
                            d = JSON.parse(text);
                        } catch(e) {
                            this.message = { type: 'error', text: 'Server error. Check PHP error log. Response: ' + text.substring(0, 150) };
                            this.submitting = false;
                            return;
                        }

                        if (d.success) {
                            this.message = { type: 'success', text: 'Login successful! Redirecting...' };
                            setTimeout(() => {
                                if (d.user_type === 'customer')      window.location.href = 'customer/home.php';
                                else if (d.user_type === 'handyman') window.location.href = 'handyman/home.php';
                                else if (d.user_type === 'admin')    window.location.href = 'admin/index.php';
                            }, 900);
                        } else {
                            this.message = { type: 'error', text: d.message || 'Login failed.' };
                            this.submitting = false;
                        }
                    } catch (e) {
                        this.message = { type: 'error', text: 'Network error: ' + e.message };
                        this.submitting = false;
                    }
                }
            }
        }).mount('#app');
    </script>
</body>
</html>