<?php

namespace App\Enums;

enum ExceptionType: string
{
    case Break = 'break';
    case Holiday = 'holiday';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Break => 'Break',
            self::Holiday => 'Holiday',
            self::Blocked => 'Blocked Time',
        };
    }
}
