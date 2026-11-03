<?php

namespace App\Support;

class Actor
{
    public const SESSION_KEY = 'actor_name';

    public const DEFAULT = 'Operador';

    public static function name(): string
    {
        $name = trim((string) session(self::SESSION_KEY, self::DEFAULT));

        return $name !== '' ? $name : self::DEFAULT;
    }

    public static function remember(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            $name = self::DEFAULT;
        }

        session([self::SESSION_KEY => mb_substr($name, 0, 120)]);

        return session(self::SESSION_KEY);
    }
}
