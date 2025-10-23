<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$user = $_SESSION['user'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Welcome</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://unpkg.com/core-js-bundle@3.30.2/minified.js"></script>
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-light">
  <div class="container">
    <a class="navbar-brand" href="#">User Management System</a>
    <div>
      <span class="navbar-text me-3">Hello there, <strong><?=htmlspecialchars($user['username'])?></strong></span>
      <a class="btn btn-outline-secondary btn-sm" id="logoutBtn">Logout</a>
    </div>
  </div>
</nav>

<div class="container py-5">
  <div class="card">
    <div class="card-body">
      <h4>Welcome, <?=htmlspecialchars($user['firstname'] . ' ' . $user['lastname'])?></h4>
      <p>Username: <strong><?=htmlspecialchars($user['username'])?></strong></p>
      <p>Admin: <strong><?= $user['is_admin'] ? 'Yes' : 'No' ?></strong></p>
      <?php if ($user['is_admin']): ?>
        <a href="all_users.php" class="btn btn-primary">Manage Users</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.getElementById('logoutBtn').addEventListener('click', async () => {
  const fd = new FormData();
  fd.append('action', 'logout');
  await fetch('api.php', { method: 'POST', body: fd });
  window.location = 'login.php';
});
</script>
</body>
</html>
