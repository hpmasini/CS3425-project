<?php
require_once("db.php");
require_once("shop_db.php");
session_start();
require_once("ui.php");
//if the customer is logged in hold the customer_id in logged in
$loggedIn = isset($_SESSION["customer_id"]);
$name = $_SESSION["name"] ?? "";
$categories = getCategories();
$products = [];
$selectedCategory = $_POST['category_id'] ?? "";
$message = "";
$messageColor = "green";

//logout 
if(isset($_POST["logout"])){
    session_unset();
    session_destroy();
    header("Location: cust_main.php");
    exit;
}

//when add to cart is pressed
if(isset($_POST["addToCart"]) && $loggedIn)
    {
        $pid = int_input($_POST, "product_id", 1);
        $qty = int_input($_POST, "quantity", 1);
        if($pid === null)
            {
                $message = "Product does not exist.";
                $messageColor = "red";
            }
        elseif($qty === null)
            {
                $message = "Enter a quantity of 1 or more.";
                $messageColor = "red";
            }
        else
            {
                try
                {
                    $err = addToCart($_SESSION["customer_id"], $pid, $qty);
                    if($err)
                        {
                            $message = $err;
                            $messageColor = "red";
                        }
                    else
                        {
                            $p = getProductInfo($pid);
                            $message = "Added $qty × {$p['name']} to your cart.";
                        }
                }
                catch (PDOException $e)
                {
                    $message = "Could not add to cart: " . $e->getMessage();
                    $messageColor = "red";
                }
            }
    }

//load the products for the selected category (the add to cart form sends it back so the list stays)
if(!empty($selectedCategory))
    {
        $products = getProductsByCategory($selectedCategory);
    }
?>

<html>
    <head>
        <meta charset="utf-8">
        <title>Husky Store</title>
    </head>
    <body>
       <?php
    if($loggedIn){
        ?>
            <br><p>Welcome, <?=h($name)?>!</p>
            <form method ="post" style = "text-align: right;">
                <button type = "submit" name = "logout">Log out</button>
            </form>
            <p style="text-align: right;"><a href="cart.php">View cart</a> | <a href="change_password.php">Change Password</a> | <a href="orders.php">My orders     </a></p>
            
        <?php
    }
    else {
        ?>
            <p style="text-align: right;"><a href="login.php">login</a> | <a href="register.php">Register     </a></p>
        <?php
    }
    ?>
    <h1>Shop by Category</h1>
    <form method = "post">
    <select name = "category_id">
            <option value =""> Select Category</option>
            <?php
    foreach($categories as $category)
        {
            ?>
            <option value = "<?=h($category['category_id'])?>" <?= $category['category_id'] == $selectedCategory ? "selected" : "" ?>>
                <?=h($category["name"])?>
            </option>
            <?php
        }
            ?>
        </select>
        <input type = "submit" value="Search">
    </form>

    <?php
    if(!$loggedIn){
        ?>
            <p><a href="login.php">Login</a> to add products to your cart.</p>
        <?php
    }
    ?>

    <?php
    if($message !== ""){
        ?>
            <p style="color:<?=$messageColor?>"><b><?=h($message)?></b>
            <?php if($messageColor === "green"){ ?> <a href="cart.php">View cart</a><?php } ?></p>
        <?php
    }
    ?>

    <h2>Products</h2>
    <table border="2">
        <tr>
            <th>Product</th>
            <th>Description</th>
            <th>Price</th>
            <th>In Stock</th>
            <?php if($loggedIn){ ?>
            <th>Add To Cart</th>
            <?php } ?>
        </tr>
    <?php
    foreach($products as $product)
        {
            //only active products are shown
            if($product['discontinued'])
                {
                    continue;
                }
            ?>
            <tr>
                <td><?=h($product['name'])?></td>
                <td><?=h($product['description'])?></td>
                <td><?=money($product['price'])?></td>
                <td><?=h($product['stock_qty'])?></td>

            <?php
            if($loggedIn)
                {
                    ?>
                        <td>
                            <form method = "post">

                                <input type = "hidden"
                                    name ="product_id"
                                    value="<?=h($product['product_id'])?>">

                                <input type = "hidden"
                                    name ="category_id"
                                    value="<?=h($selectedCategory)?>">

                                <input type ="number"
                                    name="quantity"
                                    value="1"
                                    min="1">

                                <input type ="submit"
                                    name="addToCart"
                                    value="Add To Cart">
                            </form>
                        </td>
                    <?php
                }
                ?>
            </tr>
            <?php
        }
        ?>
    </table>

    </body>
</html>
