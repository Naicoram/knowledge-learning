<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\Support\DatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests of the sign-up and of the account activation by email:
 * the whole journey is simulated in a browser-like client.
 */
final class RegistrationControllerTest extends WebTestCase
{
    use DatabaseTrait;

    public function testVisitorCanRegisterThenActivateTheAccountWithTheLinkReceivedByEmail(): void
    {
        $client = static::createClient();
        $this->resetDatabase();

        // 1. Sign-up form
        $client->request('GET', '/inscription');
        self::assertResponseIsSuccessful();

        $client->submitForm('Créer mon compte', [
            'registration_form[firstName]' => 'Marie',
            'registration_form[lastName]' => 'Curie',
            'registration_form[email]' => 'marie@example.com',
            'registration_form[plainPassword][first]' => 'Str0ng!Password',
            'registration_form[plainPassword][second]' => 'Str0ng!Password',
        ]);
        self::assertResponseRedirects('/connexion');

        // 2. The account exists, is a client account and is not activated yet
        $user = static::getContainer()->get(UserRepository::class)->findOneByEmail('marie@example.com');
        self::assertInstanceOf(User::class, $user);
        self::assertSame([User::ROLE_CLIENT, 'ROLE_USER'], $user->getRoles());
        self::assertFalse($user->isVerified());

        // 3. An activation email was sent to the user
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'to', 'marie@example.com');
        preg_match('#href="([^"]*verification-email[^"]*)"#', (string) $email->getHtmlBody(), $matches);
        self::assertNotEmpty($matches, 'The email must contain the activation link.');

        // 4. Clicking the link activates the account
        $client->request('GET', html_entity_decode($matches[1]));
        self::assertResponseRedirects('/connexion');

        $this->em->clear();
        $user = static::getContainer()->get(UserRepository::class)->findOneByEmail('marie@example.com');
        self::assertTrue($user->isVerified());
    }

    public function testSecurityTamperedActivationLinkIsRejected(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $user = $this->createUser('marie@example.com', verified: false);

        $client->request('GET', sprintf('/verification-email?id=%d&expires=9999999999&signature=fake&token=fake', $user->getId()));

        self::assertResponseRedirects('/inscription');
        $this->em->clear();
        self::assertFalse(static::getContainer()->get(UserRepository::class)->find($user->getId())->isVerified());
    }

    public function testSecurityWeakPasswordIsRefused(): void
    {
        $client = static::createClient();
        $this->resetDatabase();

        $client->request('GET', '/inscription');
        $client->submitForm('Créer mon compte', [
            'registration_form[firstName]' => 'Marie',
            'registration_form[lastName]' => 'Curie',
            'registration_form[email]' => 'marie@example.com',
            'registration_form[plainPassword][first]' => 'password',
            'registration_form[plainPassword][second]' => 'password',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertNull(static::getContainer()->get(UserRepository::class)->findOneByEmail('marie@example.com'));
    }

    public function testSecurityEmailAlreadyUsedIsRefused(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $this->createUser('marie@example.com');

        $client->request('GET', '/inscription');
        $client->submitForm('Créer mon compte', [
            'registration_form[firstName]' => 'Marie',
            'registration_form[lastName]' => 'Curie',
            'registration_form[email]' => 'marie@example.com',
            'registration_form[plainPassword][first]' => 'Str0ng!Password',
            'registration_form[plainPassword][second]' => 'Str0ng!Password',
        ]);

        self::assertResponseStatusCodeSame(422);
    }
}
