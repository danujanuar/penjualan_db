<?php
require_once 'koneksi.php';

// Cek login
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $invoice_no = $_POST['invoice_no'];
    $customer_id = $_POST['customer_id'] ?: null;
    $pembayaran_method = $_POST['pembayaran_method'];
    $products = $_POST['products'];
    
    // Validate invoice number
    $stmt = $conn->prepare("SELECT id FROM sales WHERE invoice_no = ?");
    $stmt->bind_param("s", $invoice_no);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Nomor invoice sudah digunakan!']);
        exit();
    }
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        $total_amount = 0;
        $total_items = 0;
        
        // Calculate totals and check stock
        foreach ($products as $product) {
            $product_id = $product['id'];
            $qty = $product['qty'];
            $price = $product['price'];
            $subtotal = $product['subtotal'];
            
            // Check stock
            $stmt = $conn->prepare("SELECT stok FROM products WHERE id = ? FOR UPDATE");
            $stmt->bind_param("i", $product_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $product_data = $result->fetch_assoc();
                if ($product_data['stok'] < $qty) {
                    throw new Exception("Stok tidak mencukupi untuk produk ID: $product_id");
                }
            } else {
                throw new Exception("Produk tidak ditemukan: ID $product_id");
            }
            
            $total_amount += $subtotal;
            $total_items += $qty;
        }
        
        // Insert sale record
        $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, total_amount, total_items, pembayaran_method) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sidis", $invoice_no, $customer_id, $total_amount, $total_items, $pembayaran_method);
        $stmt->execute();
        $sale_id = $conn->insert_id;
        
        // Insert sale items and update stock
        foreach ($products as $product) {
            $product_id = $product['id'];
            $qty = $product['qty'];
            $price = $product['price'];
            $subtotal = $product['subtotal'];
            
            // Insert sale item
            $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, qty, price, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidd", $sale_id, $product_id, $qty, $price, $subtotal);
            $stmt->execute();
            
            // Update product stock
            $stmt = $conn->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
            $stmt->bind_param("ii", $qty, $product_id);
            $stmt->execute();
        }
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode(['success' => true, 'invoice_no' => $invoice_no]);
    } catch (Exception $e) {
        // Rollback transaction
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>