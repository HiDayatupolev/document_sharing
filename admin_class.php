<?php
require_once __DIR__.'/helpers.php';

class Action {
	private $db;

	public function __construct(){
		include __DIR__.'/db_connect.php';
		$this->db = $conn;
	}

	private function post($key){
		$v = $_POST[$key] ?? '';
		return is_string($v) ? trim($v) : '';
	}

	private function set_session($row){
		foreach(['id','firstname','middlename','lastname','contact','address','email','type','avatar','date_created'] as $k)
			$_SESSION['login_'.$k] = $row[$k];
		$_SESSION['login_name'] = $row['lastname'].', '.$row['firstname'].' '.$row['middlename'];
	}

	private function find_user($id){
		$res = db_run($this->db, "SELECT * FROM users WHERE id = ?", [(int)$id]);
		return $res ? $res->fetch_assoc() : null;
	}

	private function email_taken($email, $id){
		$res = db_run($this->db, "SELECT id FROM users WHERE email = ? AND id != ?", [$email, (int)$id]);
		return $res && $res->num_rows > 0;
	}

	public function login(){
		$password = (string)($_POST['password'] ?? '');
		$res = db_run($this->db, "SELECT * FROM users WHERE email = ?", [$this->post('email')]);
		$user = $res ? $res->fetch_assoc() : null;
		if(!$user) return 3;

		// Akun lama memakai md5: tetap bisa masuk, lalu otomatis ditingkatkan
		$legacy = strlen($user['password']) === 32 && ctype_xdigit($user['password']);
		$valid = $legacy ? hash_equals($user['password'], md5($password)) : password_verify($password, $user['password']);
		if(!$valid) return 3;
		if($legacy)
			db_run($this->db, "UPDATE users SET password = ? WHERE id = ?", [password_hash($password, PASSWORD_DEFAULT), $user['id']]);

		session_regenerate_id(true);
		$this->set_session($user);
		return 1;
	}

	public function logout(){
		$_SESSION = [];
		session_destroy();
		header('location:login.php');
	}

	// Kembalikan nama file avatar baru, '' jika tidak ada upload, false jika bukan gambar
	private function save_avatar(){
		if(empty($_FILES['img']['name'])) return '';
		if(($_FILES['img']['error'] ?? 1) !== UPLOAD_ERR_OK) return false;
		$info = @getimagesize($_FILES['img']['tmp_name']);
		$ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'][$info['mime'] ?? ''] ?? null;
		if(!$ext) return false;
		$name = time().'_'.bin2hex(random_bytes(6)).'.'.$ext;
		return move_uploaded_file($_FILES['img']['tmp_name'], upload_dir().$name) ? $name : false;
	}

	// Simpan data pengguna (tambah jika $id = 0)
	private function store_user($id, $data){
		if($data['firstname'] === '' || $data['lastname'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL))
			return 'Nama dan email yang valid wajib diisi.';
		if($this->email_taken($data['email'], $id)) return 2;

		$password = (string)($_POST['password'] ?? '');
		if($password !== '') $data['password'] = password_hash($password, PASSWORD_DEFAULT);
		elseif(!$id) return 'Password wajib diisi.';

		$avatar = $this->save_avatar();
		if($avatar === false) return 'Avatar harus berupa gambar (JPG, PNG, GIF, atau WEBP).';
		if($avatar !== '') $data['avatar'] = $avatar;
		elseif(!$id) $data['avatar'] = '';

		$set = implode(' = ?, ', array_keys($data)).' = ?';
		$params = array_values($data);
		if($id){
			$params[] = $id;
			$ok = db_run($this->db, "UPDATE users SET $set WHERE id = ?", $params);
		}else{
			$ok = db_run($this->db, "INSERT INTO users SET $set", $params);
		}
		if(!$ok) return 'Gagal menyimpan data.';
		if($id == $_SESSION['login_id']) $this->set_session($this->find_user($id));
		return 1;
	}

	// Admin menambah/mengubah pengguna
	public function save_user(){
		$id = (int)$this->post('id');
		if($id && !$this->find_user($id)) return 'Pengguna tidak ditemukan.';
		if((string)($_POST['password'] ?? '') !== (string)($_POST['cpass'] ?? '') && ($_POST['password'] ?? '') !== '')
			return 'Konfirmasi password tidak sama.';
		$data = [];
		foreach(['firstname','middlename','lastname','contact','address','email'] as $k) $data[$k] = $this->post($k);
		// Admin tidak bisa menurunkan perannya sendiri
		$data['type'] = ($this->post('type') == 1 || $id == $_SESSION['login_id']) ? 1 : 2;
		return $this->store_user($id, $data);
	}

