<?php

declare(strict_types=1);

require_once __DIR__ . '/../repository/PersonaRepository.php';

use PHPUnit\Framework\TestCase;

final class PersonaTest extends TestCase
{
    public function testGetList(): void
    {
        $this->assertNotEmpty((new PersonaRepository())->getList());
    }

    public function testUnknownOrderFieldFallsBackToName(): void
    {
        $this->assertNotEmpty((new PersonaRepository())->getList('ASC', 'nome; DROP TABLE persona'));
    }
}
