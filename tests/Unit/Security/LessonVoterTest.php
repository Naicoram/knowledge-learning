<?php

namespace App\Tests\Unit\Security;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\User;
use App\Repository\PurchaseRepository;
use App\Security\Voter\LessonVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/**
 * Security tests: who may open a lesson page.
 */
final class LessonVoterTest extends TestCase
{
    private Lesson $lesson;

    protected function setUp(): void
    {
        $this->lesson = (new Lesson())->setTitle('Leçon 1')->setCursus((new Cursus())->setTitle('Guitare'));
    }

    public function testAnonymousVisitorCannotOpenALesson(): void
    {
        $voter = new LessonVoter($this->repository(hasAccess: true));

        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote(new NullToken(), $this->lesson, [LessonVoter::VIEW]));
    }

    public function testClientWhoBoughtTheLessonCanOpenIt(): void
    {
        $voter = new LessonVoter($this->repository(hasAccess: true));

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token(new User()), $this->lesson, [LessonVoter::VIEW]));
    }

    public function testClientWhoDidNotBuyTheLessonCannotOpenIt(): void
    {
        $voter = new LessonVoter($this->repository(hasAccess: false));

        self::assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->token(new User()), $this->lesson, [LessonVoter::VIEW]));
    }

    public function testAdministratorCanOpenEveryLesson(): void
    {
        $voter = new LessonVoter($this->repository(hasAccess: false));
        $admin = (new User())->setRoles([User::ROLE_ADMIN]);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $voter->vote($this->token($admin), $this->lesson, [LessonVoter::VIEW]));
    }

    private function token(User $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken($user, 'main', $user->getRoles());
    }

    private function repository(bool $hasAccess): PurchaseRepository
    {
        $repository = $this->createStub(PurchaseRepository::class);
        $repository->method('hasAccessToLesson')->willReturn($hasAccess);

        return $repository;
    }
}
