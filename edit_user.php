<?php
require_once __DIR__.'/db_connect.php';
if(!is_admin()) return;

$res = db_run($conn, "SELECT * FROM users WHERE id = ?", [(int)($_GET['id'] ?? 0)]);
$user = $res ? $res->fetch_assoc() : null;
if(!$user){
	echo '<div class="col-lg-12"><div class="alert alert-warning">Pengguna tidak ditemukan.</div></div>';
	return;
}
foreach(['id','firstname','middlename','lastname','contact','address','email','type','avatar'] as $k){
	$$k = $user[$k];
}
include 'new_user.php';
