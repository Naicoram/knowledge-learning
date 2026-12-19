<?php

namespace App\Tests\Functional;

use App\Tests\Support\DatabaseTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Functional tests of the login.
 */
final class SecurityControllerTest extends WebTestCase
{
    use DatabaseTrait;

    public function testUserCanLogInWithValidCredentials(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $this->createUser('jean@example.com', 'Str0ng!Password');

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'jean@example.com',
            '_password' => 'Str0ng!Password',
        ]);

        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertSelectorTextContains('.nav-user', 'Jean');
    }

    public function testSecurityWrongPasswordIsRefused(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $this->createUser('jean@example.com', 'Str0ng!Password');

        $client->request('GET', '/connexion');
        $client->submitForm('Se connecter', [
            '_username' => 'jean@example.com',
            '_password' => 'WrongPassword!1',
        ]);

        self::assertResponseRedirects('/connexion');
        $client->followRedirect();
        self::assertSelectorExists('.alert-danger');
        self::assertSelectorNotExists('.nav-user');
    }

    public function testSecurityLoginFormIsProtectedByACsrfToken(): void
    {
        $client = static::createClient();

        $client->request('GET', '/connexion');

        self::assertSelectorExists('input[name="_csrf_token"]');
    }

    public function testSecurityClientCannotAccessTheBackOffice(): void
    {
        $client = static::createClient();
        $this->resetDatabase();
        $client->loginUser($this->createUser('jean@example.com'));

        $client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testSecurityAnonymousVisitorIsRedirectedToLoginForTheBackOffice(): void
    {
        $client = static::createClient();

        $client->request('GET', '/admin');

        self::assertResponseRedirects('/connexion');
    }
}
