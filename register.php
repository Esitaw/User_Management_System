<?php
session_start();

if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Register</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://unpkg.com/core-js-bundle@3.30.2/minified.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-7">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h3 class="card-title mb-4">Register</h3>
                        <form id="registerForm" autocomplete="off" novalidate>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input id="username" name="username" type="text" class="form-control" required>
                                    <div id="usernameHelp" class="form-text">Choose a unique username.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="firstname" class="form-label">First name</label>
                                    <input id="firstname" name="firstname" type="text" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="lastname" class="form-label">Last name</label>
                                    <input id="lastname" name="lastname" type="text" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input id="password" name="password" type="password" class="form-control" required minlength="8">
                                    <div class="invalid-feedback">Password must be at least 8 characters.</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="confirm_password" class="form-label">Confirm password</label>
                                    <input id="confirm_password" name="confirm_password" type="password" class="form-control" required>
                                    <div class="invalid-feedback">Passwords do not match.</div>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                <button type="submit" class="btn btn-success" id="submitBtn">Register</button>
                                <a href="login.php">Already have an account? Login</a>
                            </div>
                        </form>
                    </div>
                </div>
                <p class="text-muted text-center mt-3">Passwords must be at least 8 characters. Username uniqueness is checked live.</p>
            </div>
        </div>
    </div>

    <script>
        const usernameInput = document.getElementById('username');
        const submitBtn = document.getElementById('submitBtn');
        let checkTimeout = null;
        let usernameAvailable = false;

        usernameInput.addEventListener('input', () => {
            clearTimeout(checkTimeout);
            const val = usernameInput.value.trim();
            
            if (val.length === 0) {
                usernameInput.classList.remove('is-invalid', 'is-valid');
                usernameAvailable = false;
                return;
            }

            checkTimeout = setTimeout(async () => {
                try {
                    const fd = new FormData();
                    fd.append('action', 'check_username');
                    fd.append('username', val);
                    
                    const res = await fetch('api.php', {
                        method: 'POST',
                        body: fd
                    });
                    
                    if (!res.ok) throw new Error('Network error');
                    
                    const data = await res.json();
                    
                    if (data.success && data.exists) {
                        usernameInput.classList.add('is-invalid');
                        usernameInput.classList.remove('is-valid');
                        document.getElementById('usernameHelp').textContent = 'Username is taken';
                        usernameAvailable = false;
                    } else if (data.success) {
                        usernameInput.classList.remove('is-invalid');
                        usernameInput.classList.add('is-valid');
                        document.getElementById('usernameHelp').textContent = 'Username available';
                        usernameAvailable = true;
                    }
                } catch (error) {
                    console.error('Username check failed:', error);
                    usernameInput.classList.remove('is-invalid', 'is-valid');
                    usernameAvailable = false;
                }
            }, 500);
        });

        document.getElementById('registerForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const fd = new FormData(form);
            
            const username = fd.get('username').trim();
            const firstname = fd.get('firstname').trim();
            const lastname = fd.get('lastname').trim();
            const pw = fd.get('password');
            const confirm = fd.get('confirm_password');

            if (!username || !firstname || !lastname || !pw || !confirm) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Empty field',
                    text: 'Please fill all fields before submitting.'
                });
                return;
            }

            if (pw.length < 8) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Weak password',
                    text: 'Password must be at least 8 characters.'
                });
                return;
            }

            if (pw !== confirm) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Password mismatch',
                    text: 'Password do not match.'
                });
                return;
            }

            if (!usernameAvailable) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Username unavailable',
                    text: 'Please choose a different username.'
                });
                return;
            }

            // Disable submit button and show loading
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Registering...';

            try {
                fd.append('action', 'register');
                
                const res = await fetch('api.php', {
                    method: 'POST',
                    body: fd
                });

                if (!res.ok) throw new Error('Network error');

                const data = await res.json();

                if (!data.success) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Register error',
                        text: data.message || 'An error occurred during registration.'
                    });
                    return;
                }

                Swal.fire({
                    icon: 'success',
                    title: 'Registered successfully',
                    text: 'You can now log in.'
                }).then(() => {
                    window.location = 'login.php';
                });
            } catch (error) {
                console.error('Registration error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Connection error',
                    text: 'Failed to connect to server. Please try again.'
                });
            } finally {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Register';
            }
        });
    </script>
</body>
</html>