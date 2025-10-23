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
  <title>Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">

<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card shadow-sm">
        <div class="card-body">
          <h3 class="card-title mb-4">Login</h3>
          <form id="loginForm" autocomplete="off">
            <div class="mb-3">
              <label class="form-label">Username</label>
              <input id="username" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input id="password" name="password" type="password" class="form-control" required>
            </div>
            <div class="d-flex justify-content-between align-items-center">
              <button type="submit" class="btn btn-primary">Login</button>
              <a href="register.php">Don't have an account? Register</a>
            </div>
          </form>
        </div>
      </div>
      <p class="text-muted text-center mt-3">Enter your credentials to access your account.</p>
    </div>
  </div>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  const fd = new FormData(form);
  fd.append('action', 'login');

  const username = fd.get('username').trim();
  const pw = fd.get('password');

  if (!username || !pw) {
    Swal.fire({
      icon: 'warning',
      title: 'Missing information',
      text: 'Please fill in both username and password.'
    });
    return;
  }

  const res = await fetch('api.php', { method: 'POST', body: fd });
  const data = await res.json();

  if (!data.success) {
    Swal.fire({
      icon: 'error',
      title: 'Login failed',
      text: data.message || 'Invalid username or password.'
    });
    return;
  }

  Swal.fire({
    icon: 'success',
    title: 'Welcome!',
    text: 'Login successful. Redirecting...'
  }).then(() => {
    window.location = 'index.php';
  });
});
</script>

</body>
</html>
