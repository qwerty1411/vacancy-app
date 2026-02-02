<?php

declare(strict_types=1);

namespace App\Soap;

use App\ManticoreClient;
use App\OrderRepository;

final class OrderSoapService
{
    public function __construct(
        private readonly OrderRepository $repository,
        private readonly ManticoreClient $manticore
    ) {
    }

    public function createOrder(array $payload): array
    {
        $order = $this->repository->create($payload);
        if ($order) {
            $this->manticore->insertOrder($order);
        }

        return $order;
    }
}
