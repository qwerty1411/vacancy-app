<?php

declare(strict_types=1);

namespace App;

use mysqli;
use RuntimeException;

final class ManticoreClient
{
    private ?mysqli $connection = null;

    public function __construct(private readonly string $host, private readonly int $port)
    {
    }

    public function search(string $query, Pagination $pagination): array
    {
        $this->ensureIndex();
        $conn = $this->connection();
        $escaped = $conn->real_escape_string($query);
        $limit = $pagination->perPage;
        $offset = $pagination->offset();

        $sql = sprintf(
            "SELECT id, name, email, number, create_date FROM orders_rt WHERE MATCH('%s') LIMIT %d, %d",
            $escaped,
            $offset,
            $limit
        );

        $result = $conn->query($sql);
        if ($result === false) {
            throw new RuntimeException($conn->error);
        }

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'email' => $row['email'],
                'number' => $row['number'],
                'create_date' => $row['create_date'],
            ];
        }

        $metaResult = $conn->query('SHOW META');
        $totalItems = 0;
        if ($metaResult) {
            while ($meta = $metaResult->fetch_assoc()) {
                if ($meta['Variable_name'] === 'total_found') {
                    $totalItems = (int) $meta['Value'];
                    break;
                }
            }
        }

        $totalPages = $limit > 0 ? (int) ceil($totalItems / $limit) : 0;

        return [
            'items' => $items,
            'total_items' => $totalItems,
            'total_pages' => $totalPages,
        ];
    }

    public function insertOrder(array $order): void
    {
        $this->ensureIndex();
        $conn = $this->connection();

        $stmt = $conn->prepare(
            'REPLACE INTO orders_rt (id, name, email, number, create_date) VALUES (?, ?, ?, ?, ?)'
        );

        if (!$stmt) {
            throw new RuntimeException($conn->error);
        }

        $stmt->bind_param(
            'issss',
            $order['id'],
            $order['name'] ?? '',
            $order['email'] ?? '',
            $order['number'] ?? '',
            $order['create_date'] ?? ''
        );

        if (!$stmt->execute()) {
            throw new RuntimeException($stmt->error);
        }
    }

    private function ensureIndex(): void
    {
        $conn = $this->connection();
        $sql = 'CREATE TABLE IF NOT EXISTS orders_rt (
            id BIGINT,
            name TEXT,
            email TEXT,
            number TEXT,
            create_date TEXT
        )';
        if (!$conn->query($sql)) {
            throw new RuntimeException($conn->error);
        }
    }

    private function connection(): mysqli
    {
        if ($this->connection) {
            return $this->connection;
        }

        $conn = new mysqli($this->host, '', '', '', $this->port);
        if ($conn->connect_error) {
            throw new RuntimeException($conn->connect_error);
        }

        $this->connection = $conn;

        return $conn;
    }
}
