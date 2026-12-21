<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$repository = new TaskRepository($pdo);
$filters = readFilters($_GET);
$tasks = $repository->findTasks($filters);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="tasks-' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'wb');
if ($output === false) {
    http_response_code(500);
    exit('Could not create the CSV export.');
}

fputcsv($output, [
    'ID',
    'Title',
    'Description',
    'Created',
    'Due date',
    'Category',
    'Priority',
    'Status',
    'Estimated minutes',
    'Tags',
]);

foreach ($tasks as $task) {
    $row = [
        $task['idTask'],
        $task['taskLable'],
        $task['description'],
        $task['creationDate'],
        $task['dueDate'],
        $task['category'],
        $task['priority'],
        $task['status'],
        $task['estimatedMinutes'],
        $task['tagNames'],
    ];
    foreach ($row as &$cell) {
        $cell = (string) $cell;
        if ($cell !== '' && preg_match('/^[\s]*[=+\-@]/', $cell) === 1) {
            $cell = "'" . $cell;
        }
    }
    unset($cell);
    fputcsv($output, $row);
}

fclose($output);