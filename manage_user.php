<?php
require_once __DIR__.'/db_connect.php';
start_session();
if(!isset($_SESSION['login_id'])) exit;

$res = db_run($conn, "SELECT * FROM users WHERE id = ?", [(int)$_SESSION['login_id']]);
$meta = $res ? $res->fetch_assoc() : null;
if(!$meta) exit;
?>
<div class="container-fluid">
	<div id="msg"></div>
	
	<form action="" id="manage-user">	
		<input type="hidden" name="id" value="<?php echo e($meta['id']) ?>">
		<div class="form-group">
			<label for="name">Nama Depan</label>
			<input type="text" name="firstname" id="firstname" class="form-control" value="<?php echo e($meta['firstname']) ?>" required>
		</div>
		<div class="form-group">
			<label for="name">Nama Tengah</label>
			<input type="text" name="middlename" id="middlename" class="form-control" value="<?php echo e($meta['middlename']) ?>">
		</div>
		<div class="form-group">
			<label for="name">Nama Belakang</label>
			<input type="text" name="lastname" id="lastname" class="form-control" value="<?php echo e($meta['lastname']) ?>" required>
		</div>
		<div class="form-group">
			<label for="username">Email</label>
			<input type="text" name="email" id="email" class="form-control" value="<?php echo e($meta['email']) ?>" required  autocomplete="off">
		</div>
		<div class="form-group">
			<label for="password">Password</label>
			<input type="password" name="password" id="password" class="form-control" value="" autocomplete="off">
			<small><i>Biarkan kosong jika Anda tidak ingin mengubah kata sandi.</i></small>
		</div>
		<div class="form-group">
			<label for="" class="control-label">Avatar</label>
			<div class="custom-file">
	          <input type="file" class="custom-file-input" id="customFile" name="img" accept="image/*" onchange="displayImg(this,$(this))">
	          <label class="custom-file-label" for="customFile">Pilih File</label>
	        </div>
		</div>
		<div class="form-group d-flex justify-content-center">
			<img src="<?php echo !empty($meta['avatar']) ? e('assets/uploads/'.$meta['avatar']) : '' ?>" alt="" id="cimg" class="img-fluid img-thumbnail">
		</div>
		
		

	</form>
</div>
<style>
	img#cimg{
		max-height: 15vh;
		/*max-width: 6vw;*/
	}
</style>
<script>
	function displayImg(input,_this) {
	    if (input.files && input.files[0]) {
	        var reader = new FileReader();
	        reader.onload = function (e) {
	        	$('#cimg').attr('src', e.target.result);
	        }

	        reader.readAsDataURL(input.files[0]);
	    }
	}
	$('#manage-user').submit(function(e){
		e.preventDefault();
		start_load()
		$.ajax({
			url:'ajax.php?action=update_user',
			data: new FormData($(this)[0]),
		    cache: false,
		    contentType: false,
		    processData: false,
		    method: 'POST',
		    type: 'POST',
			success:function(resp){
				if(resp ==1){
					alert_toast("Data berhasil disimpan",'success')
					setTimeout(function(){
						location.reload()
					},1500)
				}else{
					$('#msg').html($('<div class="alert alert-danger"></div>').text(resp == 2 ? 'Email sudah dipakai.' : (resp || 'Gagal menyimpan data.')))
					end_load()
				}
			}
		})
	})

</script>