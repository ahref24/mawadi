m<?php
include 'includes/connect.php';//para sa connection sang database

if (isset($_POST['commit'])) {//condition kun e click ang button
    $UserName=$_POST['UserName'];//variable ang $Username kag ang $_POST['UserName'] ay value sang textbox nga UserName
    $Password=$_POST['Password'];//variable ang $Username kag ang $_POST['Password'] ay value sang textbox nga Password
        $saddpwd = "thisisasecretcodethatnoneyesnoonebutitwasawsomeheehhehe".$Password;
        $spwd = md5($saddpwd);
    //$result=mysql_query("select * from members where username='$UserName' and password='$Password'")or die (mysql_error());//query sang database 
    
    $result = "SELECT * FROM `member` WHERE `username`='{$UserName}' AND `password`='{$Password}'";
    $qresult = $con->query($result);	
    if ($qresult->num_rows > 0) {
    
    
    
    
    
    $count=mysqli_num_rows($qresult);//isipon kn may tyakto sa query
    $row=mysqli_fetch_array($qresult);//ma return row sa database
            
            $statusnew = $row['status'];
    
    
            if ($count > 0){//kun may tyakto sa query e execute yah ang code sa dalom
    
    
            if ($statusnew == 'AD') {
                session_start();//para mag start ang session
                $_SESSION['id']=$row['logid'];
                $_SESSION['username']=$row['username'];//kwaon ang id sang may tyakto nga username kag password ang ibotang sa $_SESSION
                $_SESSION['status']=$row['status'];
                header('location:consumer.php');	
            }elseif ($statusnew == 'CS') {
                session_start();//para mag start ang session
                $_SESSION['id']=$row['logid'];
                $_SESSION['username']=$row['username'];//kwaon ang id sang may tyakto nga username kag password ang ibotang sa $_SESSION
                $_SESSION['status']=$row['status'];
                header('location:srindex.php');	
            }else{
            $message = "Invalid Username or Password";
            echo "<script type='text/javascript'>alert('$message');</script>";		
            include('index.php');
            }
        }
    }else{
                echo "<script type='text/javascript'>alert('Incorrect password or username');</script>";	
            include('index.php');
        
    }
    }
    ?>