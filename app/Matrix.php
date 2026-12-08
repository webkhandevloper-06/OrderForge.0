<?php
declare(strict_types=1);

final class Matrix
{
    private static function dimensions(array $matrix): array
    {
        if (!$matrix || !$matrix[0]) {
            throw new InvalidArgumentException('Matrix cannot be empty.');
        }
        $columns = count($matrix[0]);
        foreach ($matrix as $row) {
            if (count($row) !== $columns) {
                throw new InvalidArgumentException('Matrix rows must have the same width.');
            }
        }
        return [count($matrix), $columns];
    }

    public static function transpose(array $matrix): array
    {
        [$rows, $columns] = self::dimensions($matrix);
        $result = [];
        for ($column = 0; $column < $columns; $column++) {
            $result[] = array_column($matrix, $column);
        }
        return $result;
    }

    public static function add(array $left, array $right): array
    {
        if (self::dimensions($left) !== self::dimensions($right)) {
            throw new InvalidArgumentException('Matrix sizes must match.');
        }
        return array_map(fn ($first, $second) => array_map(fn ($a, $b) => $a + $b, $first, $second), $left, $right);
    }

    public static function multiply(array $left, array $right): array
    {
        [, $inner] = self::dimensions($left);
        [$rightRows] = self::dimensions($right);
        if ($inner !== $rightRows) {
            throw new InvalidArgumentException('Matrix sizes are incompatible.');
        }
        $columns = self::transpose($right);
        return array_map(fn ($row) => array_map(
            fn ($column) => array_sum(array_map(fn ($a, $b) => $a * $b, $row, $column)),
            $columns
        ), $left);
    }
}
