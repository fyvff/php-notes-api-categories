<?php

declare(strict_types=1);

/**
 * HTTP-контроллер для эндпоинтов заметок.
 */
final class NoteController
{
    /**
     * @param NoteRepository $notes Слой доступа к таблице notes.
     * @param CategoryRepository $categories Нужен для проверки существования категории.
     */
    public function __construct(
        private NoteRepository $notes,
        private CategoryRepository $categories
    ) {
    }

    /**
     * Обрабатывает `GET /api/notes` и `GET /api/notes?category_id={id}`.
     */
    public function index(): void
    {
        if (!array_key_exists('category_id', $_GET)) {
            Response::json(['data' => $this->notes->all()]);
        }

        $categoryId = $this->parseQueryId($_GET['category_id']);

        if ($categoryId === null || $this->categories->find($categoryId) === null) {
            Response::json(
                ['errors' => ['category_id' => 'category_id must be an id of an existing category']],
                422
            );
        }

        Response::json(['data' => $this->notes->all($categoryId)]);
    }

    /**
     * Обрабатывает `POST /api/notes`.
     */
    public function store(): void
    {
        $input = Request::json();

        $title = $input['title'] ?? null;
        $text = $input['text'] ?? null;
        $categoryId = $input['category_id'] ?? null;
        $errors = [];

        if (!is_string($title) || trim($title) === '') {
            $errors['title'] = 'title must be a non-empty string';
        }

        if (!is_string($text) || trim($text) === '') {
            $errors['text'] = 'text must be a non-empty string';
        }

        if ($categoryId !== null) {
            if (!is_int($categoryId) || $categoryId <= 0) {
                $errors['category_id'] = 'category_id must be a positive integer or null';
            } elseif ($this->categories->find($categoryId) === null) {
                $errors['category_id'] = 'category does not exist';
            }
        }

        if ($errors !== []) {
            Response::json(['errors' => $errors], 422);
        }

        $note = $this->notes->create(trim($title), trim($text), $categoryId);
        Response::json(['data' => $note], 201);
    }

    /**
     * Обрабатывает `GET /api/notes/{id}`.
     *
     * @param int $id Идентификатор заметки, извлечённый из URL.
     */
    public function show(int $id): void
    {
        $note = $this->notes->find($id);

        if ($note === null) {
            Response::json(['error' => 'Note not found'], 404);
        }

        Response::json(['data' => $note]);
    }

    /**
     * Преобразует значение из строки запроса в положительное целое число.
     *
     * @param mixed $value Значение из $_GET.
     *
     * @return int|null Число или null, если значение некорректно.
     */
    private function parseQueryId(mixed $value): ?int
    {
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
            return null;
        }

        return (int) $value;
    }
}
