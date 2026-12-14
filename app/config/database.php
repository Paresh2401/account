<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {

            /* ===============================
               DATABASE CONFIG (LOCAL)
               =============================== */
            $dbHost = 'localhost';
            $dbName = 'npssjam1_office';
            $dbUser = 'npssjam1_office';
            $dbPass = 'Npss@1947@';   // XAMPP default
            $charset = 'utf8mb4';

            $dsn = "mysql:host={$dbHost};dbname={$dbName};charset={$charset}";

            self::$instance = new PDO(
                $dsn,
                $dbUser,
                $dbPass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        }

        return self::$instance;
    }
}
