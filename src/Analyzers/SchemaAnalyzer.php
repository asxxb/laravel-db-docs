<?php

namespace Aseeb\DbDocs\Analyzers;

use Doctrine\DBAL\DriverManager;
use Illuminate\Support\Facades\Config;
use Exception;

class SchemaAnalyzer
{
    public function analyze(): array
    {
        try {
            $connectionConfig = Config::get('database.connections.' . Config::get('database.default'));

            $params = [
                'dbname'   => $connectionConfig['database'],
                'user'     => $connectionConfig['username'],
                'password' => $connectionConfig['password'],
                'host'     => $connectionConfig['host'],
                'port'     => $connectionConfig['port'],
                'driver'   => match($connectionConfig['driver']) {
                    'mysql'  => 'pdo_mysql',
                    'pgsql'  => 'pdo_pgsql',
                    'sqlite' => 'pdo_sqlite',
                    'sqlsrv' => 'pdo_sqlsrv',
                    default  => 'pdo_mysql',
                },
            ];

            $connection = DriverManager::getConnection($params);

            // DBAL 4 uses createSchemaManager()
            $schemaManager = $connection->createSchemaManager();
            $platform = $connection->getDatabasePlatform();

            $tables = [];
            foreach ($schemaManager->listTableNames() as $tableName) {
                if (in_array($tableName, ['migrations', 'failed_jobs', 'password_resets'])) {
                    continue;
                }

                $columns = [];
                foreach ($schemaManager->listTableColumns($tableName) as $column) {
                    $typeName = 'unknown';
                    try {
                        $dbalType = $column->getType();
                        // DBAL 3+
                        if (method_exists($dbalType, 'getName')) {
                            $typeName = $dbalType->getName();
                        } else {
                            // DBAL 4 fallback using platform mapping
                            $typeName = $platform->getDoctrineTypeMapping($column->getType()->getName());
                        }
                    } catch (\Throwable $e) {
                        $typeName = 'unknown';
                    }

                    $columns[] = [
                        'name'           => $column->getName(),
                        'type'           => $typeName,
                        'nullable'       => !$column->getNotnull(),
                        'default'        => $column->getDefault(),
                        'auto_increment' => $column->getAutoincrement(),
                        'unsigned'       => $column->getUnsigned(),
                        'comment'        => $column->getComment(),
                    ];
                }

                $tables[$tableName] = [
                    'columns' => $columns,
                    'indexes' => $this->getIndexes($schemaManager, $tableName),
                ];
            }

            return $tables;

        } catch (Exception $e) {
            throw new Exception("Failed to analyze database schema: " . $e->getMessage());
        }
    }

    private function getIndexes($schemaManager, string $tableName): array
    {
        $indexesData = [];
        foreach ($schemaManager->listTableIndexes($tableName) as $index) {
            $indexesData[] = [
                'name'       => $index->getName(),
                'columns'    => $index->getColumns(),
                'is_primary' => $index->isPrimary(),
                'is_unique'  => $index->isUnique(),
            ];
        }
        return $indexesData;
    }
}
