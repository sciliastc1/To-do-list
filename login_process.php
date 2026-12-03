<?php
declare(strict_types=1);

// Checks the name and password from the login form.
// If they are correct the user is logged in and sent to the home page.

// Start session before any output
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';

// Reject anything that isn't a POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// The form must come from our own login page
csrf_check();

$name     = trim($_POST['name'] ?? '');
$password = $_POST['password'] ?? '';

// Basic presence check
if ($name === '' || $password === '') {
    header('Location: login.php?error=missing');
    exit;
}

// Look up the user by name
$stmt = $conn->prepare("SELECT id, password_hash FROM users WHERE name = ? LIMIT 1");
$stmt->bind_param('s', $name);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    // User not found — use a generic message to avoid username enumeration
    $stmt->close();
    $conn->close();
    header('Location: login.php?error=invalid');
    exit;
}

$stmt->bind_result($user_id, $password_hash);
$stmt->fetch();
$stmt->close();
$conn->close();

// Verify the submitted password against the stored hash
if (!password_verify($password, $password_hash)) {
    header('Location: login.php?error=invalid');
    exit;
}

// Password is correct — create the session
session_regenerate_id(true); // prevent session fixation
$_SESSION['user_id'] = $user_id;
$_SESSION['name']    = $name;

// Logged in, go to the home page
header('Location: index.php');
exit;

