<?php
require_once __DIR__ . '/../model/Category.php';
require_once __DIR__ . '/../model/Product.php';
require_once __DIR__ . '/../model/Table.php';
require_once __DIR__ . '/../model/Order.php';

class MenuController
{
    public function index()
    {
        // Nhận diện bàn khi truy cập index.php?pg=menu&table=XX
        $hasTable = false;
        $currentTable = '';
        $activeOrders = [];

        if (!empty($_GET['table'])) {
            $tableObj = Table::findTableByParam($_GET['table']);

            // Kiểm tra trạng thái bàn và các đơn đặt gắn với bàn
            if ($tableObj) {
                // Lấy tất cả đơn đặt đang trong quá trình phục vụ của bàn này
                $activeOrders = Order::getActiveOrdersByTableId($tableObj['id']);
                $hasActiveOrders = !empty($activeOrders);

                // Nếu các đơn đặt gắn với bàn đã chuyển sang 'completed' (hoặc 'cancelled') -> Tự động mở lại trạng thái bàn trống ('available')
                $hasUnsettledOrders = Order::hasUnsettledOrdersByTableId($tableObj['id']);

                if (
                    !$hasActiveOrders &&
                    !$hasUnsettledOrders &&
                    $tableObj['status'] === 'occupied'
                ) {
                    Table::updateTableStatus($tableObj['id'], 'available');
                    $tableObj['status'] = 'available';
                }

                $currentTable = $tableObj['table_number'];
                $_SESSION['current_table'] = $currentTable;
                $hasTable = true;
            } else {
                // Số bàn không tồn tại trong DB -> xóa session bàn và quay về trang menu thường
                unset($_SESSION['current_table']);
                header('Location: index.php?pg=menu');
                exit;
            }
        } else {
            // Không có tiền tố ?table= -> Chế độ chỉ xem thực đơn, không hiển thị bàn và không cho đặt món
            unset($_SESSION['current_table']);
            $currentTable = '';
            $hasTable = false;
        }

        // Lấy danh sách danh mục và sản phẩm từ cơ sở dữ liệu thật
        $categories = Category::getAllCategories(true);
        $products = Product::getAllProducts(null, null, 'active');

        // Nhóm các sản phẩm theo từng danh mục
        $groupedProducts = [];
        foreach ($categories as $cat) {
            $groupedProducts[$cat['slug']] = [];
        }
        foreach ($products as $prod) {
            $slug = $prod['category_slug'] ?? 'other';
            if (!isset($groupedProducts[$slug])) {
                $groupedProducts[$slug] = [];
            }
            $groupedProducts[$slug][] = $prod;
        }

        // Truyền dữ liệu vào View
        include_once __DIR__ . '/../view/menu.php';
    }
}
