<?php

namespace App\Repository;

use App\Entity\Certification;
use App\Entity\Theme;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Data access component for {@see Certification} entities.
 *
 * @extends ServiceEntityRepository<Certification>
 */
class CertificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Certification::class);
    }

    public function hasCertification(User $user, Theme $theme): bool
    {
        return null !== $this->findOneBy(['user' => $user, 'theme' => $theme]);
    }

    /**
     * Certifications of a user, most recent first.
     *
     * @return list<Certification>
     */
    public function findByUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['obtainedAt' => 'DESC']);
    }
}
