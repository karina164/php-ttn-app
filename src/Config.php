<?php

declare(strict_types=1);

namespace App;

/**
 * Reads database config from App Service environment variables.
 *
 * Preferred: individual app settings (DB_HOST, DB_NAME, DB_USER, DB_PASSWORD).
 * Optional fallback: Azure Connection strings tab → MYSQLCONNSTR_<name>.
 */
final class Config
{
    public static function env(): string
    {
        return getenv('APP_ENV') ?: 'development';
    }

    public static function isProduction(): bool
    {
        return self::env() === 'production';
    }

    public static function dbHost(): string
    {
        $fromEnv = getenv('DB_HOST');
        if ($fromEnv !== false && $fromEnv !== '') {
            return $fromEnv;
        }

        $fromConnStr = self::connectionStringValue('Server') ?? self::connectionStringValue('Data Source');
        return $fromConnStr ?: '127.0.0.1';
    }

    public static function dbName(): string
    {
        $fromEnv = getenv('DB_NAME');
        if ($fromEnv !== false && $fromEnv !== '') {
            return $fromEnv;
        }

        $fromConnStr = self::connectionStringValue('Database') ?? self::connectionStringValue('Initial Catalog');
        return $fromConnStr ?: 'php-ttn-app-database-dev';
    }

    public static function dbUser(): string
    {
        $fromEnv = getenv('DB_USER');
        if ($fromEnv !== false && $fromEnv !== '') {
            return $fromEnv;
        }

        $fromConnStr = self::connectionStringValue('User ID') ?? self::connectionStringValue('Uid');
        return $fromConnStr ?: 'root';
    }

    public static function dbPassword(): string
    {
        $fromEnv = getenv('DB_PASSWORD');
        if ($fromEnv !== false && $fromEnv !== '') {
            return $fromEnv;
        }

        $fromConnStr = self::connectionStringValue('Password') ?? self::connectionStringValue('Pwd');
        return $fromConnStr ?: '';
    }

    public static function appName(): string
    {
        return 'TTN PHP Platform';
    }

    public static function usesAzureMysql(): bool
    {
        return str_contains(self::dbHost(), 'mysql.database.azure.com');
    }

    /**
     * Parse MYSQLCONNSTR_* variables set from the Connection strings portal tab.
     * Default connection name in portal is often "DefaultConnection" or "MySQL".
     */
    private static function connectionStringValue(string $key): ?string
    {
        $names = ['DefaultConnection', 'MySQL', 'mysql', 'Database'];

        foreach ($names as $name) {
            $raw = getenv('MYSQLCONNSTR_' . $name);
            if ($raw === false || $raw === '') {
                continue;
            }

            $parsed = self::parseConnectionString($raw);
            if (isset($parsed[$key])) {
                return $parsed[$key];
            }
        }

        return null;
    }

    /** @return array<string, string> */
    private static function parseConnectionString(string $connectionString): array
    {
        $result = [];
        foreach (explode(';', $connectionString) as $part) {
            if (!str_contains($part, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $part, 2);
            $result[trim($k)] = trim($v);
        }
        return $result;
    }
}
