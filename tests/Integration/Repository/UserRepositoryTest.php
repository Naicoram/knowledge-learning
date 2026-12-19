<?php

namespace App\Tests\Integration\Repository;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\Support\DatabaseTrait;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Data access tests of UserRepository (functional and security), on the test database.
 */
final class UserRepositoryTest extends KernelTestCase
{
    use DatabaseTrait;

    private UserRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->resetDatabase();
        $this->repository = static::getContainer()->get(UserRepository::class);
    }

    public function testUserIsSavedAndFoundByEmailWhateverTheCase(): void
    {
        $this->createUser('jean@example.com');

        $found = $this->repository->findOneByEmail('JEAN@Example.com');

        self::assertInstanceOf(User::class, $found);
        self::assertSame('jean@example.com', $found->getEmail());
    }

    public function testAuditFieldsAreFilledAutomatically(): void
    {
        $user = $this->createUser('jean@example.com');

        self::assertNotNull($user->getCreatedAt());
        self::assertNotNull($user->getUpdatedAt());
        self::assertSame('jean@example.com', $user->getCreatedBy(), 'A self-registered user is the author of their account.');
    }

    public function testSecurityPasswordIsStoredHashedNeverInPlainText(): void
    {
        $user = $this->createUser('jean@example.com', 'Str0ng!Password');

        $stored = $this->em->getConnection()->fetchOne('SELECT password FROM `user` WHERE id = ?', [$user->getId()]);

        self::assertNotSame('Str0ng!Password', $stored);
        self::assertStringNotContainsString('Str0ng!Password', (string) $stored);
        self::assertTrue(password_verify('Str0ng!Password', (string) $stored));
    }

    public function testSecuritySqlInjectionAttemptFindsNothing(): void
    {
        $this->createUser('jean@example.com');

        self::assertNull($this->repository->findOneByEmail("' OR '1'='1"));
        self::assertNull($this->repository->findOneByEmail('jean@example.com\' -- '));
    }

    public function testSecurityTwoAccountsCannotShareTheSameEmail(): void
    {
        $this->createUser('jean@example.com');

        $this->expectException(UniqueConstraintViolationException::class);
        $this->createUser('jean@example.com');
    }

    public function testPasswordCanBeUpgraded(): void
    {
        $user = $this->createUser('jean@example.com');

        $this->repository->upgradePassword($user, 'new-hash');
        $this->em->clear();

        self::assertSame('new-hash', $this->repository->find($user->getId())?->getPassword());
    }
}
