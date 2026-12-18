<?php
require_once __DIR__ . '/../model/Table.php';
require_once __DIR__ . '/../model/Order.php';
require_once __DIR__ . '/../model/Product.php';

class OrderController
{
    // Hiển thị trang xác nhận giỏ hàng & thanh toán
    public function index()
    {
        // Lấy danh sách bàn ăn
        $tables = Table::getAllTables();

        // Nhận diện bàn khi truy cập ?pg=order&table=XX hoặc lấy từ session
        if (isset($_GET['table'])) {
            $tableObj = Table::findTableByParam($_GET['table']);
            if ($tableObj) {
                $_SESSION['current_table'] = $tableObj['table_number'];
            } else {
                // Số bàn không tồn tại trong DB -> quay về trang menu thường
                unset($_SESSION['current_table']);
                header('Location: index.php?pg=menu');
                exit;
            }
        }
        $currentTable = $_SESSION['current_table'] ?? '';

        // Lấy các đơn đặt đang phục vụ tại bàn để hiển thị trên nhãn header
        $activeOrders = [];
        if (!empty($currentTable)) {
            $headerTableObj = Table::getTableByNumber($currentTable);
            if ($headerTableObj) {
                $activeOrders = Order::getActiveOrdersByTableId($headerTableObj['id']);
            }
        }

        // Nếu người dùng chủ động đặt món mới (từ menu sang với tham số ?new=1), dọn session đơn cũ
        if (isset($_GET['new'])) {
            unset($_SESSION['last_order']);
        }

        // Kiểm tra xem có đơn đặt vừa tạo gần đây lưu trong session hay không (để reload trang không bị mất)
        $lastOrder = null;
        if (!empty($_SESSION['last_order'])) {
            $lastOrder = $_SESSION['last_order'];
            if (!empty($lastOrder['order_code'])) {
                $dbOrder = Order::getOrderByCode($lastOrder['order_code']);
                // Chỉ giữ lại nếu đơn đặt thực sự tồn tại trong DB và đang trong quá trình phục vụ
                if ($dbOrder && in_array($dbOrder['status'], ['pending', 'processing', 'delivering'])) {
                    $details = Order::getOrderDetails($dbOrder['id']);
                    $lastOrder['order_id'] = $dbOrder['id'];
                    $lastOrder['order_code'] = $dbOrder['order_code'];
                    $lastOrder['customer_name'] = $dbOrder['customer_name'];
                    $lastOrder['table_number'] = $dbOrder['table_number'];
                    $lastOrder['note'] = $dbOrder['note'];
                    $lastOrder['payment_method'] = $dbOrder['payment_method'];
                    $lastOrder['total_amount'] = $dbOrder['total_amount'];
                    if (!empty($details)) {
                        $lastOrder['items'] = $details;
                    }
                } else {
                    unset($_SESSION['last_order']);
                    $lastOrder = null;
                }
            } else {
                unset($_SESSION['last_order']);
                $lastOrder = null;
            }
        }

        $selectedTable = $currentTable;
        $orderError = $_SESSION['order_error'] ?? '';
        unset($_SESSION['order_error']);

        include_once __DIR__ . '/../view/order.php';
    }

