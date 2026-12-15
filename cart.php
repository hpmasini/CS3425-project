<?php
require_once("ui.php");
require_once("shop_db.php");

// Customers only: anyone not logged in goes to the login page
if (!isset($_SESSION['customer_id'])) {
    redirect('login.php');
}
$cust_id = $_SESSION['customer_id'];

// Submission handler
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    // "add" redirect (products/cart)
    $back = (($_POST['return_to'] ?? '') === 'cust_main.php') ? 'cust_main.php' : 'cart.php';

    try {
        if ($action === 'add') {
            $pid = int_input($_POST, 'product_id', 1);
            $qty = int_input($_POST, 'quantity', 1);
            if ($pid === null) {
                set_flash('error', 'That product does not exist.');
            } elseif ($qty === null) {
                set_flash('error', 'Enter a quantity of 1 or more.');
            } else {
                $err = addToCart($cust_id, $pid, $qty);
                if ($err) {
                    set_flash('error', $err);
                } else {
                    $p = getProductInfo($pid);
                    set_flash('ok', "Added $qty × {$p['name']} to your cart.");
                }
            }
            redirect($back);
        }

        if ($action === 'update') {
            $pid = int_input($_POST, 'product_id', 1);
            $qty = int_input($_POST, 'quantity', 0);
            if ($pid === null || $qty === null) {
                set_flash('error', 'Quantity must be a whole number, 0 or more.');
            } elseif ($qty === 0) {
                removeFromCart($cust_id, $pid);
                set_flash('ok', 'Item removed from your cart.');
            } elseif (updateCartQuantity($cust_id, $pid, $qty)) {
                set_flash('ok', "Quantity updated to $qty.");
            } else {
                set_flash('error', 'That item is not in your cart.');
            }
            redirect('cart.php');
        }

        if ($action === 'remove') {
            $pid = int_input($_POST, 'product_id', 1);
            if ($pid !== null && removeFromCart($cust_id, $pid)) {
                set_flash('ok', 'Item removed from your cart.');
            } else {
                set_flash('error', 'That item is not in your cart.');
            }
            redirect('cart.php');
        }

        if ($action === 'checkout') {
            if (count(getCartItems($cust_id)) === 0) {
                set_flash('error', 'Your cart is empty.');
                redirect('cart.php');
            }
            $result = checkoutCart($cust_id);
            if ($result['order_id'] !== null) {
                set_flash('ok', "Order placed! Your order number is #{$result['order_id']}.");
                redirect('orders.php');
            }
            // Checkout was rolled back: nothing ordered, no stock changed.
            $p = getProductInfo($result['out_of_stock']);
            if ($p && $p['discontinued']) {
                set_flash('error', "Checkout stopped: {$p['name']} is no longer available. "
                    . "Remove it from your cart, then check out again. Nothing was ordered.");
            } elseif ($p) {
                set_flash('error', "Checkout stopped: only {$p['stock_qty']} of {$p['name']} left in stock. "
                    . "Lower the quantity or remove it, then check out again. Nothing was ordered.");
            } else {
                set_flash('error', 'Checkout stopped. Nothing was ordered.');
            }
            redirect('cart.php');
        }
    } catch (PDOException $e) {
        set_flash('error', 'Database error: ' . $e->getMessage());
        redirect('cart.php');
    }

    set_flash('error', 'Unknown action.');
    redirect('cart.php');
}

// Show cart
$items = getCartItems($cust_id);
$total = 0;
foreach ($items as $it) {
    $total += $it['subtotal'];
}

page_top('Your Cart', customer_links());

if (count($items) === 0): ?>
    <p>Your cart is empty. <a href="cust_main.php">Browse products</a> to add something.</p>
<?php else: ?>
    <p>Current prices shown. See final price at checkout.</p>
    <table border="1" cellpadding="5">
        <tr>
            <th>Product</th>
            <th align="right">Price</th>
            <th>Quantity</th>
            <th align="right">Subtotal</th>
            <th></th>
        </tr>
        <?php foreach ($items as $it): ?>
            <tr>
                <td>
                    <?= h($it['name']) ?>
                    <?php if ($it['discontinued']): ?>
                        <span style="color:red">Not available</span>
                    <?php elseif ($it['quantity'] > $it['stock_qty']): ?>
                        <span style="color:red">Only <?= h($it['stock_qty']) ?> in stock</span>
                    <?php endif; ?>
                </td>
                <td align="right"><?= money($it['price']) ?></td>
                <td>
                    <form method="post" action="cart.php">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= h($it['product_id']) ?>">
                        <input type="number" name="quantity" min="0" value="<?= h($it['quantity']) ?>"
                               aria-label="Quantity for <?= h($it['name']) ?>">
                        <button type="submit">Update</button>
                    </form>
                </td>
                <td align="right"><?= money($it['subtotal']) ?></td>
                <td>
                    <form method="post" action="cart.php">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= h($it['product_id']) ?>">
                        <button type="submit">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="3"><b>Total</b></td>
            <td align="right"><b><?= money($total) ?></b></td>
            <td></td>
        </tr>
    </table>

    <form method="post" action="cart.php">
        <input type="hidden" name="action" value="checkout">
        <button type="submit">Check out</button>
        <a href="cust_main.php">Keep shopping</a>
    </form>
<?php endif;

page_bottom();
