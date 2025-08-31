<?php
require_once 'category_service.php';
$service = new CategoryService();
$tree = $service->getTree();
$flatCategories = $service->getAllCategoriesFlat();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $name = trim($_POST['name'] ?? '');
        $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        if ($service->addCategory($name, $parentId)) {
            $message = json_encode(['status' => 'success', 'message' => 'Категория добавлена']);
        } else {
            $message = json_encode(['status' => 'error', 'message' => 'Ошибка добавления. Имя не может быть пустым.']);
        }
        header('Content-Type: application/json');
        echo $message;
        exit;
    } elseif ($_POST['action'] === 'delete') {
        $id = (int)$_POST['id'];
        if ($service->deleteCategory($id)) {
            $message = json_encode(['status' => 'success', 'message' => 'Категория и поддерево удалены']);
        } else {
            $message = json_encode(['status' => 'error', 'message' => 'Ошибка удаления']);
        }
        header('Content-Type: application/json');
        echo $message;
        exit;
    }
}

function renderTreeAccordion($categories, $depth = 1) {
    if (empty($categories)) return '';
    $html = '';
    foreach ($categories as $index => $cat) {
        $itemId = 'item' . $cat->id;
        $collapseId = 'collapse' . $cat->id;
        $hasChildren = !empty($cat->children);
        $html .= '<div class="accordion-item">';
        $html .= '<h2 class="accordion-header" id="' . $itemId . '">';
        $html .= '<button class="accordion-button ' . ($depth > 1 ? 'collapsed' : '') . '" type="button" data-bs-toggle="collapse" data-bs-target="#' . $collapseId . '" aria-expanded="' . ($depth == 1 ? 'true' : 'false') . '" aria-controls="' . $collapseId . '">';
        $html .= '<i class="fas fa-folder me-2"></i> ' . htmlspecialchars($cat->name) . ' (Уровень ' . $depth . ')';
        $html .= '</button>';
        $html .= '</h2>';
        if ($hasChildren) {
            $html .= '<div id="' . $collapseId . '" class="accordion-collapse collapse ' . ($depth == 1 ? 'show' : '') . '" aria-labelledby="' . $itemId . '">';
            $html .= '<div class="accordion-body">';
            $html .= renderTreeAccordion($cat->children, $depth + 1);
            $html .= '</div>';
            $html .= '</div>';
        }
        $html .= '</div>';
    }
    return $html;
}

function renderParentOptions($categories, $depth = 0, $excludeId = null) {
    $html = '';
    foreach ($categories as $cat) {
        if ($cat->id !== $excludeId) {
            $html .= '<option value="' . $cat->id . '">' . str_repeat('— ', $depth) . htmlspecialchars($cat->name) . '</option>';
            $html .= renderParentOptions($cat->children, $depth + 1, $excludeId);
        }
    }
    return $html;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Дерево каталогов</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="container mt-4">
    <h1>Дерево каталогов</h1>
    <button class="btn btn-primary mb-4" data-bs-toggle="modal" data-bs-target="#addModal">Добавить узел</button>
    <button class="btn btn-danger mb-4" data-bs-toggle="modal" data-bs-target="#deleteModal">Удалить узел</button>
    <div id="message"></div>
    <div class="accordion category-tree" id="treeAccordion">
        <?= renderTreeAccordion($tree) ?>
    </div>


    <!-- Модальное окно для добавления -->
    <div class="modal fade" id="addModal" tabindex="-1" aria-labelledby="addModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addModalLabel">Добавить категорию</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    <form id="addForm" method="post">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label for="add_name" class="form-label">Имя категории:</label>
                            <input type="text" id="add_name" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label for="add_parent_id" class="form-label">Родительская категория:</label>
                            <select id="add_parent_id" name="parent_id" class="form-select">
                                <option value="">Корневая (Уровень 1)</option>
                                <?= renderParentOptions($tree) ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Добавить</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Модальное окно для удаления -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteModalLabel">Удалить категорию</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Закрыть"></button>
                </div>
                <div class="modal-body">
                    <p>Выберите узел, который хотите удалить (и его поддерево):</p>
                    <form id="deleteForm" method="post">
                        <input type="hidden" name="action" value="delete">
                        <div class="mb-3">
                            <label for="delete_id" class="form-label">Узел:</label>
                            <select id="delete_id" name="id" class="form-select" required>
                                <option value="">Выберите...</option>
                                <?php foreach ($flatCategories as $id => $name): ?>
                                    <option value="<?= $id ?>"><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-danger">Удалить</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // AJAX для добавления категории
        document.getElementById('addForm').addEventListener('submit', function(e) {
            e.preventDefault();
            if (!confirm('Добавить категорию?')) return;

            const formData = new FormData(this);
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const messageDiv = document.getElementById('message');
                messageDiv.innerHTML = `<p class="${data.status}">${data.message}</p>`;
                if (data.status === 'success') {
                    fetchTree();
                    document.getElementById('addModal').querySelector('.btn-close').click();
                    document.getElementById('addForm').reset();
                }
            })
            .catch(error => {
                document.getElementById('message').innerHTML = '<p class="error">Ошибка: ' + error.message + '</p>';
            });
        });

        // AJAX для удаления категории
        document.getElementById('deleteForm').addEventListener('submit', function(e) {
            e.preventDefault();
            if (!confirm('Удалить выбранную категорию и её поддерево?')) return;

            const formData = new FormData(this);
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                const messageDiv = document.getElementById('message');
                messageDiv.innerHTML = `<p class="${data.status}">${data.message}</p>`;
                if (data.status === 'success') {
                    fetchTree();
                    document.getElementById('deleteModal').querySelector('.btn-close').click();
                    document.getElementById('deleteForm').reset();
                }
            })
            .catch(error => {
                document.getElementById('message').innerHTML = '<p class="error">Ошибка: ' + error.message + '</p>';
            });
        });

        // Функция для обновления дерева и dropdown
        function fetchTree() {
            fetch('')
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    // Обновляем accordion
                    const newAccordion = doc.querySelector('#treeAccordion').innerHTML;
                    document.getElementById('treeAccordion').innerHTML = newAccordion;
                    // Обновляем dropdown для добавления
                    const newAddOptions = doc.querySelector('#add_parent_id').innerHTML;
                    document.getElementById('add_parent_id').innerHTML = newAddOptions;
                    // Обновляем dropdown для удаления
                    const newDeleteOptions = doc.querySelector('#delete_id').innerHTML;
                    document.getElementById('delete_id').innerHTML = newDeleteOptions;
                });
        }
    </script>
</body>
</html>