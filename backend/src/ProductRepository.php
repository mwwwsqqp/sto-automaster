<?php
declare(strict_types=1);

final class ProductRepository
{
    private const SELECT = 'SELECT s.id, s.name, c.name AS category, s.price, s.image, s.badge, s.specs
                            FROM services s JOIN categories c ON c.id = s.category_id';

    public function __construct(private PDO $pdo) {}

    /** @return array<int, array<string, mixed>> */
    public function all(?string $category = null, ?string $search = null, string $sort = 'default'): array
    {
        $where = [];
        $params = [];
        if ($category !== null && $category !== '') {
            $where[] = 'c.name = :category';
            $params[':category'] = $category;
        }
        if ($search !== null && trim($search) !== '') {
            $where[] = 'mb_lower(s.name) LIKE :search ESCAPE \'\\\'';
            $needle = mb_strtolower(trim($search));
            $params[':search'] = '%' . addcslashes($needle, '%_\\') . '%';
        }
        $order = match ($sort) {
            'asc'  => 's.price ASC, s.id ASC',
            'desc' => 's.price DESC, s.id ASC',
            default => 's.id ASC',
        };
        $sql = self::SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $order;
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'cast'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(self::SELECT . ' WHERE s.id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->cast($row) : null;
    }

    /** @return string[] */
    public function categories(): array
    {
        return $this->pdo->query(
            'SELECT c.name FROM categories c ORDER BY (SELECT MIN(s.id) FROM services s WHERE s.category_id = c.id)'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    private function cast(array $row): array
    {
        $row['id'] = (int) $row['id'];
        $row['price'] = (int) $row['price'];
        if ($row['badge'] === null) {
            unset($row['badge']); // як у вихідному JSON: поле лише коли є значення
        }
        return $row;
    }
}
