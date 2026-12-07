<?php

namespace App\Enums;

enum ProjectProgressMethod: string
{
    case Tasks = 'tasks';
    case Milestones = 'milestones';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Tasks => 'Task Completion',
            self::Milestones => 'Milestone Completion',
            self::Manual => 'Manual Percentage',
        };
    }
}
