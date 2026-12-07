<?php

namespace Sprint\Migration\Entity;

final readonly class VersionExchange
{
    public function __construct(
        private string $directoryPath,
        private bool $directoryExists,
    ) {}

    public function getDir(): string
    {
        return $this->directoryPath;
    }

    public function hasDir(): bool
    {
        return $this->directoryExists;
    }

}
