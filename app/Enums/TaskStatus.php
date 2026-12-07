<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Backlog = 'backlog';
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case InReview = 'in_review';
    case Completed = 'completed';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Backlog => 'Backlog',
            self::Todo => 'To Do',
            self::InProgress => 'In Progress',
            self::InReview => 'In Review',
            self::Completed => 'Completed',
            self::Blocked => 'Blocked',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Backlog => 'neutral',
            self::Todo => 'brand',
            self::InProgress => 'warning',
            self::InReview => 'brand',
            self::Completed => 'success',
            self::Blocked => 'danger',
        };
    }

    public function columnAccent(): string
    {
        return match ($this) {
            self::Backlog => 'border-t-slate-400',
            self::Todo => 'border-t-sky-500',
            self::InProgress => 'border-t-indigo-600',
            self::InReview => 'border-t-amber-500',
            self::Completed => 'border-t-emerald-500',
            self::Blocked => 'border-t-rose-500',
        };
    }
}
