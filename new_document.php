<?php
$current_year = date("Y");
$start_year = 2000;
$years = range($start_year, $current_year);
?>

<div class="col-lg-12">
    <div class="card">
        <div class="card-body">
            <form action="" id="manage_document">
                <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
                
                <div class="row">
                    <div class="col-md-6 border-right">
                        <div class="form-group">
                            <label for="" class="control-label">Judul</label>
                            <input type="text" name="title" class="form-control form-control-sm" required value="<?php echo isset($ftitle) ? $ftitle : '' ?>">
                        </div>
                        <div class="form-group">
                            <label for="" class="control-label">Nama</label>
                            <input type="text" name="name" class="form-control form-control-sm" required value="<?php echo isset($name) ? $name : '' ?>">
                        </div>
                        <div class="form-group">
                            <label for="" class="control-label">Tahun File</label>
                            <select name="year" id="year" class="custom-select custom-select-sm" required>
                                <?php foreach ($years as $y): ?>
                                    <option value="<?php echo $y ?>" <?php echo (isset($year) && $year == $y) ? 'selected' : '' ?>><?php echo $y ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="" class="control-label">Kategori Surat</label>
                            <select name="category" id="category" class="custom-select custom-select-sm" required>
                                <option value="Masuk" <?php echo (isset($category) && $category == 'Masuk') ? 'selected' : '' ?>>Masuk</option>
                                <option value="Keluar" <?php echo (isset($category) && $category == 'Keluar') ? 'selected' : '' ?>>Keluar</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="" class="control-label">Deskripsi</label>
                            <textarea name="description" id="description" cols="30" rows="10" class="summernote form-control">
                                <?php echo isset($description) ? html_entity_decode($description) : '' ?>
                            </textarea>
                        </div>
                    </div>
                </div>
                <!-- Rest of the form remains unchanged -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="row form-group">
                            <div class="col-md-6">
                                <label for="" class="control-label">Tambahkan File</label>
                                <div class="custom-file">
                                    <input type="file" class="custom-file-input" id="customFile" name="upload[]" multiple accept=".pdf,.doc,.docx" onchange="displayfname(this,$(this))">
                                    <label class="custom-file-label" for="customFile">Pilih File</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row form-group">
                                    <div class="col-md-12">
                                        <div id="f-name" class="col-md-12"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <?php
                            $files = (isset($file_json) && !empty($file_json)) ? json_decode($file_json, true) : [];
                            if (is_array($files)):
                                foreach ($files as $k => $v):
                                    if (is_file('assets/uploads/' . $v)):
                                        $_f = file_get_contents('assets/uploads/' . $v);
                                        $dname = explode('_', $v);
                            ?>
                                        <div class="col-sm-3">
                                            <div class="callout callout-info p-1">
                                                <span class="img-fluid bg-dark border-rounded px-2 py-2 d-flex justify-content-center align-items-center" style="width: 100px;height: 100px">
                                                    <h3 class="bg-dark"><i class="fa fa-file"></i></h3>
                                                </span>
                                                <span class="text-dark"><?php echo $dname[1] ?></span>
                                                <span class="float-right text-success text-sm">(<b><?php echo (strlen($_f) / 1024) . ' kb' ?></b>)</span>
                                                <div class="w-100 d-flex justify-content-end">
                                                    <span class="text-danger border border-rounded px-2 py-1 remove_file" style="cursor: pointer;" data-file="<?php echo $v ?>">Hapus</span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <hr>
                <div class="col-lg-12 text-right justify-content-center d-flex">
                    <button class="btn btn-primary mr-2">Simpan</button>
                    <button class="btn btn-secondary" type="button" onclick="location.href = 'index.php?page=document_list'">Batal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function displayfname(input, _this) {
    $('#f-name').html('')
    if (input.files) {
        Object.keys(input.files).map(function(k) {
            $('#f-name').append("<span class='badge badge-secondary m-1 fname'>(" + input.files[k].name + ")</span>")
        })
        var len = Object.keys(input.files).length
        _this.siblings('label').html("Pilih File (" + len + " File dipilih)")
    }
}

$('#manage_document').submit(function(e) {
    e.preventDefault()
    start_load()
    let formData = new FormData($(this)[0]);
    for (let pair of formData.entries()) {
        console.log(pair[0] + ': ' + pair[1]);
    }
    $.ajax({
        url: 'ajax.php?action=save_upload',
        data: formData,
        cache: false,
        contentType: false,
        processData: false,
        method: 'POST',
        type: 'POST',
        success: function(resp) {
            try {
                let response = resp;
                if (typeof resp === 'string') {
                    response = JSON.parse(resp);
                }
                if (response.status === 1) {
                    alert_toast('Data successfully saved.', "success");
                    setTimeout(function() {
                        location.replace('index.php?page=document_list')
                    }, 750)
                } else {
                    alert_toast('Error saving data: ' + (response.error || 'Unknown error'), "error");
                    end_load();
                }


$('.remove_file').click(function() {
    _conf("Are you sure to remove this file?", "remove_file", [$(this).attr('data-file')])
})

function remove_file(file) {
    start_load()
    $.ajax({
        url: 'ajax.php?action=remove_file',
        method: 'POST',
        data: { fname: file },
        success: function(resp) {
            if (resp == 1) {
                $('.remove_file[data-file="' + file + '"]').closest('.callout').remove()
                alert_toast("File successfully removed", 'success')
            }
            end_load()
        }
    })
}

$(document).ready(function() {
    if ($('#description').length > 0) {
        $('#description').summernote({
            height: "20vh",
            toolbar: [
                ['style', ['style']],
                ['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
                ['fontname', ['fontname']],
                ['fontsize', ['fontsize']],
                ['color', ['color']],
                ['para', ['ol', 'ul', 'paragraph', 'height']],
                ['table', ['table']],
                ['view', ['undo', 'redo', 'fullscreen', 'codeview', 'help']]
            ]
        })
    }
})
</script>