<?php

namespace App\Enums;

enum ProjectVisibility: string
{
    case Workspace = 'workspace';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Workspace => 'Workspace Members',
            self::Private => 'Assigned Members Only',
        };
    }
}
