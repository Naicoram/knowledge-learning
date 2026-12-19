<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use App\Service\UserRegistrationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

/**
 * Sign-up and account activation pages.
 */
class RegistrationController extends AbstractController
{
    /**
     * Displays and handles the sign-up form.
     */
    #[Route('/inscription', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request, UserRegistrationService $registrationService): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('app_home');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $registrationService->register($user, (string) $form->get('plainPassword')->getData());

            $this->addFlash('success', sprintf(
                'Votre compte a été créé ! Un e-mail d’activation a été envoyé à %s. Cliquez sur le lien qu’il contient pour activer votre compte.',
                $user->getEmail()
            ));

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    /**
     * Target of the activation link sent by email.
     */
    #[Route('/verification-email', name: EmailVerifier::VERIFY_ROUTE, methods: ['GET'])]
    public function verifyUserEmail(
        Request $request,
        UserRepository $userRepository,
        EmailVerifier $emailVerifier,
        TranslatorInterface $translator,
    ): Response {
        $id = $request->query->get('id');
        $user = (null !== $id && ctype_digit((string) $id)) ? $userRepository->find((int) $id) : null;

        if (null === $user) {
            $this->addFlash('danger', 'Lien d’activation invalide.');

            return $this->redirectToRoute('app_register');
        }

        if ($user->isVerified()) {
            $this->addFlash('info', 'Votre compte est déjà activé. Vous pouvez vous connecter.');

            return $this->redirectToRoute('app_login');
        }

        try {
            $emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash('danger', $translator->trans($exception->getReason(), [], 'VerifyEmailBundle'));

            return $this->redirectToRoute('app_register');
        }

        $this->addFlash('success', 'Votre compte est activé ! Vous pouvez maintenant vous connecter et acheter des formations.');

        return $this->redirectToRoute('app_login');
    }
}
