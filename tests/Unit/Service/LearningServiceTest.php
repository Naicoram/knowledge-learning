<?php

namespace App\Tests\Unit\Service;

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
use App\Service\LearningService;
use App\Tests\Support\EntityIdSetter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests of the lesson / cursus validation and certification rules.
 */
final class LearningServiceTest extends TestCase
{
    private Lesson $lesson1;
    private Lesson $lesson2;

    protected function setUp(): void
    {
        $theme = (new Theme())->setName('Jardinage');
        $cursus = (new Cursus())->setTitle('Initiation au jardinage');
        $theme->addCursus($cursus);
        $this->lesson1 = EntityIdSetter::set((new Lesson())->setTitle('Les outils'), 1);
        $this->lesson2 = EntityIdSetter::set((new Lesson())->setTitle('La lune'), 2);
        $cursus->addLesson($this->lesson1);
        $cursus->addLesson($this->lesson2);
    }

    public function testValidatingOneLessonOfTwoDoesNotValidateTheCursus(): void
    {
        $persisted = [];
        $service = $this->service(validatedIds: [1], persisted: $persisted);

        $result = $service->validateLesson(new User(), $this->lesson1);

        self::assertFalse($result['cursusValidated']);
        self::assertFalse($result['certificationObtained']);
        self::assertCount(1, $persisted);
        self::assertInstanceOf(LessonValidation::class, $persisted[0]);
    }

    public function testValidatingTheLastLessonValidatesTheCursusAndGivesTheCertification(): void
    {
        $persisted = [];
        $service = $this->service(validatedIds: [1, 2], persisted: $persisted);

        $result = $service->validateLesson(new User(), $this->lesson2);

        self::assertTrue($result['cursusValidated']);
        self::assertTrue($result['certificationObtained']);
        $classes = array_map(static fn (object $o): string => $o::class, $persisted);
        self::assertContains(LessonValidation::class, $classes);
        self::assertContains(CursusValidation::class, $classes);
        self::assertContains(Certification::class, $classes);
    }

    public function testALessonIsNeverValidatedTwice(): void
    {
        $persisted = [];
        $service = $this->service(validatedIds: [1], persisted: $persisted, alreadyValidated: true);

        $service->validateLesson(new User(), $this->lesson1);

        self::assertSame([], $persisted);
    }

    /**
     * @param list<int>    $validatedIds
     * @param list<object> $persisted    Filled with the entities passed to persist()
     */
    private function service(array $validatedIds, array &$persisted, bool $alreadyValidated = false): LearningService
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(static function (object $entity) use (&$persisted): void {
            $persisted[] = $entity;
        });

        $lessonValidations = $this->createStub(LessonValidationRepository::class);
        $lessonValidations->method('isValidated')->willReturn($alreadyValidated);
        $lessonValidations->method('findValidatedLessonIds')->willReturn($validatedIds);

        $cursusValidations = $this->createStub(CursusValidationRepository::class);
        $cursusValidations->method('isValidated')->willReturn(false);

        $certifications = $this->createStub(CertificationRepository::class);
        $certifications->method('hasCertification')->willReturn(false);

        return new LearningService($entityManager, $lessonValidations, $cursusValidations, $certifications);
    }
}
