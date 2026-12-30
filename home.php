<?php
require_once __DIR__.'/db_connect.php';

// Admin melihat semua dokumen, pengguna hanya miliknya
$own = is_admin() ? '1' : 'user_id = '.(int)$_SESSION['login_id'];
$count = function($extra = '1') use ($conn, $own){
	return (int)$conn->query("SELECT COUNT(*) FROM documents WHERE $own AND $extra")->fetch_row()[0];
};

$boxes = [];
if(is_admin()){
	$users = (int)$conn->query("SELECT COUNT(*) FROM users WHERE type = 2")->fetch_row()[0];
	$boxes[] = ['Total Pengguna', $users, 'fa-users', 'bg-info', './index.php?page=user_list'];
}
$boxes[] = ['Total Dokumen', $count(), 'fa-folder', 'bg-primary', './index.php?page=document_list'];
$boxes[] = ['Surat Masuk', $count("category = 'Masuk'"), 'fa-inbox', 'bg-success', './index.php?page=document_list&kategori=Masuk'];
$boxes[] = ['Surat Keluar', $count("category = 'Keluar'"), 'fa-paper-plane', 'bg-danger', './index.php?page=document_list&kategori=Keluar'];
?>
<?php if(!is_admin()): ?>
<div class="card">
	<div class="card-body">
		Selamat Datang <?php echo e($_SESSION['login_name']) ?>!
	</div>
</div>
<?php endif; ?>
<div class="row">
	<?php foreach($boxes as [$label, $total, $icon, $color, $link]): ?>
	<div class="col-12 col-sm-6 col-md-3">
		<a href="<?php echo $link ?>" class="info-box text-reset">
			<span class="info-box-icon <?php echo $color ?> elevation-1"><i class="fas <?php echo $icon ?>"></i></span>
			<div class="info-box-content">
				<span class="info-box-text"><?php echo $label ?></span>
				<span class="info-box-number"><?php echo $total ?></span>
			</div>
		</a>
	</div>
	<?php endforeach; ?>
</div>
<h5 class="mb-3">Dokumen per Bidang</h5>
<div class="row">
	<?php foreach(bidang_list() as $key => $label): ?>
	<div class="col-12 col-sm-6 col-md-3">
		<a href="./index.php?page=document_list&bidang=<?php echo $key ?>" class="info-box text-reset">
			<span class="info-box-icon bg-secondary elevation-1"><i class="fas fa-th"></i></span>
			<div class="info-box-content">
				<span class="info-box-text"><?php echo e($label) ?></span>
				<span class="info-box-number"><?php echo $count('bidang = '.(int)$key) ?></span>
			</div>
		</a>
	</div>
	<?php endforeach; ?>
</div>
