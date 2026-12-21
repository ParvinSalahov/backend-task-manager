<?php
declare(strict_types=1);

function renderHeader(string $title): void
{
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | Task Manager</title>
        <link rel="stylesheet" href="assets/css/style.css?v=4">
    </head>
    <body>
    <header class="site-header">
        <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">✓</span><span>Task Manager<small>PERSONAL WORKSPACE</small></span></a>
        <nav aria-label="Main navigation">
            <span class="nav-label">WORKSPACE</span>
            <?php $page = basename($_SERVER['SCRIPT_NAME'] ?? ''); ?>
            <?php foreach (['index.php' => ['▤', 'Tasks'], 'create.php' => ['＋', 'Add task'], 'stats.php' => ['▥', 'Statistics'], 'export_csv.php' => ['↓', 'Export CSV']] as $href => $item): ?>
                <a href="<?= e($href) ?>" <?= $page === $href ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><?= e($item[0]) ?></span><?= e($item[1]) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-note"><span class="workspace-dot"></span> Personal productivity<br><small>Organize · Focus · Complete</small></div>
    </header>
    <main class="container">
        <div class="page-heading"><div><span class="eyebrow">YOUR WORKSPACE</span><h1><?= e($title) ?></h1><p>Plan your work and keep track of what matters.</p></div><a class="button heading-action" href="create.php">＋ New task</a></div>
        <?php renderFlashes(); ?>
    <?php
}

function renderFooter(): void
{
    ?>
    </main>
    <footer class="site-footer">Task Manager project</footer>
    </body>
    </html>
    <?php
}

function renderFlashes(): void
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    foreach ($flashes as $flash) {
        $type = $flash['type'] === 'success' ? 'success' : 'error';
        ?>
        <div class="notice notice-<?= e($type) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php
    }
}

function renderTaskForm(
    TaskRepository $repository,
    ?Task $task,
    array $values,
    array $errors,
    string $buttonLabel
): void {
    $value = static function (
    string $key,
    string $property,
    string $default = ''
) use ($values, $task): string {
    if (array_key_exists($key, $values)) {
        return inputString($values[$key], $default);
    }

    return $task ? (string) $task->{$property} : $default;
};
    $rawTags = $values !== []
    ? ($values['tagIds'] ?? [])
    : ($task ? $task->tagIds : []);

$selectedTags = [];

if (is_array($rawTags)) {
    foreach ($rawTags as $rawTag) {
        $tagId = positiveInt($rawTag);

        if ($tagId !== null) {
            $selectedTags[] = $tagId;
        }
    }
}

$selectedTags = array_values(array_unique($selectedTags));
    ?>
    <?php if ($errors !== []): ?>
        <div class="notice notice-error" role="alert">
            <p>Please correct the following:</p>
            <ul>
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <form method="post" class="task-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <label for="taskLable">Task title <span aria-hidden="true">*</span></label>
        <input id="taskLable" name="taskLable" maxlength="120" required
               value="<?= e($value('taskLable', 'taskLable')) ?>">

        <label for="description">Description</label>
        <textarea id="description" name="description" maxlength="255" rows="4"><?= e($value('description', 'description')) ?></textarea>

        <label for="dueDate">Due date</label>
        <input id="dueDate" name="dueDate" type="date" value="<?= e($value('dueDate', 'dueDate')) ?>">

        <label for="idCategory_">Category</label>
        <select id="idCategory_" name="idCategory_" required>
            <option value="">Choose category</option>
            <?php foreach ($repository->categories() as $category): ?>
                <option value="<?= $category->idCategory_ ?>"
                    <?= (int) $value('idCategory_', 'idCategory_', '0') === $category->idCategory_ ? 'selected' : '' ?>>
                    <?= e($category->category) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="idPriority_">Priority</label>
        <select id="idPriority_" name="idPriority_" required>
            <option value="">Choose priority</option>
            <?php foreach ($repository->priorities() as $priority): ?>
                <option value="<?= $priority->idPriority_ ?>"
                    <?= (int) $value('idPriority_', 'idPriority_', '0') === $priority->idPriority_ ? 'selected' : '' ?>>
                    <?= e($priority->priority) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="idStatus_">Status</label>
        <select id="idStatus_" name="idStatus_" required>
            <option value="">Choose status</option>
            <?php foreach ($repository->statuses() as $status): ?>
                <option value="<?= $status->idStatus_ ?>"
                    <?= (int) $value('idStatus_', 'idStatus_', $task ? '0' : '1') === $status->idStatus_ ? 'selected' : '' ?>>
                    <?= e($status->status) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="idTime_">Estimated time</label>
        <select id="idTime_" name="idTime_" required>
            <option value="">Choose estimate</option>
            <?php foreach ($repository->estimatedTimes() as $time): ?>
                <option value="<?= (int) $time['idTime_'] ?>"
                    <?= (int) $value('idTime_', 'idTime_', '0') === (int) $time['idTime_'] ? 'selected' : '' ?>>
                    <?= (int) $time['estimatedMinutes'] ?> minutes
                </option>
            <?php endforeach; ?>
        </select>

        <fieldset>
            <legend>Tags</legend>
            <div class="tag-options">
                <?php foreach ($repository->tags() as $tag): ?>
                    <label class="checkbox-label">
                        <input type="checkbox" name="tagIds[]" value="<?= $tag->idTag_ ?>"
                            <?= in_array($tag->idTag_, $selectedTags, true) ? 'checked' : '' ?>>
                        <?= e($tag->tagName) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="form-actions">
            <button type="submit" class="button"><?= e($buttonLabel) ?></button>
            <a class="button button-secondary" href="index.php">Cancel</a>
        </div>
    </form>
    <?php
}
