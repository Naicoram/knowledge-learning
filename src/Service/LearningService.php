<?php

namespace App\Service;

use App\Entity\Certification;
use App\Entity\Cursus;
use App\Entity\CursusValidation;
use App\Entity\Lesson;
use App\Entity\LessonValidation;
use App\Entity\Theme;
use App\Entity\User;
use App\Repository\CertificationRepository;
use App\Repository\CursusValidationRepository;
use App\Repository\LessonValidationRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Business logic of the learning progress.
 *
 * Validating a lesson may automatically:
 * - validate its cursus, when every lesson of the cursus is validated;
 * - grant the "Knowledge Learning" certification of the theme,
 *   when every lesson of the theme is validated.
 */
class LearningService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LessonValidationRepository $lessonValidationRepository,
        private readonly CursusValidationRepository $cursusValidationRepository,
        private readonly CertificationRepository $certificationRepository,
    ) {
    }

    /**
     * Validates a lesson for a user (does nothing if already validated).
     *
     * Returns what was newly obtained thanks to this validation.
     *
     * @return array{cursusValidated: bool, certificationObtained: bool}
     */
    public function validateLesson(User $user, Lesson $lesson): array
    {
        $result = ['cursusValidated' => false, 'certificationObtained' => false];

        if (!$this->lessonValidationRepository->isValidated($user, $lesson)) {
            $this->entityManager->persist(new LessonValidation($user, $lesson));
            $this->entityManager->flush();
        }

        $validatedIds = $this->lessonValidationRepository->findValidatedLessonIds($user);

        $cursus = $lesson->getCursus();
        if (null !== $cursus
            && $this->allValidated($cursus->getLessons()->toArray(), $validatedIds)
            && !$this->cursusValidationRepository->isValidated($user, $cursus)
        ) {
            $this->entityManager->persist(new CursusValidation($user, $cursus));
            $result['cursusValidated'] = true;
        }

        $theme = $cursus?->getTheme();
        if (null !== $theme
            && $this->allValidated($theme->getAllLessons(), $validatedIds)
            && !$this->certificationRepository->hasCertification($user, $theme)
        ) {
            $this->entityManager->persist(new Certification($user, $theme));
            $result['certificationObtained'] = true;
        }

        $this->entityManager->flush();

        return $result;
    }

    public function isLessonValidated(User $user, Lesson $lesson): bool
    {
        return $this->lessonValidationRepository->isValidated($user, $lesson);
    }

    public function isCursusValidated(User $user, Cursus $cursus): bool
    {
        return $this->cursusValidationRepository->isValidated($user, $cursus);
    }

    public function hasCertification(User $user, Theme $theme): bool
    {
        return $this->certificationRepository->hasCertification($user, $theme);
    }

    /**
     * @param list<Lesson> $lessons
     * @param list<int>    $validatedIds
     */
    private function allValidated(array $lessons, array $validatedIds): bool
    {
        if ([] === $lessons) {
            return false;
        }

        foreach ($lessons as $lesson) {
            if (!in_array($lesson->getId(), $validatedIds, true)) {
                return false;
            }
        }

        return true;
    }
}
