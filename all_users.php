<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
if (!$_SESSION['user']['is_admin']) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>All Users</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://unpkg.com/core-js-bundle@3.30.2/minified.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-light">
  <div class="container">
    <a class="navbar-brand" href="index.php">MyApp</a>
    <div>
      <a class="btn btn-outline-secondary btn-sm me-2" href="index.php">Back</a>
      <button id="logoutBtn" class="btn btn-outline-danger btn-sm">Logout</button>
    </div>
  </div>
</nav>

<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4>All Users</h4>
    <div>
      <input id="searchInput" class="form-control d-inline-block" style="width: 300px;" placeholder="Search username / name">
    </div>
    <div class="ms-3">
      <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addUserModal">Add User</button>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-striped" id="usersTable">
      <thead>
        <tr>
          <th>ID</th>
          <th>Username</th>
          <th>First name</th>
          <th>Last name</th>
          <th>Admin</th>
          <th>Date added</th>
        </tr>
      </thead>
      <tbody id="usersBody">
      </tbody>
    </table>
  </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form id="addUserForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Add User</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Username</label>
          <input name="username" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">First name</label>
          <input name="firstname" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Last name</label>
          <input name="lastname" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input name="password" type="password" class="form-control" required>
        </div>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" id="isAdmin" name="is_admin">
          <label class="form-check-label" for="isAdmin">Make admin</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Add</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Bootstrap Bundle (includes Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
const usersBody = document.getElementById('usersBody');
const searchInput = document.getElementById('searchInput');

// Fetch and display all users
async function fetchUsers(q = '') {
  const res = await fetch('api.php?action=get_users' + (q ? '&q=' + encodeURIComponent(q) : ''));
  const data = await res.json();
  if (!data.success) {
    if (data.unauthorized) {
      window.location = 'index.php';
    } else {
      Swal.fire({ icon: 'error', title: 'Error', text: data.message });
    }
    return;
  }
  renderUsers(data.users || []);
}

// Render users in table
function renderUsers(users) {
  usersBody.innerHTML = users.map(u => `
    <tr>
      <td>${u.id}</td>
      <td>${escapeHtml(u.username)}</td>
      <td>${escapeHtml(u.firstname)}</td>
      <td>${escapeHtml(u.lastname)}</td>
      <td>${u.is_admin ? 'Yes' : 'No'}</td>
      <td>${u.date_added}</td>
    </tr>
  `).join('');
}

// Prevent XSS by escaping HTML
function escapeHtml(str) {
  if (!str) return '';
  return String(str)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

searchInput.addEventListener('input', () => {
  const q = searchInput.value.trim();
  fetchUsers(q);
});

fetchUsers();

// Handle Add User submission
document.getElementById('addUserForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  const fd = new FormData(form);
  fd.append('action', 'add_user');

  // ✅ SweetAlert validation
  const username = fd.get('username').trim();
  const firstname = fd.get('firstname').trim();
  const lastname = fd.get('lastname').trim();
  const password = fd.get('password');

  if (!username || !firstname || !lastname || !password) {
    Swal.fire({
      icon: 'warning',
      title: 'Empty Field',
      text: 'Please fill in all required fields before submitting.'
    });
    return;
  }

  if (password.length < 8) {
    Swal.fire({
      icon: 'warning',
      title: 'Weak Password',
      text: 'Password must be at least 8 characters long.'
    });
    return;
  }

  // Submit form via fetch
  const res = await fetch('api.php', { method: 'POST', body: fd });
  const data = await res.json();

  if (!data.success) {
    Swal.fire({
      icon: 'error',
      title: 'Error Adding User',
      text: data.message || 'Something went wrong.'
    });
    return;
  }

  // Success
  const modalEl = document.getElementById('addUserModal');
  const modal = bootstrap.Modal.getInstance(modalEl);
  modal.hide();

  Swal.fire({
    icon: 'success',
    title: 'User Added Successfully!',
    text: 'The new user has been added to the system.'
  });

  form.reset();
  fetchUsers(searchInput.value.trim());
});

document.getElementById('logoutBtn').addEventListener('click', async () => {
  const fd = new FormData();
  fd.append('action', 'logout');
  await fetch('api.php', { method: 'POST', body: fd });
  window.location = 'login.php';
});
</script>
</body>
</html>
