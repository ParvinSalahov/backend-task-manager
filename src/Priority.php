<?php
declare(strict_types=1);

final class Priority
{
    public int $idPriority_;
    public string $priority;

    public function __construct(array $row)
    {
        $this->idPriority_ = (int) $row['idPriority_'];
        $this->priority = (string) $row['priority'];
    }
}