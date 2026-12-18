<!doctype html>
<html lang="vi">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Xác Nhận Đặt Món - Chingu Korean Restaurant</title>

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

  <!-- Custom CSS kế thừa từ landing page & menu -->
  <link rel="stylesheet" href="public/css/style.css" />

  <?php $hasLastOrder = !empty($lastOrder); ?>
  <style>
    body:not(.order-success-mode) .order-page-wrapper {
      padding-bottom: calc(124px + env(safe-area-inset-bottom, 0px)) !important;
    }

    body.order-success-mode {
      padding-bottom: 0 !important;
    }

    .order-page-wrapper.order-success-mode {
      min-height: 100vh !important;
      padding-top: 85px !important;
      padding-bottom: 25px !important;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      box-sizing: border-box;
    }

    @media (max-width: 575.98px) {
      .order-page-wrapper.order-success-mode {
        min-height: auto !important;
        padding-top: 78px !important;
        padding-bottom: 25px !important;
        display: block;
      }
    }

    #orderSuccessScreen {
      padding-top: 0 !important;
      padding-bottom: 0 !important;
      max-width: 440px !important;
      width: 100%;
      margin-left: auto;
      margin-right: auto;
    }

    #orderSuccessScreen .order-summary-box {
      background: #181516;
      border: 1px solid rgba(255, 255, 255, 0.08);
      border-radius: 14px;
      max-height: none;
      padding: 0.85rem 1rem !important;
      margin-bottom: 0.85rem !important;
    }

    #orderSuccessScreen .order-success-icon {
      width: 54px;
      height: 54px;
      border-radius: 50%;
      background-color: rgba(25, 135, 84, 0.2);
      border: 2px solid #198754;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 0.65rem auto;
    }

    #orderSuccessScreen .order-success-icon i {
      font-size: 1.7rem !important;
    }

    #orderSuccessScreen h3 {
      font-size: 1.35rem;
      margin-bottom: 0.2rem !important;
    }

    #orderSuccessScreen .order-code-title {
      font-size: 1.05rem !important;
      margin-bottom: 0.85rem !important;
    }

    #orderSuccessScreen .order-summary-box hr {
      margin: 0.45rem 0 !important;
    }

    #orderSuccessScreen .order-summary-box .info-row {
      margin-bottom: 0.35rem !important;
    }

    #orderSuccessScreen .order-desc-note {
      font-size: 0.825rem;
      line-height: 1.4;
      margin-bottom: 0.85rem !important;
    }

    #orderSuccessScreen .btn-view-status {
      padding: 0.5rem 1.5rem !important;
      font-size: 0.95rem;
    }
  </style>
</head>

