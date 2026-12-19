<?php

namespace App\Entity;

use App\Entity\Contract\TimestampableInterface;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\CertificationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * "Knowledge Learning" certification obtained by a client for a theme,
 * once every lesson of every cursus of that theme has been validated.
 */
#[ORM\Entity(repositoryClass: CertificationRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_CERTIFICATION', columns: ['user_id', 'theme_id'])]
class Certification implements TimestampableInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'certifications')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(inversedBy: 'certifications')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Theme $theme = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $obtainedAt;

    public function __construct(User $user, Theme $theme)
    {
        $this->user = $user;
        $this->theme = $theme;
        $this->obtainedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getTheme(): ?Theme
    {
        return $this->theme;
    }

    public function getObtainedAt(): \DateTimeImmutable
    {
        return $this->obtainedAt;
    }
}
