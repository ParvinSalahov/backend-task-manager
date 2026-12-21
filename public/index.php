<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$repository = new TaskRepository($pdo);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfIsValid()) {
        addFlash('error', 'Your form session expired. Reload the page and try again.');
    } else {
        $taskId = positiveInt($_POST['taskId'] ?? null);
        $statusId = positiveInt($_POST['idStatus_'] ?? null);
        $validStatusIds = array_map(static function (Status $status): int {
            return $status->idStatus_;
        }, $repository->statuses());
        if ($taskId === null || $statusId === null || !in_array($statusId, $validStatusIds, true)) {
            addFlash('error', 'Choose a valid task and status.');
        } elseif ($repository->findTask($taskId) === null) {
            addFlash('error', 'That task no longer exists.');
        } else {
            try {
                $repository->updateStatus($taskId, $statusId);
                addFlash('success', 'Task status updated.');
            } catch (PDOException $e) {
                error_log('Task status update failed: ' . $e->getMessage());
                addFlash('error', 'The task status could not be updated.');
            }
        }
    }
    header('Location: index.php');
    exit;
}

$filters = readFilters($_GET);
$tasks = $repository->findTasks($filters);
$stats = $repository->statistics($filters);
$categories = $repository->categories();
$priorities = $repository->priorities();
$statuses = $repository->statuses();

$today = date('Y-m-d');
$weekEnd = (new DateTimeImmutable($today))->modify('+7 days')->format('Y-m-d');
$upcomingTasks = array_values(array_filter($tasks, static function (array $task) use ($today, $weekEnd): bool {
    return !in_array($task['status'], ['Completed', 'Cancelled'], true)
        && !empty($task['dueDate'])
        && $task['dueDate'] >= $today
        && $task['dueDate'] <= $weekEnd;
}));
usort($upcomingTasks, static function (array $a, array $b): int {
    return strcmp($a['dueDate'], $b['dueDate']) ?: ($a['idTask'] <=> $b['idTask']);
});
$printUrl = 'print.php?' . http_build_query($filters);

renderHeader('Your tasks');
?>
<section class="summary-grid" aria-label="Task summary">
    <article class="summary-card"><span>Total tasks</span><strong><?= $stats['total'] ?></strong></article>
    <article class="summary-card"><span>Completed</span><strong><?= $stats['completed'] ?></strong></article>
    <article class="summary-card"><span>Completion rate</span><strong><?= e($stats['completionRate']) ?>%</strong></article>
    <article class="summary-card"><span>Overdue</span><strong><?= $stats['overdue'] ?></strong></article>
</section>

<?php
$statusCounts = array_column(
    $stats['byStatus'],
    'total',
    'label'
);
?>

<section class="summary-grid" aria-label="Tasks by status">
    <?php foreach ($statuses as $status): ?>
        <article class="summary-card">
            <span><?= e($status->status) ?></span>
            <strong>
                <?= (int) ($statusCounts[$status->status] ?? 0) ?>
            </strong>
        </article>
    <?php endforeach; ?>
</section>

