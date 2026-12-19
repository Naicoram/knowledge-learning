<?php

namespace App\Tests\Unit\Security;

use App\Entity\User;
use App\Security\EmailVerifier;
use App\Tests\Support\EntityIdSetter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\ExpiredSignatureException;
use SymfonyCasts\Bundle\VerifyEmail\Model\VerifyEmailSignatureComponents;
use SymfonyCasts\Bundle\VerifyEmail\VerifyEmailHelperInterface;

/**
 * Unit tests of the account activation by email.
 */
final class EmailVerifierTest extends TestCase
{
    public function testActivationEmailIsSentToTheUserWithASignedLink(): void
    {
        $user = EntityIdSetter::set((new User())->setEmail('jean@example.com')->setFirstName('Jean'), 42);

        $helper = $this->createMock(VerifyEmailHelperInterface::class);
        $helper->expects(self::once())
            ->method('generateSignature')
            ->with(EmailVerifier::VERIFY_ROUTE, '42', 'jean@example.com', ['id' => 42])
            ->willReturn(new VerifyEmailSignatureComponents(
                new \DateTimeImmutable('+1 hour'),
                'https://localhost/verification-email?id=42&signature=abc',
                time()
            ));

        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())
            ->method('send')
            ->with(self::callback(static function (TemplatedEmail $email): bool {
                return 'jean@example.com' === $email->getTo()[0]->getAddress()
                    && str_contains((string) $email->getContext()['signedUrl'], 'signature=abc');
            }));

        $verifier = new EmailVerifier($helper, $mailer, $this->createStub(EntityManagerInterface::class), 'no-reply@test.fr');
        $verifier->sendEmailConfirmation($user);
    }

    public function testValidLinkActivatesTheAccount(): void
    {
        $user = EntityIdSetter::set((new User())->setEmail('jean@example.com'), 42);

        $helper = $this->createMock(VerifyEmailHelperInterface::class);
        $helper->expects(self::once())->method('validateEmailConfirmationFromRequest');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');

        $verifier = new EmailVerifier($helper, $this->createStub(MailerInterface::class), $entityManager, 'no-reply@test.fr');
        $verifier->handleEmailConfirmation(new Request(), $user);

        self::assertTrue($user->isVerified());
    }

    public function testInvalidOrExpiredLinkDoesNotActivateTheAccount(): void
    {
        $user = EntityIdSetter::set((new User())->setEmail('jean@example.com'), 42);

        $helper = $this->createStub(VerifyEmailHelperInterface::class);
        $helper->method('validateEmailConfirmationFromRequest')->willThrowException(new ExpiredSignatureException());

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');

        $verifier = new EmailVerifier($helper, $this->createStub(MailerInterface::class), $entityManager, 'no-reply@test.fr');

        try {
            $verifier->handleEmailConfirmation(new Request(), $user);
            self::fail('An expired link must throw an exception.');
        } catch (ExpiredSignatureException) {
            self::assertFalse($user->isVerified());
        }
    }
}
