<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use Throwable;

final class Database
{
    private static ?PDO $pdo = null;
    private static ?string $lastError = null;

    public static function connection(): ?PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4;connect_timeout=10',
            Config::dbHost(),
            Config::dbName()
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 10,
        ];

        // Azure MySQL Flexible Server requires TLS (including over private endpoint).
        if (Config::usesAzureMysql()) {
            $caBundle = self::azureMysqlCaPath();
            self::applyMysqlSslOptions($options, $caBundle);
        }

        try {
            self::$pdo = new PDO($dsn, Config::dbUser(), Config::dbPassword(), $options);
            self::initializeSchema();
            self::$lastError = null;
            return self::$pdo;
        } catch (PDOException $e) {
            self::$lastError = $e->getMessage();
            return null;
        }
    }

    public static function lastError(): ?string
    {
        return self::$lastError;
    }

    public static function isConnected(): bool
    {
        return self::connection() !== null;
    }

    private static function initializeSchema(): void
    {
        $pdo = self::$pdo;
        if ($pdo === null) {
            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS page_visits (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                path VARCHAR(255) NOT NULL,
                user_agent VARCHAR(512) NULL,
                visited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS team_notes (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                author VARCHAR(120) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    public static function recordVisit(string $path, string $userAgent): void
    {
        $pdo = self::connection();
        if ($pdo === null) {
            return;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO page_visits (path, user_agent) VALUES (:path, :ua)'
        );
        $stmt->execute([
            'path' => $path,
            'ua' => substr($userAgent, 0, 512),
        ]);
    }

    public static function stats(): array
    {
        $pdo = self::connection();
        if ($pdo === null) {
            return [
                'visits' => 0,
                'notes' => 0,
                'last_visit' => null,
            ];
        }

        $visits = (int) $pdo->query('SELECT COUNT(*) FROM page_visits')->fetchColumn();
        $notes = (int) $pdo->query('SELECT COUNT(*) FROM team_notes')->fetchColumn();
        $lastVisit = $pdo->query(
            'SELECT visited_at FROM page_visits ORDER BY id DESC LIMIT 1'
        )->fetchColumn();

        return [
            'visits' => $visits,
            'notes' => $notes,
            'last_visit' => $lastVisit ?: null,
        ];
    }

    public static function recentNotes(int $limit = 8): array
    {
        $pdo = self::connection();
        if ($pdo === null) {
            return [];
        }

        $stmt = $pdo->prepare(
            'SELECT author, message, created_at FROM team_notes ORDER BY id DESC LIMIT :lim'
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** @return array{mysql_version: string, database: string, connection_id: string, server_time: string}|null */
    public static function serverInfo(): ?array
    {
        $pdo = self::connection();
        if ($pdo === null) {
            return null;
        }

        $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $connectionId = (string) $pdo->query('SELECT CONNECTION_ID()')->fetchColumn();
        $serverTime = (string) $pdo->query('SELECT NOW()')->fetchColumn();

        return [
            'mysql_version' => $version,
            'database' => $database,
            'connection_id' => $connectionId,
            'server_time' => $serverTime,
        ];
    }

  public static function recentVisits(int $limit = 5): array
    {
        $pdo = self::connection();
        if ($pdo === null) {
            return [];
        }

        $stmt = $pdo->prepare(
            'SELECT path, visited_at FROM page_visits ORDER BY id DESC LIMIT :lim'
        );
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function addNote(string $author, string $message): bool
    {
        $pdo = self::connection();
        if ($pdo === null) {
            return false;
        }

        $author = trim($author);
        $message = trim($message);

        if ($author === '' || $message === '') {
            return false;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO team_notes (author, message) VALUES (:author, :message)'
        );

        return $stmt->execute([
            'author' => substr($author, 0, 120),
            'message' => substr($message, 0, 2000),
        ]);
    }

    private static function azureMysqlCaPath(): ?string
    {
        $candidates = [
            '/etc/ssl/certs/ca-certificates.crt',
            '/etc/ssl/certs/ca-bundle.crt',
            '/etc/pki/tls/certs/ca-bundle.crt',
        ];

        foreach ($candidates as $path) {
            if (is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    /** @param array<int, mixed> $options */
    private static function applyMysqlSslOptions(array &$options, ?string $caBundle): void
    {
        // PHP 8.5+ deprecates PDO::MYSQL_ATTR_* — use Pdo\Mysql when available.
        if (class_exists(\Pdo\Mysql::class)) {
            if ($caBundle !== null) {
                $options[\Pdo\Mysql::ATTR_SSL_CA] = $caBundle;
            }
            $options[\Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT] = false;
            return;
        }

        if ($caBundle !== null) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $caBundle;
        }
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
}
