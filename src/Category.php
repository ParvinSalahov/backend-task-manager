<?php
declare(strict_types=1);

final class Category
{
    public int $idCategory_;
    public string $category;

    public function __construct(array $row)
    {
        $this->idCategory_ = (int) $row['idCategory_'];
        $this->category = (string) $row['category'];
    }
}