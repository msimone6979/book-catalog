<?php

return [
    'table_storage' => [
        'table_name' => 'doctrine_migration_versions',
    ],
    'migrations_paths' => [
        'Migrations' => __DIR__ . '/migrations',
    ],
    'all_or_nothing' => false,
    // MySQL DDL statements cause an implicit commit: no transaction wrapping
    'transactional' => false,
    'check_database_platform' => true,
    'organize_migrations' => 'none',
];
