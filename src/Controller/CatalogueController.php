<?php

namespace App\Controller;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\Theme;
use App\Entity\User;
use App\Repository\PurchaseRepository;
use App\Security\Voter\LessonVoter;
use App\Service\LearningService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Catalogue pages: theme, cursus and lesson.
 */
#[Route('/formations')]
class CatalogueController extends AbstractController
{
    #[Route('/theme/{id}', name: 'app_theme_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function theme(#[MapEntity(id: 'id')] Theme $theme): Response
    {
        return $this->render('catalogue/theme.html.twig', [
            'theme' => $theme,
        ]);
    }

    #[Route('/cursus/{id}', name: 'app_cursus_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function cursus(
        #[MapEntity(id: 'id')] Cursus $cursus,
        PurchaseRepository $purchaseRepository,
        LearningService $learningService,
    ): Response {
        $user = $this->getUser();
        $ownsCursus = false;
        $cursusValidated = false;
        $validatedLessons = [];

        if ($user instanceof User) {
            $ownsCursus = $user->isAdmin() || $purchaseRepository->ownsCursus($user, $cursus);
            $cursusValidated = $learningService->isCursusValidated($user, $cursus);
            foreach ($cursus->getLessons() as $lesson) {
                $validatedLessons[$lesson->getId()] = $learningService->isLessonValidated($user, $lesson);
            }
        }

        return $this->render('catalogue/cursus.html.twig', [
            'cursus' => $cursus,
            'ownsCursus' => $ownsCursus,
            'cursusValidated' => $cursusValidated,
            'validatedLessons' => $validatedLessons,
        ]);
    }

    /**
     * Lesson page: only for users who bought the lesson or its cursus (see LessonVoter).
     */
    #[Route('/lecon/{id}', name: 'app_lesson_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function lesson(#[MapEntity(id: 'id')] Lesson $lesson, LearningService $learningService): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            $this->addFlash('info', 'Connectez-vous pour accéder à vos leçons.');

            return $this->redirectToRoute('app_login');
        }

        if (!$this->isGranted(LessonVoter::VIEW, $lesson)) {
            $this->addFlash('danger', 'Achetez cette leçon ou son cursus pour y accéder.');

            return $this->redirectToRoute('app_cursus_show', ['id' => $lesson->getCursus()?->getId()]);
        }

        return $this->render('catalogue/lesson.html.twig', [
            'lesson' => $lesson,
            'isValidated' => $learningService->isLessonValidated($user, $lesson),
        ]);
    }

    /**
     * "Validate this lesson" button.
     */
    #[Route('/lecon/{id}/valider', name: 'app_lesson_validate', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function validateLesson(
        #[MapEntity(id: 'id')] Lesson $lesson,
        Request $request,
        LearningService $learningService,
    ): Response {
        $this->denyAccessUnlessGranted(LessonVoter::VIEW, $lesson);

        if (!$this->isCsrfTokenValid('validate-lesson-'.$lesson->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, veuillez réessayer.');

            return $this->redirectToRoute('app_lesson_show', ['id' => $lesson->getId()]);
        }

        /** @var User $user */
        $user = $this->getUser();
        $result = $learningService->validateLesson($user, $lesson);

        $this->addFlash('success', 'Leçon validée, bravo !');
        if ($result['cursusValidated']) {
            $this->addFlash('success', sprintf('Vous avez validé tout le cursus « %s » !', $lesson->getCursus()?->getTitle()));
        }
        if ($result['certificationObtained']) {
            $this->addFlash('success', sprintf(
                'Félicitations, vous obtenez la certification Knowledge Learning « %s » !',
                $lesson->getCursus()?->getTheme()?->getName()
            ));
        }

        return $this->redirectToRoute('app_cursus_show', ['id' => $lesson->getCursus()?->getId()]);
    }
}
