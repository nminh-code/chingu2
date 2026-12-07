<?php
require_once __DIR__ . '/../../model/Category.php';

class CategoryController
{
    // Danh sach danh muc
    public function index()
    {
        $categories = Category::getCategoryWithProductCount();
        $msg = $_SESSION['admin_msg'] ?? '';
        unset($_SESSION['admin_msg']);
        include_once __DIR__ . '/../view/categories/list.php';
    }

    // Hien thi form them danh muc
    public function create()
    {
        include_once __DIR__ . '/../view/categories/create.php';
    }

    // Xu ly them danh muc
    public function store()
    {
        $name = trim($_POST['name']);
        $slug = trim($_POST['slug']);
        $status = $_POST['status'];

        Category::insertCategory($name, $slug, $status);
        $_SESSION['admin_msg'] = 'Đã thêm danh mục mới thành công!';
        header('Location: index.php?act=categories');
        exit;
    }

    // Hien thi form sua danh muc
    public function edit()
    {
        $id = intval($_GET['id'] ?? 0);
        $category = Category::getCategoryById($id);
        include_once __DIR__ . '/../view/categories/edit.php';
    }

    // Xu ly cap nhat danh muc
    public function update()
    {
        $id = intval($_GET['id'] ?? 0);
        $name = trim($_POST['name']);
        $slug = trim($_POST['slug']);
        $status = $_POST['status'];

        Category::updateCategory($id, $name, $slug, $status);
        $_SESSION['admin_msg'] = 'Đã cập nhật danh mục thành công!';
        header('Location: index.php?act=categories');
        exit;
    }

    // Xoa danh muc
    public function delete()
    {
        $id = intval($_GET['id'] ?? 0);
        Category::deleteCategory($id);
        $_SESSION['admin_msg'] = 'Đã xóa danh mục thành công!';
        header('Location: index.php?act=categories');
        exit;
    }
}
