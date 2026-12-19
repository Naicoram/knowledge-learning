<?php

namespace App\DataFixtures;

use App\Entity\Cursus;
use App\Entity\Lesson;
use App\Entity\Theme;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Loads the beta catalogue of Knowledge Learning
 * (themes, cursus and lessons with their prices, as given in the brief).
 *
 * Usage: php bin/console doctrine:fixtures:load
 */
class AppFixtures extends Fixture
{
    /**
     * Catalogue: theme => list of cursus [title, price in cents, lessons [title, price in cents]].
     */
    private const CATALOGUE = [
        'Musique' => [
            ['Cursus d’initiation à la guitare', 5000, [
                ['Découverte de l’instrument', 2600],
                ['Les accords et les gammes', 2600],
            ]],
            ['Cursus d’initiation au piano', 5000, [
                ['Découverte de l’instrument', 2600],
                ['Les accords et les gammes', 2600],
            ]],
        ],
        'Informatique' => [
            ['Cursus d’initiation au développement web', 6000, [
                ['Les langages Html et CSS', 3200],
                ['Dynamiser votre site avec Javascript', 3200],
            ]],
        ],
        'Jardinage' => [
            ['Cursus d’initiation au jardinage', 3000, [
                ['Les outils du jardinier', 1600],
                ['Jardiner avec la lune', 1600],
            ]],
        ],
        'Cuisine' => [
            ['Cursus d’initiation à la cuisine', 4400, [
                ['Les modes de cuisson', 2300],
                ['Les saveurs', 2300],
            ]],
            ['Cursus d’initiation à l’art du dressage culinaire', 4800, [
                ['Mettre en œuvre le style dans l’assiette', 2600],
                ['Harmoniser un repas à quatre plats', 2600],
            ]],
        ],
    ];

    private const LOREM = <<<TXT
Lorem ipsum dolor sit amet, consectetur adipiscing elit. Sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.

Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.

Curabitur pretium tincidunt lacus. Nulla gravida orci a odio. Nullam varius, turpis et commodo pharetra, est eros bibendum elit, nec luctus magna felis sollicitudin mauris. Integer in mauris eu nibh euismod gravida.
TXT;

    public function load(ObjectManager $manager): void
    {
        foreach (self::CATALOGUE as $themeName => $cursusList) {
            $theme = (new Theme())
                ->setName($themeName)
                ->setDescription(sprintf('Formations Knowledge Learning dans le domaine : %s.', $themeName));
            $manager->persist($theme);

            foreach ($cursusList as [$cursusTitle, $cursusPrice, $lessons]) {
                $cursus = (new Cursus())
                    ->setTitle($cursusTitle)
                    ->setPrice($cursusPrice)
                    ->setDescription('Lorem ipsum dolor sit amet, consectetur adipiscing elit.');
                $theme->addCursus($cursus);
                $manager->persist($cursus);

                foreach ($lessons as $index => [$lessonTitle, $lessonPrice]) {
                    $lesson = (new Lesson())
                        ->setTitle(sprintf('Leçon n°%d : %s', $index + 1, $lessonTitle))
                        ->setPosition($index + 1)
                        ->setPrice($lessonPrice)
                        ->setContent(self::LOREM);
                    $cursus->addLesson($lesson);
                    $manager->persist($lesson);
                }
            }
        }

        $manager->flush();
    }
}
