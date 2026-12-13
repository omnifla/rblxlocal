<?php

namespace Roblox\Moderation;

enum CheatType: int
{
    case ReplicationHoneypot = 2;
    case CheatEngineDetected = 3;
    case FiddlerProcessDetected = 4;
    case CheatEngineProcessDetected = 5;
    case BadSignatureDetected = 6;
    case BadHashDetected = 7;
    case ScriptMemoryEdited = 8;
    case ScriptCmdBarHacked = 9;
    case SpeedHacked = 10;
    case DebuggerDetected = 11;
    case WrongPlayer = 12;
    case BadScriptReplicated = 13;

    public function description(): string
    {
        return match ($this) {
            self::ReplicationHoneypot => 'Replication Honeypot',
            self::CheatEngineDetected => 'Cheat Engine Detected',
            self::FiddlerProcessDetected => 'Fiddler Process Detected',
            self::CheatEngineProcessDetected => 'Cheat Engine Process Detected',
            self::BadSignatureDetected => 'Bad Signature Detected',
            self::BadHashDetected => 'Bad Hash Detected',
            self::ScriptMemoryEdited => 'Script Memory Edited',
            self::ScriptCmdBarHacked => 'Script cmd bar hacked',
            self::SpeedHacked => 'SpeedHacked',
            self::DebuggerDetected => 'DebuggerDetected',
            self::WrongPlayer => 'WrongPlayer',
            self::BadScriptReplicated => 'BadScriptReplicated',
        };
    }
}