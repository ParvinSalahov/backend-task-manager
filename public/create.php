<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/bootstrap.php';
$repository = new TaskRepository($pdo);
$errors = [];
$values = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = $_POST;
    if (!csrfIsValid()) {
        $errors[] = 'Your form session expired. Reload the page and try again.';
    } else {
        [$task, $errors] = validateTaskInput($_POST, $repository);
        if ($errors === []) {
            try {
                $repository->createTask($task);
                addFlash('success', 'Task created.');
                header('Location: index.php');
                exit;
            } catch (PDOException $e) {
                error_log('Task creation failed: ' . $e->getMessage());
                $errors[] = 'The task could not be saved because of a database error.';
            }
        }
    }
}

renderHeader('Create task');
renderTaskForm($repository, null, $values, $errors, 'Create task');
renderFooter();