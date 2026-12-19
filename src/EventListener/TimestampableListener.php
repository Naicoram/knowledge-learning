<?php

namespace App\EventListener;

use App\Entity\Contract\TimestampableInterface;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Doctrine listener that fills the audit columns of every
 * {@see TimestampableInterface} entity before it is inserted or updated.
 *
 * - created_at / updated_at: current date and time
 * - created_by / updated_by: email of the logged-in user,
 *   the new user's own email during self-registration,
 *   or "system" when no user is logged in (fixtures, console commands, webhooks).
 */
#[AsDoctrineListener(event: Events::prePersist)]
#[AsDoctrineListener(event: Events::preUpdate)]
final class TimestampableListener
{
    public const SYSTEM_ACTOR = 'system';

    public function __construct(private readonly Security $security)
    {
    }

    /**
     * Called by Doctrine just before an INSERT.
     */
    public function prePersist(PrePersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof TimestampableInterface) {
            return;
        }

        $now = new \DateTimeImmutable();
        $actor = $this->resolveActor($entity);

        $entity->setCreatedAt($now);
        $entity->setUpdatedAt($now);
        $entity->setCreatedBy($actor);
        $entity->setUpdatedBy($actor);
    }

    /**
     * Called by Doctrine just before an UPDATE.
     * Doctrine recomputes the change set right after this call,
     * so the new values are saved in the same query.
     */
    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof TimestampableInterface) {
            return;
        }

        $entity->setUpdatedAt(new \DateTimeImmutable());
        $entity->setUpdatedBy($this->resolveActor($entity));
    }

    /**
     * Returns who is responsible for the current change.
     */
    private function resolveActor(object $entity): string
    {
        $user = $this->security->getUser();
        if (null !== $user) {
            return $user->getUserIdentifier();
        }

        // A visitor creating their own account is the author of that account.
        if ($entity instanceof User && null !== $entity->getEmail()) {
            return $entity->getEmail();
        }

        return self::SYSTEM_ACTOR;
    }
}
