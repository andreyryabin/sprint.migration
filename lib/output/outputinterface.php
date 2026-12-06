<?php

namespace Sprint\Migration\Output;

use Throwable;

interface OutputInterface
{
    public function outDebug(string $msg, ...$vars): void;

    public function outProgress(string $msg, int $val, int $total): void;

    public function outNotice(string $msg, ...$vars): void;

    public function outInfo(string $msg, ...$vars): void;

    public function outResult(string $msg, ...$vars): void;

    public function outSuccess(string $msg, ...$vars): void;

    public function outWarning(string $msg, ...$vars): void;

    public function outError(string $msg, ...$vars): void;

    public function outDiff(array $exists, array $fields): void;

    public function outException(Throwable $exception): void;
}
