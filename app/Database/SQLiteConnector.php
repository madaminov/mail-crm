<?php

namespace App\Database;

use Illuminate\Database\Connectors\SQLiteConnector as BaseConnector;
use PDO;

/**
 * Встроенный lower() в SQLite понижает регистр только у латиницы —
 * заменяем его на mb_strtolower, чтобы поиск «иван» находил «Иван».
 *
 * Функция регистрируется при создании PDO, то есть только когда к базе
 * действительно подключаются (и при переподключении тоже).
 */
class SQLiteConnector extends BaseConnector
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function connect(array $config): PDO
    {
        $pdo = parent::connect($config);

        $pdo->sqliteCreateFunction(
            'lower',
            fn ($value) => $value === null ? null : mb_strtolower((string) $value),
            1,
            PDO::SQLITE_DETERMINISTIC,
        );

        return $pdo;
    }
}
