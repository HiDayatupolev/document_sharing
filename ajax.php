<?php
ob_start();
require_once __DIR__.'/admin_class.php';
start_session();

$action = $_GET['action'] ?? '';
$actions = ['login','logout','save_user','update_user','delete_user','save_upload','remove_file','delete_file'];
if(!in_array($action, $actions, true)){ http_response_code(404); exit; }

// Selain logout, semua aksi wajib POST
if($action != 'logout' && $_SERVER['REQUEST_METHOD'] != 'POST'){ http_response_code(405); exit; }
// Selain login dan logout, wajib sudah login
if(!in_array($action, ['login','logout']) && empty($_SESSION['login_id'])){ http_response_code(403); exit; }
// Kelola pengguna hanya untuk admin
if(in_array($action, ['save_user','delete_user']) && !is_admin()){ http_response_code(403); exit; }

$crud = new Action();
echo $crud->$action();
