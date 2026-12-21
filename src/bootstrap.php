<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/Task.php';
require_once __DIR__ . '/Category.php';
require_once __DIR__ . '/Priority.php';
require_once __DIR__ . '/Status.php';
require_once __DIR__ . '/Tag.php';
require_once __DIR__ . '/TaskRepository.php';
require_once __DIR__ . '/view.php';

function e($value): string
{
    return htmlspecialchars(
        is_scalar($value) ? (string) $value : '',
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function inputString($value, string $default = ''): string
{
    return is_string($value) ? trim($value) : $default;
}

function textLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    $length = preg_match_all('/./us', $value);

    return $length === false ? strlen($value) : $length;
}

function csrfToken(): string
{
    if (
        !isset($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token']) ||
        $_SESSION['csrf_token'] === ''
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrfIsValid(): bool
{
    $provided = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';

    return is_string($provided)
        && is_string($known)
        && $provided !== ''
        && $known !== ''
        && hash_equals($known, $provided);
}

function addFlash(string $type, string $message): void
{
    $_SESSION['flashes'][] = [
        'type' => $type,
        'message' => $message
    ];
}

function validDate(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
        return false;
    }

    $year = (int) substr($date, 0, 4);
    $month = (int) substr($date, 5, 2);
    $day = (int) substr($date, 8, 2);

    return $year >= 1000 && checkdate($month, $day, $year);
}

function positiveInt($value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }

    $parsed = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    return $parsed !== false ? (int) $parsed : null;
}

function readFilters(array $input): array
{
    $filters = [
        'q' => inputString($input['q'] ?? ''),
        'category' => positiveInt($input['category'] ?? null) ?? 0,
        'priority' => positiveInt($input['priority'] ?? null) ?? 0,
        'status' => positiveInt($input['status'] ?? null) ?? 0,
        'startDate' => inputString($input['startDate'] ?? ''),
        'endDate' => inputString($input['endDate'] ?? ''),
        'sort' => inputString($input['sort'] ?? '', 'dueDate'),
        'direction' => strtoupper(
            inputString($input['direction'] ?? '', 'ASC')
        ),
    ];

    if (!validDate($filters['startDate'])) {
        $filters['startDate'] = '';
    }

    if (!validDate($filters['endDate'])) {
        $filters['endDate'] = '';
    }

    // Normalize a reversed date range.
    if (
        $filters['startDate'] !== '' &&
        $filters['endDate'] !== '' &&
        $filters['startDate'] > $filters['endDate']
    ) {
        [$filters['startDate'], $filters['endDate']] = [
            $filters['endDate'],
            $filters['startDate']
        ];
    }

    $allowedSorts = [
        'title',
        'dueDate',
        'priority',
        'status',
        'created'
    ];

    if (!in_array($filters['sort'], $allowedSorts, true)) {
        $filters['sort'] = 'dueDate';
    }

    if (!in_array($filters['direction'], ['ASC', 'DESC'], true)) {
        $filters['direction'] = 'ASC';
    }

    return $filters;
}

function validateTaskInput(
    array $input,
    TaskRepository $repository,
    ?Task $existing = null
): array {
    $errors = [];

    foreach (['taskLable', 'description', 'dueDate'] as $field) {
        if (
            array_key_exists($field, $input) &&
            !is_string($input[$field])
        ) {
            $errors[] = 'Invalid input format.';
            break;
        }
    }

    $title = inputString($input['taskLable'] ?? '');
    $description = inputString($input['description'] ?? '');
    $dueDate = inputString($input['dueDate'] ?? '');

    $categoryId = positiveInt($input['idCategory_'] ?? null) ?? 0;
    $priorityId = positiveInt($input['idPriority_'] ?? null) ?? 0;
    $statusId = positiveInt($input['idStatus_'] ?? null) ?? 0;
    $timeId = positiveInt($input['idTime_'] ?? null) ?? 0;

    $tagIds = [];

    if ($title === '') {
        $errors[] = 'Task title is required.';
    } elseif (textLength($title) > 120) {
        $errors[] = 'Task title must be 120 characters or fewer.';
    }

    if (textLength($description) > 255) {
        $errors[] = 'Description must be 255 characters or fewer.';
    }

    if ($categoryId === 0) {
        $errors[] = 'Choose a valid category.';
    }

    if ($priorityId === 0) {
        $errors[] = 'Choose a valid priority.';
    }

    if ($statusId === 0) {
        $errors[] = 'Choose a valid status.';
    }

    if ($timeId === 0) {
        $errors[] = 'Choose a valid estimated time.';
    }

    $creationDate = $existing
        ? $existing->creationDate
        : date('Y-m-d');

    if ($dueDate !== '') {
        if (!validDate($dueDate)) {
            $errors[] = 'Enter a valid due date.';
        } elseif ($dueDate < $creationDate) {
            $errors[] = 'Due date cannot be earlier than the creation date.';
        }
    }

    $rawTagIds = $input['tagIds'] ?? [];

    if (!is_array($rawTagIds)) {
        $errors[] = 'Invalid tag selection.';
    } else {
        foreach ($rawTagIds as $rawTagId) {
            $tagId = positiveInt($rawTagId);

            if ($tagId === null) {
                $errors[] = 'Invalid tag selection.';
                break;
            }

            $tagIds[] = $tagId;
        }

        $tagIds = array_values(array_unique($tagIds));
    }

    $task = new Task([
        'idTask' => $existing ? $existing->idTask : null,
        'taskLable' => $title,
        'description' => $description,
        'creationDate' => $creationDate,
        'dueDate' => $dueDate,
        'idCategory_' => $categoryId,
        'idPriority_' => $priorityId,
        'idStatus_' => $statusId,
        'idTime_' => $timeId,
        'tagIds' => $tagIds,
    ]);

    if ($errors === [] && !$repository->referencesExist($task)) {
        $errors[] = 'Choose valid category, priority, status, estimate, and tags.';
    }

    return [$task, $errors];
}
