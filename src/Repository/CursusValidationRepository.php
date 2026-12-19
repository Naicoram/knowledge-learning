<?php

namespace App\Repository;

use App\Entity\CursusValidation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Data access component for {@see CursusValidation} entities.
 *
 * @extends ServiceEntityRepository<CursusValidation>
 */
class CursusValidationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CursusValidation::class);
    }
}
