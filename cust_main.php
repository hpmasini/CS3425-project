<?php 
require_once("db.php");
$categories = getCategories();
$products = [];

if(isset($_POST['category_id'])&& !empty($_POST['category_id']))
    {
        $products = getProductsByCategory($_POST['category_id']);
    }
?>

<html>
    <head>
        <title>Husky Store</title>
    </head>
    <body>

    <h1>Shop by Category</h1>
    // drop down
    <form method = "post">
    <select name = "category_id">
            <option value =""> Select Category</option>
            <?php
    foreach($categories as $category)
        {
            ?> 
            <option value = "<?=$category['category_id'] ?>">
                <?=$category["name"]?>
            </option>
            <?php
        }
            ?>
        </select>
        <input type = "submit" value="Search">
    </form>
    //log in link
    <p><a href="login.php">Login in</a> to add products to your cart.</p>

    </body>
    <h2>Products</h2>
    // table 
    <table border="2"> 
        <tr>
            <th>Product</th>
            <th>Description</th>
            <th>Price</th>
            <th>In Stock</th>
        </tr>
    <?php
    foreach($products as $product)
        {
            ?>
            <tr>
                <td><?=$product['name']?></td>
                <td><?=$product['description']?></td>
                <td><?=$product['price']?></td>
                <td><?=$product['stock_qty']?></td>
            </tr>
            <?php
        }
        ?>
    </table>

</html>

