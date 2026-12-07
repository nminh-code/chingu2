<?php
$pageTitle = "Quản Lý Đơn Hàng • Chingu Admin";
include_once __DIR__ . '/../layouts/header.php';
?>

<?php if ($currentRole === 'kitchen'): ?>
    <h1 class="mt-4">Đơn Hàng Của Bộ Phận Bếp</h1>
<?php else: ?>
    <h1 class="mt-4">Quản Lý Đơn Hàng & Bếp</h1>
<?php endif; ?>

<!-- CÁC TAB LỌC TRẠNG THÁI ĐƠN HÀNG -->
<?php if ($currentRole !== 'kitchen'): ?>
    <div class="d-flex flex-wrap gap-2 mb-4" id="orderStatusTabs">
        <?php
        if (isset($_GET['status'])) {
            $currentStatus = $_GET['status'];
        } else {
            $currentStatus = '';
        }
        $orderCounts = [];
        foreach (['total_orders', 'pending_orders', 'preparing_orders', 'served_orders', 'completed_orders', 'cancelled_orders'] as $countKey) {
            if (isset($stats[$countKey])) {
                $orderCounts[$countKey] = intval($stats[$countKey]);
            } else {
                $orderCounts[$countKey] = 0;
            }
        }
        $tabs = [
            '' => ['label' => 'Tất Cả Đơn', 'count' => $orderCounts['total_orders']],
            'pending' => ['label' => 'Chờ Xác Nhận', 'count' => $orderCounts['pending_orders'], 'badge' => 'bg-warning text-dark'],
            'preparing' => ['label' => 'Bếp Đang Nấu', 'count' => $orderCounts['preparing_orders'], 'badge' => 'bg-info text-dark'],
            'served' => ['label' => 'Đã Phục Vụ', 'count' => $orderCounts['served_orders'], 'badge' => 'bg-primary text-white'],
            'completed' => ['label' => 'Hoàn Tất', 'count' => $orderCounts['completed_orders'], 'badge' => 'bg-success text-white'],
            'cancelled' => [
                'label' => 'Đã Hủy',
                'count' => $orderCounts['cancelled_orders'],
                'badge' => 'bg-danger text-white'
            ],
        ];
        ?>
        <?php foreach ($tabs as $key => $tab): ?>
            <a
                href="index.php?act=orders<?php
                                            if ($key !== '') {
                                                echo '&status=' . $key;
                                            } else {
                                                echo '';
                                            }
                                            ?>"
                class="btn btn-sm <?php
                                    if ($currentStatus === $key) {
                                        echo 'btn-primary';
                                    } else {
                                        echo 'btn-outline-secondary';
                                    }
                                    ?> d-flex align-items-center gap-2">
                <span><?= $tab['label'] ?></span>
                <span class="badge rounded-pill <?php
                                                if (isset($tab['badge'])) {
                                                    echo $tab['badge'];
                                                } else {
                                                    echo 'bg-secondary';
                                                }
                                                ?>">
                    <?= $tab['count'] ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- BẢNG DANH SÁCH ĐƠN HÀNG CHUẨN SB ADMIN CARD -->
