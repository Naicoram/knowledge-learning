<?php

namespace App\Entity;

use App\Entity\Contract\TimestampableInterface;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\ThemeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Highest level of the catalogue (e.g. Music, Computing, Gardening, Cooking).
 * A theme contains one or several cursus.
 */
#[ORM\Entity(repositoryClass: ThemeRepository::class)]
#[UniqueEntity(fields: ['name'])]
class Theme implements TimestampableInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    /** @var Collection<int, Cursus> */
    #[ORM\OneToMany(targetEntity: Cursus::class, mappedBy: 'theme', orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $cursuses;

    /** @var Collection<int, Certification> */
    #[ORM\OneToMany(targetEntity: Certification::class, mappedBy: 'theme', orphanRemoval: true)]
    private Collection $certifications;

    public function __construct()
    {
        $this->cursuses = new ArrayCollection();
        $this->certifications = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    /** @return Collection<int, Cursus> */
    public function getCursuses(): Collection
    {
        return $this->cursuses;
    }

    public function addCursus(Cursus $cursus): static
    {
        if (!$this->cursuses->contains($cursus)) {
            $this->cursuses->add($cursus);
            $cursus->setTheme($this);
        }

        return $this;
    }

    public function removeCursus(Cursus $cursus): static
    {
        $this->cursuses->removeElement($cursus);

        return $this;
    }

    /**
     * All lessons of all cursus of this theme (used to grant a certification).
     *
     * @return list<Lesson>
     */
    public function getAllLessons(): array
    {
        $lessons = [];
        foreach ($this->cursuses as $cursus) {
            foreach ($cursus->getLessons() as $lesson) {
                $lessons[] = $lesson;
            }
        }

        return $lessons;
    }

    /** @return Collection<int, Certification> */
    public function getCertifications(): Collection
    {
        return $this->certifications;
    }

    public function __toString(): string
    {
        return (string) $this->name;
    }
}
