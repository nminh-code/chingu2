                </div>
                </main>
                </div>
                </div>

                <!-- Bootstrap 5 Bundle JS CDN -->
                <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
                <!-- SB Admin Scripts -->
                <script src="assets/js/scripts.js"></script>
                <!-- Simple-DataTables CDN -->
                <script src="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/umd/simple-datatables.min.js" crossorigin="anonymous"></script>
                <script>
                    window.addEventListener('DOMContentLoaded', event => {
                        const datatablesSimple = document.getElementById('datatablesSimple');
                        const ordersDataTable = document.getElementById('ordersDataTable');
                        const tablesDataTable = document.getElementById('tablesDataTable');

                        let tableElement = datatablesSimple || ordersDataTable || tablesDataTable;

                        if (tableElement) {
                            let tableOptions = {
                                paging: false,
                                perPageSelect: false,
                                labels: {
                                    placeholder: "Tìm kiếm nhanh...",
                                    perPage: "bản ghi / trang",
                                    noRows: "Không có dữ liệu trong bảng",
                                    info: "Hiển thị tổng số {rows} bản ghi",
                                }
                            };

                            // Chỉ tắt sắp xếp ở Quản lý đơn đặt và Bàn ăn
                            if (
                                tableElement.id === 'ordersDataTable' ||
                                tableElement.id === 'tablesDataTable'
                            ) {
                                let columnCount = tableElement.tHead.rows[0].cells.length;
                                let columns = [];

                                for (let i = 0; i < columnCount; i++) {
                                    columns.push({
                                        select: i,
                                        sortable: false
                                    });
                                }

                                tableOptions.columns = columns;
                            }

                            window.adminDataTable = new simpleDatatables.DataTable(
                                tableElement,
                                tableOptions
                            );
                        }
                    });
                </script>
                </body>

                </html>