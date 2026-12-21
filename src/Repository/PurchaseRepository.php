<?php

namespace App\Repository;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\Purchase;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Data access component for {@see Purchase} entities.
 *
 * @extends ServiceEntityRepository<Purchase>
 */
class PurchaseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Purchase::class);
    }

    /**
     * Tells whether the user has paid for this lesson,
     * either directly or by buying the cursus that contains it.
     */
    public function hasAccessToLesson(User $user, Lesson $lesson): bool
    {
        $count = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.user = :user')
            ->andWhere('p.status = :paid')
            ->andWhere('p.lesson = :lesson OR p.cursus = :cursus')
            ->setParameter('user', $user)
            ->setParameter('paid', Purchase::STATUS_PAID)
            ->setParameter('lesson', $lesson)
            ->setParameter('cursus', $lesson->getCursus())
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Tells whether the user has paid for this whole cursus.
     */
    public function ownsCursus(User $user, Cursus $cursus): bool
    {
        $count = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.user = :user')
            ->andWhere('p.status = :paid')
            ->andWhere('p.cursus = :cursus')
            ->setParameter('user', $user)
            ->setParameter('paid', Purchase::STATUS_PAID)
            ->setParameter('cursus', $cursus)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Finds a purchase from the id of its Stripe Checkout Session.
     */
    public function findOneByStripeSessionId(string $sessionId): ?Purchase
    {
        return $this->findOneBy(['stripeSessionId' => $sessionId]);
    }

    /**
     * Paid purchases of a user, most recent first.
     *
     * @return list<Purchase>
     */
    public function findPaidByUser(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.user = :user')
            ->andWhere('p.status = :paid')
            ->setParameter('user', $user)
            ->setParameter('paid', Purchase::STATUS_PAID)
            ->orderBy('p.paidAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
