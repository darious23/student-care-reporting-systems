<?php
session_start();
include "db.php";

// Ensure student is logged in
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != "student"){
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Fetch dashboard stats
$stats_sql = $conn->prepare("
    SELECT 
        COUNT(*) AS total,
        SUM(status='pending') AS pending,
        SUM(status='resolved') AS resolved
    FROM requests
    WHERE user_id=?
");
$stats_sql->bind_param("i", $student_id);
$stats_sql->execute();
$stats = $stats_sql->get_result()->fetch_assoc();
$stats_sql->close();

// Fetch student requests
$req_stmt = $conn->prepare("SELECT * FROM requests WHERE user_id=? ORDER BY created_at DESC");
$req_stmt->bind_param("i", $student_id);
$req_stmt->execute();
$requests = $req_stmt->get_result();
$req_stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Requests</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        /* Modal Styles */
        .modal-bg {
            position: fixed; top:0; left:0; width:100%; height:100%;
            background: rgba(0,0,0,0.5); display:none; align-items:center; justify-content:center;
        }
        .modal {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(10px);
            padding:30px;
            border-radius:15px;
            width:400px;
            position: relative;
        }
        .modal h2 { margin-bottom:15px; }
        .close-btn {
            position:absolute; top:10px; right:15px; cursor:pointer; font-weight:bold;
            color:#fff; font-size:1.2rem;
        }
        .btn-primary { background: var(--blue); color:white; border:none; padding:10px 20px; border-radius:8px; cursor:pointer; transition:0.25s; }
        .btn-primary:hover { background: var(--blue-hover); transform:scale(1.05); }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>Student Portal</h2>
    <a href="student_dash.php">Dashboard</a>
    <a href="requests.php">My Requests</a>
    <a href="announcements.php">Announcements</a>
    <a href="profile.php">Profile</a>
    <a href="logout.php">Logout</a>
</div>

<!-- Main -->
<div class="main">

    <!-- DASHBOARD STATS -->
    <div class="dashboard">
        <div class="stat">
            <h3><?php echo $stats['total']; ?></h3>
            <p>Total Requests</p>
        </div>
        <div class="stat">
            <h3><?php echo $stats['pending']; ?></h3>
            <p>Pending</p>
        </div>
        <div class="stat">
            <h3><?php echo $stats['resolved']; ?></h3>
            <p>Resolved</p>
        </div>
    </div>

    <!-- Submit Request Button -->
    <button class="btn-primary" id="openModal">Submit New Request</button>

    <!-- Requests Table -->
    <div class="card" style="margin-top:20px;">
        <h2>My Requests</h2>
        <?php if($requests->num_rows > 0) { ?>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Details</th>
                    <th>Status</th>
                    <th>Submitted On</th>
                </tr>
            </thead>
            <tbody id="requestsTable">
                <?php while($row = $requests->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                        <td><?php echo htmlspecialchars($row['description']); ?></td>
                        <td>
                            <?php 
                                $status = $row['status'];
                                $class = $status == "pending" ? "pending" : ($status=="resolved"?"resolved":"rejected");
                            ?>
                            <span class="badge <?php echo $class; ?>"><?php echo ucfirst($status); ?></span>
                        </td>
                        <td><?php echo date("M d, Y H:i", strtotime($row['created_at'])); ?></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
        <?php } else { ?>
            <p style="margin-top:10px; color:#cbd5e1;">No requests submitted yet.</p>
        <?php } ?>
    </div>
</div>

<!-- Modal for Submitting Request -->
<div class="modal-bg" id="modalBG">
    <div class="modal">
        <span class="close-btn" id="closeModal">&times;</span>
        <h2>Submit Request</h2>
        <form id="requestForm">
            <input type="text" name="title" placeholder="Title" required style="width:100%; padding:10px; margin:8px 0; border-radius:8px; border:none;">
            <textarea name="description" placeholder="Details" rows="4" required style="width:100%; padding:10px; margin:8px 0; border-radius:8px; border:none;"></textarea>
            <button type="submit" class="btn-primary">Submit</button>
        </form>
    </div>
</div>

<script>
$(document).ready(function(){
    // Open/Close modal
    $("#openModal").click(()=>$("#modalBG").fadeIn());
    $("#closeModal").click(()=>$("#modalBG").fadeOut());

    // AJAX form submission
    $("#requestForm").submit(function(e){
        e.preventDefault();
        $.ajax({
            url: 'submit_request.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(data){
                $("#modalBG").fadeOut();
                $("#requestForm")[0].reset();
                // Refresh the table
                $("#requestsTable").prepend(data);
            }
        });
    });
});
</script>

</body>
</html>