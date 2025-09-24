<?php
require_once 'koneksi.php';

// Get categories
$stmt = $conn->prepare("SELECT * FROM categories ORDER BY nama");
$stmt->execute();
$categories = $stmt->get_result();

// Get products
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT p.*, c.nama as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.stok > 0";
$params = [];
$types = '';

if ($category_filter) {
    $query .= " AND p.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}

if ($search) {
    $query .= " AND (p.nama LIKE ? OR p.deskripsi LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

$query .= " ORDER BY p.nama";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .product-card {
            transition: transform 0.2s;
            height: 100%;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .product-img {
            height: 200px;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Aplikasi Penjualan</a>
            <div class="ms-auto">
                <a href="admin_login.php" class="btn btn-outline-light">Admin Login</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2>Katalog Produk</h2>
        
        <div class="row mb-4">
            <div class="col-md-6">
                <form method="GET" class="d-flex">
                    <input type="text" class="form-control me-2" name="search" placeholder="Cari produk..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-outline-primary">Cari</button>
                </form>
            </div>
            <div class="col-md-6">
                <form method="GET">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <select class="form-select" name="category" onchange="this.form.submit()">
                        <option value="">Semua Kategori</option>
                        <?php 
                        $categories->data_seek(0);
                        while ($category = $categories->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $category['id']; ?>" <?php echo ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                                <?php echo $category['nama']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </form>
            </div>
        </div>

        <div class="row">
            <?php while ($product = $products->fetch_assoc()): ?>
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card product-card">
                    <?php if ($product['gambar_path']): ?>
                        <img src="download_image.php?path=<?php echo urlencode($product['gambar_path']); ?>" class="card-img-top product-img" alt="<?php echo $product['nama']; ?>">
                    <?php else: ?>
                        <img src="https://via.placeholder.com/300x200?text=No+Image" class="card-img-top product-img" alt="<?php echo $product['nama']; ?>">
                    <?php endif; ?>
                    <div class="card-body">
                        <h5 class="card-title"><?php echo $product['nama']; ?></h5>
                        <p class="card-text">
                            <small class="text-muted"><?php echo $product['category_name']; ?></small><br>
                            <?php echo substr($product['deskripsi'], 0, 100) . '...'; ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="h5 mb-0">Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></span>
                            <span class="badge bg-success">Stok: <?php echo $product['stok']; ?></span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>