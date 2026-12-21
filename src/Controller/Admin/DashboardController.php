<?php

namespace App\Controller\Admin;

use App\Entity\Certification;
use App\Entity\Cursus;
use App\Entity\CursusValidation;
use App\Entity\Lesson;
use App\Entity\LessonValidation;
use App\Entity\Purchase;
use App\Entity\Theme;
use App\Entity\User;
use App\Repository\CertificationRepository;
use App\Repository\PurchaseRepository;
use App\Repository\UserRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Back-office home page (EasyAdmin), reserved to administrators.
 * Access is also restricted by the "^/admin" rule in security.yaml.
 */
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly PurchaseRepository $purchaseRepository,
        private readonly CertificationRepository $certificationRepository,
    ) {
    }

    public function index(): Response
    {
        $paidPurchases = $this->purchaseRepository->findBy(['status' => Purchase::STATUS_PAID]);
        $revenue = array_sum(array_map(static fn (Purchase $p): int => $p->getAmount(), $paidPurchases));

        return $this->render('admin/dashboard.html.twig', [
            'userCount' => $this->userRepository->count([]),
            'paidPurchaseCount' => count($paidPurchases),
            'revenue' => $revenue / 100,
            'certificationCount' => $this->certificationRepository->count([]),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('<img src="/images/logo.jpg" alt="" style="height:28px"> Knowledge Learning')
            ->setFaviconPath('favicon.png');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-gauge');

        yield MenuItem::section('Catalogue');
        yield MenuItem::linkToCrud('Thèmes', 'fa fa-folder', Theme::class);
        yield MenuItem::linkToCrud('Cursus', 'fa fa-book', Cursus::class);
        yield MenuItem::linkToCrud('Leçons', 'fa fa-file-lines', Lesson::class);

        yield MenuItem::section('Clients');
        yield MenuItem::linkToCrud('Utilisateurs', 'fa fa-users', User::class);
        yield MenuItem::linkToCrud('Achats', 'fa fa-cart-shopping', Purchase::class);

        yield MenuItem::section('Progression');
        yield MenuItem::linkToCrud('Leçons validées', 'fa fa-check', LessonValidation::class);
        yield MenuItem::linkToCrud('Cursus validés', 'fa fa-check-double', CursusValidation::class);
        yield MenuItem::linkToCrud('Certifications', 'fa fa-award', Certification::class);

        yield MenuItem::section();
        yield MenuItem::linkToRoute('Retour au site', 'fa fa-arrow-left', 'app_home');
        yield MenuItem::linkToLogout('Déconnexion', 'fa fa-right-from-bracket');
    }
}
