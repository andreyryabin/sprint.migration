<?php

namespace Sprint\Migration\Output;


enum OutputMode: string
{
    /** Обычный режим: пишем всё. */
    case Normal = 'normal';

    /** Тихий: только итог по миграции + warning/error. */
    case Quiet = 'quiet';

    /** Полная тишина: только error. */
    case Silent = 'silent';

    public function allows(string $type): bool
    {
        return match ($this) {
            self::Normal => true,
            self::Quiet  => in_array($type, ['result', 'success', 'error'], true),
            self::Silent => $type === 'error',
        };
    }

    public static function fromValue(?string $value): self
    {
        return match ($value) {
            'quiet',  => self::Quiet,
            'silent', => self::Silent,
            default   => self::Normal,
        };
    }

}