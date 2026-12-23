<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Repository;

use PDO;

final class PaymentEventRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function log(string $provider, ?string $invoiceNumber, string $payload, bool $signatureValid): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO payment_events (provider, invoice_number, signature_valid, payload, created_at)
             VALUES (:provider, :invoice_number, :signature_valid, :payload, :created_at)'
        );
        $stmt->execute([
            'provider' => $provider,
            'invoice_number' => $invoiceNumber,
            'signature_valid' => $signatureValid ? 1 : 0,
            'payload' => $payload,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function forInvoice(string $invoiceNumber, int $limit = 5): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, provider, invoice_number, signature_valid, created_at
             FROM payment_events
             WHERE invoice_number = :invoice_number
             ORDER BY id DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':invoice_number', $invoiceNumber);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
