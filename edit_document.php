<?php
include 'db_connect.php';
$qry = $conn->query("SELECT * FROM documents where id = ".(int)$_GET['id'].($_SESSION['login_type']==1 ? '' : " and user_id = ".(int)$_SESSION['login_id']))->fetch_array();
foreach($qry as $k => $v){
    if($k == 'title')
        $k = 'ftitle';
    $$k = $v;
}
include 'new_document.php';
?>