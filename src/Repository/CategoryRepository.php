<?php

declare(strict_types=1);

namespace Btw\Ecommerce\Repository;

use Btw\Ecommerce\Support\Str;
use PDO;

final class CategoryRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function all(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, slug FROM categories ORDER BY name ASC');

        return $stmt === false ? [] : $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, slug FROM categories WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, slug FROM categories WHERE slug = :slug');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * Return the category id for the given name, creating it when missing.
     */
    public function firstOrCreate(string $name): int
    {
        $name = trim($name);
        $slug = Str::slug($name, 110);
        if ($slug === '') {
            $slug = 'kategori';
        }

        $existing = $this->findBySlug($slug);
        if ($existing !== null) {
            return (int) $existing['id'];
        }

        $stmt = $this->pdo->prepare('INSERT INTO categories (name, slug, created_at) VALUES (:name, :slug, :created_at)');
        $stmt->execute([
            'name' => mb_substr($name, 0, 100),
            'slug' => $slug,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
