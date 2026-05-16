<?php
include "db.php";

$res=$conn->query("
SELECT requests.*, users.name 
FROM requests
JOIN users ON users.id=requests.user_id
");
?>

<h2>All Student Requests</h2>

<table border="1">

<tr>
<th>Student</th>
<th>Title</th>
<th>Status</th>
</tr>

<?php while($r=$res->fetch_assoc()){ ?>

<tr>
<td><?php echo $r['name']; ?></td>
<td><?php echo $r['title']; ?></td>
<td><?php echo $r['status']; ?></td>
</tr>

<?php } ?>

</table>