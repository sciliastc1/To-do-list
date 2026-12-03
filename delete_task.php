<?php
declare(strict_types=1);

// Deletes a task. This file is called from tasks.js with fetch(),
// so it does not show a page, it just answers 'ok' when it worked.

session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/task_worker.php';
require_once __DIR__ . '/csrf.php';

// Only handle POST requests, so a link or image can't delete a task
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Only logged in users can delete tasks
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// The request must come from our own page (tasks.js sends the token)
csrf_check();

$user_id = (int) $_SESSION['user_id'];
$task_id = (int) ($_POST['id'] ?? 0);

// No (valid) id was sent, so there is nothing to delete
if ($task_id === 0) {
    exit;
}

// deleteTask() also checks the user id, so you can't delete someone else's task
deleteTask($task_id, $user_id);

$conn->close();

// tasks.js waits for this before it removes the row from the page
echo 'ok';

