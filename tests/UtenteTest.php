<?php

declare(strict_types=1);

include_once __DIR__ . "/../repository/UtenteRepository.php";

use entities\Utente;
use PHPUnit\Framework\TestCase;

final class UtenteTest extends TestCase
{

    public function testValidAuthentication(): void
    {
        $utenteRepository = new UtenteRepository();
        $user = $utenteRepository->authenticate('msimone', 'password');
        $this->assertNotNull($user);
        $this->assertEquals("Matteo", $user->getNome());
    }

    public function testInvalidAuthentication(): void
    {
        $utenteRepository = new UtenteRepository();
        $this->assertNull($utenteRepository->authenticate('msimone', '***'));
        $this->assertNull($utenteRepository->authenticate('unknown-user', 'password'));
    }

    public function testGetList(): void
    {
        $utenteRepository = new UtenteRepository();
        $list = $utenteRepository->getList();
        $this->assertNotEmpty($list);
    }

    public function testGetListDoesNotExposePasswords(): void
    {
        $utenteRepository = new UtenteRepository();
        foreach ($utenteRepository->getList() as $utente) {
            $this->assertArrayNotHasKey('password', $utente);
        }
    }

    public function testSetPasswordStoresHash(): void
    {
        $utente = new Utente();
        $utente->setPassword('secret');

        $this->assertNotSame('secret', $utente->getPassword());
        $this->assertTrue($utente->verifyPassword('secret'));
        $this->assertFalse($utente->verifyPassword('wrong'));
        $this->assertFalse($utente->passwordNeedsRehash());
    }

    public function testLegacyClearTextPasswordIsAcceptedAndNeedsRehash(): void
    {
        $utente = new Utente();
        $this->setStoredPassword($utente, 'legacy');

        $this->assertTrue($utente->verifyPassword('legacy'));
        $this->assertFalse($utente->verifyPassword('wrong'));
        $this->assertTrue($utente->passwordNeedsRehash());
    }

    public function testEmptyPasswordIsRejected(): void
    {
        $utente = new Utente();
        $this->assertFalse($utente->verifyPassword(''));
    }

    private function setStoredPassword(Utente $utente, string $value): void
    {
        $property = new ReflectionProperty(Utente::class, 'password');
        $property->setAccessible(true);
        $property->setValue($utente, $value);
    }
}
