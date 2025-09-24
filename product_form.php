<?php
require_once 'koneksi.php';

// Cek login
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$product = null;
$edit_mode = false;

// Get categories
$stmt = $conn->prepare("SELECT * FROM categories ORDER BY nama");
$stmt->execute();
$categories = $stmt->get_result();

// Edit mode
if (isset($_GET['id'])) {
    $edit_mode = true;
    $product_id = $_GET['id'];
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $product = $result->fetch_assoc();
    } else {
        header("Location: products.php");
        exit();
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sku = $_POST['sku'];
    $nama = $_POST['nama'];
    $category_id = $_POST['category_id'] ?: null;
    $deskripsi = $_POST['deskripsi'];
    $harga_jual = $_POST['harga_jual'];
    $harga_beli = $_POST['harga_beli'] ?: null;
    $stok = $_POST['stok'];
    
    // Validate SKU unique
    $stmt = $conn->prepare("SELECT id FROM products WHERE sku = ? AND id != ?");
    $stmt->bind_param("si", $sku, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = "SKU sudah digunakan!";
    } else {
        // Handle image upload
        $gambar_path = $product ? $product['gambar_path'] : null;
        
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
            $allowed_types = ['image/jpeg', 'image/png'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (in_array($_FILES['gambar']['type'], $allowed_types) && $_FILES['gambar']['size'] <= $max_size) {
                $upload_dir = 'assets/uploads/products/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
                $file_name = uniqid() . '.' . $file_ext;
                $gambar_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $gambar_path)) {
                    // Delete old image if exists
                    if ($product && $product['gambar_path'] && file_exists($product['gambar_path'])) {
                        unlink($product['gambar_path']);
                    }
                } else {
                    $error = "Gagal mengupload gambar!";
                }
            } else {
                $error = "Gambar harus JPG/PNG dan max 2MB!";
            }
        }
        
        if (!$error) {
            if ($edit_mode) {
                $stmt = $conn->prepare("UPDATE products SET sku = ?, nama = ?, category_id = ?, deskripsi = ?, harga_jual = ?, harga_beli = ?, stok = ?, gambar_path = ? WHERE id = ?");
                $stmt->bind_param("ssisddisi", $sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok, $gambar_path, $product_id);
            } else {
                $stmt = $conn->prepare("INSERT INTO products (sku, nama, category_id, deskripsi, harga_jual, harga_beli, stok, gambar_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssisddis", $sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok, $gambar_path);
            }
            
            if ($stmt->execute()) {
                $success = $edit_mode ? "Produk berhasil diperbarui!" : "Produk berhasil ditambahkan!";
                header("Location: products.php");
                exit();
            } else {
                $error = "Gagal menyimpan produk: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $edit_mode ? 'Edit Produk' : 'Tambah Produk'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="admin_dashboard.php">Aplikasi Penjualan</a>
            <div class="ms-auto">
                <a href="admin_dashboard.php" class="btn btn-outline-light me-2">Dashboard</a>
                <a href="logout.php" class="btn btn-outline-light">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header">
                        <h4><?php echo $edit_mode ? 'Edit Produk' : 'Tambah Produk'; ?></h4>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="sku" class="form-label">SKU</label>
                                <input type="text" class="form-control" id="sku" name="sku" value="<?php echo $product['sku'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="nama" class="form-label">Nama Produk</label>
                                <input type="text" class="form-control" id="nama" name="nama" value="<?php echo $product['nama'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="category_id" class="form-label">Kategori</label>
                                <select class="form-select" id="category_id" name="category_id">
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php while ($category = $categories->fetch_assoc()): ?>
                                        <option value="<?php echo $category['id']; ?>" <?php echo ($product && $product['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo $category['nama']; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="deskripsi" class="form-label">Deskripsi</label>
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?php echo $product['deskripsi'] ?? ''; ?></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="harga_jual" class="form-label">Harga Jual</label>
                                    <input type="number" class="form-control" id="harga_jual" name="harga_jual" value="<?php echo $product['harga_jual'] ?? ''; ?>" step="0.01" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="harga_beli" class="form-label">Harga Beli (Opsional)</label>
                                    <input type="number" class="form-control" id="harga_beli" name="harga_beli" value="<?php echo $product['harga_beli'] ?? ''; ?>" step="0.01">
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="stok" class="form-label">Stok</label>
                                <input type="number" class="form-control" id="stok" name="stok" value="<?php echo $product['stok'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label for="gambar" class="form-label">Gambar Produk</label>
                                <input type="file" class="form-control" id="gambar" name="gambar" accept="image/jpeg, image/png">
                                <small class="form-text text-muted">JPG/PNG max 2MB</small>
                                
                                <?php if ($product && $product['gambar_path']): ?>
                                    <div class="mt-2">
                                        <img src="download_image.php?path=<?php echo urlencode($product['gambar_path']); ?>" alt="Gambar Produk" class="img-thumbnail" style="max-width: 150px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-flex justify-content-between">
                                <a href="products.php" class="btn btn-secondary">Batal</a>
                                <button type="submit" class="btn btn-primary"><?php echo $edit_mode ? 'Update Produk' : 'Simpan Produk'; ?></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>