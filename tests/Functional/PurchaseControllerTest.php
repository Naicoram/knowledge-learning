<?php

namespace App\Tests\Functional;

use App\Entity\Purchase;
use App\Tests\Support\DatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests of the access rules around purchases.
 */
final class PurchaseControllerTest extends WebTestCase
{
    use DatabaseTrait;

    public function testSecurityLessonPageIsRefusedWithoutPurchase(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $catalogue = $this->createCatalogue();
        $client->loginUser($this->createUser());

        $client->request('GET', '/formations/lecon/'.$catalogue['lesson1']->getId());

        self::assertResponseRedirects('/formations/cursus/'.$catalogue['cursus']->getId());
    }

    public function testLessonPageIsOpenAfterPurchase(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $catalogue = $this->createCatalogue();
        $user = $this->createUser();
        $this->createPurchase(Purchase::forLesson($user, $catalogue['lesson1']));
        $client->loginUser($user);

        $client->request('GET', '/formations/lecon/'.$catalogue['lesson1']->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Leçon 1');
        self::assertSelectorTextContains('.lesson-footer button', 'Valider la leçon');
    }

    public function testSecurityBuyingWithoutCsrfTokenIsRefused(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $catalogue = $this->createCatalogue();
        $client->loginUser($this->createUser());

        $client->request('POST', '/achat/cursus/'.$catalogue['cursus']->getId(), ['_token' => 'invalid']);

        self::assertResponseRedirects('/formations/cursus/'.$catalogue['cursus']->getId());
        self::assertSame(0, static::getContainer()->get(\App\Repository\PurchaseRepository::class)->count([]));
    }

    public function testSecurityAnonymousVisitorCannotBuy(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $catalogue = $this->createCatalogue();

        $client->request('POST', '/achat/cursus/'.$catalogue['cursus']->getId());

        self::assertResponseRedirects('/connexion');
    }
}
