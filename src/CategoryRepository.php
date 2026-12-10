<?php

declare(strict_types=1);

/**
 * Доступ к данным таблицы categories через PDO.
 */
final class CategoryRepository
{
    /**
     * @param PDO $pdo Подключение к SQLite, созданное в Database::connect().
     */
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Создаёт категорию.
     *
     * @param string $name Название, уже проверенное контроллером.
     *
     * @return array<string, mixed> Созданная категория.
     */
    public function create(string $name): array
    {
        $statement = $this->pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
        $statement->execute(['name' => $name]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'name' => $name,
        ];
    }

    /**
     * Возвращает все категории.
     *
     * @return array<int, array<string, mixed>> Список категорий по возрастанию id.
     */
    public function all(): array
    {
        $statement = $this->pdo->query('SELECT id, name FROM categories ORDER BY id');

        return $statement->fetchAll();
    }

    /**
     * Ищет категорию по id.
     *
     * @param int $id Идентификатор категории.
     *
     * @return array<string, mixed>|null Категория или null, если её нет.
     */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, name FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);
        $category = $statement->fetch();

        return $category === false ? null : $category;
    }

    /**
     * Удаляет категорию по id.
     *
     * @param int $id Идентификатор категории.
     *
     * @return bool true, если запись удалена; false, если её не было.
     */
    public function delete(int $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}
