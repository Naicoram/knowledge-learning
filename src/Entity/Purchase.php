<?php

namespace App\Entity;

use App\Entity\Contract\TimestampableInterface;
use App\Entity\Traits\TimestampableTrait;
use App\Repository\PurchaseRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A purchase made by a client: either a whole cursus OR a single lesson.
 *
 * A purchase is created as "pending" when the Stripe checkout starts,
 * then switched to "paid" once Stripe confirms the payment.
 * Only paid purchases grant access to lessons.
 *
 * The price is copied into $amount at purchase time, so later price
 * changes in the catalogue never alter the purchase history.
 */
#[ORM\Entity(repositoryClass: PurchaseRepository::class)]
#[ORM\Index(name: 'IDX_PURCHASE_STATUS', fields: ['status'])]
class Purchase implements TimestampableInterface
{
    use TimestampableTrait;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'purchases')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    /** Bought cursus (null when a single lesson was bought). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Cursus $cursus = null;

    /** Bought lesson (null when a whole cursus was bought). */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Lesson $lesson = null;

    /** Label of the bought item, kept even if the item is later deleted. */
    #[ORM\Column(length: 150)]
    private ?string $itemLabel = null;

    /** Amount paid, in euro cents. */
    #[ORM\Column]
    private int $amount = 0;

    #[ORM\Column(length: 20)]
    private string $status = self::STATUS_PENDING;

    /** Id of the Stripe Checkout Session (used to confirm the payment). */
    #[ORM\Column(length: 191, unique: true, nullable: true)]
    private ?string $stripeSessionId = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $paidAt = null;

    /**
     * Builds a pending purchase for a whole cursus.
     */
    public static function forCursus(User $user, Cursus $cursus): self
    {
        $purchase = new self();
        $purchase->user = $user;
        $purchase->cursus = $cursus;
        $purchase->itemLabel = (string) $cursus->getTitle();
        $purchase->amount = $cursus->getPrice();

        return $purchase;
    }

    /**
     * Builds a pending purchase for a single lesson.
     */
    public static function forLesson(User $user, Lesson $lesson): self
    {
        $purchase = new self();
        $purchase->user = $user;
        $purchase->lesson = $lesson;
        $purchase->itemLabel = (string) $lesson->getTitle();
        $purchase->amount = $lesson->getPrice();

        return $purchase;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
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

    public function getLesson(): ?Lesson
    {
        return $this->lesson;
    }

    public function setLesson(?Lesson $lesson): static
    {
        $this->lesson = $lesson;

        return $this;
    }

    public function getItemLabel(): ?string
    {
        return $this->itemLabel;
    }

    public function setItemLabel(string $itemLabel): static
    {
        $this->itemLabel = $itemLabel;

        return $this;
    }

    /** Amount in euro cents. */
    public function getAmount(): int
    {
        return $this->amount;
    }

    /** @param int $amount Amount in euro cents. */
    public function setAmount(int $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getAmountInEuros(): float
    {
        return $this->amount / 100;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        if (!in_array($status, [self::STATUS_PENDING, self::STATUS_PAID, self::STATUS_CANCELLED], true)) {
            throw new \InvalidArgumentException(sprintf('Invalid purchase status "%s".', $status));
        }
        $this->status = $status;

        return $this;
    }

    public function isPaid(): bool
    {
        return self::STATUS_PAID === $this->status;
    }

    /**
     * Marks the purchase as paid (called after Stripe confirmed the payment).
     */
    public function markAsPaid(): static
    {
        $this->status = self::STATUS_PAID;
        $this->paidAt = new \DateTimeImmutable();

        return $this;
    }

    public function getStripeSessionId(): ?string
    {
        return $this->stripeSessionId;
    }

    public function setStripeSessionId(?string $stripeSessionId): static
    {
        $this->stripeSessionId = $stripeSessionId;

        return $this;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }
}
