<?php
declare(strict_types=1);

// Protection against CSRF (cross-site request forgery): another website
// making the user's browser send a form to this site.
// Every form gets a secret random token that is also saved in the session.
// A POST is only accepted when the token it sends matches the session.
// Another website can't read the token, so it can't send a valid form.

// Returns the token of this session, and makes one the first time
function csrf_token(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        // 32 random bytes = 64 hex characters, impossible to guess
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Stops the request when the sent token is missing or wrong
function csrf_check(): void {
    $sent = $_POST['csrf_token'] ?? '';
    // hash_equals compares in constant time, so the token can't be guessed bit by bit
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit('Invalid request. Please go back, reload the page and try again.');
    }
}