<div class="card mb-4 shadow-sm" id="orderTableCard">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <i class="fas fa-clipboard-list text-primary me-1"></i>
            <strong>
                <?php
                if ($currentRole === 'kitchen') {
                    echo 'Danh Sách Đơn Đang Được Bếp Xử Lý';
                } else {
                    echo 'Danh Sách Đơn Hàng Tại Bàn';
                }
                ?>
            </strong>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-dark border d-flex align-items-center gap-1 py-2 px-3 small">
                <i class="fas fa-sync-alt fa-spin text-primary" id="refreshSpinner"></i>
                <span>Tự làm mới: <strong id="refreshCountdown" class="text-danger">5</strong>s</span>
            </span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnToggleAutoRefresh" title="Tạm dừng hoặc tiếp tục tự động làm mới">
                <i class="fas fa-pause me-1" id="pauseIcon"></i> <span id="pauseText">Tạm dừng</span>
            </button>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnManualRefresh" title="Làm mới ngay lập tức">
                <i class="fas fa-redo me-1"></i> Làm mới ngay
            </button>
        </div>
    </div>
    <div class="card-body" id="orderTableContainer">
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover align-middle mb-0" id="ordersDataTable">
                <thead class="table-light">
                    <tr>
                        <th>Mã Đơn / Thời Gian</th>
                        <th>Khách Hàng</th>
                        <th>Vị Trí / Bàn</th>

                        <?php if ($currentRole === 'kitchen'): ?>
                            <th>Trạng Thái</th>
                            <th class="text-end" style="width: 190px;">Thao Tác</th>
                        <?php else: ?>
                            <th>Tổng Tiền</th>
                            <th>Trạng Thái Đơn</th>
                            <th>Thanh Toán</th>
                            <th class="text-end" style="width: 170px; min-width: 170px;">Thao Tác</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($orders)): ?>

                        <?php foreach ($orders as $od): ?>
                            <?php
                            $badgeClass = 'badge-order-' . $od['status'];

                            $statusLabels = [
                                'pending' => 'Chờ duyệt',
                                'preparing' => 'Bếp đang nấu',
                                'served' => 'Đã phục vụ',
                                'completed' => 'Hoàn tất',
                                'cancelled' => 'Đã hủy'
                            ];

                            $orderTimestamp = strtotime($od['created_at']);
                            $isRecentOrder = (
                                time() - $orderTimestamp <= 300 &&
                                $od['status'] === 'pending'
                            );
                            ?>

                            <tr
                                class="order-row <?php
                                                    if ($isRecentOrder) {
                                                        echo 'table-row-new-order';
                                                    } else {
                                                        echo '';
                                                    }
                                                    ?>"
                                data-order-id="<?= $od['id'] ?>"
                                data-order-code="<?= Order::formatOrderCode($od['id']) ?>">

                                <?php if ($currentRole === 'kitchen'): ?>

                                    <!-- 1. MÃ ĐƠN / THỜI GIAN -->
                                    <td>
                                        <strong class="text-primary fs-6">
                                            CG<?= str_pad($od['id'], 2, '0', STR_PAD_LEFT) ?>
                                        </strong>

                                        <div class="text-muted small">
                                            <i class="far fa-clock me-1"></i>
                                            <?= date('H:i - d/m/Y', $orderTimestamp) ?>
                                        </div>
                                    </td>

                                    <!-- 2. KHÁCH HÀNG -->
                                    <td>
                                        <div class="fw-bold">
                                            <?= htmlspecialchars($od['customer_name']) ?>
                                        </div>

                                        <small class="text-muted fst-italic">
                                            <i class="far fa-comment-dots me-1"></i>
                                            <?php
                                            if (!empty($od['note'])) {
                                                echo htmlspecialchars($od['note']);
                                            } else {
                                                echo '';
                                            }
                                            ?>
                                        </small>
                                    </td>

                                    <!-- 3. VỊ TRÍ / BÀN -->
                                    <td>
                                        <span class="badge bg-secondary px-2 py-1">
                                            <?php
                                            if (isset($od['table_number'])) {
                                                echo htmlspecialchars($od['table_number']);
                                            } else {
                                                echo htmlspecialchars('Chưa chọn bàn');
                                            }
                                            ?>
                                        </span>
                                    </td>

                                    <!-- 4. TRẠNG THÁI -->
                                    <td>
                                        <?php if ($od['status'] === 'preparing'): ?>
                                            <span class="badge bg-info text-dark px-3 py-2">
                                                <i class="fas fa-fire me-1"></i>
                                                Đang nấu
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success px-3 py-2">
                                                <i class="fas fa-check-circle me-1"></i>
                                                Hoàn thành
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 5. THAO TÁC -->
                                    <td class="text-end text-nowrap">
                                        <a
                                            href="index.php?act=order-detail&id=<?= $od['id'] ?>"
                                            class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye me-1"></i>
                                            Chi tiết món ăn
                                        </a>

                                        <?php if ($od['status'] === 'preparing'): ?>
                                            <a
                                                href="index.php?act=order-status-update&id=<?= $od['id'] ?>&status=completed"
                                                class="btn btn-sm btn-success ms-1"
                                                onclick="return confirm('Xác nhận đơn hàng đã hoàn thành?')">
                                                <i class="fas fa-check me-1"></i>
                                                Hoàn thành
                                            </a>
                                        <?php endif; ?>
                                    </td>

                                <?php else: ?>

                                    <!-- GIAO DIỆN ADMIN / STAFF -->
                                    <!-- Giữ nguyên 7 cột cũ của m tại đây -->

                                    <!-- DÁN PHẦN CODE ADMIN/STAFF CŨ VÀO ĐÂY -->

                                    <!-- 1. MÃ ĐƠN / THỜI GIAN -->
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <strong class="text-primary fs-6">
                                                CG<?= str_pad($od['id'], 2, '0', STR_PAD_LEFT) ?>
                                            </strong>
                                        </div>
                                        <div class="text-muted small">
                                            <i class="far fa-clock me-1"></i>
                                            <?= date('H:i - d/m/Y', $orderTimestamp) ?>
                                        </div>
                                    </td>

                                    <!-- 2. KHÁCH HÀNG -->
                                    <td>
                                        <div class="fw-bold">
                                            <?= htmlspecialchars($od['customer_name']) ?>
                                        </div>

                                        <?php if (!empty($od['note'])): ?>
                                            <small class="text-muted fst-italic d-block text-truncate"
                                                style="max-width: 220px;">
                                                <i class="far fa-comment-dots me-1"></i>
                                                <?= htmlspecialchars($od['note']) ?>
                                            </small>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 3. VỊ TRÍ / BÀN -->
                                    <td>
                                        <span class="badge bg-secondary px-2 py-1">
                                            <?php
                                            if (isset($od['table_number'])) {
                                                echo htmlspecialchars($od['table_number']);
                                            } else {
                                                echo htmlspecialchars('Chưa chọn bàn');
                                            }
                                            ?>
                                        </span>
                                    </td>

                                    <!-- 4. TỔNG TIỀN -->
                                    <td>
                                        <strong class="text-danger">
                                            <?= number_format($od['total_amount'], 0, ',', '.') ?> đ
                                        </strong>
                                    </td>

                                    <!-- 5. TRẠNG THÁI ĐƠN -->
                                    <td>
                                        <?php
                                        $currentStatus = $od['status'];

                                        $statusOptions = [
                                            'pending' => 'Chờ duyệt',
                                            'preparing' => 'Bếp đang nấu',
                                            'served' => 'Đã phục vụ',
                                            'completed' => 'Hoàn tất',
                                            'cancelled' => 'Hủy đơn hàng'
                                        ];

                                        $allowedTransitions = [
                                            'pending' => ['preparing', 'cancelled'],
                                            'preparing' => ['served', 'cancelled'],
                                            'served' => ['completed', 'cancelled'],
                                            'completed' => [],
                                            'cancelled' => []
                                        ];
                                        ?>

                                        <select
                                            class="form-select form-select-sm"
                                            style="min-width: 145px;"
                                            onchange="updateOrderStatus(this, <?= $od['id'] ?>)"
                                            <?php
                                            if (in_array($currentStatus, ['completed', 'cancelled'])) {
                                                echo 'disabled';
                                            } else {
                                                echo '';
                                            }
                                            ?>>

                                            <?php foreach ($statusOptions as $value => $label): ?>
                                                <?php
                                                if (isset($allowedTransitions[$currentStatus])) {
                                                    $nextStatuses = $allowedTransitions[$currentStatus];
                                                } else {
                                                    $nextStatuses = [];
                                                }
                                                $disabled = !in_array(
                                                    $value,
                                                    $nextStatuses
                                                );

                                                if ($value === $currentStatus) {
                                                    $disabled = true;
                                                }
                                                ?>

                                                <option
                                                    value="<?= $value ?>"
                                                    <?php
                                                    if ($value === $currentStatus) {
                                                        echo 'selected';
                                                    } else {
                                                        echo '';
                                                    }
                                                    ?>
                                                    <?php
                                                    if ($disabled) {
                                                        echo 'disabled';
                                                    } else {
                                                        echo '';
                                                    }
                                                    ?>>
                                                    <?= $label ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>

                                    <!-- 6. THANH TOÁN -->
                                    <td>
                                        <?php if (
                                            $od['payment_status'] === 'unpaid' &&
                                            $od['status'] !== 'cancelled'
                                        ): ?>

                                            <select
                                                class="form-select form-select-sm"
                                                style="min-width: 175px;"
                                                onchange="updateOrderPayment(this, <?= $od['id'] ?>)">

                                                <option value="" selected disabled>
                                                    Chưa thanh toán
                                                </option>

                                                <option value="cash">
                                                    Đã thanh toán - Tiền mặt
                                                </option>

                                                <option value="bank">
                                                    Đã thanh toán - Chuyển khoản
                                                </option>
                                            </select>

                                        <?php elseif ($od['payment_status'] === 'paid'): ?>

                                            <span class="badge bg-success text-white">
                                                <i class="fas fa-check-circle me-1"></i>
                                                Đã thu (<?php
                                                        if ($od['payment_method'] === 'bank') {
                                                            echo 'Chuyển khoản';
                                                        } else {
                                                            echo 'Tiền mặt';
                                                        }
                                                        ?>)
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-warning text-dark">
                                                Chưa thu
                                            </span>

                                        <?php endif; ?>
                                    </td>

                                    <!-- 7. THAO TÁC -->
                                    <td class="text-end text-nowrap">
                                        <div class="d-inline-flex align-items-center justify-content-end gap-2">
                                            <a
                                                href="index.php?act=order-detail&id=<?= $od['id'] ?>"
                                                class="btn btn-sm btn-outline-primary"
                                                title="Xem bill đơn hàng">
                                                <i class="fas fa-eye"></i> Chi tiết
                                            </a>
                                        </div>
                                    </td>

                                <?php endif; ?>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="<?php
                                            if ($currentRole === 'kitchen') {
                                                echo 5;
                                            } else {
                                                echo 7;
                                            }
                                            ?>" class="p-0 border-0">
                                <div class="table-empty-state">
                                    <i class="fas fa-clipboard-list text-secondary"></i>
                                    <div class="empty-title">Không tìm thấy đơn hàng nào</div>
                                    <div class="empty-desc">
                                        Hiện chưa có đơn hàng nào trong trạng thái hoặc tiêu chí lọc này.
                                    </div>
                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function updateOrderStatus(select, orderId) {
        let status = select.value;

        if (status === '') {
            return;
        }

        if (!confirm('Bạn có chắc chắn muốn chuyển trạng thái đơn hàng?')) {
            select.selectedIndex = 0;
            return;
        }

        window.location.href =
            'index.php?act=order-status-update&id=' +
            orderId + '&status=' + status;
    }

    function updateOrderPayment(select, orderId) {
        let method = select.value;

        if (method === '') {
            return;
        }

        let methodName;
        if (method === 'cash') {
            methodName = 'Tiền mặt';
        } else {
            methodName = 'Chuyển khoản';
        }

        if (!confirm('Xác nhận đã nhận thanh toán bằng ' + methodName + '?')) {
            select.selectedIndex = 0;
            return;
        }

        window.location.href =
            'index.php?act=order-payment-update&id=' +
            orderId + '&pay_status=paid&method=' + method;
    }

    document.addEventListener('DOMContentLoaded', function() {
        let timeLeft = 5;
        let isPaused = false;
        let isFetching = false;

        const countdownEl = document.getElementById('refreshCountdown');
        const spinnerEl = document.getElementById('refreshSpinner');
        const toggleBtn = document.getElementById('btnToggleAutoRefresh');
        const pauseIcon = document.getElementById('pauseIcon');
        const pauseText = document.getElementById('pauseText');
        const manualRefreshBtn = document.getElementById('btnManualRefresh');
        const orderStatusTabs = document.getElementById('orderStatusTabs');
        const orderTableContainer = document.getElementById('orderTableContainer');

        const storageKey = 'chingu_known_order_ids';

        // Phat am thanh chuong nhe nhang khi co don moi
        function playChime() {
            try {
                const AudioContext = window.AudioContext || window.webkitAudioContext;
                if (!AudioContext) return;
                const audioCtx = new AudioContext();
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, audioCtx.currentTime); // D5
                osc.frequency.setValueAtTime(880, audioCtx.currentTime + 0.15); // A5
                gain.gain.setValueAtTime(0.2, audioCtx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.5);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start();
                osc.stop(audioCtx.currentTime + 0.5);
            } catch (e) {}
        }

        // Danh dau don hang moi so voi bo nho tam
        function markNewOrders(container) {
            const rows = container.querySelectorAll('.order-row');
            const currentIds = Array.from(rows).map(r => r.getAttribute('data-order-id'));
            const knownIdsRaw = sessionStorage.getItem(storageKey);
            let hasBrandNew = false;

            if (knownIdsRaw) {
                try {
                    const knownIds = JSON.parse(knownIdsRaw);
                    rows.forEach(r => {
                        const id = r.getAttribute('data-order-id');
                        if (!knownIds.includes(id)) {
                            r.classList.add('table-row-new-order');
                            hasBrandNew = true;
                            const codeCol = r.querySelector('td:first-child .d-flex');
                            if (codeCol && !codeCol.querySelector('.badge-new-pulse')) {
                                const newBadge = document.createElement('span');
                                newBadge.className = 'badge bg-danger badge-new-pulse';
                                codeCol.appendChild(newBadge);
                            }
                        }
                    });
                } catch (e) {}
            }

            sessionStorage.setItem(storageKey, JSON.stringify(currentIds));
            if (hasBrandNew) {
                playChime();
            }
        }

        // Kiem tra ngay khi vua load trang
        if (orderTableContainer) {
            markNewOrders(orderTableContainer);
        }

        // Cap nhat du lieu ngam qua Fetch khong gay load lai trang, giu nguyen vi tri cuon
        async function fetchUpdateOrders() {
            if (isFetching) return;

            // Không cập nhật bảng khi đang thao tác dropdown
            if (
                orderTableContainer &&
                orderTableContainer.contains(document.activeElement) &&
                document.activeElement.tagName === 'SELECT'
            ) {
                return;
            }

            isFetching = true;
            if (spinnerEl) spinnerEl.classList.add('fa-spin');

            // Luu lai vi tri cuon hien tai cua trang
            const scrollX = window.scrollX || window.pageXOffset || 0;
            const scrollY = window.scrollY || window.pageYOffset || 0;

            try {
                const response = await fetch(window.location.href, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    cache: 'no-store'
                });

                if (!response.ok) throw new Error('Network error');

                const htmlText = await response.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(htmlText, 'text/html');

                // 1. Cap nhat tab so luong don hang
                const newTabs = doc.getElementById('orderStatusTabs');
                if (newTabs && orderStatusTabs) {
                    orderStatusTabs.innerHTML = newTabs.innerHTML;
                }

                // 2. Cap nhat bang don hang
                const newContainer = doc.getElementById('orderTableContainer');
                if (newContainer && orderTableContainer) {
                    markNewOrders(newContainer);

                    // Huy datatable cu neu co
                    if (window.adminDataTable && typeof window.adminDataTable.destroy === 'function') {
                        try {
                            window.adminDataTable.destroy();
                        } catch (e) {}
                    }

                    orderTableContainer.innerHTML = newContainer.innerHTML;

                    // Khoi tao lai DataTable
                    const newTableEl = orderTableContainer.querySelector('#ordersDataTable');

                    if (newTableEl && typeof simpleDatatables !== 'undefined') {
                        let columnCount = newTableEl.tHead.rows[0].cells.length;
                        let columns = [];

                        for (let i = 0; i < columnCount; i++) {
                            columns.push({
                                select: i,
                                sortable: false
                            });
                        }

                        window.adminDataTable = new simpleDatatables.DataTable(newTableEl, {
                            columns: columns,
                            labels: {
                                placeholder: "Tìm kiếm nhanh...",
                                perPage: "bản ghi / trang",
                                noRows: "Không có dữ liệu trong bảng",
                                info: "Hiển thị từ {start} đến {end} trên tổng số {rows} bản ghi",
                            }
                        });
                    }
                }

                // 3. Giu nguyen vi tri cuon
                window.scrollTo({
                    top: scrollY,
                    left: scrollX,
                    behavior: 'instant'
                });

            } catch (err) {
                console.error('Lỗi tự động cập nhật:', err);
            } finally {
                isFetching = false;
                timeLeft = 5;
                if (countdownEl) countdownEl.textContent = timeLeft;
                if (!isPaused && spinnerEl) {
                    spinnerEl.classList.add('fa-spin');
                } else if (spinnerEl) {
                    spinnerEl.classList.remove('fa-spin');
                }
            }
        }

        // Bo dem gio 5s lap vo han khong bao gio bi dung
        setInterval(function() {
            if (isPaused || isFetching) return;

            timeLeft--;
            if (countdownEl) {
                countdownEl.textContent = timeLeft;
            }

            if (timeLeft <= 0) {
                fetchUpdateOrders();
            }
        }, 1000);

        // Nut Tam dung / Tiep tuc
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                if (isPaused) {
                    isPaused = false;
                    toggleBtn.classList.remove('active-paused', 'btn-warning');
                    toggleBtn.classList.add('btn-outline-secondary');
                    if (pauseIcon) pauseIcon.className = 'fas fa-pause me-1';
                    if (pauseText) pauseText.textContent = 'Tạm dừng';
                    if (spinnerEl) spinnerEl.classList.add('fa-spin');
                } else {
                    isPaused = true;
                    toggleBtn.classList.add('active-paused', 'btn-warning');
                    toggleBtn.classList.remove('btn-outline-secondary');
                    if (pauseIcon) pauseIcon.className = 'fas fa-play me-1';
                    if (pauseText) pauseText.textContent = 'Tiếp tục';
                    if (spinnerEl) spinnerEl.classList.remove('fa-spin');
                }
            });
        }

        // Nut Lam moi ngay
        if (manualRefreshBtn) {
            manualRefreshBtn.addEventListener('click', function() {
                timeLeft = 5;
                if (countdownEl) countdownEl.textContent = timeLeft;
                fetchUpdateOrders();
            });
        }
    });
</script>

<?php include_once __DIR__ . '/../layouts/footer.php'; ?>