<!doctype html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bill tổng - <?= htmlspecialchars($table['table_number']) ?></title>

    <style>
        body {
            max-width: 720px;
            margin: 24px auto;
            padding: 0 12px;
            font: 14px Arial, sans-serif;
            color: #000;
        }

        .center {
            text-align: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th,
        td {
            padding: 10px 4px;
            border-bottom: 1px dashed #aaa;
            text-align: left;
            vertical-align: top;
        }

        .number {
            text-align: right;
            white-space: nowrap;
        }

        .note {
            display: block;
            margin-top: 4px;
            font-size: 12px;
        }

        .total {
            margin-top: 20px;
            text-align: right;
            font-size: 18px;
            font-weight: bold;
        }

        .actions {
            margin: 24px 0;
            text-align: center;
        }

        @page {
            margin: 12mm;
        }

        @media print {
            body {
                margin: 0 auto;
                padding: 0;
            }

            .actions {
                display: none;
            }

            tr {
                break-inside: avoid;
            }

            thead {
                display: table-header-group;
            }
        }
    </style>
</head>

<body>
    <div class="center">
        <h2>CHINGU RESTAURANT</h2>
        <h3>BILL TỔNG</h3>
        <p><strong><?= htmlspecialchars($table['table_number']) ?></strong></p>
        <p>Các đơn chưa thanh toán</p>
    </div>

    <?php if (empty($billItems)): ?>
        <p class="center">Bàn này không có món chưa thanh toán.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Món ăn</th>
                    <th class="number">SL</th>
                    <th class="number">Đơn giá</th>
                    <th class="number">Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($billItems as $item): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($item['product_name']) ?>
                            <?php if (!empty($item['note'])): ?>
                                <small class="note">
                                    Ghi chú: <?= htmlspecialchars($item['note']) ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td class="number"><?= (int)$item['quantity'] ?></td>
                        <td class="number">
                            <?= number_format($item['price'], 0, ',', '.') ?> đ
                        </td>
                        <td class="number">
                            <?= number_format($item['subtotal'], 0, ',', '.') ?> đ
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total">
            Tổng cần thanh toán:
            <?= number_format($totalAmount, 0, ',', '.') ?> đ
        </div>

        <div class="actions">
            <button type="button" onclick="window.print()">In bill tổng</button>
        </div>

        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    <?php endif; ?>
</body>

</html>
