<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$id = positiveInt($_GET['id'] ?? null);
if ($id === null) {
    http_response_code(400);
    renderHeader('Invalid task');
    echo '<p>A valid task ID is required.</p>';
    renderFooter();
    exit;
}

$repository = new TaskRepository($pdo);
$task = $repository->findTask($id);
if ($task === null) {
    http_response_code(404);
    renderHeader('Task not found');
    echo '<p>The requested task does not exist.</p>';
    renderFooter();
    exit;
}

$errors = [];
$values = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = $_POST;
    if (!csrfIsValid()) {
        $errors[] = 'Your form session expired. Reload the page and try again.';
    } else {
        [$updatedTask, $errors] = validateTaskInput($_POST, $repository, $task);
        if ($errors === []) {
            try {
                $repository->updateTask($id, $updatedTask);
                addFlash('success', 'Task updated.');
                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                error_log('Task update failed: ' . $e->getMessage());
                $errors[] = 'The task could not be updated because of a database error.';
            }
        }
    }
}

renderHeader('Edit task');
renderTaskForm($repository, $task, $values, $errors, 'Save changes');
renderFooter();