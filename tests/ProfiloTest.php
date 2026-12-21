<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use App\Utente\Profilo;
use entities\Utente;
use PHPUnit\Framework\TestCase;

final class ProfiloTest extends TestCase
{
    private $em;
    private Profilo $profilo;
    private Utente $anna;

    protected function setUp(): void
    {
        global $entity_manager;
        $this->em = $entity_manager;
        if (!$this->em->isOpen()) {
            $this->em = $GLOBALS['entity_manager'] = new \Doctrine\ORM\EntityManager($this->em->getConnection(), $this->em->getConfiguration());
        }
        $this->em->getConnection()->beginTransaction();

        $this->profilo = new Profilo($this->em);
        $this->anna = $this->utente('test-anna');
        $this->utente('test-bruno');
    }

    protected function tearDown(): void
    {
        $connection = $this->em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        $this->em->clear();
    }

    private function utente(string $username): Utente
    {
        $utente = (new Utente())->setNome('Test')->setCognome('Test')->setUsername($username)->setPassword('password')->setLivello(0);
        $this->em->persist($utente);
        $this->em->flush();
        return $utente;
    }

    /** Read again from the database, not from the identity map */
    private function salvata(): Utente
    {
        $id = $this->anna->getId();
        $this->em->clear();
        return $this->em->find(Utente::class, $id);
    }

    public function testSavesTrimmedData(): void
    {
        $this->profilo->aggiornaDati($this->anna, ' Anna ', "D'Angelo", ' anna.nuova ');

        $anna = $this->salvata();
        $this->assertSame('Anna', $anna->getNome());
        $this->assertSame("D'Angelo", $anna->getCognome());
        $this->assertSame('anna.nuova', $anna->getUsername());
        $this->assertNotNull($anna->getDataUltimoAggiornamento());
    }

    public function testOwnUsernameCanBeKept(): void
    {
        $this->profilo->aggiornaDati($this->anna, 'Anna', 'Rossi', 'test-anna');

        $this->assertSame('Rossi', $this->salvata()->getCognome());
    }

    /**
     * @dataProvider datiNonValidi
     */
    public function testRefusedDataLeaveTheUserUnchanged(string $nome, string $cognome, string $username, string $errore): void
    {
        try {
            $this->profilo->aggiornaDati($this->anna, $nome, $cognome, $username);
            $this->fail('Invalid data accepted');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString($errore, $exception->getMessage());
        }

        $this->em->flush();
        $anna = $this->salvata();
        $this->assertSame('Test', $anna->getNome());
        $this->assertSame('test-anna', $anna->getUsername());
    }

    public function datiNonValidi(): array
    {
        return [
            'empty name' => ['  ', 'Rossi', 'anna', 'nome è obbligatorio'],
            'empty username' => ['Anna', 'Rossi', '', 'username è obbligatorio'],
            'too long' => ['Anna', str_repeat('à', 256), 'anna', 'troppo lungo'],
            'username taken' => ['Anna', 'Rossi', 'test-bruno', 'già usato'],
            'username taken, other case' => ['Anna', 'Rossi', 'TEST-Bruno', 'già usato'],
        ];
    }

    public function testChangingThePhotoReturnsThePreviousOne(): void
    {
        $this->assertNull($this->profilo->cambiaFoto($this->anna, 'prima.jpg'));
        $this->assertSame('prima.jpg', $this->profilo->cambiaFoto($this->anna, 'seconda.jpg'));
        $this->assertSame('seconda.jpg', $this->salvata()->getFoto());
    }

    public function testThePhotoCanBeRemoved(): void
    {
        $this->profilo->cambiaFoto($this->anna, 'prima.jpg');

        $this->assertSame('prima.jpg', $this->profilo->cambiaFoto($this->anna, null));
        $this->assertNull($this->salvata()->getFoto());
    }

    public function testChangesThePassword(): void
    {
        $this->profilo->cambiaPassword($this->anna, 'password', 'Verde-Luna-48', 'Verde-Luna-48');

        $anna = $this->salvata();
        $this->assertTrue($anna->verifyPassword('Verde-Luna-48'));
        $this->assertFalse($anna->verifyPassword('password'));
    }

    /**
     * @dataProvider passwordNonValide
     */
    public function testRefusedPasswordKeepsTheOldOne(string $attuale, string $nuova, string $conferma, string $errore): void
    {
        try {
            $this->profilo->cambiaPassword($this->anna, $attuale, $nuova, $conferma);
            $this->fail('Invalid password accepted');
        } catch (\InvalidArgumentException $exception) {
            $this->assertStringContainsString($errore, $exception->getMessage());
        }

        $this->em->flush();
        $this->assertTrue($this->salvata()->verifyPassword('password'));
    }

    public function passwordNonValide(): array
    {
        return [
            'wrong current password' => ['sbagliata', 'Verde-Luna-48', 'Verde-Luna-48', 'attuale non è corretta'],
            'too short' => ['password', 'corta', 'corta', 'almeno 8'],
            'too long' => ['password', str_repeat('a', 73), str_repeat('a', 73), 'troppo lunga'],
            'weak' => ['password', 'password123!', 'password123!', 'troppo debole'],
            'made of the own username' => ['password', 'Test-Anna-26', 'Test-Anna-26', 'troppo debole'],
            'confirmation differs' => ['password', 'Verde-Luna-48', 'Verde-Luna-49', 'non coincidono'],
        ];
    }
}
