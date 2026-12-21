<?php
require_once __DIR__ . "/vendor/autoload.php";
require_once __DIR__ . "/inc/inc.conf.php";

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

if (!isset($db_host, $db_name, $db_user, $db_password)) {
    throw new RuntimeException(
        'inc/inc.conf.php must define $db_host, $db_name, $db_user and $db_password (see inc/inc.conf-sample.php)'
    );
}

// Setup Doctrine (mapping with PHP 8 attributes)
$configuration = ORMSetup::createAttributeMetadataConfiguration(
    paths: [__DIR__ . '/entities'],
    isDevMode: true,
    proxyDir: __DIR__ . '/data/DoctrineORMModule/Proxy'
);

// Setup connection parameters
$connection_parameters = [
    'dbname' => $db_name,
    'user' => $db_user,
    'password' => $db_password,
    'host' => $db_host,
    // Fall back to the MySQL default port when the configured one is missing or not numeric
    'port' => ctype_digit((string) ($db_port ?? '')) ? (int) $db_port : 3306,
    'driver' => 'pdo_mysql',
    'charset' => 'utf8mb4',
];

// Get the entity manager
$connection = DriverManager::getConnection($connection_parameters, $configuration);
$connection->getDatabasePlatform()->registerDoctrineTypeMapping('enum', 'string');
$entity_manager = new EntityManager($connection, $configuration);
