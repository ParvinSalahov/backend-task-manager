<?php
declare(strict_types=1);

final class Status
{
    public int $idStatus_;
    public string $status;

    public function __construct(array $row)
    {
        $this->idStatus_ = (int) $row['idStatus_'];
        $this->status = (string) $row['status'];
    }
}