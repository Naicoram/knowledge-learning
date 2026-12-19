<?php

namespace App\Tests\Integration\Repository;

use App\Repository\CursusRepository;
use App\Repository\LessonRepository;
use App\Repository\ThemeRepository;
use App\Tests\Support\DatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Data access tests of ThemeRepository, CursusRepository and LessonRepository.
 */
final class CatalogueRepositoriesTest extends KernelTestCase
{
    use DatabaseTrait;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->resetDatabase();
    }

    public function testThemeCursusAndLessonsAreSavedWithTheirRelations(): void
    {
        $catalogue = $this->createCatalogue('Musique');
        $this->em->clear();

        $theme = static::getContainer()->get(ThemeRepository::class)->findOneBy(['name' => 'Musique']);

        self::assertNotNull($theme);
        self::assertCount(1, $theme->getCursuses());
        $cursus = $theme->getCursuses()->first();
        self::assertSame(5000, $cursus->getPrice());
        self::assertCount(2, $cursus->getLessons());
        self::assertSame($catalogue['lesson1']->getId(), $cursus->getLessons()->first()->getId(), 'Lessons are ordered by position.');
    }

    public function testAuditFieldsAreFilledBySystemWhenNoUserIsLoggedIn(): void
    {
        $catalogue = $this->createCatalogue();

        self::assertNotNull($catalogue['lesson1']->getCreatedAt());
        self::assertSame('system', $catalogue['lesson1']->getCreatedBy());
        self::assertSame('system', $catalogue['lesson1']->getUpdatedBy());
    }

    public function testUpdatedAtChangesOnUpdate(): void
    {
        $lesson = $this->createCatalogue()['lesson1'];
        $createdAt = $lesson->getCreatedAt();
        sleep(1);

        $lesson->setTitle('Nouveau titre');
        $this->em->flush();

        self::assertGreaterThan($createdAt, $lesson->getUpdatedAt());
        self::assertEquals($createdAt, $lesson->getCreatedAt());
    }

    public function testDeletingAThemeDeletesItsCursusAndLessons(): void
    {
        $catalogue = $this->createCatalogue();
        $cursusId = $catalogue['cursus']->getId();
        $lessonId = $catalogue['lesson1']->getId();

        $this->em->remove($catalogue['theme']);
        $this->em->flush();
        $this->em->clear();

        self::assertNull(static::getContainer()->get(CursusRepository::class)->find($cursusId));
        self::assertNull(static::getContainer()->get(LessonRepository::class)->find($lessonId));
    }
}
