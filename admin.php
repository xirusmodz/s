<?php
session_start();
include "db.php";

/* ========== LOGIN ========== */
if(isset($_POST['login'])){
    if($_POST['password']=="xirusfamily977"){
        $_SESSION['admin']=true;
        header("Location: admin.php");exit;
    } else {
        $err="ACCESS DENIED";
    }
}

/* ========== LOGOUT ========== */
if(isset($_GET['logout'])){
    session_destroy();
    header("Location: admin.php");exit;
}

/* ========== CREATE VIP KEY ========== */
if(isset($_POST['create_vip']) && isset($_SESSION['admin'])){
    $days = (int)$_POST['days'];
    $max  = (int)$_POST['max_devices'];
    if($days<=0) $days=1;
    if($max<=0) $max=1;

    $custom = trim($_POST['custom']);
    $key = $custom!="" ? $custom : "XIRUS-".strtoupper(bin2hex(random_bytes(3)));

    $expiry = date("Y-m-d H:i:s", strtotime("+$days days"));

    mysqli_query($conn,"
        INSERT INTO vip_keys (key_code,days,max_devices,expiry)
        VALUES ('$key','$days','$max','$expiry')
    ");

    $_SESSION['msg']="VIP KEY GENERATED";
    header("Location: admin.php");exit;
}

/* ========== DELETE VIP ========== */
if(isset($_GET['del_vip']) && isset($_SESSION['admin'])){
    $id=(int)$_GET['del_vip'];
    mysqli_query($conn,"DELETE FROM vip_keys WHERE id=$id");
    mysqli_query($conn,"DELETE FROM vip_devices WHERE key_code NOT IN (SELECT key_code FROM vip_keys)");
    header("Location: admin.php");exit;
}

/* ========== DELETE ALL VIP ========== */
if(isset($_POST['del_all_vip'])){
    mysqli_query($conn,"TRUNCATE vip_keys");
    mysqli_query($conn,"TRUNCATE vip_devices");
    header("Location: admin.php");exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>XIRUS MODZ • ADMIN</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@500;700&display=swap" rel="stylesheet">

<style>
body{
margin:0;
background:#05000f;
font-family:Orbitron;
color:#fff;
padding:20px;
}
h1{
text-align:center;
color:#00f2ff;
text-shadow:0 0 15px #00f2ff;
}
.card{
background:#0b0018;
padding:20px;
border-radius:20px;
box-shadow:0 0 30px rgba(161,0,255,.4);
margin-bottom:30px;
}
input,select,button{
width:100%;
padding:12px;
border:none;
border-radius:10px;
font-family:Orbitron;
margin-bottom:10px;
}
button{
background:linear-gradient(90deg,#a100ff,#ff004c);
color:#fff;
cursor:pointer;
}
table{
width:100%;
border-collapse:collapse;
}
th,td{
padding:10px;
font-size:12px;
text-align:center;
}
th{
color:#00f2ff;
border-bottom:1px solid #00f2ff;
}
tr:hover{background:rgba(255,0,255,.1)}
.red{color:#ff1744}
.green{color:#00ff41}
.logout{color:red;text-decoration:none}
</style>
</head>

<body>

<?php if(!isset($_SESSION['admin'])){ ?>

<div class="card" style="max-width:400px;margin:auto">
<h1>ADMIN LOGIN</h1>
<form method="post">
<input type="password" name="password" placeholder="Admin Password">
<button name="login">LOGIN</button>
</form>
<p style="color:red;text-align:center"><?= $err??"" ?></p>
</div>

<?php } else { ?>

<h1>XIRUS MODZ OWNER PANEL</h1>
<a class="logout" href="?logout=true">LOGOUT</a>

<?php if(isset($_SESSION['msg'])){ ?>
<p style="text-align:center;color:#00ff41"><?= $_SESSION['msg']; unset($_SESSION['msg']); ?></p>
<?php } ?>

<!-- CREATE VIP -->
<div class="card">
<h3>CREATE VIP KEY</h3>
<form method="post">
<input name="custom" placeholder="Custom Key (optional)">
<input type="number" name="days" placeholder="Validity Days" required>

<select name="max_devices" required>
<option value="">Select Max Devices</option>
<option value="1">1 Device</option>
<option value="2">2 Devices</option>
<option value="3">3 Devices</option>
<option value="5">5 Devices</option>
<option value="10">10 Devices</option>
</select>

<button name="create_vip">GENERATE VIP KEY</button>
</form>
</div>

<!-- VIP LIST -->
<div class="card">
<h3>VIP KEYS STATS</h3>

<form method="post">
<button name="del_all_vip" style="background:#ff1744">DELETE ALL VIP KEYS</button>
</form>

<table>
<tr>
<th>KEY</th>
<th>DEVICES</th>
<th>EXPIRES</th>
<th>STATUS</th>
<th>ACTION</th>
</tr>

<?php
$q = mysqli_query($conn,"SELECT * FROM vip_keys ORDER BY id DESC");
while($r = mysqli_fetch_assoc($q)){

    $left = floor((strtotime($r['expiry']) - time()) / 86400);

    if($left < 0){
        $status = "<span class='red'>EXPIRED</span>";
    } elseif($r['used_devices'] >= $r['max_devices']){
        $status = "<span class='red'>LOCKED</span>";
    } else {
        $status = "<span class='green'>ACTIVE</span>";
    }

    echo "<tr>
    <td>{$r['key_code']}</td>
    <td><b>{$r['used_devices']} / {$r['max_devices']}</b></td>
    <td>".($left<0?"Expired":$left." Days")."</td>
    <td>$status</td>
    <td><a href='?del_vip={$r['id']}' class='red'>DEL</a></td>
    </tr>";
}
?>
</table>
</div>

<?php } ?>
</body>
</html>
