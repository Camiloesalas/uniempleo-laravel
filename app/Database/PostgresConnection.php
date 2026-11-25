<?php

declare(strict_types=1);

namespace App\Database;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\PostgresConnection as BasePostgresConnection;
use PDO;

class PostgresConnection extends BasePostgresConnection
{
    /**
     * Bind values to their parameters in the given statement.
     * Ensures PHP booleans are bound with PDO::PARAM_BOOL so PostgreSQL never
     * receives an empty string "" for `false` (neither with native nor emulated prepares).
     *
     * @param  \PDOStatement  $statement
     * @param  array<int|string, mixed>  $bindings
     * @return void
     */
    public function bindValues($statement, $bindings): void
    {
        foreach ($bindings as $key => $value) {
            $statement->bindValue(
                is_string($key) ? $key : $key + 1,
                $value,
                match (true) {
                    is_int($value) => PDO::PARAM_INT,
                    is_bool($value) => PDO::PARAM_BOOL,
                    is_resource($value) => PDO::PARAM_LOB,
                    default => PDO::PARAM_STR,
                }
            );
        }
    }

    /**
     * Prepare the query bindings for execution, preserving PHP booleans
     * so bindValues() uses PDO::PARAM_BOOL even when PDO::ATTR_EMULATE_PREPARES is enabled
     * (required for Supabase Transaction Pooler on port 6543).
     *
     * @param  array<int|string, mixed>  $bindings
     * @return array<int|string, mixed>
     */
    public function prepareBindings(array $bindings): array
    {
        $grammar = $this->getQueryGrammar();

        foreach ($bindings as $key => $value) {
            if ($value instanceof DateTimeInterface) {
                $bindings[$key] = $value->format($grammar->getDateFormat());
            } elseif ($value instanceof BackedEnum) {
                $bindings[$key] = $value->value;
            }
        }

        return $bindings;
    }
}

