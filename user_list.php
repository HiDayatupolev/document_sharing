<?php include'db_connect.php' ?>
<div class="col-lg-12">
	<div class="card card-outline card-success">
		<div class="card-header">
			<div class="card-tools">
				<a class="btn btn-block btn-sm btn-default btn-flat border-primary" href="./index.php?page=new_user"><i class="fa fa-plus"></i> Tambahkan Pengguna Baru</a>
			</div>
		</div>
		<div class="card-body">
			<table class="table table-hover table-bordered" id="list">
				<thead>
					<tr>
						<th class="text-center">No</th>
						<th>Nama Wilayah</th>
						<th>No. Kontak</th>
						<th>Peran</th>
						<th>Email</th>
						<th>Aksi</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$i = 1;
					$type = array('',"Admin","User");
					$qry = $conn->query("SELECT *,concat(lastname,', ',firstname,' ',middlename) as name FROM users order by concat(lastname,', ',firstname,' ',middlename) asc");
					while($row= $qry->fetch_assoc()):
					?>
					<tr>
						<th class="text-center"><?php echo $i++ ?></th>
						<td><b><?php echo e(ucwords($row['name'])) ?></b></td>
						<td><b><?php echo e($row['contact']) ?></b></td>
						<td><b><?php echo $type[$row['type']] ?? 'User' ?></b></td>
						<td><b><?php echo e($row['email']) ?></b></td>
						<td class="text-center">
							<button type="button" class="btn btn-default btn-sm btn-flat border-info wave-effect text-info dropdown-toggle" data-toggle="dropdown" aria-expanded="true">
		                      Aksi
		                    </button>
		                    <div class="dropdown-menu" style="">
		                      <a class="dropdown-item view_user" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>">Lihat</a>
		                      <div class="dropdown-divider"></div>
		                      <a class="dropdown-item" href="./index.php?page=edit_user&id=<?php echo $row['id'] ?>">Edit</a>
		                      <?php if($row['id'] != $_SESSION['login_id']): ?>
		                      <div class="dropdown-divider"></div>
		                      <a class="dropdown-item delete_user" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>">Hapus</a>
		                      <?php endif; ?>
		                    </div>
						</td>
					</tr>	
				<?php endwhile; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<script>
	$(document).ready(function(){
		$('#list').dataTable()
	$(document).on('click', '.view_user', function(){
		uni_modal("<i class='fa fa-id-card'></i> Detail Pengguna","view_user.php?id="+$(this).attr('data-id'))
	})
	$(document).on('click', '.delete_user', function(){
	_conf("Hapus pengguna ini?","delete_user",[$(this).attr('data-id')])
	})
	})
	function delete_user($id){
		start_load()
		$.ajax({
			url:'ajax.php?action=delete_user',
			method:'POST',
			data:{id:$id},
			success:function(resp){
				if(resp==1){
					alert_toast("Data berhasil dihapus",'success')
					setTimeout(function(){
						location.reload()
					},1500)
				}else{
					alert_toast($('<div>').text(resp || 'Data gagal dihapus').html(),'error')
					end_load()
				}
			}
		})
	}
</script>