<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\CertificationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Page listing all the certifications obtained by the logged-in user.
 */
#[IsGranted('ROLE_CLIENT')]
class CertificationController extends AbstractController
{
    #[Route('/mes-certifications', name: 'app_my_certifications', methods: ['GET'])]
    public function index(CertificationRepository $certificationRepository): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('learning/certifications.html.twig', [
            'certifications' => $certificationRepository->findByUser($user),
        ]);
    }
}
