<?php
require_once __DIR__ . '/pdo.php';

class Table {
    // Lấy danh sách tất cả các bàn ăn
    public static function getAllTables($status = null) {
        $sql = "SELECT * FROM tables";
        if (!empty($status)) {
            $sql .= " WHERE status = ?";
            return pdo_query($sql, $status);
        }
        $sql .= " ORDER BY id ASC";
        return pdo_query($sql);
    }

    // Lấy 1 bàn theo ID
    public static function getTableById($id) {
        $sql = "SELECT * FROM tables WHERE id = ?";
        return pdo_query_one($sql, $id);
    }

    // Lấy 1 bàn theo số bàn (ví dụ 'Bàn 01')
    public static function getTableByNumber($tableNumber) {
        $sql = "SELECT * FROM tables WHERE table_number = ?";
        return pdo_query_one($sql, $tableNumber);
    }

    // Tìm bàn từ tham số URL (?table=1 hoặc ?table=Bàn 01)
    public static function findTableByParam($tableParam) {
        $param = trim((string)$tableParam);
        if ($param === '') {
            return null;
        }

        if (is_numeric($param)) {
            $formatted = 'Bàn ' . str_pad($param, 2, '0', STR_PAD_LEFT);
        } elseif (mb_stripos($param, 'bàn') === false) {
            $formatted = 'Bàn ' . $param;
        } else {
            $formatted = $param;
        }

        $table = self::getTableByNumber($formatted);
        if (!$table && is_numeric($param)) {
            $table = self::getTableById(intval($param));
        }
        if (!$table) {
            $table = self::getTableByNumber($param);
        }
        return $table;
    }

    // Rút gọn tên bàn thành số để gắn lên URL (ví dụ 'Bàn 01' -> '1')
    public static function getShortTableParam($tableName) {
        $name = trim((string)$tableName);
        if (preg_match('/^bàn\s*0*(\d+)$/iu', $name, $matches)) {
            return $matches[1];
        }
        if (is_numeric($name)) {
            return (string)intval($name);
        }
        return $name;
    }

    // Tạo link quay về trang menu của bàn tương ứng
    public static function buildMenuUrl($tableName = '') {
        $url = 'index.php?pg=menu';
        if (!empty($tableName)) {
            $url .= '&table=' . urlencode(self::getShortTableParam($tableName));
        }
        return $url;
    }

    // Thêm mới bàn
    public static function insertTable($tableNumber, $capacity = 4, $status = 'available') {
        $sql = "INSERT INTO tables (table_number, capacity, status) VALUES (?, ?, ?)";
        return pdo_execute_return_id($sql, $tableNumber, $capacity, $status);
    }

    // Cập nhật thông tin bàn
    public static function updateTable($id, $tableNumber, $capacity, $status) {
        $sql = "UPDATE tables SET table_number = ?, capacity = ?, status = ? WHERE id = ?";
        return pdo_execute($sql, $tableNumber, $capacity, $status, $id);
    }

    // Cập nhật trạng thái bàn ('available', 'occupied', 'reserved')
    public static function updateTableStatus($id, $status) {
        $sql = "UPDATE tables SET status = ? WHERE id = ?";
        return pdo_execute($sql, $status, $id);
    }

    // Xóa bàn
    public static function deleteTable($id) {
        $sql = "DELETE FROM tables WHERE id = ?";
        return pdo_execute($sql, $id);
    }

    // Thống kê số bàn theo trạng thái
    public static function getTableStatistics() {
        $sql = "SELECT 
                    COUNT(*) AS total_tables,
                    SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_tables,
                    SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) AS occupied_tables
                FROM tables";
        return pdo_query_one($sql);
    }
}
?>
