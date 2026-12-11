<?php
require_once __DIR__ . '/../../model/Order.php';
require_once __DIR__ . '/../../model/Table.php';

class OrderController
{
    /**
     * Danh sách đơn hàng
     */
    public function index()
    {
        $userRole = $_SESSION['employee']['role'] ?? 'staff';

        $status = $_GET['status'] ?? null;
        $keyword = trim($_GET['keyword'] ?? '');

        if ($userRole === 'kitchen') {
            $orders = Order::getKitchenOrders();
        } else {
            $orders = Order::getAllOrders($status, $keyword);
        }

        $stats = Order::getOrderStatistics();

        // Số đơn đang được Bếp xử lý
        if (isset($stats['preparing_orders'])) {
            $kitchenOrderCount = intval($stats['preparing_orders']);
        } else {
            $kitchenOrderCount = 0;
        }
        $msg = $_SESSION['admin_msg'] ?? '';
        unset($_SESSION['admin_msg']);

        include_once __DIR__ . '/../view/orders/list.php';
    }

    /**
     * Xem chi tiết đơn hàng
     */
    public function detail()
    {
        $id = intval($_GET['id'] ?? 0);
        $userRole = $_SESSION['employee']['role'] ?? 'staff';

        $order = Order::getOrderById($id);

        if (!$order) {
            header('Location: index.php?act=orders');
            exit;
        }

        // Bếp chỉ được xem đơn đang nấu hoặc đã hoàn thành
        if (
            $userRole === 'kitchen' &&
            !in_array($order['status'], ['preparing', 'completed'])
        ) {
            $_SESSION['admin_error'] = 'Bếp không có quyền xem đơn hàng này!';
            header('Location: index.php?act=orders');
            exit;
        }

        $orderDetails = Order::getOrderDetails($id);

        $stats = Order::getOrderStatistics();
        if (isset($stats['preparing_orders'])) {
            // Có dữ liệu thì chuyển thành số nguyên
            $kitchenOrderCount = intval($stats['preparing_orders']);
        } else {
            // Không có dữ liệu hoặc giá trị là null thì lấy 0
            $kitchenOrderCount = 0;
        }
        include_once __DIR__ . '/../view/orders/detail.php';
    }

    /**
     * Cập nhật trạng thái đơn (Xác nhận đơn, Bếp chuẩn bị, Đã phục vụ, Hoàn tất, Hủy)
     */

    public function updateStatus()
    {
        $id = intval($_GET['id'] ?? 0);
        $status = $_GET['status'] ?? '';
        $userRole = $_SESSION['employee']['role'] ?? 'staff';

        $order = Order::getOrderById($id);

        if (!$order) {
            $_SESSION['admin_error'] = 'Không tìm thấy đơn hàng!';
            header('Location: index.php?act=orders');
            exit;
        }

        // Các trạng thái được phép chuyển tiếp
        $currentStatus = $order['status'];

        // Quyền chuyển trạng thái theo vai trò
        if ($userRole === 'kitchen') {
            $allowedTransitions = [
                'preparing' => ['completed']
            ];
        } else {
            $allowedTransitions = [
                'pending' => ['preparing', 'cancelled'],
                'preparing' => ['served', 'cancelled'],
                'served' => ['completed', 'cancelled']
            ];
        }


        // Kiểm tra trạng thái hiện tại có được chuyển tiếp không
        if (
            !isset($allowedTransitions[$currentStatus]) ||
            !in_array($status, $allowedTransitions[$currentStatus])
        ) {
            $_SESSION['admin_error'] = 'Không thể quay lại hoặc bỏ qua trạng thái đơn hàng!';
            header('Location: index.php?act=orders');
            exit;
        }

        // Bộ phận bếp không được hoàn tất đơn

        $result = Order::updateOrderStatus($id, $status);

        if ($result) {
            $_SESSION['admin_msg'] = 'Đã cập nhật trạng thái đơn hàng thành công!';
        } else {
            $_SESSION['admin_error'] = 'Không thể cập nhật trạng thái đơn hàng!';
        }

        if (isset($_GET['redirect'])) {
            $redirect = $_GET['redirect'];
        } else {
            $redirect = 'orders';
        }

        if ($redirect === 'detail') {
            header('Location: index.php?act=order-detail&id=' . $id);
        } else {
            header('Location: index.php?act=orders');
        }

        exit;
    }


    /**
     * Ghi nhận thanh toán (Tiền mặt hoặc Chuyển khoản)
     */

    public function updatePayment()
    {
        $userRole = $_SESSION['employee']['role'] ?? 'staff';

        if ($userRole === 'kitchen') {
            $_SESSION['admin_error'] = 'Bộ phận Bếp không có quyền ghi nhận thanh toán!';
            header('Location: index.php?act=orders');
            exit;
        }

        $id = intval($_GET['id'] ?? 0);
        $paymentStatus = $_GET['pay_status'] ?? '';
        $paymentMethod = $_GET['method'] ?? '';

        $order = Order::getOrderById($id);

        if (!$order) {
            $_SESSION['admin_error'] = 'Không tìm thấy đơn hàng!';
            header('Location: index.php?act=orders');
            exit;
        }

        if (
            $paymentStatus !== 'paid' ||
            !in_array($paymentMethod, ['cash', 'bank']) ||
            $order['payment_status'] === 'paid' ||
            $order['status'] === 'cancelled'
        ) {
            $_SESSION['admin_error'] = 'Không thể cập nhật trạng thái thanh toán này!';
            header('Location: index.php?act=orders');
            exit;
        }

        $result = Order::updatePaymentStatus(
            $id,
            $paymentStatus,
            $paymentMethod
        );

        if ($result) {
            $_SESSION['admin_msg'] = 'Đã ghi nhận thanh toán thành công!';
        } else {
            $_SESSION['admin_error'] = 'Không thể ghi nhận thanh toán!';
        }

        header('Location: index.php?act=orders');
        exit;
    }


    /**
     * Xóa đơn hàng hoàn toàn khỏi hệ thống
     */
    public function delete()
    {
        $userRole = $_SESSION['employee']['role'] ?? 'staff';
        if ($userRole !== 'admin') {
            $_SESSION['admin_error'] = 'Chỉ Quản trị viên (Admin) mới có quyền xóa đơn hàng!';
            header('Location: index.php?act=orders');
            exit;
        }

        $id = intval($_GET['id'] ?? 0);
        if ($id > 0) {
            $order = Order::getOrderById($id);
            if ($order && !empty($order['table_id']) && $order['status'] !== 'completed' && $order['status'] !== 'cancelled') {
                Table::updateTableStatus($order['table_id'], 'available');
            }
            Order::deleteOrder($id);
            $_SESSION['admin_msg'] = 'Đã xóa vĩnh viễn đơn hàng ' . Order::formatOrderCode($order['id'] ?? $id) . ' thành công!';
        }
        header('Location: index.php?act=orders');
        exit;
    }
}
