<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$repository = new TaskRepository($pdo);
$filters = readFilters($_GET);
$stats = $repository->statistics($filters);
$categories = $repository->categories();
$priorities = $repository->priorities();
$statuses = $repository->statuses();
$printUrl = 'print.php?' . http_build_query($filters);
$chartData = [
    'status' => $stats['byStatus'],
    'priority' => $stats['byPriority'],
    'category' => $stats['byCategory'],
];

renderHeader('Statistics');
?>
<section class="summary-grid" aria-label="Statistics summary">
    <article class="summary-card"><span>Tasks in this report</span><strong><?= $stats['total'] ?></strong></article>
    <article class="summary-card"><span>Completed</span><strong><?= $stats['completed'] ?></strong></article>
    <article class="summary-card"><span>Completion rate</span><strong><?= e($stats['completionRate']) ?>%</strong></article>
    <article class="summary-card"><span>Overdue</span><strong><?= $stats['overdue'] ?></strong></article>
</section>

<section class="panel">
    <div class="section-heading">
        <h2>Filter report</h2>
        <a class="button button-secondary" href="<?= e($printUrl) ?>">Printable summary</a>
    </div>
    <form method="get" class="filter-form">
        <label>Search <input type="search" name="q" value="<?= e($filters['q']) ?>"></label>
        <label>Created from <input type="date" name="startDate" value="<?= e($filters['startDate']) ?>"></label>
        <label>Created to <input type="date" name="endDate" value="<?= e($filters['endDate']) ?>"></label>
        <label>Category
            <select name="category"><option value="0">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category->idCategory_ ?>" <?= $filters['category'] === $category->idCategory_ ? 'selected' : '' ?>><?= e($category->category) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Status
            <select name="status"><option value="0">All statuses</option>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= $status->idStatus_ ?>" <?= $filters['status'] === $status->idStatus_ ? 'selected' : '' ?>><?= e($status->status) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Priority
            <select name="priority"><option value="0">All priorities</option>
                <?php foreach ($priorities as $priority): ?>
                    <option value="<?= $priority->idPriority_ ?>" <?= $filters['priority'] === $priority->idPriority_ ? 'selected' : '' ?>><?= e($priority->priority) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="form-actions">
            <button type="submit" class="button">Update report</button>
            <a class="button button-secondary" href="stats.php">Clear</a>
        </div>
    </form>
</section>

<section class="chart-grid" aria-label="Task charts">
    <article class="panel chart-card"><h2>Tasks by status</h2><canvas id="statusChart"></canvas></article>
    <article class="panel chart-card"><h2>Tasks by priority</h2><canvas id="priorityChart"></canvas></article>
    <article class="panel chart-card"><h2>Tasks by category</h2><canvas id="categoryChart"></canvas></article>
</section>
<script>
window.taskStats = <?= json_encode(
    $chartData,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/js/charts.js"></script>
<?php renderFooter(); ?>