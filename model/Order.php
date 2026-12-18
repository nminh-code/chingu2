<?php
require_once __DIR__ . '/pdo.php';

class Order
{
    // Định dạng mã đơn đặt hiển thị (CG-01, CG-02, ...)
    public static function formatOrderCode($id)
    {
        return 'CG-' . str_pad($id, 2, '0', STR_PAD_LEFT);
    }

    // Lấy mã đơn đặt để hiển thị (ưu tiên order_code trong DB)
    public static function getDisplayCode($order)
    {
        if (!empty($order['order_code'])) {
            return $order['order_code'];
        }
        return self::formatOrderCode($order['id'] ?? 0);
    }

    // Tạo mã đơn đặt tiếp theo bắt đầu từ CG-01
    public static function generateNextOrderCode()
    {
        $sql = "SELECT order_code FROM orders WHERE order_code REGEXP '^CG-[0-9]+$'";
        $rows = pdo_query($sql);
        $maxNum = 0;
        foreach ($rows as $row) {
            $num = intval(substr($row['order_code'], 3));
            if ($num > $maxNum) {
                $maxNum = $num;
            }
        }
        return self::formatOrderCode($maxNum + 1);
    }
    // Tạo mới đơn đặt món
    public static function createOrder($orderCode, $tableId, $userId, $customerName, $customerPhone, $totalAmount, $note, $paymentMethod = 'cash', $paymentStatus = 'unpaid', $status = 'pending')
    {
        $sql = "INSERT INTO orders (order_code, table_id, user_id, customer_name, customer_phone, total_amount, note, payment_method, payment_status, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        return pdo_execute_return_id($sql, $orderCode, $tableId, $userId, $customerName, $customerPhone, $totalAmount, $note, $paymentMethod, $paymentStatus, $status);
    }

    // Thêm chi tiết món ăn vào đơn đặt
    public static function addOrderDetail($orderId, $productId, $productName, $price, $quantity, $subtotal, $note = '')
    {
        $sql = "INSERT INTO order_details (order_id, product_id, product_name, price, quantity, subtotal, note) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        return pdo_execute_return_id($sql, $orderId, $productId, $productName, $price, $quantity, $subtotal, $note);
    }

