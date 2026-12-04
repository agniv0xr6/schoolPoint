<?php

namespace App\Support;

/**
 * The letters used in every generated ID. E and A are reserved for future
 * employee and administration records; no screens exist for them yet.
 */
enum IdType: string
{
    case Student = 'S';
    case Teacher = 'T';
    case Employee = 'E';
    case Administration = 'A';

    public function label(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Teacher => 'Teacher',
            self::Employee => 'Employee',
            self::Administration => 'Administration',
        };
    }
}
