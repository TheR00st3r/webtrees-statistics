<?php

/**
 * This file is part of the package magicsunday/webtrees-statistics.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MagicSunday\Webtrees\Statistic\Support\Database;

use Fisharebest\Database\Driver;
use Fisharebest\Webtrees\DB as WebtreesDB;
use Illuminate\Database\Connection;
use Illuminate\Database\MariaDbConnection;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\PostgresConnection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Database\SqlServerConnection;
use RuntimeException;

/**
 * The query builder of Illuminate over the database connection of webtrees. Webtrees 2.3 has a query builder of
 * its own, so this module contains the Illuminate one, which its queries are written for.
 */
final class DB
{
    private static ?Connection $connection = null;

    public static function connection(): Connection
    {
        $webtrees = WebtreesDB::connection();

        if (self::$connection?->getPdo() !== $webtrees->pdo()) {
            $class = match ($webtrees->driver()) {
                Driver::MySQL      => MySqlConnection::class,
                Driver::MariaDB    => MariaDbConnection::class,
                Driver::PostgreSQL => PostgresConnection::class,
                Driver::SQLite     => SQLiteConnection::class,
                Driver::SqlServer  => SqlServerConnection::class,
                default            => throw new RuntimeException('The statistics do not support this database.'),
            };

            self::$connection = new $class($webtrees->pdo(), '', $webtrees->prefix(), ['name' => 'webtrees']);
        }

        return self::$connection;
    }

    public static function table(string $table): Builder
    {
        return self::connection()->table($table);
    }

    /**
     * MySQL and MariaDB may compare texts without regard to case or accents.
     */
    public static function binaryColumn(string $column, string $alias): Expression
    {
        return match (WebtreesDB::connection()->driver()) {
            Driver::MySQL, Driver::MariaDB => new Expression('CAST(' . $column . ' AS binary) AS ' . $alias),
            default                        => new Expression($column . ' AS ' . $alias),
        };
    }
}
