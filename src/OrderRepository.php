<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use PDO;

final class OrderRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    public function create(array $data): array
    {
        $now = new DateTimeImmutable();

        $payload = [
            'order_hash' => md5(uniqid('', true)),
            'token' => bin2hex(random_bytes(32)),
            'number' => $data['number'] ?? null,
            'status' => $data['status'] ?? 1,
            'email' => $data['email'] ?? null,
            'vat_type' => $data['vat_type'] ?? 0,
            'pay_type' => $data['pay_type'] ?? 1,
            'locale' => $data['locale'] ?? 'it',
            'name' => $data['name'] ?? 'New order',
            'description' => $data['description'] ?? null,
            'create_date' => $data['create_date'] ?? $now->format('Y-m-d H:i:s'),
            'update_date' => $data['update_date'] ?? null,
        ];

        $stmt = $this->pdo->prepare(
            'INSERT INTO orders
            (order_hash, token, number, status, email, vat_type, pay_type, locale, name, description, create_date, update_date)
            VALUES
            (:order_hash, :token, :number, :status, :email, :vat_type, :pay_type, :locale, :name, :description, :create_date, :update_date)'
        );

        $stmt->execute($payload);

        return $this->findById((int) $this->pdo->lastInsertId()) ?? [];
    }

    public function getStats(array $groupMeta, Pagination $pagination): array
    {
        $expression = $groupMeta['expression'];

        $countStmt = $this->pdo->query(
            sprintf('SELECT COUNT(*) AS total FROM (SELECT 1 FROM orders GROUP BY %s) grouped', $expression)
        );
        $totalItems = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            sprintf(
                'SELECT %1$s AS group_value, COUNT(*) AS total
                 FROM orders
                 GROUP BY group_value
                 ORDER BY group_value DESC
                 LIMIT :limit OFFSET :offset',
                $expression
            )
        );

        $stmt->bindValue(':limit', $pagination->perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $pagination->offset(), PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $items[] = [
                'group' => $row['group_value'],
                'count' => (int) $row['total'],
            ];
        }

        $totalPages = $pagination->perPage > 0 ? (int) ceil($totalItems / $pagination->perPage) : 0;

        return [
            'total_items' => $totalItems,
            'total_pages' => $totalPages,
            'items' => $items,
        ];
    }
}
