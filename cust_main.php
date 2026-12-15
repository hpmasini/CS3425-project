<?php 
require_once("db.php");
session_start();
//if the customer is logged in hold the customer_id in logged in 
$loggedIn = isset($_SESSION["customer_id"]);
$name = $_SESSION["name"] ?? "";
$categories = getCategories();
$products = [];

if(isset($_POST['category_id'])&& !empty($_POST['category_id']))
    {
        $products = getProductsByCategory($_POST['category_id']);
    }

//when add to cart is pressed
if(isset($_POST["addToCart"]))
    {
        //call add to cart funciton with $_SESSION["customer_id"],$_POST["product_id"], $_POST["quantity"]
    }
?>

<html>
    <head>
        <title>Husky Store</title>
    </head>
    <body>
       <?php 
    if($loggedIn){
        ?>
            <br><p>Welcome, <?=$name?>!</p>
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
            <option value = "<?=$category['category_id'] ?>">
                <?=$category["name"]?>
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
            <p><a href="login.php">login in</a> to add products to your cart.</p>
        <?php
    }
    ?>

    </body>
    <h2>Products</h2>
    <table border="2"> 
        <tr>
            <th>Product</th>
            <th>Description</th>
            <th>Price</th>
            <th>In Stock</th>
            <th>Add To Cart</th>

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
                
            

            <?php
            if($loggedIn)
                {
                    ?>
                        <td>
                            <form method = "post">
                                
                                <input type = "hidden" 
                                    name ="product_id"
                                    value="<?= $product['product_id']?>">
                                
                                <input type ="number"
                                    name="quantity
                                    value="1"
                                    min="1"
                                    max="<?=$product['stock_qty']?>">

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

</html>

