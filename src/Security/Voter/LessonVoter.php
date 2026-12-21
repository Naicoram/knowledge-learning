<?php

namespace App\Security\Voter;

use App\Entity\Lesson;
use App\Entity\User;
use App\Repository\PurchaseRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Decides who may open (and validate) a lesson page:
 * administrators, and clients who bought the lesson or its cursus.
 *
 * Usage: $this->denyAccessUnlessGranted(LessonVoter::VIEW, $lesson)
 * or in Twig: is_granted('LESSON_VIEW', lesson)
 *
 * @extends Voter<string, Lesson>
 */
final class LessonVoter extends Voter
{
    public const VIEW = 'LESSON_VIEW';

    public function __construct(private readonly PurchaseRepository $purchaseRepository)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return self::VIEW === $attribute && $subject instanceof Lesson;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $this->purchaseRepository->hasAccessToLesson($user, $subject);
    }
}
