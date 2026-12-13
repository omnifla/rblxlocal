<?php

namespace Roblox\Enums;

enum CreatorType: string
{
    case User = "1";
    case Group = "Group"; // php doesn't like me trying to just define group so this is the easiest way. if theres a better way pls tell me :pray:
}