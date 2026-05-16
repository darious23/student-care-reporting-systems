<?php
include "db.php";

if($_POST){

$title=$_POST['title'];
$content=$_POST['content'];

$conn->query("INSERT INTO announcements(title,content) VALUES('$title','$content')");
}
?>

<h2>Create Announcement</h2>

<form method="POST">

<input name="title" placeholder="Title">

<textarea name="content"></textarea>

<button>Post</button>

</form>