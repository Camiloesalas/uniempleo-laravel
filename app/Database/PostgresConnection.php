<?php

declare(strict_types=1);

namespace App\Database;

use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\PostgresConnection as BasePostgresConnection;

class PostgresConnection extends BasePostgresConnection
{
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
