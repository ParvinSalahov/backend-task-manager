<?php
declare(strict_types=1);

final class Tag
{
    public int $idTag_;
    public string $tagName;

    public function __construct(array $row)
    {
        $this->idTag_ = (int) $row['idTag_'];
        $this->tagName = (string) $row['tagName'];
    }
}