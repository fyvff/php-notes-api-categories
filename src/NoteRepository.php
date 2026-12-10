<?php

declare(strict_types=1);

/**
 * Доступ к данным таблицы notes через PDO.
 */
final class NoteRepository
{
    /**
     * Принимает подключение к БД для выполнения SQL-запросов.
     *
     * @param PDO $pdo Подключение к SQLite, созданное в Database::connect().
     */
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Возвращает список заметок, при необходимости только одной категории.
     *
     * @param int|null $categoryId Идентификатор категории для фильтра или null для всех заметок.
     *
     * @return array<int, array<string, mixed>> Список заметок от новых к старым.
     */
    public function all(?int $categoryId = null): array
    {
        if ($categoryId === null) {
            $statement = $this->pdo->query(
                'SELECT id, title, text, category_id, created_at FROM notes ORDER BY id DESC'
            );

            return $statement->fetchAll();
        }

        $statement = $this->pdo->prepare(
            'SELECT id, title, text, category_id, created_at FROM notes
            WHERE category_id = :category_id ORDER BY id DESC'
        );
        $statement->execute(['category_id' => $categoryId]);

        return $statement->fetchAll();
    }

    /**
     * Создаёт новую заметку в БД.
     *
     * @param string $title Заголовок заметки, уже проверенный контроллером.
     * @param string $text Текст заметки, уже проверенный контроллером.
     * @param int|null $categoryId Идентификатор существующей категории или null.
     *
     * @return array<string, mixed> Созданная заметка.
     */
    public function create(string $title, string $text, ?int $categoryId = null): array
    {
        $createdAt = date(DATE_ATOM);
        $statement = $this->pdo->prepare(
            'INSERT INTO notes (title, text, category_id, created_at)
            VALUES (:title, :text, :category_id, :created_at)'
        );
        $statement->execute([
            'title' => $title,
            'text' => $text,
            'category_id' => $categoryId,
            'created_at' => $createdAt,
        ]);

        return [
            'id' => (int) $this->pdo->lastInsertId(),
            'title' => $title,
            'text' => $text,
            'category_id' => $categoryId,
            'created_at' => $createdAt,
        ];
    }

    /**
     * Ищет одну заметку по id.
     *
     * @param int $id Идентификатор заметки из URL.
     *
     * @return array<string, mixed>|null Массив с заметкой или null, если записи нет.
     */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, title, text, category_id, created_at FROM notes WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $note = $statement->fetch();

        return $note === false ? null : $note;
    }

    /**
     * Проверяет, есть ли заметки в категории.
     *
     * @param int $categoryId Идентификатор категории.
     *
     * @return bool true, если в категории есть хотя бы одна заметка.
     */
    public function existsInCategory(int $categoryId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM notes WHERE category_id = :category_id LIMIT 1'
        );
        $statement->execute(['category_id' => $categoryId]);

        return $statement->fetchColumn() !== false;
    }
}