    // Lưu đơn đặt món từ khách hàng bằng form POST
    public function submit()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?pg=order');
            exit;
        }

        $customerName = trim($_POST['customer_name'] ?? '');
        $note = trim($_POST['note'] ?? '');
        $paymentMethod = trim($_POST['payment_method'] ?? 'cash');
        $tableNumber = trim($_POST['table_number'] ?? ($_SESSION['current_table'] ?? ''));
        $cartItems = $_POST['items'] ?? [];

        if (empty($cartItems)) {
            $_SESSION['order_error'] = 'Giỏ hàng của bạn đang trống!';
            header('Location: index.php?pg=order');
            exit;
        }

        // Tìm ID bàn nếu có số bàn
        $tableId = null;
        if (!empty($tableNumber)) {
            $tableObj = Table::getTableByNumber($tableNumber);
            if (!$tableObj && is_numeric($tableNumber)) {
                $tableObj = Table::getTableById($tableNumber);
            }
            if ($tableObj) {
                if ($tableObj) {
                    $tableId = $tableObj['id'];
                }
                $tableId = $tableObj['id'];
            }
        }

        $productVariants = require __DIR__ . '/../config/product_variants.php';

        // Kiểm tra phần ăn và lấy giá từ cấu hình/database trước khi lưu đơn.
        try {
            if (!is_array($cartItems)) {
                throw new Exception('Giỏ hàng không hợp lệ.');
            }

            $totalAmount = 0;

            foreach ($cartItems as $index => $item) {
                if (!is_array($item)) {
                    throw new Exception('Món ăn không hợp lệ.');
                }

                $productId = (int)($item['product_id'] ?? 0);
                if ($productId <= 0) {
                    $productId = (int)($item['id'] ?? 0);
                }
                $product = Product::getProductById($productId);

                if (!$product || $product['status'] !== 'active') {
                    throw new Exception('Có món đã ngừng bán. Vui lòng chọn lại.');
                }

                $options = $productVariants[$productId] ?? [];
                $variant = trim((string)($item['variant'] ?? ''));

                if (
                    ($options && !isset($options[$variant])) ||
                    (!$options && $variant !== '')
                ) {
                    throw new Exception(
                        'Vui lòng chọn lại biến thể của ' . $product['name']
                    );
                }

                $name = $product['name'];
                $price = (float)$product['price'];

                if ($options) {
                    $name .= ' — ' . $variant;
                    $price = $options[$variant];
                }

                $qty = max(1, (int)($item['qty'] ?? 1));

                // Tên kèm phần ăn sẽ hiển thị trong chi tiết đơn của admin.
                $cartItems[$index] = [
                    'id' => (int)$product['id'],
                    'name' => $name,
                    'price' => $price,
                    'qty' => $qty,
                    'note' => $item['note'] ?? ''
                ];

                $totalAmount += $price * $qty;
            }
        } catch (Exception $e) {
            $_SESSION['order_error'] = $e->getMessage();
            header('Location: index.php?pg=order');
            exit;
        }

        // Tạo mã đơn đặt tuần tự dạng CG-01, CG-02...
        $orderCode = Order::generateNextOrderCode();

        try {
            // Tạo đơn đặt
            $orderId = Order::createOrder(
                $orderCode,
                $tableId,
                null,
                $customerName,
                null,
                $totalAmount,
                $note,
                $paymentMethod,
                'unpaid',
                'pending'
            );

            // Thêm từng món vào chi tiết đơn đặt
            foreach ($cartItems as $item) {
                $name = $item['name'] ?? 'Món ăn';
                $price = floatval($item['price'] ?? 0);
                $qty = max(1, intval($item['qty'] ?? 1));
                $subtotal = $price * $qty;
                $itemNote = $item['note'] ?? '';
                $productId = intval($item['id'] ?? 0);

                // Nếu không có ID sản phẩm thì tìm theo tên
                if ($productId <= 0) {
                    $allProds = Product::getAllProducts();
                    foreach ($allProds as $p) {
                        if (trim(strtolower($p['name'])) === trim(strtolower($name))) {
                            $productId = $p['id'];
                            break;
                        }
                    }
                }
                if ($productId <= 0) {
                    $productId = 1;
                }

                Order::addOrderDetail($orderId, $productId, $name, $price, $qty, $subtotal, $itemNote);
            }

            // Cập nhật trạng thái bàn nếu khách đặt tại bàn
            if ($tableId) {
                Table::updateTableStatus($tableId, 'occupied');
            }

            // Lưu đơn vừa tạo vào session
            $_SESSION['last_order'] = [
                'order_id' => $orderId,
                'order_code' => $orderCode,
                'customer_name' => $customerName,
                'table_number' => $tableNumber,
                'note' => $note,
                'payment_method' => $paymentMethod,
                'total_amount' => $totalAmount,
                'items' => $cartItems
            ];

            header('Location: index.php?pg=order-status&code=' . urlencode($orderCode));
            exit;
        } catch (Exception $e) {
            $_SESSION['order_error'] = 'Lỗi lưu đơn đặt: ' . $e->getMessage();
            header('Location: index.php?pg=order');
            exit;
        }
    }

    // Trang theo dõi trạng thái đơn đặt (Web Client)
    public function status()
    {
        $rawCode = trim($_GET['code'] ?? '');
        $orderCode = ltrim($rawCode, '#');
        $order = null;
        $orderDetails = [];
        $searchError = '';
        $currentTable = $_SESSION['current_table'] ?? '';
        $activeOrders = [];

        if (!empty($rawCode)) {
            $order = Order::getOrderByCode($orderCode);
            if (!$order) {
                // Thử tìm nguyên mẫu rawCode nếu trong DB có lưu dấu #
                $order = Order::getOrderByCode($rawCode);
            }

            if ($order) {
                $orderDetails = Order::getOrderDetails($order['id']);
                if (!empty($order['table_id'])) {
                    $currentTable = $order['table_number'] ?? $currentTable;
                    $activeOrders = Order::getActiveOrdersByTableId($order['table_id']);
                }
            } else {
                $searchError = 'Không tìm thấy đơn đặt nào khớp với mã "' . htmlspecialchars($rawCode) . '". Quý khách vui lòng kiểm tra lại chính xác mã đơn!';
            }
        }

        if (empty($activeOrders) && !empty($currentTable)) {
            $headerTableObj = Table::getTableByNumber($currentTable);
            if ($headerTableObj) {
                $activeOrders = Order::getActiveOrdersByTableId($headerTableObj['id']);
            }
        }

        include_once __DIR__ . '/../view/order_status.php';
    }
}
