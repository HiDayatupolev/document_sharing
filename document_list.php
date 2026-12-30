<?php include 'db_connect.php' ?>
<div class="col-lg-12">
    <div class="card card-outline card-primary">
        <div class="card-header">
            <?php $bidang = isset(bidang_list()[(int)($_GET['bidang'] ?? 0)]) ? (int)$_GET['bidang'] : 0; ?>
            <?php $kategori = in_array($_GET['kategori'] ?? '', ['Masuk','Keluar'], true) ? $_GET['kategori'] : ''; ?>
            <?php if ($bidang || $kategori): ?>
                <span class="mr-2">Menampilkan <b><?php echo e($bidang ? bidang_name($bidang) : 'Surat ' . $kategori) ?></b></span>
                <a href="./index.php?page=document_list">Tampilkan semua</a>
            <?php endif; ?>
            <div class="card-tools">
                <a class="btn btn-block btn-sm btn-default btn-flat border-primary" href="./index.php?page=new_document<?php echo $bidang ? '&bidang=' . $bidang : '' ?>"><i class="fa fa-plus"></i> Tambahkan Dokumen</a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-bordered" id="list">
                    <thead>
                        <tr>
                            <th class="text-center">No</th>
                            <th data-priority="2">Judul</th>
                            <th data-priority="3">Nomor Dokumen</th>
                            <th>Nama</th>
                            <th>Bidang</th>
                            <th>Tahun File</th>
                            <th data-priority="10002">Ukuran File (KB)</th>
                            <th data-priority="10001">Tanggal Upload</th>
                            <th>Kategori Surat</th>
                            <th data-priority="1">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $i = 1;
                        $where = [];
                        if (!is_admin()) $where[] = "user_id = " . (int)$_SESSION['login_id'];
                        if ($bidang) $where[] = "bidang = " . $bidang;
                        if ($kategori) $where[] = "category = '" . $kategori . "'";
                        $where = $where ? " where " . implode(' and ', $where) : '';
                        $qry = $conn->query("SELECT * FROM documents $where order by unix_timestamp(date_created) desc ");
                        while ($row = $qry->fetch_assoc()):
                            // Calculate total file size
                            $total_size = 0;
                            $files = !empty($row['file_json']) ? json_decode($row['file_json'], true) : [];
                            if (is_array($files)) {
                                foreach ($files as $file) {
                                    if (is_file('assets/uploads/' . $file)) {
                                        $total_size += filesize('assets/uploads/' . $file) / 1024; // Size in KB
                                    }
                                }
                            }
                            $total_size = round($total_size, 2);

                            // Default values for year and category if not set
                            $year = isset($row['year']) ? $row['year'] : date('Y', strtotime($row['date_created']));
                            $category = isset($row['category']) ? $row['category'] : 'Masuk';
                        ?>
                        <tr>
                            <th class="text-center"><?php echo $i++ ?></th>
                            <td><b><?php echo e(ucwords($row['title'])) ?></b></td>
                            <td><b><?php echo $row['nomor'] !== '' ? e($row['nomor']) : '-' ?></b></td>
                            <td><b><?php echo !empty($row['name']) ? e(ucwords($row['name'])) : 'Tidak ada nama' ?></b></td>
                            <td><?php echo e(bidang_name($row['bidang'])) ?></td>
                            <td><b><?php echo $year ?></b></td>
                            <td><b><?php echo $total_size ?></b></td>
                            <td><b><?php echo date("Y-m-d H:i", strtotime($row['date_created'])) ?></b></td>
                            <td>
                                <span class="badge <?php echo $category == 'Masuk' ? 'badge-success' : 'badge-danger' ?>">
                                    <?php echo $category ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group">
                                    <a href="./index.php?page=edit_document&id=<?php echo $row['id'] ?>" class="btn btn-primary btn-flat btn-sm">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="./index.php?page=view_document&id=<?php echo md5($row['id']) ?>" class="btn btn-info btn-flat btn-sm">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button type="button" class="btn btn-danger btn-flat btn-sm delete_document" data-id="<?php echo $row['id'] ?>">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>	
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
    $(document).ready(function(){
        $('#list').dataTable({
            "responsive": true,
            "pageLength": 10,
            "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "Semua"]]
        });
        $(document).on('click', '.delete_document', function(){
            _conf("Hapus dokumen ini?","delete_document",[$(this).attr('data-id')])
        })
    })
    function delete_document($id){
        start_load()
        $.ajax({
            url:'ajax.php?action=delete_file',
            method:'POST',
            data:{id:$id},
            success:function(resp){
                if(resp==1){
                    alert_toast("Data berhasil dihapus",'success')
                    setTimeout(function(){
                        location.reload()
                    },1500)
                } else {
                    alert_toast("Data gagal dihapus",'error')
                    end_load()
                }
            }
        })
    }
</script>
<style>
    .card-body {
        padding: 0 15px;
    }
    .table-responsive {
        overflow-x: auto;
    }
    #list {
        width: 100%;
        margin-bottom: 0;
    }
    #list th, #list td {
        white-space: normal; /* Allow wrapping */
        word-wrap: break-word;
    }
    .btn-group .btn {
        padding: 2px 6px;
        font-size: 0.8rem;
    }
</style>