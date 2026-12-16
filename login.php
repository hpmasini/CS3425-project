<?php
require_once("db.php");
session_start();
$success = $_SESSION["success_message"] ?? "";
unset($_SESSION["success_message"]);
if (isset($_POST["login"])) {
    $customer= authenticateCustomer($_POST["username"], $_POST["password"]);

    if ($customer) {
		$_SESSION["customer_id"]=$customer["customer_id"];
        $_SESSION["name"]=$customer["first_name"];

        header("Location: cust_main.php");
        return;

    } else {

        echo "<p style='color:red'>";
        echo "Incorrect username and password";
        echo "</p>";

    }

}
?>
<html>
<body>
<h1>Customer Login</h1>
<?php 
if ($success !="")
    {
        ?>
        <p style= "color: green;"><?= htmlspecialchars($success) ?></p>
        <?php
    }
    ?>
<form method="post" action="login.php">
  username: <input type="text" name="username"><br>
  password: <input type="password" name="password"><br>
  <input type="submit" name="login" value="login">
<p>Employee login <a href="emp_login.php">here.</a></p>
<p>Return home <a href="cust_main.php">here.</a></p>
</form>
</body>
</html>
