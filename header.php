<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php
  require_once __DIR__.'/helpers.php';
  $titles = ['home'=>'Dashboard', 'document_list'=>'Daftar Dokumen', 'new_document'=>'Tambahkan Dokumen', 'edit_document'=>'Ubah Dokumen', 'view_document'=>'Detail Dokumen', 'new_user'=>'Tambahkan Pengguna', 'user_list'=>'Daftar Pengguna', 'edit_user'=>'Ubah Pengguna'];
  $current = is_string($_GET['page'] ?? null) ? $_GET['page'] : 'home';
  $title = $pageTitle ?? ($titles[$current] ?? 'Dashboard');
  ?>
  <title><?php echo e($title) ?> | Document Sharing</title>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Plugin dari CDN -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@1.13.1/css/OverlayScrollbars.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs4@1.10.22/css/dataTables.bootstrap4.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-responsive-bs4@2.2.6/css/responsive.bootstrap4.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-bootstrap-4@4.0.5/bootstrap-4.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-bs4.min.css">
  <!-- Tema (file lokal) -->
  <link rel="stylesheet" href="css/adminlte.min.css">
  <link rel="stylesheet" href="css/styles.css">
  <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.min.js"></script>
</head>
