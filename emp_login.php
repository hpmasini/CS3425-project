<?php
require_once("db.php");
session_start();
$error = ""; 
if (isset($_POST["login"])) {
    $employee= authenticateEmployee($_POST["username"], $_POST["password"]);

    if ($employee) {
		$_SESSION["employee_id"]=$employee["employee_id"];
        $_SESSION["username"]=$employee["username"];
        $_SESSION["has_logged_in"] = (int) $employee["has_logged_in"];

        if($_SESSION["has_logged_in"] ==0)
            {
                header("Location: emp_change_password.php");
                exit; 
            }
        header("Location: emp_main.php");
        exit;

    } 
    $error = "incorrect username and password"; 

}
?>
<html>
<body>
<h1>Employee Login</h1>
<?php 
if ($error!=="")
    {
        ?>
        <p style= "color: red;"><?= htmlspecialchars($error) ?></p>
        <?php
    }
    ?>
<form method="post">
  username: <input type="text" name="username"><br>
  password: <input type="password" name="password"><br>
  <input type="submit" name="login" value="login">
  <p>Return to customer login <a href="login.php">here.</a></p>
</form>
</body>
</html>
