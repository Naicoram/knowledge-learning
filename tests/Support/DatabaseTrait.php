<?php

namespace App\Tests\Support;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\Purchase;
use App\Entity\Theme;
use App\Entity\User;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Helpers for tests that use the real test database (knowledge_learning_test).
 *
 * Every test starts from an empty database (resetDatabase) and builds
 * only the data it needs with the small factory methods below.
 */
trait DatabaseTrait
{
    protected EntityManagerInterface $em;

    /**
     * Empties every table of the test database.
     */
    protected function resetDatabase(): void
    {
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        (new ORMPurger($this->em))->purge();
        $this->em->clear();
    }

    /**
     * Creates and saves a user. The password is really hashed so the user can log in.
     */
    protected function createUser(
        string $email = 'client@example.com',
        string $plainPassword = 'Str0ng!Password',
        bool $verified = true,
        array $roles = [User::ROLE_CLIENT],
    ): User {
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = (new User())
            ->setEmail($email)
            ->setFirstName('Jean')
            ->setLastName('Test')
            ->setRoles($roles)
            ->setIsVerified($verified);
        $user->setPassword($hasher->hashPassword($user, $plainPassword));

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    /**
     * Creates a theme with one cursus (50 €) of two lessons (26 € each).
     *
     * @return array{theme: Theme, cursus: Cursus, lesson1: Lesson, lesson2: Lesson}
     */
    protected function createCatalogue(string $themeName = 'Musique'): array
    {
        $theme = (new Theme())->setName($themeName);
        $cursus = (new Cursus())->setTitle('Cursus d’initiation à la guitare')->setPrice(5000);
        $theme->addCursus($cursus);

        $lesson1 = (new Lesson())->setTitle('Leçon 1')->setPosition(1)->setPrice(2600)->setContent('Lorem ipsum');
        $lesson2 = (new Lesson())->setTitle('Leçon 2')->setPosition(2)->setPrice(2600)->setContent('Lorem ipsum');
        $cursus->addLesson($lesson1);
        $cursus->addLesson($lesson2);

        foreach ([$theme, $cursus, $lesson1, $lesson2] as $entity) {
            $this->em->persist($entity);
        }
        $this->em->flush();

        return ['theme' => $theme, 'cursus' => $cursus, 'lesson1' => $lesson1, 'lesson2' => $lesson2];
    }

    /**
     * Saves a purchase with the given status.
     */
    protected function createPurchase(Purchase $purchase, string $status = Purchase::STATUS_PAID, ?string $sessionId = null): Purchase
    {
        if (Purchase::STATUS_PAID === $status) {
            $purchase->markAsPaid();
        } else {
            $purchase->setStatus($status);
        }
        $purchase->setStripeSessionId($sessionId);

        $this->em->persist($purchase);
        $this->em->flush();

        return $purchase;
    }
}
