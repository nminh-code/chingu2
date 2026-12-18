<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Theo Dõi Đơn Món • Chingu Korean Restaurant</title>

  <!-- Google Fonts: Be Vietnam Pro, Dancing Script, Playfair Display -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link
    href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Dancing+Script:wght@600;700&family=Playfair+Display:wght@600;700;800&display=swap"
    rel="stylesheet" />

  <!-- Bootstrap 5 CSS CDN -->
  <link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet" />
  <!-- Bootstrap Icons CDN -->
  <link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <!-- Custom CSS -->
  <link rel="stylesheet" href="public/css/style.css" />
</head>

<?php $showOrderNotice = !empty($currentTable) && !empty($activeOrders); ?>

<body class="<?= $showOrderNotice ? 'has-order-notice' : '' ?>">

  <!-- Header / Navbar -->
  <nav class="navbar custom-navbar order-navbar<?= $showOrderNotice ? ' pb-0' : '' ?>">
    <div class="container d-flex align-items-center justify-content-between">
      <a class="navbar-brand text-white fw-bold d-flex align-items-center gap-2" href="index.php">
        <span>CHINGU <small class="fw-normal text-warning">RESTAURANT</small></span>
      </a>

      <?php if (!empty($currentTable)): ?>
        <?php
        $headerStatusMap = [
          'pending' => 'Chờ xác nhận',
          'preparing' => 'Đang nấu',
          'served' => 'Đã phục vụ',
        ];
        ?>
        <!-- Huy hiệu bàn ăn + dropdown các đơn đang đặt -->
        <div class="dropdown header-table-badge d-flex align-items-center">
          <button
            type="button"
            class="btn badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold shadow-sm d-inline-flex align-items-center gap-1 border-0"
            data-bs-toggle="dropdown"
            aria-expanded="false"
            style="font-size: 0.9rem; letter-spacing: 0.3px;">
            <span id="headerDisplayTableName"><?= htmlspecialchars($currentTable) ?></span>
            <?php if (!empty($activeOrders)): ?>
              <span>(<?= count($activeOrders) ?>)</span>
            <?php endif; ?>
          </button>
          <div class="dropdown-menu dropdown-menu-end dropdown-menu-dark shadow-lg border border-secondary border-opacity-25 mt-2" style="min-width: 240px;">
            <h6 class="dropdown-header text-warning small fw-bold">
              Đơn đang đặt (<?= count($activeOrders ?? []) ?>)
            </h6>
            <?php if (!empty($activeOrders)): ?>
              <?php foreach ($activeOrders as $ao): ?>
                <?php
                $aoCode = Order::getDisplayCode($ao);
                $aoStatus = $headerStatusMap[$ao['status']] ?? $ao['status'];
                ?>
                <a class="dropdown-item d-flex justify-content-between align-items-center py-2 small" href="index.php?pg=order-status&code=<?= urlencode($aoCode) ?>">
                  <span>
                    <strong class="text-warning"><?= htmlspecialchars($aoCode) ?></strong>
                    <span class="text-white-50 ms-1">• <?= htmlspecialchars($aoStatus) ?></span>
                  </span>
                  <span class="text-white-50 ms-2"><?= date('H:i', strtotime($ao['created_at'])) ?></span>
                </a>
              <?php endforeach; ?>
            <?php else: ?>
              <div class="px-3 py-2 text-white-50 small">Chưa có đơn nào đang đặt</div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
    <?php if ($showOrderNotice): ?>
      <div class="header-order-notice-bar">
        Theo dõi các đơn đã đặt tại nút nhãn bàn màu vàng <i class="bi bi-arrow-up ms-1"></i>
      </div>
    <?php endif; ?>
  </nav>

  <!-- Hero Banner -->
  <header class="menu-hero-header order-hero-banner">
    <div class="container text-center">
      <h1 class="menu-hero-title mb-0">Trạng Thái Đơn Đặt</h1>
    </div>
  </header>

  <main class="order-page-wrapper py-3 py-lg-4">
    <div class="container" style="max-width: 680px;">

      <?php if (!empty($order)): ?>
        <?php
        // Định dạng trạng thái đơn
        $statusMap = [
          'pending' => ['label' => 'Chờ Tiếp Nhận', 'class' => 'bg-secondary text-white', 'icon' => 'bi-hourglass-split', 'step' => 1],
          'preparing' => ['label' => 'Bếp Đang Chuẩn Bị', 'class' => 'bg-warning text-dark', 'icon' => 'bi-fire', 'step' => 2],
          'served' => ['label' => 'Đã Phục Vụ Tại Bàn', 'class' => 'bg-info text-dark', 'icon' => 'bi-cup-hot', 'step' => 3],
          'completed' => ['label' => 'Đã Hoàn Thành', 'class' => 'bg-success text-white', 'icon' => 'bi-check-all', 'step' => 4],
          'cancelled' => ['label' => 'Đã Hủy Đơn', 'class' => 'bg-danger text-white', 'icon' => 'bi-x-circle', 'step' => 0]
        ];
        $currentStatus = $statusMap[$order['status']] ?? ['label' => $order['status'], 'class' => 'bg-secondary', 'icon' => 'bi-info-circle', 'step' => 1];

        $step = $currentStatus['step'];
        $fillWidth = '0%';
        if ($step === 2) $fillWidth = '33%';
        elseif ($step === 3) $fillWidth = '66%';
        elseif ($step === 4) $fillWidth = '100%';
        ?>

        <!-- Khối tiến độ trạng thái (Stepper Đồng Bộ) -->
        <div class="order-box-card mb-4 text-center">
          <div class="text-start mb-2">
            <span class="text-white-50 small">Mã đơn đặt món:</span>
            <h4 class="text-warning fw-bold mb-0"><?= htmlspecialchars(Order::getDisplayCode($order)) ?></h4>
          </div>

          <?php if ($order['status'] !== 'cancelled'): ?>
            <!-- Thanh tiến trình đơn đặt -->
            <div class="order-progress-track d-flex justify-content-between position-relative my-4">
              <div class="track-step <?= $step > 1 ? 'completed' : ($step === 1 ? 'active' : '') ?>">
                <div class="step-dot">
                  <i class="bi <?= $step > 1 ? 'bi-check-lg' : 'bi-receipt' ?>"></i>
                </div>
                <div class="step-label">Tiếp nhận</div>
              </div>

              <div class="track-step <?= $step > 2 ? 'completed' : ($step === 2 ? 'active' : '') ?>">
                <div class="step-dot">
                  <i class="bi <?= $step > 2 ? 'bi-check-lg' : 'bi-fire' ?>"></i>
                </div>
                <div class="step-label">Vào bếp</div>
              </div>

              <div class="track-step <?= $step > 3 ? 'completed' : ($step === 3 ? 'active' : '') ?>">
                <div class="step-dot">
                  <i class="bi <?= $step > 3 ? 'bi-check-lg' : 'bi-cup-hot' ?>"></i>
                </div>
                <div class="step-label">Phục vụ</div>
              </div>

              <div class="track-step <?= $step === 4 ? 'completed active' : '' ?>">
                <div class="step-dot">
                  <i class="bi bi-check-all"></i>
                </div>
                <div class="step-label">Hoàn tất</div>
              </div>
            </div>
          <?php else: ?>
            <div class="alert alert-danger py-2 px-3 rounded-3 my-3 text-center border-0 shadow-sm">
              <div class="fw-bold mb-1" style="font-size: 0.95rem;">
                <i class="bi bi-x-circle-fill me-1"></i> Đơn đặt này đã bị hủy bởi quản lý.
              </div>
              <div class="small opacity-90" style="font-size: 0.82rem; line-height: 1.45;">
                Nếu quý khách đã thanh toán, vui lòng đến quầy thu ngân để tiến hành hoàn tiền.
              </div>
            </div>
          <?php endif; ?>

          <div class="text-white-50 small mt-2">
            <div class="mb-1">
              <i class="bi bi-clock-history me-1"></i>
              Thời gian đặt: <?= date('H:i - d/m/Y', strtotime($order['created_at'])) ?>
            </div>
            <div>
              <i class="bi bi-shop me-1 text-warning"></i>
              Vị trí: <strong class="text-warning"><?= htmlspecialchars($order['table_number'] ?? 'Chưa chỉ định bàn') ?></strong>
            </div>
          </div>

          <?php
          $tableForMenu = $order['table_number'] ?? $currentTable ?? '';
          $orderMoreUrl = Table::buildMenuUrl($tableForMenu);
          $canPay = ($order['payment_status'] !== 'paid' && $order['status'] !== 'cancelled');
          ?>
          <div class="d-grid gap-2 mt-3 pt-3 border-top border-secondary border-opacity-25" style="grid-template-columns: <?= $canPay ? '1fr 1fr' : '1fr' ?>;">
            <?php if ($canPay): ?>
              <button type="button" class="btn btn-warning w-100 rounded-pill py-2 fw-bold text-dark d-flex align-items-center justify-content-center gap-2 shadow-sm" onclick="openPaymentFlyout()">
                <i class="bi bi-wallet2"></i> Thanh toán
              </button>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($orderMoreUrl) ?>" class="btn btn-outline-warning w-100 rounded-pill py-2 fw-bold d-flex align-items-center justify-content-center gap-2">
              <i class="bi bi-plus-circle"></i> Đặt tiếp
            </a>
          </div>

        </div>

        <!-- Thông tin đơn đặt -->
        <div class="order-box-card mb-4">
          <div class="order-box-header">
            <h4 class="order-box-title">
              <i class="bi bi-receipt text-warning"></i> Thông Tin Đơn Đặt
            </h4>
          </div>
          <div class="row g-2 text-white-50 small">
            <div class="col-12 d-flex justify-content-between align-items-start gap-3">
              <span class="flex-shrink-0">Ghi chú:</span>
              <span class="text-start text-break flex-grow-1 <?= !empty($order['note']) ? 'text-white fst-italic' : 'text-white-50' ?>" style="min-width: 0; overflow-wrap: anywhere;">
                <?= !empty($order['note']) ? nl2br(htmlspecialchars($order['note'])) : 'Không có' ?>
              </span>
            </div>
            <div class="col-12 mt-2 pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center flex-wrap gap-1">
              <span>Trạng thái thanh toán:</span>
              <span class="badge <?= $order['payment_status'] === 'paid' ? 'bg-success' : 'bg-warning text-dark' ?> rounded-pill px-3 py-1">
                <?php if ($order['payment_status'] === 'paid'): ?>
                  Đã Thanh Toán (<?= $order['payment_method'] === 'bank' ? 'Chuyển Khoản' : 'Tiền Mặt' ?>)
                <?php else: ?>
                  Chưa Thanh Toán
                <?php endif; ?>
              </span>
            </div>
          </div>
        </div>

        <!-- Danh sách các món ăn trong đơn -->
        <div class="order-box-card mb-4">
          <div class="order-box-header">
            <h4 class="order-box-title">
              <i class="bi bi-card-checklist text-warning"></i> Danh Sách Món Đã Đặt
            </h4>
          </div>
          <div class="order-items-list">
            <?php foreach ($orderDetails as $item): ?>
              <div class="d-flex justify-content-between align-items-center py-2 border-bottom border-secondary border-opacity-25 text-white-50 small">
                <div>
                  <span class="text-white fw-semibold"><?= htmlspecialchars($item['product_name']) ?></span>
                  <span class="text-warning ms-1">x<?= intval($item['quantity']) ?></span>
                  <?php if (!empty($item['note'])): ?>
                    <div class="text-white-50 fst-italic" style="font-size: 0.78rem;">Lưu ý: <?= htmlspecialchars($item['note']) ?></div>
                  <?php endif; ?>
                </div>
                <span class="text-white fw-bold"><?= number_format($item['subtotal'], 0, ',', '.') ?> đ</span>
              </div>
            <?php endforeach; ?>
          </div>

          <!-- Tổng thanh toán -->
          <div class="d-flex justify-content-between align-items-center pt-3">
            <span class="text-white-50">Tổng thanh toán:</span>
            <span class="text-warning fw-bold fs-5"><?= number_format($order['total_amount'], 0, ',', '.') ?> đ</span>
          </div>
        </div>

      <?php else: ?>
        <!-- Trường hợp chưa tìm thấy đơn đặt -->
        <div class="order-box-card text-center py-5">
          <?php if (empty($searchError)): ?>
            <i class="bi bi-search text-warning" style="font-size: 3rem;"></i>
            <h4 class="text-white fw-bold mt-3 mb-2">Tra Cứu Trạng Thái Đơn Món</h4>
            <p class="text-white-50 mb-4">Vui lòng nhập mã đơn đặt của bạn để kiểm tra tình trạng bếp phục vụ</p>

            <form action="index.php" method="GET" class="d-flex gap-2 justify-content-center mx-auto" style="max-width: 440px;">
              <input type="hidden" name="pg" value="order-status" />
              <input
                type="text"
                name="code"
                class="form-control form-control-custom"
                placeholder="Ví dụ: CG-01"
                value="<?= htmlspecialchars($rawCode ?? $orderCode ?? '') ?>"
                required />
              <button type="submit" class="btn btn-warning px-4 rounded-pill fw-bold text-dark text-nowrap flex-shrink-0" style="white-space: nowrap; min-width: 110px;">Tra cứu</button>
            </form>
          <?php else: ?>
            <i class="bi bi-exclamation-circle text-danger" style="font-size: 3rem;"></i>
            <h4 class="text-white fw-bold mt-3 mb-2">Không Tìm Thấy Đơn Đặt</h4>
            <p class="text-white-50 mb-0">Mã đơn bạn vừa nhập không tồn tại hoặc đã bị xóa khỏi hệ thống.</p>

            <?php $backToMenuUrl = Table::buildMenuUrl($currentTable ?? ''); ?>
            <div class="mt-4">
              <a href="<?= htmlspecialchars($backToMenuUrl) ?>" class="btn btn-warning px-4 py-2 rounded-pill fw-bold text-dark shadow-sm">
                <i class="bi bi-arrow-left me-1"></i> Quay lại Menu
              </a>
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if (!empty($order) && $order['status'] === 'completed' && $order['payment_status'] === 'paid'): ?>
        <div class="d-grid mt-3 mb-4">
          <a href="index.php?pg=home"
            class="btn btn-outline-warning rounded-pill py-2 fw-bold">
            <i class="bi bi-house-door me-2"></i>
            Quay lại trang chủ
          </a>
        </div>
      <?php endif; ?>
    </div>

  </main>

  <?php if (!empty($order) && $order['payment_status'] !== 'paid' && $order['status'] !== 'cancelled'): ?>
    <!-- FLYOUT THANH TOÁN (BOTTOM SHEET) -->
    <div class="payment-flyout-backdrop" id="paymentFlyoutBackdrop" onclick="closePaymentFlyout()"></div>
    <div class="payment-flyout-sheet" id="paymentFlyoutSheet">
      <!-- Drag handle -->
      <div class="payment-flyout-drag-handle"></div>

      <!-- Header Flyout -->
      <div class="payment-flyout-header d-flex align-items-center justify-content-between px-4 pt-2 pb-3 border-bottom border-secondary border-opacity-25">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-wallet2 text-warning fs-5"></i>
          <div>
            <h5 class="text-white fw-bold mb-0">Thanh Toán Đơn Đặt</h5>
            <small class="text-white-50">Mã đơn: <?= htmlspecialchars(Order::getDisplayCode($order)) ?></small>
          </div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle text-white-50 p-2 lh-1" onclick="closePaymentFlyout()" aria-label="Đóng flyout">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>

      <!-- Nội dung Flyout -->
      <div class="payment-flyout-body px-4 py-3 flex-grow-1" style="overflow-y: auto;">
        <!-- Tóm tắt số tiền -->
        <div class="bg-black bg-opacity-40 p-3 rounded-3 border border-secondary border-opacity-25 mb-3 text-center">
          <div class="text-white-50 small mb-1">Số tiền cần thanh toán</div>
          <div class="text-warning fw-bold fs-3"><?= number_format($order['total_amount'], 0, ',', '.') ?> đ</div>
        </div>

        <?php
        // Đọc cấu hình VietQR từ file cấu hình hệ thống
        $vietqrConfig = [
          'bank_id' => 'MB',
          'bank_name' => 'MBBank (Quân Đội)',
          'account_no' => '0987654321',
          'account_name' => 'CHINGU RESTAURANT',
          'template' => 'compact2',
          'prefix' => 'CG'
        ];
        $configFile = __DIR__ . '/../config/vietqr.json';
        if (file_exists($configFile)) {
          $loaded = json_decode(file_get_contents($configFile), true);
          if (is_array($loaded)) {
            $vietqrConfig = array_merge($vietqrConfig, $loaded);
          }
        }
        $transferContent = ($vietqrConfig['prefix'] ? $vietqrConfig['prefix'] . ' ' : '') . $order['order_code'];
        $vietqrImageUrl = "https://img.vietqr.io/image/{$vietqrConfig['bank_id']}-{$vietqrConfig['account_no']}-{$vietqrConfig['template']}.png?amount=" . intval($order['total_amount']) . "&addInfo=" . urlencode($transferContent) . "&accountName=" . urlencode($vietqrConfig['account_name']);
        $isBankDefault = (($order['payment_method'] ?? 'cash') === 'bank');
        ?>

        <!-- Nút chuyển tab Tiền Mặt / Chuyển Khoản -->
        <div class="d-grid gap-2 mb-3" style="grid-template-columns: 1fr 1fr;">
          <button
            type="button"
            id="tabPayCash"
            class="btn btn-sm fw-semibold rounded-pill py-2 <?= !$isBankDefault ? 'btn-warning text-dark' : 'btn-outline-secondary text-white-50' ?>"
            onclick="switchPaymentTab('cash')">
            <i class="bi bi-cash-stack me-1"></i> Tiền Mặt
          </button>
          <button
            type="button"
            id="tabPayBank"
            class="btn btn-sm fw-semibold rounded-pill py-2 <?= $isBankDefault ? 'btn-warning text-dark' : 'btn-outline-secondary text-white-50' ?>"
            onclick="switchPaymentTab('bank')">
            <i class="bi bi-qr-code-scan me-1"></i> Chuyển Khoản
          </button>
        </div>

        <!-- HÌNH THỨC CHUYỂN KHOẢN NGÂN HÀNG (VIETQR) -->
        <div id="paymentBankSection" class="payment-bank-section text-center <?= $isBankDefault ? '' : 'd-none' ?>">
          <!-- Khung mã QR -->
          <div class="bg-white p-3 rounded-4 d-inline-block shadow-lg mx-auto mb-3" style="max-width: 250px;">
            <img
              src="<?= htmlspecialchars($vietqrImageUrl) ?>"
              alt="Mã VietQR Thanh Toán Chingu"
              class="img-fluid rounded-2"
              style="display: block; width: 100%; height: auto;" />
          </div>

          <!-- Chi tiết thông tin chuyển khoản -->
          <div class="bg-dark bg-opacity-75 p-3 rounded-3 border border-secondary border-opacity-25 text-start small mb-3">
            <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-secondary border-opacity-25">
              <span class="text-white-50">Ngân hàng:</span>
              <span class="text-white fw-semibold"><?= htmlspecialchars($vietqrConfig['bank_name']) ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-secondary border-opacity-25">
              <span class="text-white-50">Số tài khoản:</span>
              <span class="text-warning fw-bold d-flex align-items-center gap-1">
                <?= htmlspecialchars($vietqrConfig['account_no']) ?>
                <button type="button" class="btn btn-link btn-sm text-warning p-0 ms-1 copy-btn" onclick="copyPaymentText('<?= htmlspecialchars($vietqrConfig['account_no']) ?>', this)" title="Sao chép số tài khoản">
                  <i class="bi bi-clipboard"></i>
                </button>
              </span>
            </div>
            <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-secondary border-opacity-25">
              <span class="text-white-50">Chủ tài khoản:</span>
              <span class="text-white fw-semibold"><?= htmlspecialchars($vietqrConfig['account_name']) ?></span>
            </div>
            <div class="d-flex justify-content-between align-items-center py-1 border-bottom border-secondary border-opacity-25">
              <span class="text-white-50">Số tiền:</span>
              <span class="text-warning fw-bold"><?= number_format($order['total_amount'], 0, ',', '.') ?> đ</span>
            </div>
            <div class="d-flex justify-content-between align-items-center py-1">
              <span class="text-white-50">Nội dung CK:</span>
              <span class="text-warning fw-bold d-flex align-items-center gap-1">
                <?= htmlspecialchars($transferContent) ?>
                <button type="button" class="btn btn-link btn-sm text-warning p-0 ms-1 copy-btn" onclick="copyPaymentText('<?= htmlspecialchars($transferContent) ?>', this)" title="Sao chép nội dung">
                  <i class="bi bi-clipboard"></i>
                </button>
              </span>
            </div>
          </div>

          <div class="alert alert-secondary py-2 small mb-0 text-white-50 border-0 bg-secondary bg-opacity-10 text-center">
            <i class="bi bi-info-circle me-1 text-warning"></i> Sau khi chuyển khoản thành công, thu ngân sẽ xác nhận và cập nhật đơn sang "Đã Thanh Toán".
          </div>
        </div>

        <!-- HÌNH THỨC TIỀN MẶT (HƯỚNG DẪN RA QUẦY THU NGÂN) -->
        <div id="paymentCashSection" class="payment-cash-section text-center py-2 <?= !$isBankDefault ? '' : 'd-none' ?>">
          <h5 class="text-white fw-bold mb-2">Thanh Toán Bằng Tiền Mặt Tại Quầy</h5>
          <p class="text-white-50 small px-2 mb-4">
            Quý khách vui lòng di chuyển đến <strong class="text-warning">Quầy Thu Ngân</strong> của nhà hàng Chingu để thực hiện thanh toán cho đơn món này.
          </p>

          <div class="bg-dark bg-opacity-75 p-3 rounded-3 border border-secondary border-opacity-25 text-start small mb-4">
            <div class="d-flex justify-content-between py-1 border-bottom border-secondary border-opacity-25">
              <span class="text-white-50">Vị trí bàn phục vụ:</span>
              <span class="text-warning fw-bold"><?= htmlspecialchars($order['table_number'] ?? 'Chưa chọn bàn') ?></span>
            </div>
            <div class="d-flex justify-content-between py-1 border-bottom border-secondary border-opacity-25">
              <span class="text-white-50">Mã đơn đặt món:</span>
              <span class="text-white fw-bold"><?= htmlspecialchars(Order::getDisplayCode($order)) ?></span>
            </div>
            <div class="d-flex justify-content-between py-1">
              <span class="text-white-50">Số tiền thanh toán:</span>
              <span class="text-warning fw-bold fs-6"><?= number_format($order['total_amount'], 0, ',', '.') ?> đ</span>
            </div>
          </div>

          <div class="p-3 rounded-3 bg-warning bg-opacity-10 border border-warning border-opacity-25 text-warning small text-start mb-3">
            <i class="bi bi-bell-fill me-1"></i>
            <strong>Lưu ý:</strong> Vui lòng đọc <span class="fw-bold">Mã đơn <?= htmlspecialchars(Order::getDisplayCode($order)) ?></span> hoặc số <span class="fw-bold"><?= htmlspecialchars($order['table_number'] ?? 'bàn') ?></span> cho nhân viên thu ngân để in hóa đơn và hoàn tất đơn đặt.
          </div>
        </div>

        <div class="mt-4 pt-2">
          <button type="button" class="btn btn-outline-light w-100 rounded-pill py-2 fw-semibold" onclick="closePaymentFlyout()">
            Đóng và Tiếp Tục Theo Dõi
          </button>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <style>
    /* Tiến trình theo dõi đơn đặt */
    .order-progress-track {
      margin: 24px 0 16px 0;
    }

    .order-progress-track::before,
    .order-progress-fill {
      display: none !important;
    }

    .track-step {
      position: relative;
      z-index: 2;
      text-align: center;
      flex: 1;
    }

    .step-dot {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      background: #252021;
      border: 2px solid rgba(255, 255, 255, 0.2);
      color: rgba(255, 255, 255, 0.45);
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 8px auto;
      font-size: 1.15rem;
      transition: all 0.3s ease;
    }

    .step-label {
      font-size: 0.82rem;
      color: rgba(255, 255, 255, 0.6);
      font-weight: 500;
      transition: all 0.3s ease;
    }

    .track-step.completed .step-dot {
      background: #10b981;
      border-color: #34d399;
      color: #ffffff;
    }

    .track-step.completed .step-label {
      color: #ffffff;
    }

    .track-step.active .step-dot {
      background: linear-gradient(135deg, #e63946, #b81b24);
      border-color: #ff4d5a;
      color: #ffffff;
      box-shadow: 0 0 18px rgba(230, 57, 70, 0.7);
      animation: pulse-step-glow 2s infinite;
    }

    .track-step.active .step-label {
      color: var(--accent-gold);
      font-weight: 700;
    }

    @keyframes pulse-step-glow {
      0% {
        box-shadow: 0 0 0 0 rgba(230, 57, 70, 0.7);
      }

      70% {
        box-shadow: 0 0 0 12px rgba(230, 57, 70, 0);
      }

      100% {
        box-shadow: 0 0 0 0 rgba(230, 57, 70, 0);
      }
    }

    /* Flyout Thanh Toán */
    .payment-flyout-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.75);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      z-index: 1080;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .payment-flyout-backdrop.show {
      opacity: 1;
      pointer-events: auto;
    }

    .payment-flyout-sheet {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      width: 100%;
      max-width: 500px;
      margin: 0 auto;
      background: #191516;
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-bottom: none;
      border-radius: 20px 20px 0 0;
      z-index: 1090;
      transform: translateY(100%);
      transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
      display: flex;
      flex-direction: column;
      overflow: hidden;
      box-shadow: 0 -10px 40px rgba(0, 0, 0, 0.85);
      height: calc(100vh - var(--current-navbar-height, 56px));
      height: calc(100dvh - var(--current-navbar-height, 56px));
      max-height: calc(100dvh - var(--current-navbar-height, 56px));
    }

    @media (min-width: 576px) {
      .payment-flyout-sheet {
        left: 50%;
        right: auto;
        transform: translate(-50%, 100%);
      }
    }

    .payment-flyout-sheet.open {
      transform: translateY(0);
    }

    @media (min-width: 576px) {
      .payment-flyout-sheet.open {
        transform: translate(-50%, 0);
      }
    }

    .payment-flyout-drag-handle {
      width: 44px;
      height: 4px;
      background: rgba(255, 255, 255, 0.25);
      border-radius: 4px;
      margin: 10px auto 4px auto;
    }

    @media (max-width: 575.98px) {
      .step-dot {
        width: 36px;
        height: 36px;
        font-size: 0.95rem;
      }

      .step-label {
        font-size: 0.75rem;
      }
    }
  </style>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="public/js/main.js"></script>
  <?php
  if (
    !empty($order) &&
    isset($_SESSION['last_order']['order_code']) &&
    $_SESSION['last_order']['order_code'] === $order['order_code']
  ):
    unset($_SESSION['last_order']);
  ?>
    <script>
      localStorage.removeItem("chingu_cart");
    </script>
  <?php endif; ?>
  <script>
    // Trạng thái tự động làm mới, flyout thanh toán & dropdown bàn
    let timeLeft = 5;
    let isPaymentFlyoutOpen = false;
    let isTableDropdownOpen = false;

    function isAutoRefreshPaused() {
      return isPaymentFlyoutOpen || isTableDropdownOpen;
    }

    function updateNavHeight() {
      const navbar = document.querySelector('.custom-navbar');
      if (navbar) {
        const navHeight = navbar.offsetHeight;
        document.documentElement.style.setProperty('--current-navbar-height', navHeight + 'px');
      }
    }

    window.addEventListener('resize', updateNavHeight);
    document.addEventListener('DOMContentLoaded', function() {
      updateNavHeight();
      const headerTableBadge = document.querySelector('.header-table-badge');
      if (headerTableBadge) {
        headerTableBadge.addEventListener('show.bs.dropdown', function() {
          isTableDropdownOpen = true;
        });
        headerTableBadge.addEventListener('hidden.bs.dropdown', function() {
          isTableDropdownOpen = false;
        });
      }
    });

    function switchPaymentTab(method) {
      const tabCash = document.getElementById('tabPayCash');
      const tabBank = document.getElementById('tabPayBank');
      const cashSection = document.getElementById('paymentCashSection');
      const bankSection = document.getElementById('paymentBankSection');

      const isBank = (method === 'bank');
      if (cashSection) cashSection.classList.toggle('d-none', isBank);
      if (bankSection) bankSection.classList.toggle('d-none', !isBank);

      if (tabCash) {
        tabCash.className = 'btn btn-sm fw-semibold rounded-pill py-2 ' + (!isBank ? 'btn-warning text-dark' : 'btn-outline-secondary text-white-50');
      }
      if (tabBank) {
        tabBank.className = 'btn btn-sm fw-semibold rounded-pill py-2 ' + (isBank ? 'btn-warning text-dark' : 'btn-outline-secondary text-white-50');
      }
    }

    function openPaymentFlyout() {
      updateNavHeight();
      const backdrop = document.getElementById('paymentFlyoutBackdrop');
      const sheet = document.getElementById('paymentFlyoutSheet');
      if (backdrop) backdrop.classList.add('show');
      if (sheet) sheet.classList.add('open');

      // Tạm dừng tự động làm mới trang
      isPaymentFlyoutOpen = true;
    }

    function closePaymentFlyout() {
      const backdrop = document.getElementById('paymentFlyoutBackdrop');
      const sheet = document.getElementById('paymentFlyoutSheet');
      if (backdrop) backdrop.classList.remove('show');
      if (sheet) sheet.classList.remove('open');

      // Khôi phục tiếp tục tự động làm mới trang
      isPaymentFlyoutOpen = false;
    }

    // Đóng flyout khi nhấn phím Escape
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        closePaymentFlyout();
      }
    });

    // Hàm sao chép thông tin ngân hàng kèm hiệu ứng
    function copyPaymentText(text, btn) {
      if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
          const icon = btn.querySelector('i');
          if (icon) {
            const originalClass = icon.className;
            icon.className = 'bi bi-check-lg text-success';
            setTimeout(() => {
              icon.className = originalClass;
            }, 1500);
          }
        });
      }
    }

    <?php if (
      !empty($order) &&
      $order['status'] !== 'cancelled' &&
      !(
        $order['status'] === 'completed' &&
        $order['payment_status'] === 'paid'
      )
    ): ?> // Tự động làm mới trạng thái đơn ngầm sau mỗi 5 giây (dừng khi đang mở flyout hoặc dropdown bàn)
      setInterval(() => {
        if (isAutoRefreshPaused()) return;
        timeLeft--;
        if (timeLeft <= 0) {
          window.location.reload();
        }
      }, 1000);
    <?php endif; ?>
  </script>
</body>

</html>