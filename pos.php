<?php
require_once 'koneksi.php';

// Cek login
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// Get products for autocomplete
$stmt = $conn->prepare("SELECT id, sku, nama, harga_jual, stok FROM products WHERE stok > 0 ORDER BY nama");
$stmt->execute();
$products = $stmt->get_result();

// Get customers
$stmt = $conn->prepare("SELECT id, nama FROM customers ORDER BY nama");
$stmt->execute();
$customers = $stmt->get_result();

// Generate invoice number
$invoice_no = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);

// Check if invoice exists
$stmt = $conn->prepare("SELECT id FROM sales WHERE invoice_no = ?");
$stmt->bind_param("s", $invoice_no);
$stmt->execute();
$result = $stmt->get_result();

while ($result->num_rows > 0) {
    $invoice_no = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);
    $stmt->bind_param("s", $invoice_no);
    $stmt->execute();
    $result = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir - Point of Sale</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .product-item {
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .product-item:hover {
            background-color: #f8f9fa;
        }
        .cart-item {
            border-bottom: 1px solid #eee;
            padding: 10px 0;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
    </style>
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
        <h2>Kasir - Point of Sale</h2>
        
        <div class="row">
            <div class="col-md-5">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Informasi Transaksi</h5>
                    </div>
                    <div class="card-body">
                        <form id="saleForm">
                            <div class="mb-3">
                                <label for="invoice_no" class="form-label">Nomor Invoice</label>
                                <input type="text" class="form-control" id="invoice_no" value="<?php echo $invoice_no; ?>" readonly>
                            </div>
                            
                            <div class="mb-3">
                                <label for="customer_id" class="form-label">Pelanggan</label>
                                <select class="form-select" id="customer_id">
                                    <option value="">-- Umum --</option>
                                    <?php while ($customer = $customers->fetch_assoc()): ?>
                                        <option value="<?php echo $customer['id']; ?>"><?php echo $customer['nama']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="pembayaran_method" class="form-label">Metode Pembayaran</label>
                                <select class="form-select" id="pembayaran_method" required>
                                    <option value="Tunai">Tunai</option>
                                    <option value="Kartu Kredit">Kartu Kredit</option>
                                    <option value="Transfer Bank">Transfer Bank</option>
                                    <option value="E-Wallet">E-Wallet</option>
                                </select>
                            </div>
                        </form>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h5>Cari Produk</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <input type="text" class="form-control" id="productSearch" placeholder="Cari produk...">
                        </div>
                        
                        <div class="product-list" style="max-height: 300px; overflow-y: auto;">
                            <?php while ($product = $products->fetch_assoc()): ?>
                                <div class="product-item d-flex justify-content-between align-items-center p-2" 
                                     data-id="<?php echo $product['id']; ?>" 
                                     data-name="<?php echo $product['nama']; ?>" 
                                     data-price="<?php echo $product['harga_jual']; ?>" 
                                     data-stock="<?php echo $product['stok']; ?>">
                                    <div>
                                        <strong><?php echo $product['nama']; ?></strong><br>
                                        <small>Stok: <?php echo $product['stok']; ?></small>
                                    </div>
                                    <div>Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-7">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5>Keranjang Belanja</h5>
                        <button class="btn btn-sm btn-danger" id="clearCart">Kosongkan</button>
                    </div>
                    <div class="card-body">
                        <div id="cartItems">
                            <div class="text-center text-muted py-5">
                                Keranjang belanja kosong
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Total Item:</span>
                                <span id="totalItems">0</span>
                            </div>
                            <div class="d-flex justify-content-between mb-3">
                                <h5>Total:</h5>
                                <h5 id="totalAmount">Rp 0</h5>
                            </div>
                            
                            <button class="btn btn-success w-100" id="processSale" disabled>Proses Penjualan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const cart = [];
            const cartItemsContainer = document.getElementById('cartItems');
            const totalItemsElement = document.getElementById('totalItems');
            const totalAmountElement = document.getElementById('totalAmount');
            const processSaleButton = document.getElementById('processSale');
            const clearCartButton = document.getElementById('clearCart');
            const productSearch = document.getElementById('productSearch');
            const productItems = document.querySelectorAll('.product-item');
            
            // Product search
            productSearch.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                productItems.forEach(item => {
                    const productName = item.getAttribute('data-name').toLowerCase();
                    if (productName.includes(searchTerm)) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
            
            // Add product to cart
            productItems.forEach(item => {
                item.addEventListener('click', function() {
                    const productId = this.getAttribute('data-id');
                    const productName = this.getAttribute('data-name');
                    const price = parseFloat(this.getAttribute('data-price'));
                    const stock = parseInt(this.getAttribute('data-stock'));
                    
                    // Check if product already in cart
                    const existingItem = cart.find(item => item.id == productId);
                    
                    if (existingItem) {
                        if (existingItem.qty < stock) {
                            existingItem.qty += 1;
                            existingItem.subtotal = existingItem.qty * existingItem.price;
                        } else {
                            alert('Stok tidak mencukupi!');
                            return;
                        }
                    } else {
                        cart.push({
                            id: productId,
                            name: productName,
                            price: price,
                            qty: 1,
                            subtotal: price,
                            stock: stock
                        });
                    }
                    
                    updateCart();
                });
            });
            
            // Update cart display
            function updateCart() {
                if (cart.length === 0) {
                    cartItemsContainer.innerHTML = '<div class="text-center text-muted py-5">Keranjang belanja kosong</div>';
                    processSaleButton.disabled = true;
                } else {
                    let html = '';
                    let totalItems = 0;
                    let totalAmount = 0;
                    
                    cart.forEach((item, index) => {
                        html += `
                            <div class="cart-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong>${item.name}</strong><br>
                                        <small>Rp ${item.price.toLocaleString('id-ID')} x ${item.qty}</small>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <button class="btn btn-sm btn-outline-secondary decrease-qty" data-index="${index}">-</button>
                                        <span class="mx-2">${item.qty}</span>
                                        <button class="btn btn-sm btn-outline-secondary increase-qty" data-index="${index}">+</button>
                                        <button class="btn btn-sm btn-outline-danger ms-2 remove-item" data-index="${index}">Hapus</button>
                                    </div>
                                </div>
                                <div class="text-end mt-1">
                                    <strong>Rp ${item.subtotal.toLocaleString('id-ID')}</strong>
                                </div>
                            </div>
                        `;
                        
                        totalItems += item.qty;
                        totalAmount += item.subtotal;
                    });
                    
                    cartItemsContainer.innerHTML = html;
                    totalItemsElement.textContent = totalItems;
                    totalAmountElement.textContent = `Rp ${totalAmount.toLocaleString('id-ID')}`;
                    processSaleButton.disabled = false;
                    
                    // Add event listeners to buttons
                    document.querySelectorAll('.decrease-qty').forEach(button => {
                        button.addEventListener('click', function() {
                            const index = parseInt(this.getAttribute('data-index'));
                            if (cart[index].qty > 1) {
                                cart[index].qty -= 1;
                                cart[index].subtotal = cart[index].qty * cart[index].price;
                                updateCart();
                            }
                        });
                    });
                    
                    document.querySelectorAll('.increase-qty').forEach(button => {
                        button.addEventListener('click', function() {
                            const index = parseInt(this.getAttribute('data-index'));
                            if (cart[index].qty < cart[index].stock) {
                                cart[index].qty += 1;
                                cart[index].subtotal = cart[index].qty * cart[index].price;
                                updateCart();
                            } else {
                                alert('Stok tidak mencukupi!');
                            }
                        });
                    });
                    
                    document.querySelectorAll('.remove-item').forEach(button => {
                        button.addEventListener('click', function() {
                            const index = parseInt(this.getAttribute('data-index'));
                            cart.splice(index, 1);
                            updateCart();
                        });
                    });
                }
            }
            
            // Clear cart
            clearCartButton.addEventListener('click', function() {
                if (confirm('Kosongkan keranjang belanja?')) {
                    cart.length = 0;
                    updateCart();
                }
            });
            
            // Process sale
            processSaleButton.addEventListener('click', function() {
                const invoiceNo = document.getElementById('invoice_no').value;
                const customerId = document.getElementById('customer_id').value;
                const pembayaranMethod = document.getElementById('pembayaran_method').value;
                
                if (cart.length === 0) {
                    alert('Keranjang belanja kosong!');
                    return;
                }
                
                // Create form data
                const formData = new FormData();
                formData.append('invoice_no', invoiceNo);
                formData.append('customer_id', customerId);
                formData.append('pembayaran_method', pembayaranMethod);
                
                cart.forEach((item, index) => {
                    formData.append(`products[${index}][id]`, item.id);
                    formData.append(`products[${index}][qty]`, item.qty);
                    formData.append(`products[${index}][price]`, item.price);
                    formData.append(`products[${index}][subtotal]`, item.subtotal);
                });
                
                // Send AJAX request
                fetch('process_sale.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Transaksi berhasil! Invoice: ' + data.invoice_no);
                        cart.length = 0;
                        updateCart();
                        
                        // Generate new invoice number
                        const newInvoiceNo = 'INV-' + new Date().toISOString().slice(0, 10).replace(/-/g, '') + '-' + Math.floor(1000 + Math.random() * 9000);
                        document.getElementById('invoice_no').value = newInvoiceNo;
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat memproses transaksi!');
                });
            });
        });
    </script>
</body>
</html>