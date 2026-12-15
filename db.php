<?php
function connectDB()
{
	$config = parse_ini_file("/local/my_web_files/hpmasini/db.ini");
	$dbh = new PDO($config['dsn'], $config['username'], $config['password']);
	$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	return $dbh;
}
//Customer  
function authenticateCustomer($user, $passwd) 
{
	try 
	{
		$dbh = connectDB();
		$hashed = hash('sha256', $passwd); //Use PHP's hash function, same as sha2()
		$statement = $dbh->prepare("SELECT * FROM Customer ".
			"where username = :username and password_hash=:password");

		$statement->bindParam(":username", $user);
		$statement->bindParam(":password", $hashed);

		$result = $statement->execute();
		$row=$statement->fetch(PDO::FETCH_ASSOC);
		$dbh=null;
		return $row;
	}
	catch (PDOException $e) 
	{
		print "Error!" . $e->getMessage() . "<br/>";
		die();
	}
}
//Employee
function authenticateEmployee($user, $passwd) 
{
	try 
	{
		$dbh = connectDB();
		$hashed = hash('sha256', $passwd); //Use PHP's hash function, same as sha2()
		$statement = $dbh->prepare("SELECT count(*) FROM Employee ".
			"where username = :username and password_hash=:password");

		$statement->bindParam(":username", $user);
		$statement->bindParam(":password", $hashed);

		$result = $statement->execute();
		$row=$statement->fetch();
		$dbh=null;
		return $row[0];
	}
	catch (PDOException $e) 
	{
		print "Error!" . $e->getMessage() . "<br/>";
		die();
	}
}

//returns all categories in db
function getCategories()
{
	try
	{
		$dbh = connectDB();
		$statement = $dbh->prepare("select * from Category order by name");
		$statement->execute();
		$rows = $statement->fetchAll();
		$dbh = null;
		return $rows;
	}
	catch (PDOException $e) 
	{
		print "Error!" . $e->getMessage() . "<br/>";
		die();
	}
}
//returns all products in a given category 
function getProductsByCategory($category_id){
	try
	{
		$dbh = connectDB();
		$statement = $dbh->prepare("select * from Product where category_id = :cat_id");
		$statement->bindParam(":cat_id",$category_id);
		$statement->execute();
		$rows = $statement->fetchAll();
		$dbh = null;
		return $rows;
	}
	catch (PDOException $e) 
	{
		print "Error!" . $e->getMessage() . "<br/>";
		die();
	}
}
//returns everthing in a customer's cart
function getCart($customer_id){
	try
	{
		$dbh = connectDB();
		$statement = $dbh->prepare("select * from Carts where customer_id = :cust_id");
		$statement->bindParam(":cust_id",$customer_id);
		$statement->execute();
		$rows = $statement->fetchAll();
		$dbh = null;
		return $rows;
	}
	catch (PDOException $e) 
	{
		print "Error!" . $e->getMessage() . "<br/>";
		die();
	}
}
?>