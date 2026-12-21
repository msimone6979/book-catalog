<?php

/*
 * Entity manager used only by PHPStan (phpstan/phpstan-doctrine) to read the
 * Doctrine mapping. It never opens a database connection: the server version is
 * fixed so DBAL does not need to connect to detect the platform, and no
 * credentials or inc/inc.conf.php are required.
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

$configuration = ORMSetup::createAttributeMetadataConfiguration(
    paths: [__DIR__ . '/../../entities'],
    isDevMode: true,
    proxyDir: sys_get_temp_dir() . '/book-catalog-phpstan-proxies'
);

$connection = DriverManager::getConnection([
    'driver' => 'pdo_mysql',
    'serverVersion' => 'mariadb-11.4.0',
    'charset' => 'utf8mb4',
], $configuration);

return new EntityManager($connection, $configuration);
