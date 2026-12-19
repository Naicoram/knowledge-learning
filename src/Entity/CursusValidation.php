<?php

namespace App\Entity;

use App\Entity\Contract\TimestampableInterface;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\CursusValidationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Records that a user has validated a whole cursus.
 * Created automatically when all the lessons of the cursus are validated.
 */
#[ORM\Entity(repositoryClass: CursusValidationRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_CURSUS_VALIDATION', columns: ['user_id', 'cursus_id'])]
class CursusValidation implements TimestampableInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'cursusValidations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Cursus $cursus = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $validatedAt;

    public function __construct(User $user, Cursus $cursus)
    {
        $this->user = $user;
        $this->cursus = $cursus;
        $this->validatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getCursus(): ?Cursus
    {
        return $this->cursus;
    }

    public function getValidatedAt(): \DateTimeImmutable
    {
        return $this->validatedAt;
    }
}
