<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

$id = positiveInt($_POST['id'] ?? null);
if (!csrfIsValid()) {
    addFlash('error', 'Your form session expired. Reload the page and try again.');
} elseif ($id === null) {
    addFlash('error', 'A valid task ID is required.');
} else {
    $repository = new TaskRepository($pdo);
    if ($repository->findTask($id) === null) {
        addFlash('error', 'That task no longer exists.');
    } else {
        try {
            $repository->deleteTask($id);
            addFlash('success', 'Task deleted.');
        } catch (PDOException $e) {
            error_log('Task deletion failed: ' . $e->getMessage());
            addFlash('error', 'The task could not be deleted.');
        }
    }
}

header('Location: index.php');
exit;
