<?php
require_once("ui.php");
require_once("shop_db.php");

// Replace w/ customer login check later
$cust_id = 1;   // bear

$orders = getOrders($cust_id);

page_top('My Orders', customer_links());

if (count($orders) === 0): ?>
    <p>You haven't placed any orders yet. <a href="cust_main.php">Start shopping</a>.</p>
<?php else: ?>
    <p class="hint">Click the order to view items.</p>
    <?php foreach ($orders as $i => $o):
        $details = getOrderDetails($o['order_num'], $cust_id); ?>
        <details class="order" <?= $i === 0 ? 'open' : '' ?>>
            <summary>
                Order #<?= h($o['order_num']) ?>
                &middot; <?= h(date('M j, Y g:i a', strtotime($o['order_date']))) ?>
                &middot; <?= h($o['status']) ?>
                &middot; <?= money($o['total']) ?>
            </summary>
            <table>
                <tr>
                    <th>Product ID</th>
                    <th>Product</th>
                    <th class="num">Price at order</th>
                    <th class="num">Quantity</th>
                    <th class="num">Subtotal</th>
                </tr>
                <?php foreach ($details as $d): ?>
                    <tr>
                        <td><?= h($d['product_id']) ?></td>
                        <td><?= h($d['name']) ?></td>
                        <td class="num"><?= money($d['price_at_order']) ?></td>
                        <td class="num"><?= h($d['quantity']) ?></td>
                        <td class="num"><?= money($d['subtotal']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total">
                    <td colspan="4">Order total</td>
                    <td class="num"><?= money($o['total']) ?></td>
                </tr>
            </table>
        </details>
    <?php endforeach; ?>
<?php endif;

page_bottom();
