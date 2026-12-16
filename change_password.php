<?php 
session_start();
require_once("db.php");
if(!isset($_SESSION["customer_id"]))
    {
        header("Location: login.php");
        exit;
    }
    $error = ""; 
    $success ="";
if(isset($_POST["change_password"]))
{
    $old_password = $_POST["old_password"] ?? "";
    $new_password = $_POST["new_password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";
    
    if($new_password !== $confirm_password)
    {
        $error = "Passwords do not match.";
    }
    else
    {
     $result = changePassword($_SESSION["customer_id"], $old_password, $new_password);
     if ($result)
        {
            $success = "Password updated.";
        } 
        else 
            { 
                $error = "password change failed."; 
            }
    }

}
?>
<html> 
    <head>
        <title>Husky Store</title> 
    </head>

    <body>
        <h1>Change Password</h1>
        <?php 
        if($error !=="")
            {
                ?>
                <p style = "color: red;"><?= htmlspecialchars($error) ?></p>
                <?php
            } ?>
                    <?php 
        if($success !=="")
            {
                ?>
                <p style = "color: green;"><?= htmlspecialchars($success) ?></p>
                <?php
            } ?>
            <form method  ="post">
                <p>Old Password: <input type="password" name = "old_password" required></p>
                <p>Password: <input type = "password" name = "new_password" required></p>
                <p>Confirm Password: <input type= "password" name = "confirm_password" required></p>

                <button type = "submit" name = "change_password">Change Password</button>
                <p>Return back to store <a href="cust_main.php">here.</a></p>
            </form>
    </body> 
</html>