    // Lấy danh sách tất cả đơn đặt (có thể lọc theo trạng thái, ngày)
    public static function getAllOrders($status = null, $keyword = null)
    {
        $sql = "SELECT o.*, t.table_number 
                FROM orders o 
                LEFT JOIN tables t ON o.table_id = t.id 
                WHERE 1 = 1";
        $params = [];

        if (!empty($status)) {
            $sql .= " AND o.status = ?";
            $params[] = $status;
        }

        if (!empty($keyword)) {
            $sql .= " AND (o.order_code LIKE ? OR o.customer_name LIKE ? OR t.table_number LIKE ?)";
            $search = "%{$keyword}%";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        $sql .= " ORDER BY o.id DESC";

        if (!empty($params)) {
            return pdo_query($sql, ...$params);
        }
        return pdo_query($sql);
    }
    // Lấy danh sách đơn đặt dành riêng cho Bếp
    public static function getKitchenOrders()
    {
        $sql = "SELECT o.*, t.table_number
            FROM orders o
            LEFT JOIN tables t ON o.table_id = t.id
            WHERE o.status IN ('preparing', 'completed')
           ORDER BY 
    CASE 
        WHEN o.status = 'preparing' THEN 1
        ELSE 2
    END,
    o.created_at ASC,
    o.id ASC";

        return pdo_query($sql);
    }
    // Lấy thông tin 1 đơn đặt theo ID
    public static function getOrderById($id)
    {
        $sql = "SELECT o.*, t.table_number 
                FROM orders o 
                LEFT JOIN tables t ON o.table_id = t.id 
                WHERE o.id = ?";
        return pdo_query_one($sql, $id);
    }

    // Lấy danh sách đơn đặt đang phục vụ của 1 bàn
    public static function getActiveOrdersByTableId($tableId)
    {
        $sql = "SELECT id, order_code, status, total_amount, created_at
                FROM orders
                WHERE table_id = ? AND status NOT IN ('completed', 'cancelled')
                ORDER BY id DESC";
        return pdo_query($sql, $tableId);
    }

    // Bàn còn đơn cần xử lý hoặc chưa thu tiền thì chưa được mở lại.
    public static function hasUnsettledOrdersByTableId($tableId)
    {
        $sql = "SELECT COUNT(*)
                FROM orders
                WHERE table_id = ?
                  AND status <> 'cancelled'
                  AND (status <> 'completed' OR payment_status <> 'paid')";

        return (int)pdo_query_value($sql, $tableId) > 0;
    }

    // Chỉ mở bàn khi mọi đơn của lượt khách đã hoàn tất và thanh toán.
    public static function refreshTableAvailability($tableId)
    {
        if (empty($tableId) || self::hasUnsettledOrdersByTableId($tableId)) {
            return false;
        }

        require_once __DIR__ . '/Table.php';
        return Table::updateTableStatus($tableId, 'available');
    }

    // Lấy thông tin 1 đơn đặt theo Mã đơn (Order Code)
    public static function getOrderByCode($orderCode)
    {
        $sql = "SELECT o.*, t.table_number 
                FROM orders o 
                LEFT JOIN tables t ON o.table_id = t.id 
                WHERE o.order_code = ?";
        return pdo_query_one($sql, $orderCode);
    }

    // Lấy danh sách chi tiết các món của 1 đơn đặt
    public static function getOrderDetails($orderId)
    {
        $sql = "SELECT od.*, p.image, p.korean_name 
                FROM order_details od 
                LEFT JOIN products p ON od.product_id = p.id 
                WHERE od.order_id = ? 
                ORDER BY od.id ASC";
        return pdo_query($sql, $orderId);
    }

    // Gom các món chưa thanh toán của một bàn để in bill tổng.
    public static function getTableBillItems($tableId)
    {
        $sql = "SELECT
                    od.product_name,
                    od.price,
                    COALESCE(od.note, '') AS note,
                    SUM(od.quantity) AS quantity,
                    SUM(od.subtotal) AS subtotal
                FROM order_details od
                JOIN orders o ON o.id = od.order_id
                WHERE o.table_id = ?
                  AND o.payment_status = 'unpaid'
                  AND o.status <> 'cancelled'
                GROUP BY
                    od.product_id, od.product_name,
                    od.price, COALESCE(od.note, '')
                ORDER BY MIN(od.id)";

        return pdo_query($sql, $tableId);
    }

    // Cập nhật trạng thái đơn đặt ('pending', 'preparing', 'served', 'completed', 'cancelled')

    public static function updateOrderStatus($id, $status)
    {

        // Lấy đơn đặt hiện tại
        $order = self::getOrderById($id);

        if (!$order) {
            return false;
        }

        // Quy trình chuyển trạng thái một chiều
        $currentStatus = $order['status'];
        $userRole = $_SESSION['employee']['role'] ?? 'staff';

        // Quyền chuyển trạng thái theo vai trò
        if ($userRole === 'kitchen') {
            $allowedTransitions = [
                'preparing' => ['served']
            ];
        } else {
            $allowedTransitions = [
                'pending' => ['preparing', 'cancelled'],
                'preparing' => ['served', 'cancelled'],
                'served' => ['completed', 'cancelled']
            ];
        }

        // Kiểm tra trạng thái chuyển tiếp
        if (
            !isset($allowedTransitions[$currentStatus]) ||
            !in_array($status, $allowedTransitions[$currentStatus])
        ) {
            return false;
        }

        $sql = "UPDATE orders SET status = ? WHERE id = ?";
        $res = pdo_execute($sql, $status, $id);

        // Hoàn tất/hủy đơn chỉ mở bàn nếu lượt khách không còn đơn chưa thu.
        if ($res && in_array($status, ['completed', 'cancelled'], true)) {
            self::refreshTableAvailability($order['table_id'] ?? null);
        }

        return $res;
    }


    // Cập nhật trạng thái thanh toán ('unpaid', 'paid')

    public static function updatePaymentStatus($id, $paymentStatus, $paymentMethod = null)
    {

        $order = self::getOrderById($id);

        if (!$order) {
            return false;
        }

        // Chỉ cho phép chuyển từ unpaid sang paid
        if (
            $order['payment_status'] !== 'unpaid' ||
            $paymentStatus !== 'paid' ||
            !in_array($paymentMethod, ['cash', 'bank']) ||
            $order['status'] === 'cancelled'
        ) {
            return false;
        }

        $sql = "UPDATE orders
            SET payment_status = ?, payment_method = ?
            WHERE id = ?";

        $result = pdo_execute(
            $sql,
            $paymentStatus,
            $paymentMethod,
            $id
        );

        if ($result) {
            self::refreshTableAvailability($order['table_id'] ?? null);
        }

        return $result;
    }


    // Lấy thống kê tổng quan doanh thu và số lượng đơn
    public static function getOrderStatistics()
    {
        $sql = "SELECT 
                    COUNT(*) AS total_orders,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_orders,
                    SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) AS preparing_orders,
                    SUM(CASE WHEN status = 'served' THEN 1 ELSE 0 END) AS served_orders,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_orders,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_orders,
                    SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END) AS total_revenue
                FROM orders";
        return pdo_query_one($sql);
    }

    // Xóa đơn đặt và toàn bộ chi tiết món của đơn
    public static function deleteOrder($id)
    {
        $sqlDetails = "DELETE FROM order_details WHERE order_id = ?";
        pdo_execute($sqlDetails, $id);

        $sqlOrder = "DELETE FROM orders WHERE id = ?";
        return pdo_execute($sqlOrder, $id);
    }
}
