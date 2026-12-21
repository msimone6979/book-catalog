<?php

namespace App\Database;

use Doctrine\ORM\EntityManagerInterface;

/**
 * Typed access to the entity manager created by bootstrap.php.
 *
 * bootstrap.php stores it in the global $entity_manager: scripts that read
 * that variable directly cannot be checked by static analysis, so they ask
 * for it here instead.
 */
final class Database
{
    public static function entityManager(): EntityManagerInterface
    {
        $entityManager = $GLOBALS['entity_manager'] ?? null;
        if (!$entityManager instanceof EntityManagerInterface) {
            throw new \LogicException('The entity manager is not available: require bootstrap.php first');
        }

        return $entityManager;
    }
}
