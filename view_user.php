<?php
require_once __DIR__.'/db_connect.php';
start_session();
if(!is_admin()) exit;

$res = db_run($conn, "SELECT *, concat(lastname,', ',firstname,' ',middlename) as name FROM users WHERE id = ?", [(int)($_GET['id'] ?? 0)]);
$user = $res ? $res->fetch_assoc() : null;
if(!$user){ echo '<div class="alert alert-warning">Pengguna tidak ditemukan.</div>'; exit; }
foreach(['name','email','firstname','lastname','contact','address','avatar','type'] as $k){
	$$k = $user[$k];
}
$type_arr = ['', 'Admin', 'User'];
?>
<div class="container-fluid">
	<div class="card card-widget widget-user shadow">
      <div class="widget-user-header bg-dark">
        <h3 class="widget-user-username"><?php echo e(ucwords($name)) ?></h3>
        <h5 class="widget-user-desc"><?php echo e($email) ?></h5>
      </div>
      <div class="widget-user-image">
      	<?php if(empty($avatar) || (!empty($avatar) && !is_file('assets/uploads/'.$avatar))): ?>
      	<span class="brand-image img-circle elevation-2 d-flex justify-content-center align-items-center bg-primary text-white font-weight-500" style="width: 90px;height:90px"><h4><?php echo e(strtoupper(substr($firstname, 0,1).substr($lastname, 0,1))) ?></h4></span>
      	<?php else: ?>
        <img class="img-circle elevation-2" src="assets/uploads/<?php echo e($avatar) ?>" alt="User Avatar">
      	<?php endif ?>
      </div>
      <div class="card-footer">
        <div class="container-fluid">
        	<dl>
        		<dt>Alamat</dt>
        		<dd><?php echo e($address) ?></dd>
        	</dl>
        	<dl>
        		<dt>Tipe Pengguna</dt>
        		<dd><?php echo $type_arr[$type] ?? 'User' ?></dd>
        	</dl>
        </div>
    </div>
	</div>
</div>
<div class="modal-footer display p-0 m-0">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
</div>
<style>
	#uni_modal .modal-footer{
		display: none
	}
	#uni_modal .modal-footer.display{
		display: flex
	}
</style>