<?php
session_start();
ini_set('display_errors', 0);
Class Action {
	private $db;

	public function __construct() {
		ob_start();
   	include 'db_connect.php';
    
    $this->db = $conn;
    $_POST = array_intersect_key($_POST, array_flip(['id','cpass','firstname','middlename','lastname','contact','address','email','password','type','title','name','description','year','category','fname']));
    foreach($_POST as $k => $v) $_POST[$k] = $k=='password' ? (string)$v : $conn->real_escape_string((string)$v);
    if(!empty($_POST['id'])) $_POST['id'] = (int)$_POST['id'];
    if(isset($_POST['password']) && $_POST['password']==='') unset($_POST['password']);
	}
	function __destruct() {
	    $this->db->close();
	    ob_end_flush();
	}

	function login(){
		extract($_POST);
			$password = $password ?? '';
			$qry = $this->db->query("SELECT *,concat(lastname,', ',firstname,' ',middlename) as name FROM users where email = '".$email."' and password = '".md5($password)."' ");
		if($qry->num_rows > 0){
			foreach ($qry->fetch_array() as $key => $value) {
				if($key != 'password' && !is_numeric($key))
					$_SESSION['login_'.$key] = $value;
			}
				return 1;
		}else{
			return 3;
		}
	}
	function logout(){
		session_destroy();
		foreach ($_SESSION as $key => $value) {
			unset($_SESSION[$key]);
		}
		header("location:login.php");
	}

	function save_user(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','cpass')) && !is_numeric($k)){
				if($k =='password')
					$v = md5($v);
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}

		$check = $this->db->query("SELECT * FROM users where email ='$email' ".(!empty($id) ? " and id != {$id} " : ''))->num_rows;
		if($check > 0){
			return 2;
			exit;
		}
		if($this->okimg()){
			$fname = strtotime(date('y-m-d H:i')).'_'.basename($_FILES['img']['name']);
			$move = move_uploaded_file($_FILES['img']['tmp_name'],'assets/uploads/'. $fname);
			$data .= ", avatar = '$fname' ";

		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO users set $data");
		}else{
			$save = $this->db->query("UPDATE users set $data where id = $id");
		}

		if($save){
			return 1;
		}
	}
	function update_user(){
		extract($_POST);
		$data = "";
		foreach($_POST as $k => $v){
			if(!in_array($k, array('id','cpass','table')) && !is_numeric($k)){
				if($k =='password')
					$v = md5($v);
				if(empty($data)){
					$data .= " $k='$v' ";
				}else{
					$data .= ", $k='$v' ";
				}
			}
		}
		if($this->okimg()){
			$fname = strtotime(date('y-m-d H:i')).'_'.basename($_FILES['img']['name']);
			$move = move_uploaded_file($_FILES['img']['tmp_name'],'assets/uploads/'. $fname);
			$data .= ", avatar = '$fname' ";

		}
		$check = $this->db->query("SELECT * FROM users where email ='$email' ".(!empty($id) ? " and id != {$id} " : ''))->num_rows;
		if($check > 0){
			return 2;
			exit;
		}
		if(empty($id)){
			$save = $this->db->query("INSERT INTO users set $data");
		}else{
			$save = $this->db->query("UPDATE users set $data where id = $id");
		}

		if($save){
			foreach ($_POST as $key => $value) {
				if($key != 'password' && !is_numeric($key))
					$_SESSION['login_'.$key] = $value;
			}
			if($this->okimg())
			$_SESSION['login_avatar'] = $fname;
			return 1;
		}
	}
	function delete_user(){
		extract($_POST);
		$delete = $this->db->query("DELETE FROM users where id = ".$id);
		if($delete)
			return 1;
	}
	function okimg(){
		return !empty($_FILES['img']['tmp_name']) && preg_match('/\.(jpe?g|png|gif|webp)$/i',$_FILES['img']['name']);
	}
	function mine($id){
		$own = $_SESSION['login_type']==1 ? '' : " and user_id = ".(int)$_SESSION['login_id'];
		return $this->db->query("SELECT * FROM documents where id = ".(int)$id.$own)->fetch_assoc();
	}
	function remove_file(){
		$f = basename($_POST['fname'] ?? '');
		$own = $_SESSION['login_type']==1 ? '1' : "user_id = ".(int)$_SESSION['login_id'];
		$r = $this->db->query("SELECT id,file_json FROM documents where $own");
		while($d = $r->fetch_assoc()){
			$list = json_decode($d['file_json'],true) ?: [];
			if(!in_array($f,$list)) continue;
			$j = $this->db->real_escape_string(json_encode(array_values(array_diff($list,[$f]))));
			$this->db->query("UPDATE documents set file_json='$j' where id=".$d['id']);
			if(is_file('assets/uploads/'.$f)) unlink('assets/uploads/'.$f);
			return 1;
		}
	}
	function delete_file(){
		$doc = $this->mine($_POST['id'] ?? 0);
		if(!$doc) return;
		foreach(json_decode($doc['file_json'],true) ?: [] as $v)
			if(is_file('assets/uploads/'.$v)) unlink('assets/uploads/'.$v);
		return $this->db->query("DELETE FROM documents where id = ".$doc['id']) ? 1 : 0;
	}
	function save_upload(){
		extract($_POST);
		$old = empty($id) ? null : $this->mine($id);
		if(!empty($id) && !$old) return json_encode(['error'=>'Akses ditolak']);
		$files = $old ? (json_decode($old['file_json'],true) ?: []) : [];
		foreach($_FILES['upload']['name'] ?? [] as $i => $n){
			if(!preg_match('/\.(pdf|docx?)$/i',$n)) continue;
			$fn = time().'_'.preg_replace('/[^A-Za-z0-9._ ()-]/','_',$n);
			if(move_uploaded_file($_FILES['upload']['tmp_name'][$i],'assets/uploads/'.$fn)) $files[] = $fn;
		}
		$desc = $this->db->real_escape_string(htmlentities(stripcslashes($description ?? '')));
		$json = $this->db->real_escape_string(json_encode($files));
		$data = "title='$title', name='$name', description='$desc', file_json='$json', year='$year', category='$category'";
		$ok = $old ? $this->db->query("UPDATE documents set $data where id=".$old['id'])
			: $this->db->query("INSERT INTO documents set $data, user_id=".(int)$_SESSION['login_id']);
		return json_encode($ok ? ['status'=>1] : ['error'=>'Gagal menyimpan']);
	}
}
