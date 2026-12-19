<?php

namespace App\Tests\Integration\Repository;

use App\Entity\Purchase;
use App\Repository\PurchaseRepository;
use App\Tests\Support\DatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Data access tests of PurchaseRepository: who has access to which lesson.
 */
final class PurchaseRepositoryTest extends KernelTestCase
{
    use DatabaseTrait;

    private PurchaseRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->resetDatabase();
        $this->repository = static::getContainer()->get(PurchaseRepository::class);
    }

    public function testBuyingALessonGivesAccessToThatLessonOnly(): void
    {
        $user = $this->createUser();
        $catalogue = $this->createCatalogue();
        $this->createPurchase(Purchase::forLesson($user, $catalogue['lesson1']));

        self::assertTrue($this->repository->hasAccessToLesson($user, $catalogue['lesson1']));
        self::assertFalse($this->repository->hasAccessToLesson($user, $catalogue['lesson2']));
        self::assertFalse($this->repository->ownsCursus($user, $catalogue['cursus']));
    }

    public function testBuyingACursusGivesAccessToAllItsLessons(): void
    {
        $user = $this->createUser();
        $catalogue = $this->createCatalogue();
        $this->createPurchase(Purchase::forCursus($user, $catalogue['cursus']));

        self::assertTrue($this->repository->ownsCursus($user, $catalogue['cursus']));
        self::assertTrue($this->repository->hasAccessToLesson($user, $catalogue['lesson1']));
        self::assertTrue($this->repository->hasAccessToLesson($user, $catalogue['lesson2']));
    }

    public function testSecurityPendingPurchaseGivesNoAccess(): void
    {
        $user = $this->createUser();
        $catalogue = $this->createCatalogue();
        $this->createPurchase(Purchase::forCursus($user, $catalogue['cursus']), Purchase::STATUS_PENDING);

        self::assertFalse($this->repository->ownsCursus($user, $catalogue['cursus']));
        self::assertFalse($this->repository->hasAccessToLesson($user, $catalogue['lesson1']));
    }

    public function testSecurityPurchaseOfAnotherUserGivesNoAccess(): void
    {
        $buyer = $this->createUser('buyer@example.com');
        $other = $this->createUser('other@example.com');
        $catalogue = $this->createCatalogue();
        $this->createPurchase(Purchase::forCursus($buyer, $catalogue['cursus']));

        self::assertFalse($this->repository->hasAccessToLesson($other, $catalogue['lesson1']));
        self::assertFalse($this->repository->ownsCursus($other, $catalogue['cursus']));
    }

    public function testPurchaseIsFoundByItsStripeSessionId(): void
    {
        $user = $this->createUser();
        $catalogue = $this->createCatalogue();
        $purchase = $this->createPurchase(Purchase::forLesson($user, $catalogue['lesson1']), Purchase::STATUS_PENDING, 'cs_test_abc');

        self::assertSame($purchase->getId(), $this->repository->findOneByStripeSessionId('cs_test_abc')?->getId());
        self::assertNull($this->repository->findOneByStripeSessionId('cs_test_unknown'));
    }

    public function testOnlyPaidPurchasesAreListedForTheUser(): void
    {
        $user = $this->createUser();
        $catalogue = $this->createCatalogue();
        $this->createPurchase(Purchase::forLesson($user, $catalogue['lesson1']));
        $this->createPurchase(Purchase::forLesson($user, $catalogue['lesson2']), Purchase::STATUS_CANCELLED);

        $paid = $this->repository->findPaidByUser($user);

        self::assertCount(1, $paid);
        self::assertSame(2600, $paid[0]->getAmount());
    }
}
