<?php

namespace App\Controller;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\User;
use App\Exception\PurchaseException;
use App\Repository\PurchaseRepository;
use App\Service\PurchaseService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Purchase of a cursus or a lesson with Stripe Checkout (sandbox mode).
 */
#[IsGranted('ROLE_CLIENT')]
class PurchaseController extends AbstractController
{
    public function __construct(private readonly PurchaseService $purchaseService)
    {
    }

    #[Route('/achat/cursus/{id}', name: 'app_purchase_cursus', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function buyCursus(#[MapEntity(id: 'id')] Cursus $cursus, Request $request): Response
    {
        $back = $this->redirectToRoute('app_cursus_show', ['id' => $cursus->getId()]);
        if (!$this->isCsrfTokenValid('buy-cursus-'.$cursus->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, veuillez réessayer.');

            return $back;
        }

        try {
            $paymentUrl = $this->purchaseService->startCursusPurchase(
                $this->getClient(),
                $cursus,
                $this->generateUrl('app_purchase_success', [], UrlGeneratorInterface::ABSOLUTE_URL),
                $this->generateUrl('app_cursus_show', ['id' => $cursus->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
            );
        } catch (PurchaseException $exception) {
            $this->addFlash('danger', $exception->getMessage());

            return $back;
        }

        // 303: the browser follows the redirect to Stripe with a GET request.
        return new RedirectResponse($paymentUrl, Response::HTTP_SEE_OTHER);
    }

    #[Route('/achat/lecon/{id}', name: 'app_purchase_lesson', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function buyLesson(#[MapEntity(id: 'id')] Lesson $lesson, Request $request): Response
    {
        $back = $this->redirectToRoute('app_cursus_show', ['id' => $lesson->getCursus()?->getId()]);
        if (!$this->isCsrfTokenValid('buy-lesson-'.$lesson->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, veuillez réessayer.');

            return $back;
        }

        try {
            $paymentUrl = $this->purchaseService->startLessonPurchase(
                $this->getClient(),
                $lesson,
                $this->generateUrl('app_purchase_success', [], UrlGeneratorInterface::ABSOLUTE_URL),
                $this->generateUrl('app_cursus_show', ['id' => $lesson->getCursus()?->getId()], UrlGeneratorInterface::ABSOLUTE_URL),
            );
        } catch (PurchaseException $exception) {
            $this->addFlash('danger', $exception->getMessage());

            return $back;
        }

        return new RedirectResponse($paymentUrl, Response::HTTP_SEE_OTHER);
    }

    /**
     * Stripe redirects the customer here after a successful payment.
     */
    #[Route('/achat/succes', name: 'app_purchase_success', methods: ['GET'])]
    public function success(Request $request): Response
    {
        $sessionId = (string) $request->query->get('session_id', '');

        try {
            $purchase = $this->purchaseService->confirmPayment($sessionId, $this->getClient());
        } catch (PurchaseException $exception) {
            $this->addFlash('danger', $exception->getMessage());

            return $this->redirectToRoute('app_my_purchases');
        }

        $this->addFlash('success', sprintf('Merci ! Votre achat « %s » est confirmé.', $purchase->getItemLabel()));

        if (null !== $purchase->getLesson()) {
            return $this->redirectToRoute('app_lesson_show', ['id' => $purchase->getLesson()->getId()]);
        }
        if (null !== $purchase->getCursus()) {
            return $this->redirectToRoute('app_cursus_show', ['id' => $purchase->getCursus()->getId()]);
        }

        return $this->redirectToRoute('app_my_purchases');
    }

    /**
     * List of the user's paid purchases.
     */
    #[Route('/mes-achats', name: 'app_my_purchases', methods: ['GET'])]
    public function myPurchases(PurchaseRepository $purchaseRepository): Response
    {
        return $this->render('purchase/index.html.twig', [
            'purchases' => $purchaseRepository->findPaidByUser($this->getClient()),
        ]);
    }

    private function getClient(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
