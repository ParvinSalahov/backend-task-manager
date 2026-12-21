<?php
declare(strict_types=1);

final class TaskRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function categories(): array
    {
        $rows = $this->pdo->query('SELECT idCategory_, category FROM categories ORDER BY category')->fetchAll();
        return array_map(static function (array $row): Category {
            return new Category($row);
        }, $rows);
    }

    public function priorities(): array
    {
        $rows = $this->pdo->query('SELECT idPriority_, priority FROM priorities ORDER BY idPriority_')->fetchAll();
        return array_map(static function (array $row): Priority {
            return new Priority($row);
        }, $rows);
    }

    public function statuses(): array
    {
        $rows = $this->pdo->query('SELECT idStatus_, status FROM statuses ORDER BY idStatus_')->fetchAll();
        return array_map(static function (array $row): Status {
            return new Status($row);
        }, $rows);
    }

    public function tags(): array
    {
        $rows = $this->pdo->query('SELECT idTag_, tagName FROM tags ORDER BY tagName')->fetchAll();
        return array_map(static function (array $row): Tag {
            return new Tag($row);
        }, $rows);
    }

    public function estimatedTimes(): array
    {
        return $this->pdo->query(
            'SELECT idTime_, estimatedMinutes FROM estimated_times ORDER BY estimatedMinutes'
        )->fetchAll();
    }

    public function findTasks(array $filters): array
    {
        [$where, $parameters] = $this->buildWhere($filters, 't');
        $sortColumns = [
            'title' => 't.taskLable',
            'dueDate' => 't.dueDate',
            'priority' => 'p.idPriority_',
            'status' => 's.idStatus_',
            'created' => 't.creationDate',
        ];
        $sort = $sortColumns[$filters['sort'] ?? 'dueDate'] ?? $sortColumns['dueDate'];
        $direction = strtoupper((string) ($filters['direction'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $sql = 'SELECT t.idTask, t.taskLable, t.description, t.creationDate, t.dueDate,
                       t.idPriority_, t.idStatus_, t.idCategory_, t.idTime_,
                       c.category, p.priority, s.status, et.estimatedMinutes,
                       (SELECT GROUP_CONCAT(tag.tagName ORDER BY tag.tagName SEPARATOR \', \')
                        FROM tasks_tags tt
                        INNER JOIN tags tag ON tag.idTag_ = tt.idTag_
                        WHERE tt.idTask = t.idTask) AS tagNames
                FROM tasks t
                INNER JOIN categories c ON c.idCategory_ = t.idCategory_
                INNER JOIN priorities p ON p.idPriority_ = t.idPriority_
                INNER JOIN statuses s ON s.idStatus_ = t.idStatus_
                INNER JOIN estimated_times et ON et.idTime_ = t.idTime_'
            . $where
            . " ORDER BY {$sort} {$direction}, t.idTask DESC";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function findTask(int $id): ?Task
    {
        $statement = $this->pdo->prepare(
            'SELECT idTask, taskLable, description, creationDate, dueDate,
                    idPriority_, idStatus_, idCategory_, idTime_
             FROM tasks WHERE idTask = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        if (!$row) {
            return null;
        }

        $tagStatement = $this->pdo->prepare('SELECT idTag_ FROM tasks_tags WHERE idTask = :id');
        $tagStatement->execute(['id' => $id]);
        $row['tagIds'] = array_column($tagStatement->fetchAll(), 'idTag_');
        return new Task($row);
    }

    public function referencesExist(Task $task): bool
    {
        $checks = [
            ['categories', 'idCategory_', $task->idCategory_],
            ['priorities', 'idPriority_', $task->idPriority_],
            ['statuses', 'idStatus_', $task->idStatus_],
            ['estimated_times', 'idTime_', $task->idTime_],
        ];

        foreach ($checks as [$table, $column, $id]) {
            $statement = $this->pdo->prepare("SELECT 1 FROM {$table} WHERE {$column} = :id");
            $statement->execute(['id' => $id]);
            if (!$statement->fetchColumn()) {
                return false;
            }
        }

        if ($task->tagIds === []) {
            return true;
        }
        $placeholders = implode(',', array_fill(0, count($task->tagIds), '?'));
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM tags WHERE idTag_ IN ({$placeholders})"
        );
        $statement->execute($task->tagIds);
        return (int) $statement->fetchColumn() === count($task->tagIds);
    }

    public function createTask(Task $task): int
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO tasks
                    (taskLable, description, creationDate, dueDate, idPriority_, idStatus_, idCategory_, idTime_)
                 VALUES
                    (:taskLable, :description, :creationDate, :dueDate, :idPriority_, :idStatus_, :idCategory_, :idTime_)'
            );
            $statement->execute($this->taskValues($task));
            $id = (int) $this->pdo->lastInsertId();
            $this->replaceTags($id, $task->tagIds);
            $this->pdo->commit();
            return $id;
        }  catch (Throwable $e)  {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function updateTask(int $id, Task $task): void
    {
        $this->pdo->beginTransaction();
        try {
            $values = $this->taskValues($task);
            unset($values['creationDate']);
            $values['id'] = $id;
            $statement = $this->pdo->prepare(
                'UPDATE tasks
                 SET taskLable = :taskLable, description = :description, dueDate = :dueDate,
                     idPriority_ = :idPriority_, idStatus_ = :idStatus_,
                     idCategory_ = :idCategory_, idTime_ = :idTime_
                 WHERE idTask = :id'
            );
            $statement->execute($values);
            $this->replaceTags($id, $task->tagIds);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function deleteTask(int $id): void
    {
        $statement = $this->pdo->prepare('DELETE FROM tasks WHERE idTask = :id');
        $statement->execute(['id' => $id]);
    }

    public function updateStatus(int $taskId, int $statusId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE tasks SET idStatus_ = :status WHERE idTask = :task'
        );
        $statement->execute(['status' => $statusId, 'task' => $taskId]);
    }

    public function statistics(array $filters): array
    {
        [$where, $parameters] = $this->buildWhere($filters, 't');
        $countStatement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM tasks t INNER JOIN statuses s ON s.idStatus_ = t.idStatus_{$where}"
        );
        $countStatement->execute($parameters);
        $total = (int) $countStatement->fetchColumn();

        $summaryStatement = $this->pdo->prepare(
            "SELECT
                SUM(CASE WHEN s.status = 'Completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN s.status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled,
                SUM(CASE WHEN t.dueDate < CURDATE()
                           AND s.status NOT IN ('Completed', 'Cancelled') THEN 1 ELSE 0 END) AS overdue
             FROM tasks t INNER JOIN statuses s ON s.idStatus_ = t.idStatus_{$where}"
        );
        $summaryStatement->execute($parameters);
        $summary = $summaryStatement->fetch() ?: [];
        $completed = (int) ($summary['completed'] ?? 0);
        $cancelled = (int) ($summary['cancelled'] ?? 0);
        $eligible = $total - $cancelled;

        return [
            'total' => $total,
            'completed' => $completed,
            'overdue' => (int) ($summary['overdue'] ?? 0),
            'completionRate' => $eligible > 0 ? round(($completed / $eligible) * 100, 1) : 0,
            'byStatus' => $this->distribution('s.status', 'statuses s ON s.idStatus_ = t.idStatus_', $where, $parameters),
            'byPriority' => $this->distribution('p.priority', 'priorities p ON p.idPriority_ = t.idPriority_', $where, $parameters),
            'byCategory' => $this->distribution('c.category', 'categories c ON c.idCategory_ = t.idCategory_', $where, $parameters),
        ];
    }

    private function distribution(string $label, string $join, string $where, array $parameters): array
    {
        $statement = $this->pdo->prepare(
            "SELECT {$label} AS label, COUNT(*) AS total
             FROM tasks t INNER JOIN {$join}{$where}
             GROUP BY {$label} ORDER BY {$label}"
        );
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    private function buildWhere(array $filters, string $alias): array
    {
        $conditions = [];
        $parameters = [];
        $query = trim((string) ($filters['q'] ?? ''));
        if ($query !== '') {
            $conditions[] = "({$alias}.taskLable LIKE :queryTitle OR {$alias}.description LIKE :queryDescription)";
            $parameters['queryTitle'] = '%' . $query . '%';
            $parameters['queryDescription'] = '%' . $query . '%';
        }

        foreach ([
            'category' => 'idCategory_',
            'priority' => 'idPriority_',
            'status' => 'idStatus_',
        ] as $filter => $column) {
            $value = (int) ($filters[$filter] ?? 0);
            if ($value > 0) {
                $conditions[] = "{$alias}.{$column} = :{$filter}";
                $parameters[$filter] = $value;
            }
        }

        foreach (['startDate' => '>=', 'endDate' => '<='] as $filter => $operator) {
            $date = (string) ($filters[$filter] ?? '');
            if ($date !== '') {
                $conditions[] = "{$alias}.creationDate {$operator} :{$filter}";
                $parameters[$filter] = $date;
            }
        }

        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $parameters];
    }

    private function taskValues(Task $task): array
    {
        return [
            'taskLable' => $task->taskLable,
            'description' => $task->description,
            'creationDate' => $task->creationDate,
            'dueDate' => $task->dueDate,
            'idPriority_' => $task->idPriority_,
            'idStatus_' => $task->idStatus_,
            'idCategory_' => $task->idCategory_,
            'idTime_' => $task->idTime_,
        ];
    }

    private function replaceTags(int $taskId, array $tagIds): void
    {
        $delete = $this->pdo->prepare('DELETE FROM tasks_tags WHERE idTask = :id');
        $delete->execute(['id' => $taskId]);
        $insert = $this->pdo->prepare(
            'INSERT INTO tasks_tags (idTask, idTag_) VALUES (:task, :tag)'
        );
        foreach ($tagIds as $tagId) {
            $insert->execute(['task' => $taskId, 'tag' => $tagId]);
        }
    }
}