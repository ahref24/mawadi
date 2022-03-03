<?php

error_reporting(0);
include 'includes/connect.php';

session_start();
if (!isset($_SESSION['username'])){
header('location:index.php');
}elseif ($_SESSION['status'] != 'AD') {
	header('location:index.php');
}

$UploadStatus = $_GET['status'];
if($UploadStatus == "succ"){
    echo "<script type='text/javascript'>alert('success');</script>";
}

?>

<link href="https://cdn.datatables.net/1.10.19/css/jquery.dataTables.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.3.1.js"></script>
<script src="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
 <a href=consumer.php>Home</a>
<div class="bdytitle"><h1>CLIENT INFO</h1>

<div class="dupload">
    <form action="client_upload.php" method="post" enctype="multipart/form-data" id="importFrm">                

        <p>Upload File here</p>
        <input type="file" name="file">
        <input type="submit" class="btn btn-primary" name="importSubmit" value="IMPORT">
    </form>
</div>
</div>

<div class="bdytitle"><h1>Transaction</h1>

<div class="dupload">
    <form action="trans_upload.php" method="post" enctype="multipart/form-data" id="importFrm">                
Date Reading<input type=date name=gidate id=gidate> Due Date<input type=date name=dudate id=dudate>
        <p>Upload File here</p>
        <input type="file" name="file">
        <input type="submit" class="btn btn-primary" name="importSubmit" value="IMPORT">
    </form>
</div>
</div>

<div class="bdytitle"><h1>Other Differed Credits</h1>

<div class="dupload">
    <form action="other_diff_cred_upload.php" method="post" enctype="multipart/form-data" id="importFrm">                
<input type=date name=gidate2 id=gidate2>
        <p>Upload File here</p>
        <input type="file" name="file">
        <input type="submit" class="btn btn-primary" name="importSubmit" value="IMPORT">
    </form>
</div>
</div>

<div class="bdytitle"><h1>Other Receivables</h1>

<div class="dupload">
    <form action="other_receivables_upload.php" method="post" enctype="multipart/form-data" id="importFrm">                
<input type=date name=gidate3 id=gidate3>
        <p>Upload File here</p>
        <input type="file" name="file">
        <input type="submit" class="btn btn-primary" name="importSubmit" value="IMPORT">
    </form>
</div>
</div>