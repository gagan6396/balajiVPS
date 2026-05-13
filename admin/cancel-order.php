<?php
header('Content-Type: application/json');
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to cancel order']);
    exit;
}

// Get database connection
include 'connect.php';

// Get POST data
$order_id = isset($_POST['order_id']) ? trim($_POST['order_id']) : '';

// Validate input
if (empty($order_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

// Start transaction
$conn->begin_transaction();

try {
    // Check if order exists and is eligible for cancellation
    $stmt = $conn->prepare("SELECT id, created_at, status FROM orders WHERE order_id = ? AND user_id = ?");
    $stmt->bind_param("si", $order_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception('Order not found or access denied');
    }
    
    $order = $result->fetch_assoc();
    $stmt->close();
    
    // Check if order is already cancelled
    if (strtolower($order['status']) === 'cancelled') {
        throw new Exception('Order is already cancelled');
    }
    
    // Check if order is already delivered or shipped
    if (in_array(strtolower($order['status']), ['delivered', 'shipped'])) {
        throw new Exception('Cannot cancel order that is already ' . $order['status']);
    }
    
    // Check if within cancellation time window (5 minutes)
    $order_time = strtotime($order['created_at']);
    $current_time = time();
    $time_diff = $current_time - $order_time;
    
    if ($time_diff > 300) { // 300 seconds = 5 minutes
        throw new Exception('Cancellation time window has expired');
    }
    
    // Update order status to cancelled
    $update = $conn->prepare("UPDATE orders SET status = 'Cancelled' WHERE id = ?");
    $update->bind_param("i", $order['id']);
    
    if (!$update->execute()) {
        throw new Exception('Failed to update order status');
    }
    $update->close();
    
    // Restore product quantities
    $items = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
    $items->bind_param("i", $order['id']);
    $items->execute();
    $items_result = $items->get_result();
    
    while ($item = $items_result->fetch_assoc()) {
        // Update main products table
        $update_product = $conn->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
        $update_product->bind_param("ii", $item['quantity'], $item['product_id']);
        $update_product->execute();
        $update_product->close();
        
        // Also update home_daily_deal if exists
        $update_deal = $conn->prepare("UPDATE home_daily_deal SET quantity = quantity + ? WHERE product_id = ?");
        $update_deal->bind_param("ii", $item['quantity'], $item['product_id']);
        $update_deal->execute();
        $update_deal->close();
    }
    $items->close();
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'Order cancelled successfully',
        'order_id' => $order_id
    ]);
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

$conn->close();
?>
