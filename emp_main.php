<?php
session_start(); 
require_once("ui.php");
require_once("emp_db.php");

// employee login check
if(!isset($_SESSION["employee_id"]))
    {
        header("Location: emp_login.php");
        exit;
    }
$emp_id = $_SESSION["employee_id"];
// ensures employees changed passwords
if(empty($_SESSION["has_logged_in"]))
    {
        header("Location: emp_change_password.php");
        exit;
    }
//logout
if(isset($_POST["logout"])){
    session_unset();
    session_destroy();
    header("Location: cust_main.php");
    exit;
}
// Restock & price changes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pid = int_input($_POST, 'product_id', 1);
    $back = 'emp_main.php' . ($pid ? "?product_id=$pid" : '');

    if ($pid === null) {
        set_flash('error', 'Select a product first.');
        redirect('emp_main.php');
    }

    if ($action === 'restock') {
        $qty = int_input($_POST, 'new_stock', 0);
        if ($qty === null) {
            set_flash('error', 'New stock must be a whole num, 0 or more.');
        } else {
            $err = restockProduct($emp_id, $pid, $qty);
            set_flash($err ? 'error' : 'ok', $err ?: "Stock set to $qty. The change was saved to the stock history.");
        }
        redirect($back);
    }

    if ($action === 'price') {
        $raw = trim($_POST['new_price'] ?? '');
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $raw) || (float)$raw <= 0) {
            set_flash('error', 'Enter a price greater than 0, like 12.99.');
        } else {
            $price = number_format((float)$raw, 2, '.', '');
            $err = changeProductPrice($emp_id, $pid, $price);
            set_flash($err ? 'error' : 'ok', $err ?: "Price changed to \$$price. The change was saved to the price history.");
        }
        redirect($back);
    }

    set_flash('error', 'Unknown action.');
    redirect($back);
}

// Show page
$products = getAllProducts();
$selected_id = int_input($_GET, 'product_id', 1);
$selected = $selected_id ? getProduct($selected_id) : null;

page_top('Employee: Products', employee_links());
?>
<p>Choose a product to restock it, change its price, or see its stock and price history.</p>
            <form method ="post" style = "text-align: right;">
                <button type = "submit" name = "logout">Log out</button>
            </form>
<table border="1" cellpadding="5">
    <tr>
        <th>ID</th>
        <th>Product</th>
        <th>Category</th>
        <th align="right">Price</th>
        <th align="right">Stock</th>
        <th align="right">Restock at</th>
        <th></th>
    </tr>
    <?php foreach ($products as $p): ?>
        <tr<?= ($selected && $p['product_id'] == $selected['product_id']) ? ' style="background:#dde8f5"' : '' ?>>
            <td><?= h($p['product_id']) ?></td>
            <td>
                <?= h($p['name']) ?>
                <?php if ($p['discontinued']): ?>
                    <span style="color:red">Discontinued</span>
                <?php elseif ($p['stock_qty'] < $p['restock_threshold']): ?>
                    <span style="color:red">Low stock</span>
                <?php endif; ?>
            </td>
            <td><?= h($p['category']) ?></td>
            <td align="right"><?= money($p['price']) ?></td>
            <td align="right"><?= h($p['stock_qty']) ?></td>
            <td align="right"><?= h($p['restock_threshold']) ?></td>
            <td><a href="emp_main.php?product_id=<?= h($p['product_id']) ?>">Select</a></td>
        </tr>
    <?php endforeach; ?>
</table>

<?php if ($selected_id && !$selected): ?>
    <p style="color:red">No product with ID <?= h($selected_id) ?>.</p>
<?php elseif ($selected):
    $stock_hist = getStockHistory($selected['product_id']);
    $price_hist = getPriceHistory($selected['product_id']);
?>
    <h2><?= h($selected['name']) ?> (ID <?= h($selected['product_id']) ?>)</h2>
    <p>Current price <strong><?= money($selected['price']) ?></strong>,
       stock <strong><?= h($selected['stock_qty']) ?></strong>
       (restock at <?= h($selected['restock_threshold']) ?>)</p>

    <div>
        <form method="post" action="emp_main.php">
            <h3>Restock</h3>
            <input type="hidden" name="action" value="restock">
            <input type="hidden" name="product_id" value="<?= h($selected['product_id']) ?>">
            <label>New stock quantity
                <input type="number" name="new_stock" min="0" step="1" required
                       value="<?= h($selected['stock_qty']) ?>">
            </label>
            <button type="submit">Save stock</button>
        </form>

        <form method="post" action="emp_main.php">
            <h3>Change price</h3>
            <input type="hidden" name="action" value="price">
            <input type="hidden" name="product_id" value="<?= h($selected['product_id']) ?>">
            <label>New price ($)
                <input type="number" name="new_price" min="0.01" step="0.01" required
                       value="<?= h($selected['price']) ?>">
            </label>
            <button type="submit">Save price</button>
        </form>
    </div>

    <h3>Stock history</h3>
    <?php if (count($stock_hist) === 0): ?>
        <p>No stock changes recorded.</p>
    <?php else: ?>
        <table border="1" cellpadding="5">
            <tr>
                <th>When</th>
                <th>What</th>
                <th>By</th>
                <th align="right">Old stock</th>
                <th align="right">New stock</th>
                <th align="right">Change</th>
            </tr>
            <?php foreach ($stock_hist as $s):
                if ($s['action_type'] === 'INSERT') {
                    $what = 'Product added';
                } elseif ($s['customer'] !== null) {
                    $what = $s['change_qty'] < 0 ? "Purchase, order #{$s['order_number']}"
                                                 : "Return, order #{$s['order_number']}";
                } else {
                    $what = 'Restock';
                }
                $by = $s['employee'] !== null ? "Employee {$s['employee']}"
                    : ($s['customer'] !== null ? "Customer {$s['customer']}" : '');
            ?>
                <tr>
                    <td><?= h($s['update_time']) ?></td>
                    <td><?= h($what) ?></td>
                    <td><?= h($by) ?></td>
                    <td align="right"><?= $s['old_stock'] === null ? '' : h($s['old_stock']) ?></td>
                    <td align="right"><?= h($s['new_stock']) ?></td>
                    <td align="right"><?= ($s['change_qty'] > 0 ? '+' : '') . h($s['change_qty']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <h3>Price history</h3>
    <?php if (count($price_hist) === 0): ?>
        <p>No price changes recorded.</p>
    <?php else: ?>
        <table border="1" cellpadding="5">
            <tr>
                <th>When</th>
                <th>By</th>
                <th align="right">Old price</th>
                <th align="right">New price</th>
                <th align="right">Change</th>
            </tr>
            <?php foreach ($price_hist as $ph): ?>
                <tr>
                    <td><?= h($ph['update_time']) ?></td>
                    <td><?= $ph['employee'] !== null ? h("Employee {$ph['employee']}") : '' ?></td>
                    <td align="right"><?= $ph['old_price'] === null ? 'Starting price' : money($ph['old_price']) ?></td>
                    <td align="right"><?= money($ph['new_price']) ?></td>
                    <td align="right"><?php
                        if ($ph['pct_change'] === null) {
                            echo '';
                        } else {
                            echo h(($ph['pct_change'] > 0 ? '+' : '') . number_format((float)$ph['pct_change'], 2) . '%');
                        }
                    ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
<?php endif;

page_bottom();
