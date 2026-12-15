<?php
require_once("ui.php");
require_once("shop_db.php");

// Customers only: anyone not logged in goes to the login page
if (!isset($_SESSION['customer_id'])) {
    redirect('login.php');
}
$cust_id = $_SESSION['customer_id'];

$orders = getOrders($cust_id);

page_top('My Orders', customer_links());

if (count($orders) === 0): ?>
    <p>You haven't placed any orders yet. <a href="cust_main.php">Start shopping</a>.</p>
<?php else: ?>
    <p>Click the order to view items.</p>
    <?php foreach ($orders as $i => $o):
        $details = getOrderDetails($o['order_number'], $cust_id); ?>
        <details <?= $i === 0 ? 'open' : '' ?>>
            <summary>
                Order #<?= h($o['order_number']) ?>
                &middot; <?= h(date('M j, Y g:i a', strtotime($o['order_date']))) ?>
                &middot; <?= h($o['status']) ?>
                &middot; <?= money($o['total']) ?>
            </summary>
            <table border="1" cellpadding="5">
                <tr>
                    <th>Product ID</th>
                    <th>Product</th>
                    <th align="right">Price at order</th>
                    <th align="right">Quantity</th>
                    <th align="right">Subtotal</th>
                </tr>
                <?php foreach ($details as $d): ?>
                    <tr>
                        <td><?= h($d['product_id']) ?></td>
                        <td><?= h($d['name']) ?></td>
                        <td align="right"><?= money($d['price_at_order']) ?></td>
                        <td align="right"><?= h($d['quantity']) ?></td>
                        <td align="right"><?= money($d['subtotal']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td colspan="4"><b>Order total</b></td>
                    <td align="right"><b><?= money($o['total']) ?></b></td>
                </tr>
            </table>
        </details>
    <?php endforeach; ?>
<?php endif;

page_bottom();
