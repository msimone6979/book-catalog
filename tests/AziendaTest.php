<?php

declare(strict_types=1);

require_once __DIR__ . '/../repository/AziendaRepository.php';

use PHPUnit\Framework\TestCase;

final class AziendaTest extends TestCase
{
    public function testGetList(): void
    {
        $this->assertNotEmpty((new AziendaRepository())->getList());
    }
}
