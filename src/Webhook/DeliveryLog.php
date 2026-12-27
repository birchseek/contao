<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Webhook;

use Doctrine\DBAL\Connection;

/**
 * The last deliveries: to answer a repeated one with the same result, and to show the last one in the archive.
 */
final class DeliveryLog
{
    private const KEEP = 100;

    private const TABLE = 'tl_birchseek_delivery';

    private const LOCK_SECONDS = 25;

    public function __construct(private readonly Connection $connection) {}

    /**
     * Runs one delivery at a time: BirchSeek can send a delivery again while the first request still copies images.
     *
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function locked(int $archiveId, callable $callback): mixed
    {
        // The lock is for the whole database server.
        $name = 'birchseek_' . md5($this->connection->getDatabase() . $archiveId);
        if (!$this->connection->fetchOne('SELECT GET_LOCK(?, ?)', [$name, self::LOCK_SECONDS])) {
            throw new \RuntimeException('Another delivery is not finished.');
        }
        try {
            return $callback();
        } finally {
            $this->connection->fetchOne('SELECT RELEASE_LOCK(?)', [$name]);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findResult(int $archiveId, string $deliveryId): ?array
    {
        $result = $deliveryId === '' ? false : $this->connection->fetchOne(
            'SELECT result FROM ' . self::TABLE . ' WHERE pid = ? AND deliveryId = ? AND accepted = 1',
            [$archiveId, $deliveryId]
        );

        return is_string($result) ? json_decode($result, true) : null;
    }

    /**
     * @param array<string, mixed> $result
     */
    public function addSuccess(int $archiveId, string $deliveryId, string $title, array $result): void
    {
        $this->add($archiveId, $deliveryId, $title, true, $result);
    }

    public function addFailure(int $archiveId, string $deliveryId, string $title, string $error): void
    {
        $this->add($archiveId, $deliveryId, $title, false, ['error' => mb_substr($error, 0, 1000)]);
    }

    public function latest(int $archiveId): ?Delivery
    {
        $row = $this->connection->fetchAssociative(
            'SELECT tstamp, title, accepted, result FROM ' . self::TABLE . ' WHERE pid = ? ORDER BY id DESC LIMIT 1',
            [$archiveId]
        );

        return $row ? new Delivery(
            new \DateTimeImmutable('@' . $row['tstamp']),
            $row['title'],
            (bool)$row['accepted'],
            json_decode($row['result'], true)
        ) : null;
    }

    /**
     * @param array<string, mixed> $result
     */
    private function add(int $archiveId, string $deliveryId, string $title, bool $accepted, array $result): void
    {
        $this->connection->insert(self::TABLE, [
            'pid' => $archiveId,
            'tstamp' => time(),
            'deliveryId' => mb_substr($deliveryId, 0, 64),
            'title' => mb_substr($title, 0, 255),
            'accepted' => (int)$accepted,
            'result' => json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
        ]);
        $newestOld = $this->connection->fetchOne(
            'SELECT id FROM ' . self::TABLE . ' WHERE pid = ? ORDER BY id DESC LIMIT 1 OFFSET ' . self::KEEP,
            [$archiveId]
        );
        $this->connection->executeStatement(
            'DELETE FROM ' . self::TABLE . ' WHERE pid = ? AND id <= ?',
            [$archiveId, (int)$newestOld]
        );
    }
}
