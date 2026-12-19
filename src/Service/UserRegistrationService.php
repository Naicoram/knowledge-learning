<?php

namespace App\Service;

use App\Entity\User;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Business logic of the sign-up process.
 *
 * Keeping it out of the controller makes it reusable and unit-testable.
 */
class UserRegistrationService
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
        private readonly EmailVerifier $emailVerifier,
    ) {
    }

    /**
     * Registers a new client account and sends the activation email.
     *
     * - the role is always ROLE_CLIENT (a visitor can never register as admin)
     * - the account is not activated until the email link is clicked
     * - the password is hashed, the plain password is never stored
     */
    public function register(User $user, string $plainPassword): User
    {
        $user->setRoles([User::ROLE_CLIENT]);
        $user->setIsVerified(false);
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->emailVerifier->sendEmailConfirmation($user);

        return $user;
    }
}