<?php $showOrderNotice = !empty($currentTable) && !empty($activeOrders); ?>
<body class="<?= $hasLastOrder ? 'order-success-mode' : '' ?><?= $showOrderNotice ? ' has-order-notice' : '' ?>">

  <!-- =========================================================================
       1. HEADER / NAVBAR CỐ ĐỊNH
       ========================================================================= -->
  <nav class="navbar custom-navbar order-navbar<?= $showOrderNotice ? ' pb-0' : '' ?>">
    <div class="container d-flex align-items-center justify-content-between">
      <!-- Logo Nhà hàng Chingu -->
      <a
        class="navbar-brand text-white fw-bold d-flex align-items-center gap-2"
        href="index.php">
        <span>CHINGU <small class="fw-normal text-warning">RESTAURANT</small></span>
      </a>

      <?php
      $headerStatusMap = [
        'pending' => 'Chờ xác nhận',
        'preparing' => 'Đang nấu',
        'served' => 'Đã phục vụ',
      ];
      ?>
      <!-- Huy hiệu bàn ăn + dropdown các đơn đang đặt -->
      <div id="headerTableBadge" class="dropdown header-table-badge d-flex align-items-center <?= empty($currentTable) ? 'd-none' : '' ?>">
        <button
          type="button"
          class="btn badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold shadow-sm d-inline-flex align-items-center gap-1 border-0"
          data-bs-toggle="dropdown"
          aria-expanded="false"
          style="font-size: 0.9rem; letter-spacing: 0.3px;">
          <span id="headerDisplayTableName"><?= htmlspecialchars($currentTable ?? '') ?></span>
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
    </div>
    <?php if ($showOrderNotice): ?>
      <div class="header-order-notice-bar">
        Theo dõi các đơn đã đặt tại nút nhãn bàn màu vàng <i class="bi bi-arrow-up ms-1"></i>
      </div>
    <?php endif; ?>
  </nav>

  <!-- =========================================================================
       2. HERO BANNER TRANG XÁC NHẬN ĐẶT MÓN
       ========================================================================= -->
  <header class="menu-hero-header order-hero-banner <?= $hasLastOrder ? 'd-none' : '' ?>" id="orderHeroBanner">
    <div class="container text-center">
      <h1 class="menu-hero-title mb-0">Xác Nhận Đặt Món</h1>
    </div>
  </header>

  <!-- =========================================================================
       3. NỘI DUNG CHÍNH: XÁC NHẬN ĐƠN & THANH TOÁN
       ========================================================================= -->
  <main class="order-page-wrapper <?= $hasLastOrder ? 'order-success-mode' : 'py-3 py-lg-4' ?>" id="orderPageWrapper">
    <?php if (!empty($orderError)): ?>
      <div class="container mt-3">
        <div class="alert alert-danger" role="alert"><?= htmlspecialchars($orderError) ?></div>
      </div>
    <?php endif; ?>
    <div class="container">

      <!-- =====================================================================
           MÀN HÌNH HOÀN TẤT ĐẶT MÓN THÀNH CÔNG (HIỂN THỊ THẲNG VÀO NỀN WEB)
           ===================================================================== -->

      <!-- GIAO DIỆN KHI GIỎ HÀNG TRỐNG -->
      <div id="orderEmptyState" class="order-box-card text-center py-5 d-none">
        <div class="mb-3">
          <i class="bi bi-bag-x text-white-50" style="font-size: 4rem;"></i>
        </div>
        <h3 class="text-white fw-bold mb-2">Chưa Có Món Nào Được Chọn</h3>
        <p class="text-white-50 mb-4">
          Giỏ hàng của bạn đang trống. Hãy quay lại thực đơn để chọn các món nướng và lẩu hấp dẫn nhé!
        </p>
        <?php
        $emptyMenuUrl = Table::buildMenuUrl($currentTable ?? '');
        ?>
        <a href="<?= htmlspecialchars($emptyMenuUrl) ?>" id="btnEmptyMenu" class="btn btn-order-empty-menu px-4 py-2 rounded-pill fw-semibold shadow-sm">
          <i class="bi bi-grid-fill me-2"></i> Khám Phá Thực Đơn Ngay
        </a>
      </div>

      <!-- GIAO DIỆN KHI ĐÃ CÓ MÓN ĂN -->
      <div id="orderContentWrap" class="row g-4 <?= $hasLastOrder ? 'd-none' : '' ?>">

        <!-- CỘT TRÁI: DANH SÁCH MÓN ĐÃ CHỌN & THÔNG TIN KHÁCH HÀNG -->
        <div class="col-lg-7">

          <!-- KHỐI 1: DANH SÁCH CÁC MÓN ĐÃ THÊM -->
          <div class="order-box-card">
            <div class="order-box-header d-flex align-items-center justify-content-between">
              <h4 class="order-box-title">
                <i class="bi bi-bag-check-fill text-warning"></i>
                Danh Sách Món Đã Chọn
              </h4>
              <span class="badge bg-danger rounded-pill px-3 py-1" id="orderSummaryBadge">
                0 món
              </span>
            </div>

            <!-- Danh sách từng món được render động -->
            <div class="order-items-container" id="orderItemsContainer"></div>

            <!-- Tổng kết tiền món -->
            <div class="pt-3 mt-3 border-top border-secondary border-opacity-25">
              <div class="d-flex justify-content-between text-white-50 mb-2 small">
                <span>Tạm tính tiền món:</span>
                <span class="text-white fw-semibold" id="subtotalAmount">0 đ</span>
              </div>
              <div class="d-flex justify-content-between text-white-50 mb-2 small">
                <span>Phí dịch vụ & VAT:</span>
                <span class="text-success fw-semibold">0 đ (Miễn phí)</span>
              </div>
              <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25">
                <span class="text-white-50 small">Tổng cộng thanh toán:</span>
                <span class="text-warning fw-bold fs-6" id="grandTotalAmount">0 đ</span>
              </div>
            </div>
          </div>

        </div>

        <!-- CỘT PHẢI: GHI CHÚ ĐƠN ĐẶT -->
        <div class="col-lg-5">
          <div class="order-box-card">
            <div class="order-box-header">
              <h4 class="order-box-title">
                <i class="bi bi-chat-left-text-fill text-warning"></i>
                Ghi Chú
              </h4>
            </div>

            <div>
              <label for="custOrderNote" class="form-label text-white-50 small mb-2">
                Ghi chú cho bếp hoặc nhân viên phục vụ (không bắt buộc)
              </label>
              <textarea
                class="form-control form-control-custom"
                id="custOrderNote"
                rows="5"
                placeholder="Nhập ghi chú hoặc yêu cầu món ăn (ví dụ: ít cay, không hành...)"></textarea>
            </div>
          </div>
        </div>

      </div>

    </div>
  </main>

  <!-- Form gửi đơn đặt bằng PHP POST -->
  <form id="orderSubmitForm" action="index.php?pg=order-submit" method="POST" class="d-none">
    <input type="hidden" name="customer_name" id="postCustomerName" />
    <input type="hidden" name="table_number" id="postTableNumber" />
    <input type="hidden" name="note" id="postOrderNote" />
    <input type="hidden" name="payment_method" id="postPaymentMethod" />
    <div id="postOrderItems"></div>
  </form>

  <!-- =========================================================================
       THANH CHÂN TRANG ĐẶT MÓN
       ========================================================================= -->
  <div class="order-bottom-footer-bar <?= $hasLastOrder ? 'd-none' : '' ?>" id="orderBottomFooterBar">
    <div class="order-footer-inner">
      <div>
        <button type="button" class="btn btn-order-submit-footer rounded-pill" id="btnPlaceOrderBottom">
          Đặt Món Ngay
        </button>
      </div>
      <div class="mt-2">
        <a href="<?= htmlspecialchars($emptyMenuUrl) ?>" id="btnBackToMenuBottom" class="btn btn-outline-light w-100 rounded-pill py-2 fw-semibold">
          Quay lại
        </a>
      </div>
    </div>
  </div>

  <!-- Toast thông báo nhỏ -->
  <div class="food-toast-alert" id="orderToastAlert">
    <i class="bi bi-check-circle-fill"></i>
    <span id="orderToastText">Đã cập nhật đơn đặt</span>
  </div>

  <!-- Bootstrap 5 Bundle JS CDN -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- Custom JS chung -->
  <script src="public/js/main.js"></script>

  <!-- Script xử lý dữ liệu đơn đặt & thanh toán -->
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const orderEmptyState = document.getElementById("orderEmptyState");
      const orderContentWrap = document.getElementById("orderContentWrap");
      const orderItemsContainer = document.getElementById("orderItemsContainer");
      const orderSummaryBadge = document.getElementById("orderSummaryBadge");
      const subtotalAmount = document.getElementById("subtotalAmount");
      const grandTotalAmount = document.getElementById("grandTotalAmount");

      const orderBottomFooterBar = document.getElementById("orderBottomFooterBar");
      const btnPlaceOrderBottom = document.getElementById("btnPlaceOrderBottom");

      let cart = [];
      let resolvedTableName = <?= json_encode($currentTable ?? '') ?>;

      // Đọc giỏ hàng từ localStorage
      function loadCartFromStorage() {
        try {
          const data = localStorage.getItem("chingu_cart");
          if (data) {
            cart = JSON.parse(data);
          } else {
            cart = [];
          }
        } catch (e) {
          cart = [];
        }
      }

      // Lưu giỏ hàng vào localStorage
      function saveCartToStorage() {
        try {
          localStorage.setItem("chingu_cart", JSON.stringify(cart));
        } catch (e) {}
      }

      // Định dạng tiền tệ
      function formatMoney(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".") + " đ";
      }

      // Toast thông báo
      let toastTimer = null;

      function showToast(msg) {
        if (!orderToast) return;
        orderToastText.textContent = msg;
        orderToast.classList.add("show");
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
          orderToast.classList.remove("show");
        }, 2400);
      }

      // Render giao diện đơn đặt
      function renderOrderPage() {
        const successScreen = document.getElementById("orderSuccessScreen");
        const heroBanner = document.getElementById("orderHeroBanner");
        const pageWrapper = document.getElementById("orderPageWrapper");

        // TRƯỜNG HỢP 1: Có món trong giỏ hàng -> Khách đang xác nhận đặt món
        if (cart && cart.length > 0) {
          // Ẩn màn hình thành công cũ (nếu có)
          if (successScreen) successScreen.classList.add("d-none");
          document.body.classList.remove("order-success-mode");
          if (pageWrapper) {
            pageWrapper.classList.remove("order-success-mode");
            pageWrapper.classList.add("py-4", "py-lg-5");
          }
          if (heroBanner) heroBanner.classList.remove("d-none");

          if (orderEmptyState) orderEmptyState.classList.add("d-none");
          if (orderContentWrap) orderContentWrap.classList.remove("d-none");
          if (orderBottomFooterBar) orderBottomFooterBar.classList.remove("d-none");

          const totalItems = cart.reduce((sum, item) => sum + item.qty, 0);
          const totalPrice = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);

          if (orderSummaryBadge) orderSummaryBadge.textContent = `${totalItems} món`;
          if (subtotalAmount) subtotalAmount.textContent = formatMoney(totalPrice);
          if (grandTotalAmount) grandTotalAmount.textContent = formatMoney(totalPrice);

          // Render danh sách món
          let html = "";
          cart.forEach((item) => {
            const itemTotal = item.price * item.qty;
            html += `
              <div class="order-item-entry" data-id="${item.id}">
                <img src="${item.img || 'public/assets/images/logo.png'}" alt="${item.name}" class="order-item-thumb" />
                <div class="order-item-details">
                  <div class="order-item-name">${item.name}</div>
                  <div class="order-item-meta">${formatMoney(item.price)} / món</div>
                  ${item.note ? `<div class="order-item-note"><i class="bi bi-pencil-square me-1"></i>Lưu ý: ${item.note}</div>` : ''}
                  
                  <!-- Nút tăng giảm số lượng (+, -) -->
                  <div class="d-flex align-items-center mt-2">
                    <div class="cart-item-stepper d-flex align-items-center">
                      <button type="button" class="btn-cart-stepper btn-order-minus" data-id="${item.id}" aria-label="Giảm">
                        <i class="bi bi-dash"></i>
                      </button>
                      <span class="cart-stepper-qty px-2">${item.qty}</span>
                      <button type="button" class="btn-cart-stepper btn-order-plus" data-id="${item.id}" aria-label="Tăng">
                        <i class="bi bi-plus"></i>
                      </button>
                    </div>
                  </div>
                </div>

                <div class="order-item-price-col">
                  <div class="order-item-total">${formatMoney(itemTotal)}</div>
                </div>
              </div>
            `;
          });

          orderItemsContainer.innerHTML = html;

          // Gắn sự kiện tăng số lượng
          orderItemsContainer.querySelectorAll(".btn-order-plus").forEach((btn) => {
            btn.addEventListener("click", function() {
              const id = this.getAttribute("data-id");
              const item = cart.find(i => i.id === id);
              if (item) {
                item.qty++;
                saveCartToStorage();
                renderOrderPage();
              }
            });
          });

          // Gắn sự kiện giảm số lượng (nếu giảm dưới 1 thì xóa khỏi danh sách)
          orderItemsContainer.querySelectorAll(".btn-order-minus").forEach((btn) => {
            btn.addEventListener("click", function() {
              const id = this.getAttribute("data-id");
              const item = cart.find(i => i.id === id);
              if (item) {
                if (item.qty > 1) {
                  item.qty--;
                } else {
                  cart = cart.filter(i => i.id !== id);
                  showToast("Đã xóa món khỏi đơn đặt");
                }
                saveCartToStorage();
                renderOrderPage();
              }
            });
          });
        } else {
          // TRƯỜNG HỢP 2: Giỏ hàng trống (!cart || cart.length === 0)
          // Nếu có màn hình hoàn tất đơn (trường hợp vừa tạo đơn xong rồi reload trang) -> Giữ nguyên
          if (successScreen && !successScreen.classList.contains("d-none")) {
            return;
          }

          // Nếu không có món và cũng không có đơn thành công -> Hiện thông báo giỏ hàng trống
          if (orderEmptyState) orderEmptyState.classList.remove("d-none");
          if (orderContentWrap) orderContentWrap.classList.add("d-none");
          if (orderBottomFooterBar) orderBottomFooterBar.classList.add("d-none");
        }
      }

      let confirmedOrderTrackingCode = <?= json_encode($lastOrder['order_code'] ?? '') ?>;

      // Nút xem trạng thái đơn trong modal
      const btnViewOrderStatus = document.getElementById("btnViewOrderStatus");
      if (btnViewOrderStatus) {
        btnViewOrderStatus.addEventListener("click", function(e) {
          const codeToTrack = confirmedOrderTrackingCode || document.getElementById("confirmedOrderCode")?.textContent?.replace("#", "").trim();
          if (codeToTrack) {
            window.location.href = "index.php?pg=order-status&code=" + encodeURIComponent(codeToTrack);
          }
        });
      }

      // Hàm gửi đơn đặt bằng form POST
      function handlePlaceOrder() {
        if (!cart || cart.length === 0) {
          alert("Giỏ hàng của bạn đang trống!");
          return;
        }

        const orderForm = document.getElementById("orderSubmitForm");
        const postOrderItems = document.getElementById("postOrderItems");
        const noteEl = document.getElementById("custOrderNote");

        document.getElementById("postCustomerName").value = "";
        document.getElementById("postTableNumber").value = resolvedTableName;
        document.getElementById("postOrderNote").value = noteEl ? noteEl.value.trim() : "";
        document.getElementById("postPaymentMethod").value = "cash";

        // Tạo các ô dữ liệu món ăn để PHP nhận được mảng items
        postOrderItems.textContent = "";
        let fields = ["id", "product_id", "variant", "name", "price", "qty", "note"];

        for (let i = 0; i < cart.length; i++) {
          for (let j = 0; j < fields.length; j++) {
            let input = document.createElement("input");
            input.type = "hidden";
            input.name = "items[" + i + "][" + fields[j] + "]";
            input.value = cart[i][fields[j]] || "";
            postOrderItems.appendChild(input);
          }
        }

        if (btnPlaceOrderBottom) {
          btnPlaceOrderBottom.disabled = true;
          btnPlaceOrderBottom.textContent = "Đang xử lý đơn...";
        }

        orderForm.submit();
      }

      // Bấm nút Đặt Món Ngay ở thanh chân trang
      if (btnPlaceOrderBottom) {
        btnPlaceOrderBottom.addEventListener("click", handlePlaceOrder);
      }

      // Đồng bộ bàn ăn từ query param hoặc localStorage nếu chưa có
      const urlParams = new URLSearchParams(window.location.search);
      let tableParam = urlParams.get("table") || localStorage.getItem("chingu_table");
      if (tableParam) {
        if (!isNaN(tableParam) && !tableParam.toString().startsWith("Bàn")) {
          tableParam = "Bàn " + tableParam.toString().padStart(2, "0");
        } else if (!tableParam.toString().toLowerCase().includes("bàn")) {
          tableParam = "Bàn " + tableParam;
        }
        resolvedTableName = tableParam;

        const headerBadge = document.getElementById("headerTableBadge");
        const headerTableName = document.getElementById("headerDisplayTableName");
        if (headerTableName) {
          headerTableName.textContent = tableParam;
        }
        if (headerBadge) {
          headerBadge.classList.remove("d-none");
        }

        // Cập nhật nút quay về menu của đúng bàn đó
        const tableMatch = tableParam.toString().trim().match(/^bàn\s*0*(\d+)$/i);
        const shortTableParam = tableMatch ? tableMatch[1] : tableParam;
        const targetMenuHref = "index.php?pg=menu&table=" + encodeURIComponent(shortTableParam);

        const btnEmptyMenu = document.getElementById("btnEmptyMenu");
        if (btnEmptyMenu) {
          btnEmptyMenu.href = targetMenuHref;
        }
        const btnBackToMenuBottom = document.getElementById("btnBackToMenuBottom");
        if (btnBackToMenuBottom) {
          btnBackToMenuBottom.href = targetMenuHref;
        }
      }

      // Xóa giỏ hàng sau khi PHP đã lưu đơn thành công
      if (<?= $hasLastOrder ? 'true' : 'false' ?>) {
        localStorage.removeItem("chingu_cart");
      }

      // Khởi chạy khi load trang
      loadCartFromStorage();
      renderOrderPage();
    });
  </script>
</body>

</html>
