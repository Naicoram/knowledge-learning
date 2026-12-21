<?php

namespace App\Service;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\Purchase;
use App\Entity\User;
use App\Exception\PurchaseException;
use App\Payment\PaymentGatewayInterface;
use App\Repository\PurchaseRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Business logic of buying a cursus or a lesson.
 *
 * 1. start*Purchase(): checks the rules, saves a "pending" purchase
 *    and returns the URL of the payment page.
 * 2. confirmPayment(): called when the customer comes back from the payment page;
 *    asks the payment provider whether it was really paid, then grants access.
 */
class PurchaseService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PurchaseRepository $purchaseRepository,
        private readonly PaymentGatewayInterface $paymentGateway,
    ) {
    }

    /**
     * @return string URL of the payment page
     *
     * @throws PurchaseException When the purchase is not allowed
     */
    public function startCursusPurchase(User $user, Cursus $cursus, string $successUrl, string $cancelUrl): string
    {
        $this->assertCanBuy($user);

        if ($this->purchaseRepository->ownsCursus($user, $cursus)) {
            throw new PurchaseException('Vous possédez déjà ce cursus.');
        }

        return $this->startCheckout(Purchase::forCursus($user, $cursus), $successUrl, $cancelUrl);
    }

    /**
     * @return string URL of the payment page
     *
     * @throws PurchaseException When the purchase is not allowed
     */
    public function startLessonPurchase(User $user, Lesson $lesson, string $successUrl, string $cancelUrl): string
    {
        $this->assertCanBuy($user);

        if ($this->purchaseRepository->hasAccessToLesson($user, $lesson)) {
            throw new PurchaseException('Vous avez déjà accès à cette leçon.');
        }

        return $this->startCheckout(Purchase::forLesson($user, $lesson), $successUrl, $cancelUrl);
    }

    /**
     * Confirms a purchase after the customer came back from the payment page.
     * The payment status is always checked with the provider (server side),
     * so a user cannot get access just by calling the success URL.
     *
     * @throws PurchaseException When the purchase is unknown, not owned by the user or not paid
     */
    public function confirmPayment(string $sessionId, User $user): Purchase
    {
        $purchase = $this->purchaseRepository->findOneByStripeSessionId($sessionId);

        if (null === $purchase || $purchase->getUser()?->getId() !== $user->getId()) {
            throw new PurchaseException('Achat introuvable.');
        }

        if ($purchase->isPaid()) {
            return $purchase;
        }

        if (!$this->paymentGateway->isSessionPaid($sessionId)) {
            throw new PurchaseException('Le paiement n’a pas été confirmé.');
        }

        $purchase->markAsPaid();
        $this->entityManager->flush();

        return $purchase;
    }

    /**
     * Only clients with an activated account can buy.
     */
    private function assertCanBuy(User $user): void
    {
        if (!$user->isVerified()) {
            throw new PurchaseException('Vous devez activer votre compte (lien reçu par e-mail) avant de pouvoir acheter.');
        }
    }

    private function startCheckout(Purchase $purchase, string $successUrl, string $cancelUrl): string
    {
        // Saved first so the purchase has an id to send to the payment provider.
        $this->entityManager->persist($purchase);
        $this->entityManager->flush();

        $session = $this->paymentGateway->createCheckoutSession($purchase, $successUrl, $cancelUrl);

        $purchase->setStripeSessionId($session->id);
        $this->entityManager->flush();

        return $session->url;
    }
}