	// Pengguna mengubah akunnya sendiri
	public function update_user(){
		$data = [];
		foreach(['firstname','middlename','lastname','email'] as $k) $data[$k] = $this->post($k);
		return $this->store_user((int)$_SESSION['login_id'], $data);
	}

	public function delete_user(){
		$id = (int)$this->post('id');
		if($id == $_SESSION['login_id']) return 'Anda tidak bisa menghapus akun sendiri.';
		return db_run($this->db, "DELETE FROM users WHERE id = ?", [$id]) ? 1 : 'Gagal menghapus.';
	}

	private function files_of($doc){
		return json_decode((string)$doc['file_json'], true) ?: [];
	}

	private function unlink_files($files){
		foreach($files as $f){
			$path = upload_dir().basename($f);
			if(is_file($path)) unlink($path);
		}
	}

	public function remove_file(){
		$f = basename($this->post('fname'));
		$sql = "SELECT id, file_json FROM documents".(is_admin() ? '' : " WHERE user_id = ?");
		$res = db_run($this->db, $sql, is_admin() ? [] : [$_SESSION['login_id']]);
		while($res && ($doc = $res->fetch_assoc())){
			$list = $this->files_of($doc);
			if(!in_array($f, $list, true)) continue;
			$json = json_encode(array_values(array_diff($list, [$f])));
			if(!db_run($this->db, "UPDATE documents SET file_json = ? WHERE id = ?", [$json, $doc['id']])) return 0;
			$this->unlink_files([$f]);
			return 1;
		}
		return 0;
	}

	public function delete_file(){
		$doc = my_document($this->db, 'id = ?', (int)$this->post('id'));
		if(!$doc) return 0;
		if(!db_run($this->db, "DELETE FROM documents WHERE id = ?", [$doc['id']])) return 0;
		$this->unlink_files($this->files_of($doc));
		return 1;
	}

	private function fail($message, $uploaded = []){
		$this->unlink_files($uploaded);
		return json_encode(['error'=>$message]);
	}

	public function save_upload(){
		// Jika melebihi post_max_size, PHP mengosongkan seluruh data form
		if(empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0)
			return $this->fail('Ukuran file melebihi batas server.');

		$id = (int)$this->post('id');
		$old = $id ? my_document($this->db, 'id = ?', $id) : null;
		if($id && !$old) return $this->fail('Akses ditolak');

		$title = $this->post('title');
		$name = $this->post('name');
		$year = (int)$this->post('year');
		$category = $this->post('category') === 'Keluar' ? 'Keluar' : 'Masuk';
		$nomor = $this->post('nomor');
		$bidang = (int)$this->post('bidang');
		if(!isset(bidang_list()[$bidang])) $bidang = 0;
		if($title === '' || $name === '') return $this->fail('Judul dan Nama wajib diisi.');
		if(strlen($nomor) > 100) return $this->fail('Nomor Dokumen maksimal 100 karakter.');
		if($year < 2000 || $year > (int)date('Y')) return $this->fail('Tahun file tidak valid.');

		$new = [];
		foreach((array)($_FILES['upload']['name'] ?? []) as $i => $original){
			$error = $_FILES['upload']['error'][$i];
			if($error === UPLOAD_ERR_NO_FILE) continue;
			if($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE)
				return $this->fail("File \"$original\" terlalu besar.", $new);
			if($error !== UPLOAD_ERR_OK) return $this->fail("File \"$original\" gagal diupload.", $new);
			if(!preg_match('/\.(pdf|docx?)$/i', $original))
				return $this->fail("File \"$original\" ditolak. Hanya PDF, DOC, atau DOCX.", $new);

			$safe = substr(preg_replace('/[^A-Za-z0-9._ ()-]/', '_', $original), -150);
			$time = time();
			while(file_exists(upload_dir().$time.'_'.$safe)) $time++;
			if(!move_uploaded_file($_FILES['upload']['tmp_name'][$i], upload_dir().$time.'_'.$safe))
				return $this->fail('Folder assets/uploads tidak bisa ditulisi.', $new);
			$new[] = $time.'_'.$safe;
		}

		$files = array_merge($old ? $this->files_of($old) : [], $new);
		$description = htmlentities(clean_html($_POST['description'] ?? ''));
		$params = [$title, $name, $nomor, $bidang, $description, json_encode($files), $year, $category];
		$set = "title = ?, name = ?, nomor = ?, bidang = ?, description = ?, file_json = ?, year = ?, category = ?";
		if($old){
			$params[] = $old['id'];
			$ok = db_run($this->db, "UPDATE documents SET $set WHERE id = ?", $params);
		}else{
			$params[] = $_SESSION['login_id'];
			$ok = db_run($this->db, "INSERT INTO documents SET $set, user_id = ?", $params);
		}
		return $ok ? json_encode(['status'=>1]) : $this->fail('Gagal menyimpan', $new);
	}
}
