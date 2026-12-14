<?php 
require_once("db.php");
$categories = getCategories();
?>

<html>
    <head>
        <title>Husky Store</title>
    <head>
    <body>

    <h1>Shop by Category</h1>

    <form method = "post">
    <select name = "category_id">
    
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
    </body>
</html>