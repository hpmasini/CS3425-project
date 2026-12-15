<?php
/*
 * Database functions for shopping.
 * cart, checkout, and order history.
 */
require_once("db.php");

// All items in a customer's cart with details
function getCartItems($cust_id)
{
    $dbh = connectDB();
    $stmt = $dbh->prepare(
        "SELECT c.product_id, p.name, p.price, c.quantity,
                p.stock_qty, p.discontinued,
                c.quantity * p.price AS subtotal
         FROM Carts c JOIN Product p ON c.product_id = p.product_id
         WHERE c.customer_id = :cust_id
         ORDER BY p.name");
    $stmt->bindParam(":cust_id", $cust_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Add product to cart.
function addToCart($cust_id, $product_id, $qty)
{
    $dbh = connectDB();

    // Only active products can be added.
    $check = $dbh->prepare("SELECT discontinued FROM Product WHERE product_id = :pid");
    $check->bindParam(":pid", $product_id, PDO::PARAM_INT);
    $check->execute();
    $row = $check->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return "Product does not exist.";
    }
    if ($row['discontinued']) {
        return "Product has been discontinued.";
    }

    $stmt = $dbh->prepare(
        "INSERT INTO Carts (customer_id, product_id, quantity)
         VALUES (:cust_id, :pid, :qty)
         ON DUPLICATE KEY UPDATE quantity = quantity + :qty_add");
    $stmt->bindParam(":cust_id", $cust_id, PDO::PARAM_INT);
    $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
    $stmt->bindParam(":qty", $qty, PDO::PARAM_INT);
    $stmt->bindParam(":qty_add", $qty, PDO::PARAM_INT);
    $stmt->execute();
    return null;
}

// Set quantity of an item
function updateCartQuantity($cust_id, $product_id, $qty)
{
    $dbh = connectDB();
    // Check the item exists first; rowCount() is 0 when the quantity didn't change.
    $check = $dbh->prepare("SELECT 1 FROM Carts WHERE customer_id = :cust_id AND product_id = :pid");
    $check->bindParam(":cust_id", $cust_id, PDO::PARAM_INT);
    $check->bindParam(":pid", $product_id, PDO::PARAM_INT);
    $check->execute();
    if (!$check->fetch()) {
        return false;
    }

    $stmt = $dbh->prepare(
        "UPDATE Carts SET quantity = :qty
         WHERE customer_id = :cust_id AND product_id = :pid");
    $stmt->bindParam(":qty", $qty, PDO::PARAM_INT);
    $stmt->bindParam(":cust_id", $cust_id, PDO::PARAM_INT);
    $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return true;
}

// Removes item from cart
function removeFromCart($cust_id, $product_id)
{
    $dbh = connectDB();
    $stmt = $dbh->prepare(
        "DELETE FROM Carts WHERE customer_id = :cust_id AND product_id = :pid");
    $stmt->bindParam(":cust_id", $cust_id, PDO::PARAM_INT);
    $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->rowCount() > 0;
}

/* 
 * Run the Phase 1B checkout procedure.
 * Creates order, snaps prices, deducts stock,
 * logs each stock change and clears the cart.
 */
function checkoutCart($cust_id)
{
    $dbh = connectDB();
    $stmt = $dbh->prepare("CALL checkout(:cust_id, @order_id, @out_of_stock)");
    $stmt->bindParam(":cust_id", $cust_id, PDO::PARAM_INT);
    $stmt->execute();
    $stmt->closeCursor();

    // OUT parameters return as session vars
    $out = $dbh->query("SELECT @order_id AS order_id, @out_of_stock AS out_of_stock")
               ->fetch(PDO::FETCH_ASSOC);
    return [
        'order_id'     => $out['order_id'] === null ? null : (int)$out['order_id'],
        'out_of_stock' => $out['out_of_stock'] === null ? null : (int)$out['out_of_stock'],
    ];
}

// Name & stock/discontinued
function getProductInfo($product_id)
{
    $dbh = connectDB();
    $stmt = $dbh->prepare(
        "SELECT product_id, name, stock_qty, discontinued FROM Product WHERE product_id = :pid");
    $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// All a customer's orders. newest first.
function getOrders($cust_id)
{
    $dbh = connectDB();
    $stmt = $dbh->prepare(
        "SELECT order_number, order_date, status, total
         FROM Orders
         WHERE customer_id = :cust_id
         ORDER BY order_date DESC, order_number DESC");
    $stmt->bindParam(":cust_id", $cust_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* Item orders with customer id checked so a customer
 * can only ever see their own.
 */
function getOrderDetails($order_number, $cust_id)
{
    $dbh = connectDB();
    $stmt = $dbh->prepare(
        "SELECT od.product_id, p.name, od.price_at_order, od.quantity,
                od.price_at_order * od.quantity AS subtotal
         FROM OrderDetails od
         JOIN Orders o  ON od.order_number = o.order_number
         JOIN Product p ON od.product_id = p.product_id
         WHERE od.order_number = :order_number AND o.customer_id = :cust_id
         ORDER BY od.product_id");
    $stmt->bindParam(":order_number", $order_number, PDO::PARAM_INT);
    $stmt->bindParam(":cust_id", $cust_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
