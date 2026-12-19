<?php

namespace App\Entity\Contract;

/**
 * Contract for entities that keep track of who created/updated them and when.
 *
 * Every entity implementing this interface gets its audit fields
 * (created_at, updated_at, created_by, updated_by) filled automatically
 * by {@see \App\EventListener\TimestampableListener}.
 */
interface TimestampableInterface
{
    public function getCreatedAt(): ?\DateTimeImmutable;

    public function setCreatedAt(\DateTimeImmutable $createdAt): static;

    public function getUpdatedAt(): ?\DateTimeImmutable;

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static;

    public function getCreatedBy(): ?string;

    public function setCreatedBy(?string $createdBy): static;

    public function getUpdatedBy(): ?string;

    public function setUpdatedBy(?string $updatedBy): static;
}
