<?php

namespace App\Tests\Integration\Repository;

use App\Entity\Certification;
use App\Entity\CursusValidation;
use App\Entity\LessonValidation;
use App\Repository\CertificationRepository;
use App\Repository\CursusValidationRepository;
use App\Repository\LessonValidationRepository;
use App\Tests\Support\DatabaseTrait;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Data access tests of LessonValidationRepository, CursusValidationRepository
 * and CertificationRepository.
 */
final class LearningRepositoriesTest extends KernelTestCase
{
    use DatabaseTrait;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->resetDatabase();
    }

    public function testLessonValidationIsSavedAndFound(): void
    {
        $user = $this->createUser();
        $catalogue = $this->createCatalogue();
        $this->em->persist(new LessonValidation($user, $catalogue['lesson1']));
        $this->em->flush();

        $repository = static::getContainer()->get(LessonValidationRepository::class);

        self::assertTrue($repository->isValidated($user, $catalogue['lesson1']));
        self::assertFalse($repository->isValidated($user, $catalogue['lesson2']));
        self::assertSame([$catalogue['lesson1']->getId()], $repository->findValidatedLessonIds($user));
    }

    public function testSecurityValidationsOfAnotherUserAreNotVisible(): void
    {
        $user = $this->createUser('user@example.com');
        $other = $this->createUser('other@example.com');
        $catalogue = $this->createCatalogue();
        $this->em->persist(new LessonValidation($other, $catalogue['lesson1']));
        $this->em->persist(new CursusValidation($other, $catalogue['cursus']));
        $this->em->persist(new Certification($other, $catalogue['theme']));
        $this->em->flush();

        self::assertSame([], static::getContainer()->get(LessonValidationRepository::class)->findValidatedLessonIds($user));
        self::assertFalse(static::getContainer()->get(CursusValidationRepository::class)->isValidated($user, $catalogue['cursus']));
        self::assertSame([], static::getContainer()->get(CertificationRepository::class)->findByUser($user));
    }

    public function testSecurityALessonCannotBeValidatedTwiceInDatabase(): void
    {
        $user = $this->createUser();
        $catalogue = $this->createCatalogue();
        $this->em->persist(new LessonValidation($user, $catalogue['lesson1']));
        $this->em->flush();

        $this->expectException(UniqueConstraintViolationException::class);
        $this->em->persist(new LessonValidation($user, $catalogue['lesson1']));
        $this->em->flush();
    }

    public function testCursusValidationIsSavedAndFound(): void
    {
        $user = $this->createUser();
        $catalogue = $this->createCatalogue();
        $this->em->persist(new CursusValidation($user, $catalogue['cursus']));
        $this->em->flush();

        self::assertTrue(static::getContainer()->get(CursusValidationRepository::class)->isValidated($user, $catalogue['cursus']));
    }

    public function testCertificationIsSavedAndListed(): void
    {
        $user = $this->createUser();
        $catalogue = $this->createCatalogue();
        $this->em->persist(new Certification($user, $catalogue['theme']));
        $this->em->flush();

        $repository = static::getContainer()->get(CertificationRepository::class);

        self::assertTrue($repository->hasCertification($user, $catalogue['theme']));
        self::assertCount(1, $repository->findByUser($user));
    }
}
