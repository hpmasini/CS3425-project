<?php
session_start();
require_once("db.php");

$error = '';

if(isset($_POST["register"]))
    {
        $password = $_POST["password"] ?? "";
        $confirm_password = $_POST["confirm_password"]??"";
        if($password !== $confirm_password)
            {
               $error = "Passwords do not match.";
            }
        else 
            {
                $result = registerCustomer(
                    $_POST["username"] ?? "",
                    $password,
                    $_POST["first_name"]?? "",
                    $_POST["last_name"]?? "", 
                    $_POST["email"]?? "", 
                    $_POST["ship_street"]?? "", 
                    $_POST["ship_city"]?? "", 
                    $_POST["ship_state"]?? "", 
                    $_POST["ship_zip"]?? ""  );
                    if($result["success"]){
                        $_SESSION["success_message"] = "Your account was created. Please login.";
                        header("Location: login.php");
                        exit;
                    }
                    $error = $result["error"]; 
            }
    }
?>
<html> 
    <head>
        <title>Husky Store</title> 
    </head>

    <body>
        <h1>Create Account</h1>
        <?php 
        if($error !=="")
            {
                ?>
                <p style = "color: red;"><?= htmlspecialchars($error) ?></p>
                <?php
            } ?>
            <form method  ="post">
                <p>Username: <input type="text" name = "username" maxlength ="20" required></p>
                <p>Email: <input type="email" name = "email" maxlength ="50" required></p>
                <p>First Name: <input type="text" name = "first_name" maxlength ="20" required></p>
                <p>Last Name: <input type="text" name = "last_name" maxlength ="20" required></p>
                <p>Street: <input type="text" name = "ship_street" maxlength ="100" required></p>
                <p>City: <input type="text" name = "ship_city" maxlength ="50" required></p>
                <p>State: <input type="text" name = "ship_state" maxlength ="2" required></p>
                <p>ZIP: <input type="text" name = "ship_zip" maxlength ="10" required></p>
                <p>Password: <input type = "password" name = "password" required></p>
                <p>Confirm Password: <input type= "password" name = "confirm_password" required></p>

                <button type = "submit" name = "register"> Register</button>
                <p>Already have an account? login<a href="login.php">here.</a></p>
            </form>
    </body> 
</html>
