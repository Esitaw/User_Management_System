<?php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once 'db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? ($_POST['action'] ?? null);

function respond($data) {
    echo json_encode($data);
    exit;
}

if (!$action) {
    respond(['success' => false, 'message' => 'No action specified.']);
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

try {
    if ($action === 'check_username') {
        $username = trim($_POST['username'] ?? ($_GET['username'] ?? ''));
        global $pdo;
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u");
        $stmt->execute([':u' => $username]);
        $exists = (bool)$stmt->fetch();
        respond(['success' => true, 'exists' => $exists]);
    }

    if ($action === 'register') {
        $data = $_POST;
        $username = trim($data['username'] ?? '');
        $firstname = trim($data['firstname'] ?? '');
        $lastname = trim($data['lastname'] ?? '');
        $password = $data['password'] ?? '';
        $confirm = $data['confirm_password'] ?? '';

        if ($username === '' || $firstname === '' || $lastname === '' || $password === '' || $confirm === '') {
            respond(['success' => false, 'message' => 'All fields are required.']);
        }
        if (strlen($password) < 8) {
            respond(['success' => false, 'message' => 'Password must be at least 8 characters.']);
        }
        if ($password !== $confirm) {
            respond(['success' => false, 'message' => 'Password and confirm password do not match.']);
        }

        global $pdo;
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u");
        $stmt->execute([':u' => $username]);
        if ($stmt->fetch()) {
            respond(['success' => false, 'message' => 'Username already taken.']);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, firstname, lastname, is_admin, password) VALUES (:u, :f, :l, 0, :p)");
        $stmt->execute([
            ':u' => $username,
            ':f' => $firstname,
            ':l' => $lastname,
            ':p' => $hash
        ]);
        respond(['success' => true, 'message' => 'Registered successfully.']);
    }

    if ($action === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') respond(['success' => false, 'message' => 'All fields are required.']);
        global $pdo;
        $stmt = $pdo->prepare("SELECT id, username, firstname, lastname, is_admin, password FROM users WHERE username = :u");
        $stmt->execute([':u' => $username]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password'])) {
            respond(['success' => false, 'message' => 'Invalid credentials.']);
        }
        unset($user['password']);
        $_SESSION['user'] = $user;
        respond(['success' => true, 'message' => 'Logged in successfully.', 'user' => $user]);
    }

    if ($action === 'logout') {
        session_unset();
        session_destroy();
        respond(['success' => true, 'message' => 'Logged out']);
    }

    if ($action === 'get_users') {
        $user = current_user();
        if (!$user || !$user['is_admin']) {
            respond(['success' => false, 'message' => 'Unauthorized', 'unauthorized' => true]);
        }
        $q = trim($_GET['q'] ?? '');
        global $pdo;
        if ($q !== '') {
            $stmt = $pdo->prepare("SELECT id, username, firstname, lastname, is_admin, date_added FROM users WHERE username LIKE :q OR firstname LIKE :q OR lastname LIKE :q ORDER BY date_added DESC");
            $stmt->execute([':q' => "%$q%"]);
        } else {
            $stmt = $pdo->query("SELECT id, username, firstname, lastname, is_admin, date_added FROM users ORDER BY date_added DESC");
        }
        $users = $stmt->fetchAll();
        respond(['success' => true, 'users' => $users]);
    }

    if ($action === 'add_user') {
        $user = current_user();
        if (!$user || !$user['is_admin']) respond(['success' => false, 'message' => 'Unauthorized']);
        $username = trim($_POST['username'] ?? '');
        $firstname = trim($_POST['firstname'] ?? '');
        $lastname = trim($_POST['lastname'] ?? '');
        $password = $_POST['password'] ?? '';
        $is_admin = isset($_POST['is_admin']) && ($_POST['is_admin'] == '1' || $_POST['is_admin'] == 'on') ? 1 : 0;

        if ($username === '' || $firstname === '' || $lastname === '' || $password === '') {
            respond(['success' => false, 'message' => 'All fields are required.']);
        }
        if (strlen($password) < 8) {
            respond(['success' => false, 'message' => 'Password must be at least 8 characters.']);
        }

        global $pdo;
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :u");
        $stmt->execute([':u' => $username]);
        if ($stmt->fetch()) {
            respond(['success' => false, 'message' => 'Username already taken.']);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, firstname, lastname, is_admin, password) VALUES (:u, :f, :l, :a, :p)");
        $stmt->execute([
            ':u' => $username,
            ':f' => $firstname,
            ':l' => $lastname,
            ':a' => $is_admin,
            ':p' => $hash
        ]);
        respond(['success' => true, 'message' => 'User added.']);
    }

    respond(['success' => false, 'message' => 'Unknown action.']);
} catch (Exception $e) {
    respond(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
