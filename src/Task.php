<?php
declare(strict_types=1);

final class Task
{
    public ?int $idTask;
    public string $taskLable;
    public string $description;
    public string $creationDate;
    public ?string $dueDate;
    public int $idPriority_;
    public int $idStatus_;
    public int $idCategory_;
    public int $idTime_;
    public array $tagIds;

    public function __construct(array $values)
    {
        $this->idTask = isset($values['idTask']) ? (int) $values['idTask'] : null;
        $this->taskLable = trim((string) ($values['taskLable'] ?? ''));
        $this->description = trim((string) ($values['description'] ?? ''));
        $this->creationDate = (string) ($values['creationDate'] ?? date('Y-m-d'));
        $dueDate = trim((string) ($values['dueDate'] ?? ''));
        $this->dueDate = $dueDate === '' ? null : $dueDate;
        $this->idPriority_ = (int) ($values['idPriority_'] ?? 0);
        $this->idStatus_ = (int) ($values['idStatus_'] ?? 0);
        $this->idCategory_ = (int) ($values['idCategory_'] ?? 0);
        $this->idTime_ = (int) ($values['idTime_'] ?? 0);
        $this->tagIds = [];

        foreach ((array) ($values['tagIds'] ?? []) as $tagId) {
            $tagId = filter_var($tagId, FILTER_VALIDATE_INT);
            if ($tagId !== false && $tagId > 0) {
                $this->tagIds[] = (int) $tagId;
            }
        }
        $this->tagIds = array_values(array_unique($this->tagIds));
    }
}