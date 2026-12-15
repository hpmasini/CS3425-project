<?php
/*
 * Database functions for the employee portal:
 * Product updates/history are committed together or not at all.
 */
require_once("db.php");

// Every product
function getAllProducts()
{
    $dbh = connectDB();
    $stmt = $dbh->prepare(
        "SELECT p.product_id, p.name, c.name AS category, p.price, p.stock_qty,
                p.restock_threshold, p.discontinued
         FROM Product p JOIN Category c ON p.category_id = c.category_id
         ORDER BY p.product_id");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// One product. False if DNE
function getProduct($product_id)
{
    $dbh = connectDB();
    $stmt = $dbh->prepare(
        "SELECT p.product_id, p.name, c.name AS category, p.price, p.stock_qty,
                p.restock_threshold, p.discontinued
         FROM Product p JOIN Category c ON p.category_id = c.category_id
         WHERE p.product_id = :pid");
    $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Sets stock to $new_qty and logs it, in one transaction.
function restockProduct($emp_id, $product_id, $new_qty)
{
    $dbh = connectDB();
    try {
        $dbh->beginTransaction();

        // Lock row to prevent interruptions
        $stmt = $dbh->prepare("SELECT stock_qty FROM Product WHERE product_id = :pid FOR UPDATE");
        $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        if (!$row) {
            $dbh->rollBack();
            return "Product not found.";
        }
        $old_qty = (int)$row['stock_qty'];
        if ($old_qty === $new_qty) {
            $dbh->rollBack();
            return "Stock is already $new_qty, nothing changed.";
        }

        $stmt = $dbh->prepare("UPDATE Product SET stock_qty = :qty WHERE product_id = :pid");
        $stmt->bindParam(":qty", $new_qty, PDO::PARAM_INT);
        $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
        $stmt->execute();

        $stmt = $dbh->prepare(
            "CALL log_product_update(:pid, 'UPDATE', NULL, NULL, :old_qty, :new_qty, :emp, NULL, NULL)");
        $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
        $stmt->bindParam(":old_qty", $old_qty, PDO::PARAM_INT);
        $stmt->bindParam(":new_qty", $new_qty, PDO::PARAM_INT);
        $stmt->bindParam(":emp", $emp_id, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->closeCursor();

        $dbh->commit();
        return null;
    } catch (PDOException $e) {
        if ($dbh->inTransaction()) {
            $dbh->rollBack();
        }
        return "Restock failed, nothing was changed: " . $e->getMessage();
    }
}

// Change price & log it
function changeProductPrice($emp_id, $product_id, $new_price)
{
    $dbh = connectDB();
    try {
        $dbh->beginTransaction();

        $stmt = $dbh->prepare("SELECT price FROM Product WHERE product_id = :pid FOR UPDATE");
        $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();
        if (!$row) {
            $dbh->rollBack();
            return "Product not found.";
        }
        $old_price = $row['price'];
        if (compare_money($old_price, $new_price) === 0) {
            $dbh->rollBack();
            return "Price is already \$$new_price, nothing changed.";
        }

        $stmt = $dbh->prepare("UPDATE Product SET price = :price WHERE product_id = :pid");
        $stmt->bindParam(":price", $new_price);
        $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
        $stmt->execute();

        $stmt = $dbh->prepare(
            "CALL log_product_update(:pid, 'UPDATE', :old_price, :new_price, NULL, NULL, :emp, NULL, NULL)");
        $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
        $stmt->bindParam(":old_price", $old_price);
        $stmt->bindParam(":new_price", $new_price);
        $stmt->bindParam(":emp", $emp_id, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->closeCursor();

        $dbh->commit();
        return null;
    } catch (PDOException $e) {
        if ($dbh->inTransaction()) {
            $dbh->rollBack();
        }
        return "Price change failed, nothing was changed: " . $e->getMessage();
    }
}

// Compare money. Returns -1, 0 or 1
function compare_money($a, $b)
{
    $ca = (int)round((float)$a * 100);
    $cb = (int)round((float)$b * 100);
    return $ca <=> $cb;
}

// All stock changes for a product by oldest
function getStockHistory($product_id)
{
    $dbh = connectDB();
    $stmt = $dbh->prepare(
        "SELECT h.update_time, h.action_type, h.old_stock, h.new_stock,
                h.new_stock - IFNULL(h.old_stock, 0) AS change_qty,
                h.order_number, e.username AS employee, c.username AS customer
         FROM ProductHistory h
         LEFT JOIN Employee e ON h.employee_id = e.employee_id
         LEFT JOIN Customer c ON h.customer_id = c.customer_id
         WHERE h.product_id = :pid AND h.new_stock IS NOT NULL
         ORDER BY h.update_time, h.update_id");
    $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// All prices for a product by oldest
function getPriceHistory($product_id)
{
    $dbh = connectDB();
    $stmt = $dbh->prepare(
        "SELECT h.update_time, h.action_type, h.old_price, h.new_price,
                ROUND((h.new_price - h.old_price) / h.old_price * 100, 2) AS pct_change,
                e.username AS employee
         FROM ProductHistory h
         LEFT JOIN Employee e ON h.employee_id = e.employee_id
         WHERE h.product_id = :pid AND h.new_price IS NOT NULL
         ORDER BY h.update_time, h.update_id");
    $stmt->bindParam(":pid", $product_id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
