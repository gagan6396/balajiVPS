<?php
session_start();
include "./db_connect.php";

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo "unauthorized";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['id']) && is_numeric($_POST['id'])) {
        $orderId = intval($_POST['id']);

        // Start transaction to ensure data consistency
        $conn->begin_transaction();
        
        try {
            // First, get the order_id string for deleting related order_items
            $order_stmt = $conn->prepare("SELECT order_id FROM orders WHERE id = ?");
            $order_stmt->bind_param("i", $orderId);
            $order_stmt->execute();
            $order_result = $order_stmt->get_result();
            
            if ($order_row = $order_result->fetch_assoc()) {
                $order_id_string = $order_row['order_id'];
                
                // Delete related order items first
                $delete_items_stmt = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
                $delete_items_stmt->bind_param("s", $order_id_string);
                $delete_items_stmt->execute();
                $delete_items_stmt->close();
            }
            
            // Delete the main order
            $delete_order_stmt = $conn->prepare("DELETE FROM orders WHERE id = ?");
            $delete_order_stmt->bind_param("i", $orderId);
            
            if ($delete_order_stmt->execute()) {
                // Commit the transaction
                $conn->commit();
                echo "success";
            } else {
                // Rollback in case of error
                $conn->rollback();
                echo "error";
            }
            
            $delete_order_stmt->close();
            $order_stmt->close();
            
        } catch (Exception $e) {
            // Rollback in case of error
            $conn->rollback();
            error_log("Error deleting order: " . $e->getMessage());
            echo "error";
        }
        
    } else {
        http_response_code(400);
        echo "invalid_id";
    }
} else {
    http_response_code(405);
    echo "method_not_allowed";
}

$conn->close();
?>