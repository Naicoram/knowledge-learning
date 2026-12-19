<?php

namespace App\Entity;

use App\Entity\Contract\TimestampableInterface;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\LessonRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A lesson of a cursus: a text sheet (content) with a video.
 * It can be bought on its own.
 */
#[ORM\Entity(repositoryClass: LessonRepository::class)]
class Lesson implements TimestampableInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private ?string $title = null;

    /** Text of the lesson sheet (Lorem Ipsum for the beta version). */
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private ?string $content = null;

    /** URL of the lesson video (e.g. a YouTube embed link). */
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Url]
    private ?string $videoUrl = null;

    /** Order of the lesson inside its cursus (1, 2, 3...). */
    #[ORM\Column]
    #[Assert\Positive]
    private int $position = 1;

    /** Price in euro cents (e.g. 2600 = 26,00 €). */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    private int $price = 0;

    #[ORM\ManyToOne(inversedBy: 'lessons')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    private ?Cursus $cursus = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getVideoUrl(): ?string
    {
        return $this->videoUrl;
    }

    public function setVideoUrl(?string $videoUrl): static
    {
        $this->videoUrl = $videoUrl;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    /** Price in euro cents. */
    public function getPrice(): int
    {
        return $this->price;
    }

    /** @param int $price Price in euro cents. */
    public function setPrice(int $price): static
    {
        $this->price = $price;

        return $this;
    }

    /** Price in euros, for display (e.g. 26.0). */
    public function getPriceInEuros(): float
    {
        return $this->price / 100;
    }

    public function getCursus(): ?Cursus
    {
        return $this->cursus;
    }

    public function setCursus(?Cursus $cursus): static
    {
        $this->cursus = $cursus;

        return $this;
    }

    public function __toString(): string
    {
        return (string) $this->title;
    }
}
