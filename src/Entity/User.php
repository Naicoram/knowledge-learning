<?php

namespace App\Entity;

use App\Entity\Contract\TimestampableInterface;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A person registered on Knowledge Learning.
 *
 * Every new account gets the ROLE_CLIENT role and must be activated
 * by email (isVerified) before buying a cursus or a lesson.
 * Administrators have ROLE_ADMIN, which also grants ROLE_CLIENT
 * (see role_hierarchy in config/packages/security.yaml).
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_USER_EMAIL', fields: ['email'])]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cette adresse e-mail.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface, TimestampableInterface
{
    use TimestampableTrait;

    public const ROLE_CLIENT = 'ROLE_CLIENT';
    public const ROLE_ADMIN = 'ROLE_ADMIN';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    /**
     * @var list<string> Roles stored in database (ROLE_USER is always added on read).
     */
    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string|null The hashed password (never the plain one).
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $lastName = null;

    /** True once the user has clicked the activation link sent by email. */
    #[ORM\Column]
    private bool $isVerified = false;

    /** @var Collection<int, Purchase> */
    #[ORM\OneToMany(targetEntity: Purchase::class, mappedBy: 'user')]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $purchases;

    /** @var Collection<int, LessonValidation> */
    #[ORM\OneToMany(targetEntity: LessonValidation::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $lessonValidations;

    /** @var Collection<int, CursusValidation> */
    #[ORM\OneToMany(targetEntity: CursusValidation::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $cursusValidations;

    /** @var Collection<int, Certification> */
    #[ORM\OneToMany(targetEntity: Certification::class, mappedBy: 'user', orphanRemoval: true)]
    #[ORM\OrderBy(['obtainedAt' => 'DESC'])]
    private Collection $certifications;

    public function __construct()
    {
        // Every new account is a client by default.
        $this->roles = [self::ROLE_CLIENT];
        $this->purchases = new ArrayCollection();
        $this->lessonValidations = new ArrayCollection();
        $this->cursusValidations = new ArrayCollection();
        $this->certifications = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    /**
     * The visual identifier that represents this user (used by the security system).
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // Guarantee every user at least has ROLE_USER.
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function isAdmin(): bool
    {
        return in_array(self::ROLE_ADMIN, $this->roles, true);
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    /**
     * @param string $password An already hashed password.
     */
    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * Required by UserInterface. No temporary sensitive data is stored on this entity.
     */
    public function eraseCredentials(): void
    {
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = trim($firstName);

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = trim($lastName);

        return $this;
    }

    public function getFullName(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    /** @return Collection<int, Purchase> */
    public function getPurchases(): Collection
    {
        return $this->purchases;
    }

    /** @return Collection<int, LessonValidation> */
    public function getLessonValidations(): Collection
    {
        return $this->lessonValidations;
    }

    /** @return Collection<int, CursusValidation> */
    public function getCursusValidations(): Collection
    {
        return $this->cursusValidations;
    }

    /** @return Collection<int, Certification> */
    public function getCertifications(): Collection
    {
        return $this->certifications;
    }

    public function __toString(): string
    {
        return (string) $this->email;
    }
}
