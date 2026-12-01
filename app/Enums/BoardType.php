<?php

namespace App\Enums;

enum BoardType: string
{
    case List = 'list';
    case Table = 'table';
    case Portfolio = 'portfolio';

    public function label(): string
    {
        return match ($this) {
            self::List => '글 목록',
            self::Table => '표',
            self::Portfolio => '포트폴리오',
        };
    }
}
