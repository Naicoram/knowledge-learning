<?php

namespace App\Repository;

use App\Entity\Lesson;
use App\Entity\LessonValidation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Data access component for {@see LessonValidation} entities.
 *
 * @extends ServiceEntityRepository<LessonValidation>
 */
class LessonValidationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LessonValidation::class);
    }

    public function isValidated(User $user, Lesson $lesson): bool
    {
        return null !== $this->findOneBy(['user' => $user, 'lesson' => $lesson]);
    }

    /**
     * Ids of all the lessons validated by the user.
     *
     * @return list<int>
     */
    public function findValidatedLessonIds(User $user): array
    {
        $rows = $this->createQueryBuilder('v')
            ->select('IDENTITY(v.lesson) AS lessonId')
            ->where('v.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getScalarResult();

        return array_map(static fn (array $row): int => (int) $row['lessonId'], $rows);
    }
}
