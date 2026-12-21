<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$repository = new TaskRepository($pdo);
$filters = readFilters($_GET);
$tasks = $repository->findTasks($filters);
$stats = $repository->statistics($filters);
$statusCounts = array_column($stats['byStatus'], 'total', 'label');
$returnUrl = 'stats.php?' . http_build_query($filters);

renderHeader('Printable task summary');
?>
<div class="form-actions print-controls">
    <a class="button button-secondary" href="<?= e($returnUrl) ?>">Back to statistics</a>
    <button class="button" type="button" onclick="window.print()">Print / Save PDF</button>
</div>
<section class="panel print-report" aria-label="Printable task summary">
    <p>Generated on <?= e(date('Y-m-d H:i')) ?>. Includes the tasks matching the selected filters.</p>
    <h2>Overview</h2>
    <dl class="print-overview">
        <div><dt>Total tasks</dt><dd><?= (int) $stats['total'] ?></dd></div>
        <div><dt>Pending</dt><dd><?= (int) ($statusCounts['Pending'] ?? 0) ?></dd></div>
        <div><dt>In Progress</dt><dd><?= (int) ($statusCounts['In Progress'] ?? 0) ?></dd></div>
        <div><dt>Completed</dt><dd><?= (int) $stats['completed'] ?></dd></div>
        <div><dt>Cancelled</dt><dd><?= (int) ($statusCounts['Cancelled'] ?? 0) ?></dd></div>
        <div><dt>Completion rate</dt><dd><?= e($stats['completionRate']) ?>%</dd></div>
        <div><dt>Overdue</dt><dd><?= (int) $stats['overdue'] ?></dd></div>
    </dl>

    <h2>Task list</h2>
    <?php if ($tasks === []): ?>
        <p>No tasks match the selected filters.</p>
    <?php else: ?>
        <div class="table-wrap print-table">
            <table>
                <thead>
                    <tr><th>Task</th><th>Due</th><th>Category</th><th>Priority</th><th>Status</th><th>Estimate</th><th>Tags</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($tasks as $task): ?>
                        <tr>
                            <td data-label="Task"><strong><?= e($task['taskLable']) ?></strong>
                                <?php if ($task['description'] !== ''): ?><small><?= e($task['description']) ?></small><?php endif; ?>
                            </td>
                            <td data-label="Due"><?= e($task['dueDate'] ?: 'Not set') ?></td>
                            <td data-label="Category"><?= e($task['category']) ?></td>
                            <td data-label="Priority"><?= e($task['priority']) ?></td>
                            <td data-label="Status"><?= e($task['status']) ?></td>
                            <td data-label="Estimate"><?= (int) $task['estimatedMinutes'] ?> min</td>
                            <td data-label="Tags"><?= e($task['tagNames'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php renderFooter(); ?>
