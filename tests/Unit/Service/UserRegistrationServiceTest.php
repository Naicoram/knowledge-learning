<?php

namespace App\Tests\Unit\Service;

use App\Entity\User;
use App\Security\EmailVerifier;
use App\Service\UserRegistrationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Unit tests of the sign-up business logic (dependencies are mocked).
 */
final class UserRegistrationServiceTest extends TestCase
{
    public function testRegisterCreatesAnInactiveClientWithHashedPasswordAndSendsActivationEmail(): void
    {
        $hasher = $this->createMock(UserPasswordHasherInterface::class);
        $hasher->expects(self::once())
            ->method('hashPassword')
            ->with(self::isInstanceOf(User::class), 'Str0ng!Password')
            ->willReturn('$2y$13$hashedvalue');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(User::class));
        $entityManager->expects(self::once())->method('flush');

        $emailVerifier = $this->createMock(EmailVerifier::class);
        $emailVerifier->expects(self::once())->method('sendEmailConfirmation')->with(self::isInstanceOf(User::class));

        $service = new UserRegistrationService($hasher, $entityManager, $emailVerifier);

        $user = (new User())->setEmail('new@example.com')->setFirstName('Jean')->setLastName('Dupont');
        $service->register($user, 'Str0ng!Password');

        self::assertSame('$2y$13$hashedvalue', $user->getPassword());
        self::assertNotSame('Str0ng!Password', $user->getPassword(), 'The plain password must never be stored.');
        self::assertFalse($user->isVerified(), 'A new account must be activated by email.');
        self::assertContains(User::ROLE_CLIENT, $user->getRoles());
    }

    public function testRegisterAlwaysForcesClientRole(): void
    {
        $hasher = $this->createStub(UserPasswordHasherInterface::class);
        $hasher->method('hashPassword')->willReturn('hash');

        $service = new UserRegistrationService(
            $hasher,
            $this->createStub(EntityManagerInterface::class),
            $this->createStub(EmailVerifier::class),
        );

        // Even if someone tries to register as administrator...
        $user = (new User())->setEmail('hacker@example.com')->setRoles([User::ROLE_ADMIN]);
        $service->register($user, 'Str0ng!Password');

        // ...the account is created as a simple client.
        self::assertFalse($user->isAdmin());
        self::assertContains(User::ROLE_CLIENT, $user->getRoles());
    }
}