<section class="panel upcoming-panel" aria-label="Upcoming task reminders">
    <h2>Upcoming tasks (next 7 days): <?= count($upcomingTasks) ?></h2>
    <?php if ($upcomingTasks === []): ?>
        <p>No open tasks are due within the next 7 days for the selected filters.</p>
    <?php else: ?>
        <ul class="upcoming-list">
            <?php foreach ($upcomingTasks as $upcoming): ?>
                <li>
                    <a href="edit.php?id=<?= (int) $upcoming['idTask'] ?>"><?= e($upcoming['taskLable']) ?></a>
                    <span class="<?= $upcoming['dueDate'] === $today ? 'due-today' : '' ?>">
                        <?= $upcoming['dueDate'] === $today ? 'Due today' : e($upcoming['dueDate']) ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Find tasks</h2>
    <form method="get" class="filter-form">
        <label>Search
            <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Title or description">
        </label>
        <label>Category
            <select name="category">
                <option value="0">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category->idCategory_ ?>" <?= $filters['category'] === $category->idCategory_ ? 'selected' : '' ?>>
                        <?= e($category->category) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Priority
            <select name="priority">
                <option value="0">All priorities</option>
                <?php foreach ($priorities as $priority): ?>
                    <option value="<?= $priority->idPriority_ ?>" <?= $filters['priority'] === $priority->idPriority_ ? 'selected' : '' ?>>
                        <?= e($priority->priority) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Status
            <select name="status">
                <option value="0">All statuses</option>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= $status->idStatus_ ?>" <?= $filters['status'] === $status->idStatus_ ? 'selected' : '' ?>>
                        <?= e($status->status) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Created from <input type="date" name="startDate" value="<?= e($filters['startDate']) ?>"></label>
        <label>Created to <input type="date" name="endDate" value="<?= e($filters['endDate']) ?>"></label>
        <label>Sort by
            <select name="sort">
                <?php foreach (['dueDate' => 'Due date', 'title' => 'Title', 'priority' => 'Priority', 'status' => 'Status', 'created' => 'Created'] as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Order
            <select name="direction">
                <option value="ASC" <?= $filters['direction'] === 'ASC' ? 'selected' : '' ?>>Ascending</option>
                <option value="DESC" <?= $filters['direction'] === 'DESC' ? 'selected' : '' ?>>Descending</option>
            </select>
        </label>
        <div class="form-actions">
            <button type="submit" class="button">Apply filters</button>
            <a class="button button-secondary" href="index.php">Clear</a>
        </div>
    </form>
</section>

<section class="panel">
    <div class="section-heading">
        <h2>Task list</h2>
        <div class="form-actions">
            <a class="button button-secondary" href="<?= e($printUrl) ?>">Printable summary</a>
            <a class="button" href="create.php">Add task</a>
        </div>
    </div>
    <?php if ($tasks === []): ?>
        <p>No tasks match these filters. <a href="create.php">Create a task</a>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Task</th><th>Due</th><th>Category</th><th>Priority</th>
                    <th>Estimate</th><th>Tags</th><th>Status</th><th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($tasks as $task): ?>
                    <tr>
                        <td data-label="Task">
                            <strong><?= e($task['taskLable']) ?></strong>
                            <?php if ($task['description'] !== ''): ?><small><?= e($task['description']) ?></small><?php endif; ?>
                        </td>
                        <td data-label="Due"><?= e($task['dueDate'] ?: 'Not set') ?></td>
                        <td data-label="Category"><?= e($task['category']) ?></td>
                        <td data-label="Priority"><span class="priority-pill" data-priority="<?= e(strtolower($task['priority'])) ?>"><?= e($task['priority']) ?></span></td>
                        <td data-label="Estimate"><?= (int) $task['estimatedMinutes'] ?> min</td>
                        <td data-label="Tags"><?= e($task['tagNames'] ?: '—') ?></td>
                        <td data-label="Status">
                            <form method="post" class="inline-form">
                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                <input type="hidden" name="taskId" value="<?= (int) $task['idTask'] ?>">
                                <label class="sr-only" for="status-<?= (int) $task['idTask'] ?>">Status for <?= e($task['taskLable']) ?></label>
                                <select id="status-<?= (int) $task['idTask'] ?>" name="idStatus_" onchange="this.form.submit()">
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= $status->idStatus_ ?>" <?= (int) $task['idStatus_'] === $status->idStatus_ ? 'selected' : '' ?>>
                                            <?= e($status->status) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <noscript><button type="submit" class="button button-small">Update</button></noscript>
                            </form>
                        </td>
                        <td data-label="Actions">
                            <div class="row-actions">
                                <a class="button button-small button-secondary" href="edit.php?id=<?= (int) $task['idTask'] ?>">Edit</a>
                                <form method="post" action="delete.php" onsubmit="return confirm('Delete this task?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $task['idTask'] ?>">
                                    <button class="button button-small button-danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php renderFooter(); ?>