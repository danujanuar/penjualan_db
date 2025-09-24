<?php
require_once 'koneksi.php';

// Cek login
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get today's sales
$stmt = $conn->prepare("SELECT COUNT(*) as total_sales, SUM(total_amount) as revenue FROM sales WHERE DATE(created_at) = CURDATE()");
$stmt->execute();
$today_sales = $stmt->get_result()->fetch_assoc();

// Get low stock products
$stmt = $conn->prepare("SELECT COUNT(*) as low_stock FROM products WHERE stok < 10");
$stmt->execute();
$low_stock = $stmt->get_result()->fetch_assoc();

// Get recent sales
$stmt = $conn->prepare("SELECT s.invoice_no, c.nama as customer, s.total_amount, s.created_at 
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        ORDER BY s.created_at DESC LIMIT 5");
$stmt->execute();
$recent_sales = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Aplikasi Penjualan</a>
            <div class="ms-auto">
                <a href="logout.php" class="btn btn-outline-light">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Dashboard Admin</h2>
        
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-white bg-success mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Penjualan Hari Ini</h5>
                        <p class="card-text display-6"><?php echo $today_sales['total_sales'] ?? 0; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-info mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Pendapatan Hari Ini</h5>
                        <p class="card-text display-6">Rp <?php echo number_format($today_sales['revenue'] ?? 0, 0, ',', '.'); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-warning mb-3">
                    <div class="card-body">
                        <h5 class="card-title">Stok Menipis</h5>
                        <p class="card-text display-6"><?php echo $low_stock['low_stock'] ?? 0; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>Manajemen Produk</h5>
                        <a href="products.php" class="btn btn-sm btn-primary">Kelola Produk</a>
                    </div>
                    <div class="card-body">
                        <p>Kelola produk, tambah, edit, atau hapus produk dari katalog.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>Transaksi Penjualan</h5>
                        <a href="pos.php" class="btn btn-sm btn-success">Kasir</a>
                    </div>
                    <div class="card-body">
                        <p>Buat transaksi penjualan baru atau lihat riwayat transaksi.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5>Transaksi Terakhir</h5>
                <a href="sales_list.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Pelanggan</th>
                                <th>Total</th>
                                <th>Tanggal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($sale = $recent_sales->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $sale['invoice_no']; ?></td>
                                <td><?php echo $sale['customer'] ?: 'Umum'; ?></td>
                                <td>Rp <?php echo number_format($sale['total_amount'], 0, ',', '.'); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>