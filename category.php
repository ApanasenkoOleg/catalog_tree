<?php
class Category {
    public $id;
    public $name;
    public $parent_id;
    public $children = []; // Массив дочерних категорий

    public function __construct($id, $name, $parent_id) {
        $this->id = $id;
        $this->name = $name;
        $this->parent_id = $parent_id;
    }
}