<?php

namespace App\Tests\Unit\Security;

use App\Security\PasswordPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

/**
 * Security tests: passwords must follow the policy before being accepted.
 */
final class PasswordPolicyTest extends TestCase
{
    public function testStrongPasswordIsAccepted(): void
    {
        $violations = Validation::createValidator()->validate('Str0ng!Password', PasswordPolicy::constraints());

        self::assertCount(0, $violations);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function weakPasswords(): iterable
    {
        yield 'empty' => [''];
        yield 'too short' => ['Ab1!xyz'];
        yield 'no uppercase' => ['str0ng!password'];
        yield 'no lowercase' => ['STR0NG!PASSWORD'];
        yield 'no digit' => ['Strong!Password'];
        yield 'no special character' => ['Str0ngPassword1'];
        yield 'too long' => ['Aa1!'.str_repeat('x', 70)];
    }

    #[DataProvider('weakPasswords')]
    public function testWeakPasswordIsRejected(string $password): void
    {
        $violations = Validation::createValidator()->validate($password, PasswordPolicy::constraints());

        self::assertGreaterThan(0, count($violations));
    }
}
