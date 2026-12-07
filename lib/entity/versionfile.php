<?php

namespace Sprint\Migration\Entity;

final readonly class VersionFile
{

    public function __construct(
        private string $versionName,
        private string $versionTimestamp,
        private string $location,
        private string $versionClass,
        private string $description,
        private string $olderVersion,
        private string $contentHash,
        private string $createdAt,
        private string $createdBy,
    ) {}

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getCreatedBy(): string
    {
        return $this->createdBy;
    }

    public function getOlderVersion(): string
    {
        return $this->olderVersion;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getContentHash(): string
    {
        return $this->contentHash;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function getVersionClass(): string
    {
        return $this->versionClass;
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
