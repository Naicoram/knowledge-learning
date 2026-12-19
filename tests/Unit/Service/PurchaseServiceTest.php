<?php

namespace App\Tests\Unit\Service;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\Purchase;
use App\Entity\User;
use App\Exception\PurchaseException;
use App\Payment\CheckoutSession;
use App\Payment\PaymentGatewayInterface;
use App\Repository\PurchaseRepository;
use App\Service\PurchaseService;
use App\Tests\Support\EntityIdSetter;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests of the purchase feature.
 * Stripe is replaced by a fake payment gateway, so no network call is made.
 */
final class PurchaseServiceTest extends TestCase
{
    private const SUCCESS_URL = 'https://localhost/achat/succes';
    private const CANCEL_URL = 'https://localhost/formations/cursus/1';

    public function testVerifiedClientCanStartBuyingACursus(): void
    {
        $user = $this->verifiedUser(1);
        $cursus = (new Cursus())->setTitle('Guitare')->setPrice(5000);

        $gateway = $this->createMock(PaymentGatewayInterface::class);
        $gateway->expects(self::once())
            ->method('createCheckoutSession')
            ->with(
                self::callback(static fn (Purchase $p): bool => 5000 === $p->getAmount()
                    && $p->getCursus() === $cursus
                    && Purchase::STATUS_PENDING === $p->getStatus()),
                self::SUCCESS_URL,
                self::CANCEL_URL
            )
            ->willReturn(new CheckoutSession('cs_test_123', 'https://checkout.stripe.com/pay/cs_test_123'));

        $persisted = null;
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')
            ->willReturnCallback(static function (Purchase $p) use (&$persisted): void { $persisted = $p; });

        $service = new PurchaseService($entityManager, $this->repository(ownsCursus: false), $gateway);
        $url = $service->startCursusPurchase($user, $cursus, self::SUCCESS_URL, self::CANCEL_URL);

        self::assertSame('https://checkout.stripe.com/pay/cs_test_123', $url);
        self::assertInstanceOf(Purchase::class, $persisted);
        self::assertSame('cs_test_123', $persisted->getStripeSessionId());
        self::assertFalse($persisted->isPaid(), 'Access must not be granted before payment.');
    }

    public function testVerifiedClientCanStartBuyingASingleLesson(): void
    {
        $lesson = (new Lesson())->setTitle('Leçon 1')->setPrice(2600);

        $gateway = $this->createStub(PaymentGatewayInterface::class);
        $gateway->method('createCheckoutSession')->willReturn(new CheckoutSession('cs_test_456', 'https://checkout.stripe.com/x'));

        $service = new PurchaseService($this->createStub(EntityManagerInterface::class), $this->repository(), $gateway);

        self::assertSame(
            'https://checkout.stripe.com/x',
            $service->startLessonPurchase($this->verifiedUser(1), $lesson, self::SUCCESS_URL, self::CANCEL_URL)
        );
    }

    public function testUserWithoutActivatedAccountCannotBuy(): void
    {
        $user = (new User())->setEmail('inactive@example.com'); // not verified

        $gateway = $this->createMock(PaymentGatewayInterface::class);
        $gateway->expects(self::never())->method('createCheckoutSession');

        $service = new PurchaseService($this->createStub(EntityManagerInterface::class), $this->repository(), $gateway);

        $this->expectException(PurchaseException::class);
        $service->startCursusPurchase($user, (new Cursus())->setTitle('Guitare'), self::SUCCESS_URL, self::CANCEL_URL);
    }

    public function testCursusAlreadyOwnedCannotBeBoughtTwice(): void
    {
        $gateway = $this->createMock(PaymentGatewayInterface::class);
        $gateway->expects(self::never())->method('createCheckoutSession');

        $service = new PurchaseService($this->createStub(EntityManagerInterface::class), $this->repository(ownsCursus: true), $gateway);

        $this->expectException(PurchaseException::class);
        $service->startCursusPurchase($this->verifiedUser(1), (new Cursus())->setTitle('Guitare'), self::SUCCESS_URL, self::CANCEL_URL);
    }

    public function testLessonAlreadyAccessibleCannotBeBoughtAgain(): void
    {
        $service = new PurchaseService(
            $this->createStub(EntityManagerInterface::class),
            $this->repository(hasAccess: true),
            $this->createStub(PaymentGatewayInterface::class),
        );

        $this->expectException(PurchaseException::class);
        $service->startLessonPurchase($this->verifiedUser(1), (new Lesson())->setTitle('Leçon 1'), self::SUCCESS_URL, self::CANCEL_URL);
    }

    public function testPaymentConfirmedByStripeMarksThePurchaseAsPaid(): void
    {
        $user = $this->verifiedUser(1);
        $purchase = Purchase::forLesson($user, (new Lesson())->setTitle('Leçon 1')->setPrice(2600));

        $gateway = $this->createStub(PaymentGatewayInterface::class);
        $gateway->method('isSessionPaid')->willReturn(true);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');

        $service = new PurchaseService($entityManager, $this->repository(found: $purchase), $gateway);
        $result = $service->confirmPayment('cs_test_123', $user);

        self::assertTrue($result->isPaid());
        self::assertNotNull($result->getPaidAt());
    }

    public function testUnpaidSessionDoesNotGrantAccess(): void
    {
        $user = $this->verifiedUser(1);
        $purchase = Purchase::forLesson($user, (new Lesson())->setTitle('Leçon 1'));

        $gateway = $this->createStub(PaymentGatewayInterface::class);
        $gateway->method('isSessionPaid')->willReturn(false);

        $service = new PurchaseService($this->createStub(EntityManagerInterface::class), $this->repository(found: $purchase), $gateway);

        try {
            $service->confirmPayment('cs_test_123', $user);
            self::fail('An unpaid session must be refused.');
        } catch (PurchaseException) {
            self::assertFalse($purchase->isPaid());
        }
    }

    public function testUserCannotConfirmThePurchaseOfAnotherUser(): void
    {
        $owner = $this->verifiedUser(1);
        $attacker = $this->verifiedUser(2);
        $purchase = Purchase::forLesson($owner, (new Lesson())->setTitle('Leçon 1'));

        $gateway = $this->createMock(PaymentGatewayInterface::class);
        $gateway->expects(self::never())->method('isSessionPaid');

        $service = new PurchaseService($this->createStub(EntityManagerInterface::class), $this->repository(found: $purchase), $gateway);

        $this->expectException(PurchaseException::class);
        $service->confirmPayment('cs_test_123', $attacker);
    }

    private function verifiedUser(int $id): User
    {
        $user = (new User())->setEmail(sprintf('user%d@example.com', $id))->setIsVerified(true);

        return EntityIdSetter::set($user, $id);
    }

    private function repository(bool $ownsCursus = false, bool $hasAccess = false, ?Purchase $found = null): PurchaseRepository
    {
        $repository = $this->createStub(PurchaseRepository::class);
        $repository->method('ownsCursus')->willReturn($ownsCursus);
        $repository->method('hasAccessToLesson')->willReturn($hasAccess);
        $repository->method('findOneByStripeSessionId')->willReturn($found);

        return $repository;
    }
}
