<?php

namespace Sprint\Migration\Entity;

final readonly class VersionRecord
{
    public function __construct(
        private string $versionName,
        private string $versionTimestamp,
        private string $releaseTag,
        private string $createdAt,
        private string $createdBy,
        private string $recordHash,
    ) {}

    public function getReleaseTag(): string
    {
        return $this->releaseTag;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getCreatedBy(): string
    {
        return $this->createdBy;
    }

    public function getRecordHash(): string
    {
        return $this->recordHash;
    }

    public function getVersionName(): string
    {
        return $this->versionName;
    }

    public function getVersionTimestamp(): string
    {
        return $this->versionTimestamp;
    }
}
