<?php

namespace App\Tests\Unit\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests of the User entity.
 */
final class UserTest extends TestCase
{
    public function testNewUserIsAClientByDefault(): void
    {
        $user = new User();

        self::assertContains(User::ROLE_CLIENT, $user->getRoles());
        self::assertNotContains(User::ROLE_ADMIN, $user->getRoles());
        self::assertFalse($user->isAdmin());
    }

    public function testEveryUserHasRoleUser(): void
    {
        $user = (new User())->setRoles([User::ROLE_ADMIN]);

        self::assertContains('ROLE_USER', $user->getRoles());
        self::assertTrue($user->isAdmin());
    }

    public function testNewUserIsNotVerified(): void
    {
        self::assertFalse((new User())->isVerified());
    }

    public function testEmailIsNormalizedToLowercase(): void
    {
        $user = (new User())->setEmail('  Jean.Dupont@Example.COM ');

        self::assertSame('jean.dupont@example.com', $user->getEmail());
        self::assertSame('jean.dupont@example.com', $user->getUserIdentifier());
    }
}
