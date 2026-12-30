<?php
require_once __DIR__.'/db_connect.php';
start_session();

if(!empty($sharedView)){
	// Dibuka lewat link berbagi
	$token = (string)($_GET['id'] ?? '');
	$res = db_run($conn, "SELECT * FROM documents WHERE id = ?", [share_id($token)]);
	$doc = $res ? $res->fetch_assoc() : null;
}else{
	$token = '';
	$doc = my_document($conn, 'md5(id) = ?', (string)($_GET['id'] ?? ''));
}
if(!$doc){
	echo '<div class="col-lg-12"><div class="alert alert-warning">Dokumen tidak ditemukan atau tautan sudah tidak berlaku.</div></div>';
	return;
}
$files = array_filter(json_decode((string)$doc['file_json'], true) ?: [], function($v){ return is_file(upload_dir().$v); });
?>
<div class="col-lg-12">
      <?php if(empty($sharedView)): ?>
	<div class="row">
		<div class="col-md-12 mb-2">
			<button class="btn bg-light border float-right" type="button" id="share"><i class="fa fa-share"></i> Bagikan Dokumen Ini</button>
		</div>
	</div>
    <?php endif; ?>
	<div class="row">
		<div class="col-md-7">
			<div class="card card-outline card-info">
				<div class="card-header">
					<div class="card-tools">
						<small class="text-muted">
							Tanggal Diupload: <?php echo date("d-m-Y",strtotime($doc['date_created'])) ?>
						</small>
					</div>
				</div>
				<div class="card-body">
					<div class="callout callout-info">
						<dl>
							<dt>Judul</dt>
							<dd><?php echo e($doc['title']) ?></dd>
						</dl>
					</div>
					<div class="callout callout-info">
						<dl class="row mb-0">
							<dt class="col-sm-4">Nomor Dokumen</dt>
							<dd class="col-sm-8"><?php echo $doc['nomor'] !== '' ? e($doc['nomor']) : '-' ?></dd>
							<dt class="col-sm-4">Bidang</dt>
							<dd class="col-sm-8"><?php echo e(bidang_name($doc['bidang'])) ?></dd>
							<dt class="col-sm-4">Kategori Surat</dt>
							<dd class="col-sm-8"><?php echo e($doc['category']) ?></dd>
							<dt class="col-sm-4">Tahun File</dt>
							<dd class="col-sm-8"><?php echo e($doc['year']) ?></dd>
						</dl>
					</div>
					<div class="callout callout-info">
						<dl>
							<dt>Deskripsi</dt>
							<dd><?php echo clean_html(html_entity_decode($doc['description'])) ?></dd>
						</dl>
					</div>
				</div>
			</div>
		</div>
<div class="col-md-5">
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3><b>File</b></h3>
        </div>
        <div class="card-body">
            <div class="col-md-12">
                <div class="alert alert-info px-2 py-1"><i class="fa fa-info-circle"></i> Klik file untuk mengunduh.</div>
                <div class="row">
                    <?php if($files): ?>
                        <?php foreach($files as $v): ?>
                                <div class="col-sm-3">
                                    <a href="download.php?f=<?php echo e(rawurlencode($v).($token !== '' ? '&s='.$token : '')) ?>" target="_blank" class="text-white border-rounded file-item p-1">
                                        <span class="img-fluid bg-dark border-rounded px-2 py-2 d-flex justify-content-center align-items-center" style="width: 100px;height: 100px">
                                            <h3 class="bg-dark"><i class="fa fa-download"></i></h3>
                                        </span>
                                        <span class="text-dark text-break"><?php echo e(display_name($v)) ?></span>
                                    </a>
                                </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-md-12">
                            <div class="alert alert-warning">Tidak ada file yang tersedia untuk dokumen ini.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
	$('.file-item').hover(function(){
		$(this).addClass("active")
	})
	$('.file-item').mouseout(function(){
		$(this).removeClass("active")
	})
	$('.file-item').click(function(e){
		e.preventDefault()
		_conf("Unduh file ini?","dl",[$(this).attr('href')])
	})
	function dl($link){
		start_load()
		window.open($link,"_blank")
		end_load()
	}
	$('#share').click(function(){
		uni_modal("<i class='fa fa-share'></i> Bagikan dokumen lewat link ini.","modal_share_link.php?did=<?php echo (int)$doc['id'] ?>")
	})
</script>