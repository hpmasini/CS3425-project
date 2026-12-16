<?php
session_start();
require_once("db.php");
//blocks not signed in employees
if(!isset($_SESSION["employee_id"])){
    header("Location: emp_login.php");
    exit;
}
$error = "";

if(isset($_POST["set_password"]))
    {
        $new_password = $_POST["new_password"]; 
        $confirm_password = $_POST["confirm_password"];
        if($new_password !==$confirm_password)
            {
                $error = "Passwords do not match."; 
            }
        else if(setEmployeePassword($_SESSION["employee_id"], $new_password))
            {
                $_SESSION["has_logged_in"] = 1;
                header("Location: emp_main.php");
                exit;
            }
            else
                {
                    $error = "Could not update password."; 
                }
    }
?>

<html> 
<body>
    <p>Welcome, <?= htmlspecialchars($_SESSION["username"]??"employee")?>!</p>
    <h1>Set your new password</h1>
    <p>This is your first time logging in, please update your temporary password.</p>
    <?php
    if ($error!=="")
        {
            ?>
            <p style="color:red;"><?= htmlspecialchars($error) ?></p>
            <?php
        }
        ?>
        <form method = "post">
            <p>New password: <input type = "password" name = "new_password" required></p>
            <p>Confirm new password: <input type = "password" name = "confirm_password" required></p>
            <button type = "submit" name = "set_password">Set password</button>
        </form>
</body>
</html>
