<?php
declare(strict_types=1);

// Handles the create account form: checks the input, saves the new user
// and logs them in. On a mistake the user is sent back to the form with ?error=...

session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';

// Reject anything that isn't a POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: create_accout.php');
    exit;
}

// The form must come from our own create account page
csrf_check();

$name             = trim($_POST['name']             ?? '');
$email            = trim($_POST['email']            ?? '');
$password         = $_POST['password']              ?? '';
$confirm_password = $_POST['confirm_password']      ?? '';

// Presence check
if ($name === '' || $email === '' || $password === '') {
    header('Location: create_accout.php?error=missing');
    exit;
}

// Name must fit in the users.name column (VARCHAR(100))
if (mb_strlen($name) > 100) {
    $_SESSION['register_old'] = ['name' => '', 'email' => $email];
    header('Location: create_accout.php?error=name');
    exit;
}

// Email must look like a real email address and fit in VARCHAR(255)
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 255) {
    $_SESSION['register_old'] = ['name' => $name, 'email' => ''];
    header('Location: create_accout.php?error=email');
    exit;
}

// Password must be at least 8 characters
if (mb_strlen($password) < 8) {
    $_SESSION['register_old'] = ['name' => $name, 'email' => $email];
    header('Location: create_accout.php?error=password');
    exit;
}

// Captcha check: compare what was typed with the text saved by captcha.php.
// The saved answer is removed straight away, so every try needs a new picture.
$captcha_answer = $_SESSION['captcha'] ?? '';
unset($_SESSION['captcha']);
$captcha_typed  = strtoupper(trim($_POST['captcha'] ?? ''));

// Name and email are kept in the session (not the URL) so the form can be filled in again
if ($captcha_answer === '' || !hash_equals($captcha_answer, $captcha_typed)) {
    $_SESSION['register_old'] = ['name' => $name, 'email' => $email];
    header('Location: create_accout.php?error=captcha');
    exit;
}

// Password match check
if ($password !== $confirm_password) {
    $_SESSION['register_old'] = ['name' => $name, 'email' => $email];
    header('Location: create_accout.php?error=mismatch');
    exit;
}

// Check if name or email is already taken (both are UNIQUE in the schema)
$stmt = $conn->prepare("SELECT id FROM users WHERE name = ? OR email = ? LIMIT 1");
$stmt->bind_param('ss', $name, $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    $conn->close();
    $_SESSION['register_old'] = ['name' => $name, 'email' => $email];
    header('Location: create_accout.php?error=taken');
    exit;
}
$stmt->close();

// Hash the password — never store plain text
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Insert the new user
$stmt = $conn->prepare(
    "INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)"
);
$stmt->bind_param('sss', $name, $email, $password_hash);
$stmt->execute();
$new_user_id = $conn->insert_id;
$stmt->close();
$conn->close();

// Log the new user in immediately
session_regenerate_id(true);
$_SESSION['user_id'] = $new_user_id;
$_SESSION['name']    = $name;

header('Location: index.php');
exit;

