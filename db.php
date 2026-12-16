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
		$statement = $dbh->prepare("SELECT employee_id, username, has_logged_in FROM Employee ".
			"where username = :username and password_hash=:password");

		$statement->bindParam(":username", $user);
		$statement->bindParam(":password", $hashed);
		$statement->execute();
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
//register customer 
function registerCustomer($username, $password, $first_name, $last_name, $email, $ship_street, $ship_city,$ship_state, $ship_zip)
{
	$username = trim($username);
	$first_name = trim($first_name);
	$last_name = trim($last_name);
	$email = strtolower(trim($email));
	$ship_street = trim($ship_street);
	$ship_city = trim($ship_city);
	$ship_state = strtoupper(trim($ship_state));
	$ship_zip = trim($ship_zip);
	if($username==''||$password==''||$first_name==''||$last_name==''||
		$email==''||$ship_street==''||$ship_city==''||$ship_state==''||$ship_zip=='')
		{
			return['success'=>false, 'error'=>'All fields required'];
		}
	try{
		$dbh = connectDB();
		$dbh->beginTransaction();
		$isDup = $dbh->prepare(
			"select 1 from Customer where username = :username or email = :email limit 1");
		$isDup->execute([':username'=>$username, ':email'=>$email]);
		if($isDup->fetchColumn()){
			// cancel transaction and return error message
			$dbh->rollBack();
			return['success'=>false, 'error'=>'Username or email already in use.'];
		}
		//get next id
		$nextId = (int) $dbh->query("select coalesce(max(customer_id),0)+1 from Customer")->fetchColumn();
		$hashed = hash('sha256', $password);
		$insert = $dbh->prepare(
			"insert into Customer(customer_id, username, password_hash, first_name, last_name,
			email, ship_street, ship_city, ship_state, ship_zip) 
			values(:customer_id, :username, :password_hash, :first_name, :last_name,
			:email, :ship_street, :ship_city, :ship_state, :ship_zip) ");
		$insert->execute([
			':customer_id'=>$nextId, 
			':username'=>$username, 
			':password_hash'=> $hashed, 
			':first_name'=>$first_name, 
			':last_name'=>$last_name,
			':email'=>$email, 
			':ship_street'=>$ship_street, 
			':ship_city'=>$ship_city, 
			':ship_state'=>$ship_state, 
			':ship_zip'=>$ship_zip]);
		$dbh->commit();
		return ['success'=>true, 'customer_id'=>$nextId];
	}
	catch (PDOException $e) 
	{
		if(isset($dbh)&&$dbh->inTransaction()){
			$dbh->rollBack();
		}
		return['success'=>false, 'error' =>'DB error:' . $e->getMessage()];
	}
}
//customer password change
function changePassword($customer_id, $old_password, $new_password)
{
	try
	{
		$dbh = connectDB(); 
		$statement = $dbh ->prepare(
			"update Customer set password_hash = :new_hash 
			where customer_id = :customer_id and password_hash = :old_hash");
		$statement->execute([
			":new_hash" => hash("sha256", $new_password),
			":customer_id" => $customer_id,
			":old_hash" => hash("sha256", $old_password)]);
			$dbh = null; 
			return $statement -> rowCount()>0;
	}
	catch (PDOException $e)
	{
		print "error!" . $e->getMessage() . "<br/>";
		die(); 
	}
}
function setEmployeePassword($employee_id, $new_password){
	try
	{
		$dbh = connectDB();
		$statement = $dbh ->prepare(
			"update Employee set password_hash= :new_hash, has_logged_in = 1
			where employee_id = :employee_id"
		);

		$statement -> execute([
			":new_hash" => hash("sha256", $new_password),
			":employee_id" => $employee_id
		]);
		$dbh = null;
		return $statement-> rowCount()>0;
	}
	catch(PDOException $e)
	{
		print "error" . $e->getMessage() . "<br/>";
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