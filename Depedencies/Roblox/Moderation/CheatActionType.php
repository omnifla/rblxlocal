<?php

namespace Roblox\Moderation;

enum CheatActionType: int
{
    case Kick = 1;
    case Cheat = 2;

    public function description(): string
    {
        return match ($this) {
            self::Kick => 'KICK',
            self::Cheat => 'CHEAT',
        };
    }
}