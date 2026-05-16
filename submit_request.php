<?php
session_start();
include "db.php";

if($_POST){

$title=$_POST['title'];
$msg=$_POST['message'];
$user=$_SESSION['user_id'];

$conn->query("INSERT INTO requests(user_id,title,message) VALUES('$user','$title','$msg')");

header("Location: requests.php");
}
?>

<form method="POST">

<h3>Submit Request</h3>

<input name="title" placeholder="Title">

<textarea name="message"></textarea>

<button>Submit</button>

</form>