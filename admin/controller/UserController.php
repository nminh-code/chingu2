<?php
require_once __DIR__ . '/../../model/Employee.php';

class UserController
{
    /**
     * Kiểm tra quyền Admin tối cao
     */
    private function checkAdminPermission()
    {
        if (isset($_SESSION['employee']['role'])) {
            $userRole = $_SESSION['employee']['role'];
        } else {
            $userRole = '';
        }
        if ($userRole !== 'admin') {
            $_SESSION['admin_error'] = 'Chỉ Quản trị viên (Admin) mới có quyền truy cập quản lý tài khoản & phân quyền!';
            if ($userRole === 'kitchen') {
                $fallback = 'orders';
            } else {
                $fallback = 'dashboard';
            }
            header("Location: index.php?act={$fallback}");
            exit;
        }
    }

    /**
     * Danh sách tài khoản người dùng / nhân viên
     */
    public function index()
    {
        $this->checkAdminPermission();

        $employees = Employee::getAllEmployees();
        if (isset($_SESSION['admin_msg'])) {
            $msg = $_SESSION['admin_msg'];
        } else {
            $msg = '';
        }
        if (isset($_SESSION['admin_error'])) {
            $error = $_SESSION['admin_error'];
        } else {
            $error = '';
        }
        unset($_SESSION['admin_msg'], $_SESSION['admin_error']);

        include_once __DIR__ . '/../view/users/list.php';
    }

    /**
     * Thêm tài khoản mới
     */
    public function create()
    {
        $this->checkAdminPermission();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['username'])) {
                $username = trim($_POST['username']);
            } else {
                $username = trim('');
            }
            if (isset($_POST['password'])) {
                $password = trim($_POST['password']);
            } else {
                $password = trim('');
            }
            if (isset($_POST['fullname'])) {
                $fullname = trim($_POST['fullname']);
            } else {
                $fullname = trim('');
            }
            if (isset($_POST['role'])) {
                $role = trim($_POST['role']);
            } else {
                $role = trim('staff');
            }

            $validRoles = ['admin', 'staff', 'kitchen'];
            if (!in_array($role, $validRoles)) {
                $role = 'staff';
            }

            if (empty($username) || empty($password) || empty($fullname)) {
                $_SESSION['admin_error'] = 'Vui lòng điền đầy đủ tên đăng nhập, mật khẩu và họ tên!';
            } else {
                try {
                    Employee::createEmployee($username, $password, $fullname, $role);
                    $_SESSION['admin_msg'] = 'Tạo tài khoản ' . htmlspecialchars($username) . ' thành công!';
                } catch (Exception $e) {
                    $_SESSION['admin_error'] = 'Tên đăng nhập đã tồn tại hoặc có lỗi xảy ra!';
                }
            }
        }
        header('Location: index.php?act=users');
        exit;
    }

    /**
     * Xóa tài khoản
     */
    public function delete()
    {
        $this->checkAdminPermission();

        if (isset($_GET['id'])) {
            $id = intval($_GET['id']);
        } else {
            $id = intval(0);
        }
        if (isset($_SESSION['employee']['id'])) {
            $currentUserId = $_SESSION['employee']['id'];
        } else {
            $currentUserId = 0;
        }

        if ($id === $currentUserId) {
            $_SESSION['admin_error'] = 'Bạn không thể tự xóa tài khoản đang đăng nhập!';
        } elseif ($id > 0) {
            Employee::deleteEmployee($id);
            $_SESSION['admin_msg'] = 'Đã xóa tài khoản thành công!';
        }
        header('Location: index.php?act=users');
        exit;
    }

    /**
     * Trang phân quyền vai trò
     */
    public function roles()
    {
        $this->checkAdminPermission();

        $employees = Employee::getAllEmployees();
        if (isset($_SESSION['admin_msg'])) {
            $msg = $_SESSION['admin_msg'];
        } else {
            $msg = '';
        }
        if (isset($_SESSION['admin_error'])) {
            $error = $_SESSION['admin_error'];
        } else {
            $error = '';
        }
        unset($_SESSION['admin_msg'], $_SESSION['admin_error']);

        include_once __DIR__ . '/../view/users/roles.php';
    }

    /**
     * Cập nhật vai trò phân quyền
     */
    public function updateRole()
    {
        $this->checkAdminPermission();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['user_id'])) {
                $id = intval($_POST['user_id']);
            } else {
                $id = intval(0);
            }
            if (isset($_POST['role'])) {
                $role = trim($_POST['role']);
            } else {
                $role = trim('staff');
            }
            $validRoles = ['admin', 'staff', 'kitchen'];

            if ($id > 0 && in_array($role, $validRoles)) {
                Employee::updateRole($id, $role);

                // Nếu tự cập nhật chính tài khoản đang đăng nhập, đồng bộ lại quyền trong session
                if (isset($_SESSION['employee']['id'])) {
                    $currentUserId = intval($_SESSION['employee']['id']);
                } else {
                    $currentUserId = 0;
                }
                if ($id === $currentUserId) {
                    $_SESSION['employee']['role'] = $role;
                }

                $_SESSION['admin_msg'] = 'Cập nhật phân quyền vai trò thành công!';
            }
        }
        header('Location: index.php?act=roles');
        exit;
    }
}
