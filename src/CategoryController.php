<?php

declare(strict_types=1);

/**
 * HTTP-контроллер для эндпоинтов категорий.
 */
final class CategoryController
{
    /**
     * @param CategoryRepository $categories Слой доступа к таблице categories.
     * @param NoteRepository $notes Нужен для проверки, есть ли заметки в категории.
     */
    public function __construct(
        private CategoryRepository $categories,
        private NoteRepository $notes
    ) {
    }

    /**
     * Обрабатывает `GET /api/categories`.
     */
    public function index(): void
    {
        Response::json(['data' => $this->categories->all()]);
    }

    /**
     * Обрабатывает `POST /api/categories`.
     */
    public function store(): void
    {
        $input = Request::json();
        $name = $input['name'] ?? null;

        if (!is_string($name) || trim($name) === '') {
            Response::json(['errors' => ['name' => 'name must be a non-empty string']], 422);
        }

        $category = $this->categories->create(trim($name));
        Response::json(['data' => $category], 201);
    }

    /**
     * Обрабатывает `DELETE /api/categories/{id}`.
     *
     * @param int $id Идентификатор категории из URL.
     */
    public function destroy(int $id): void
    {
        $category = $this->categories->find($id);

        if ($category === null) {
            Response::json(['error' => 'Category not found'], 404);
        }

        if ($this->notes->existsInCategory($id)) {
            Response::json(['error' => 'Category has notes and cannot be deleted'], 409);
        }

        $this->categories->delete($id);
        Response::json(['data' => $category]);
    }
}
