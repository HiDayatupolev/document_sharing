<?php
require_once __DIR__.'/db_connect.php';
start_session();

// Hanya pemilik dokumen atau admin yang boleh membuat link berbagi
$doc = my_document($conn, 'id = ?', (int)($_GET['did'] ?? 0));
if(!$doc){ echo '<div class="alert alert-danger">Akses ditolak.</div>'; exit; }

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$link = ($https ? 'https' : 'http').'://'.$_SERVER['HTTP_HOST'].$folder.'/share.php?id='.share_token($doc['id']);
?>
<div class="container-fluid">
	<div class="col-lg-12">
		<div class="d-flex w-100">
			<blockquote class="bg-gray-dark" id="link"><?php echo e($link) ?></blockquote>
		</div>
	</div>	

</div>
<div class="modal-footer display p-0 m-0">
        <button type="button" class="btn bg-gradient-primary" type="button" onclick="copyToClipboard('#link')"><i class="fa fa-copy"></i> Salin Link</button>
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
<script>
	
	function copyToClipboard(element) {
	  var $temp = $("<input>");
	  $("body").append($temp);
	  $temp.val($(element).text()).select();
	  document.execCommand("copy");
	  $temp.remove();
	  alert_toast("Link disalin",'success','top')
	}

</script>