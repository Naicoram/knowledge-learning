<?php

namespace App\Security;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Single place defining the password rules of the application.
 *
 * Used by the registration form and by the admin creation command,
 * so the rules are always the same everywhere.
 *
 * Rules: 12 to 64 characters, with at least one lowercase letter,
 * one uppercase letter, one digit and one special character.
 */
final class PasswordPolicy
{
    public const MIN_LENGTH = 12;
    public const MAX_LENGTH = 64;

    /**
     * @return list<Constraint>
     */
    public static function constraints(): array
    {
        return [
            new Assert\NotBlank(message: 'Veuillez saisir un mot de passe.'),
            new Assert\Length(
                min: self::MIN_LENGTH,
                max: self::MAX_LENGTH,
                minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.',
                maxMessage: 'Le mot de passe ne peut pas dépasser {{ limit }} caractères.',
            ),
            new Assert\Regex(pattern: '/[a-z]/', message: 'Le mot de passe doit contenir au moins une lettre minuscule.'),
            new Assert\Regex(pattern: '/[A-Z]/', message: 'Le mot de passe doit contenir au moins une lettre majuscule.'),
            new Assert\Regex(pattern: '/\d/', message: 'Le mot de passe doit contenir au moins un chiffre.'),
            new Assert\Regex(pattern: '/[^a-zA-Z\d]/', message: 'Le mot de passe doit contenir au moins un caractère spécial.'),
        ];
    }
}
