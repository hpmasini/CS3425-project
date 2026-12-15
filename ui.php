<?php
/*
 * Helpers for cart, orders, and emp_main.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Escape anything printed into the page
if (!function_exists('h')) {
    function h($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

// Reformat a number to USD
if (!function_exists('money')) {
    function money($amount)
    {
        return '$' . number_format((float)$amount, 2);
    }
}

// Stores a tracking message after redirects
if (!function_exists('set_flash')) {
    function set_flash($type, $text)
    {
        $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    }
}

// Print/clears tracking message
if (!function_exists('show_flash')) {
    function show_flash()
    {
        if (!empty($_SESSION['flash'])) {
            $f = $_SESSION['flash'];
            unset($_SESSION['flash']);
            echo '<p class="msg ' . h($f['type']) . '">' . h($f['text']) . '</p>';
        }
    }
}

// Redirect after POST to prevent resubmission
if (!function_exists('redirect')) {
    function redirect($url)
    {
        header("Location: $url");
        exit;
    }
}

// Read whole number >= $min from POST/GET input, (or null)
if (!function_exists('int_input')) {
    function int_input($source, $key, $min = 0)
    {
        if (!isset($source[$key])) {
            return null;
        }
        $v = filter_var($source[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min]]);
        return $v === false ? null : $v;
    }
}

// Nav links for customer and employee pages.
// TODO once login integrated. add the logout/change-password links.
if (!function_exists('customer_links')) {
    function customer_links()
    {
        return ['Shop' => 'cust_main.php', 'Cart' => 'cart.php', 'My Orders' => 'orders.php'];
    }
}
if (!function_exists('employee_links')) {
    function employee_links()
    {
        return ['Products' => 'emp_main.php'];
    }
}

// Displauys link at the top of every page
if (!function_exists('page_top')) {
    function page_top($title, $links = [])
    {
        ?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?= h($title) ?> - Husky Store</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
    <a class="brand" href="cust_main.php">Husky Store</a>
    <nav>
        <?php foreach ($links as $label => $url): ?>
            <a href="<?= h($url) ?>"><?= h($label) ?></a>
        <?php endforeach; ?>
    </nav>
</header>
<main>
<h1><?= h($title) ?></h1>
<?php
        show_flash();
    }
}

if (!function_exists('page_bottom')) {
    function page_bottom()
    {
        echo "</main>\n</body>\n</html>\n";
    }
}
