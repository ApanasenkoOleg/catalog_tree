<?php
require_once 'database.php';
require_once 'category.php';

class CategoryService {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    /**
     * Получает дерево категорий до максимальной глубины.
     * @param int|null $parentId Родительский ID (null для корня)
     * @param int $currentDepth Текущая глубина
     * @param int $maxDepth Максимальная глубина (по умолчанию 3)
     * @return array Массив объектов Category
     */
    public function getTree($parentId = null, $currentDepth = 1, $maxDepth = 3) {
        if ($currentDepth > $maxDepth) {
            return [];
        }

        $query = "SELECT id, name, parent_id FROM categories WHERE parent_id " .
                 ($parentId === null ? "IS NULL" : "= :parent_id") . " ORDER BY name";
        $stmt = $this->pdo->prepare($query);
        if ($parentId !== null) {
            $stmt->bindParam(':parent_id', $parentId, PDO::PARAM_INT);
        }
        $stmt->execute();

        $tree = [];
        while ($row = $stmt->fetch()) {
            $category = new Category($row['id'], $row['name'], $row['parent_id']);
            $category->children = $this->getTree($category->id, $currentDepth + 1, $maxDepth);
            $tree[] = $category;
        }
        return $tree;
    }

    /**
     * Добавляет категорию.
     * @param string $name Имя категории
     * @param int|null $parentId Родительский ID
     * @return bool Успех
     */
    public function addCategory($name, $parentId = null) {
        if (empty(trim($name))) {
            return false;
        }
        $query = "INSERT INTO categories (name, parent_id) VALUES (:name, :parent_id)";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindParam(':name', $name, PDO::PARAM_STR);
        $stmt->bindParam(':parent_id', $parentId, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Удаляет категорию и её поддерево.
     * @param int $id ID категории
     * @return bool Успех
     */
    public function deleteCategory($id) {
        $query = "DELETE FROM categories WHERE id = :id";
        $stmt = $this->pdo->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Получает все категории в плоском списке для select (с отступами для иерархии).
     * @return array Ассоциативный массив [id => formatted_name]
     */
    public function getAllCategoriesFlat() {
        $tree = $this->getTree(null, 1, 3); // Ограничено 3 уровнями
        $flat = [];
        $this->flattenTree($tree, $flat, 0);
        return $flat;
    }

    private function flattenTree($categories, &$flat, $depth) {
        foreach ($categories as $cat) {
            $formattedName = str_repeat('— ', $depth) . htmlspecialchars($cat->name);
            $flat[$cat->id] = $formattedName;
            $this->flattenTree($cat->children, $flat, $depth + 1);
        }
    }
}