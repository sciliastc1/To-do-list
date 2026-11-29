<?php
declare(strict_types=1);

// Shows the create account form. The form is sent to register_process.php.

// Session is needed to get back the name and email after an error
session_start();

require_once __DIR__ . '/twig.php';

// After an error, register_process.php keeps the name and email in the session
// (not in the URL, so the email doesn't end up in browser history or server logs).
// They are used once and then removed.
$old = $_SESSION['register_old'] ?? ['name' => '', 'email' => ''];
unset($_SESSION['register_old']);

// The template reads these instead of touching $_GET itself
render('create_accout.html.twig', [
    'error'   => $_GET['error']   ?? '',
    'success' => isset($_GET['success']),
    'name'    => $old['name'],
    'email'   => $old['email'],
]);
