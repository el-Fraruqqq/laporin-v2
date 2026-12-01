<?php
ob_start();
ini_set('display_errors', '0');
ini_set('log_errors', '1');

session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
session_start();
header('Content-Type: application/json');
function out($v) {
    echo json_encode($v);
    exit;
}
function fail($m,$c=400) {
    http_response_code($c);
    out(['error'=>$m]);
}
function q($s,$a=[]) {
    global $pdo;
    $t=$pdo->prepare($s);
    $t->execute($a);
    return $t;
}
function need($roles=[]) {
    $u=$_SESSION['user']??null;
    if(!$u||($roles&&!in_array($u['role'],$roles)))fail('Akses ditolak. Silakan masuk.',403);
    return $u;
}
function val($k) {
    $v=trim($_POST[$k]??'');
    if($v==='')fail('Lengkapi '.$k);
    return $v;
}
function report($id) {
    $u=need();
    $r=q('SELECT id,tiket,user_id,petugas_id,judul,lokasi,isi,status,rahasia,dibuat,mime FROM pengaduan WHERE id=?',[$id])->fetch();
    if(!$r||($u['role']==='masyarakat'&&$r['user_id']!=$u['id'])||($u['role']==='petugas'&&$r['petugas_id']!=$u['id']))fail('Laporan tidak tersedia',404);
    return $r;
}
try {
    require 'config.php';
    $a=$_GET['action']??'';
     $u=$_SESSION['user']??null;
    if($u) {
        $u=q('SELECT id,nama,email,role,aktif FROM users WHERE id=?',[$u['id']])->fetch();
        if(!$u || !$u['aktif']) { unset($_SESSION['user']); $u=null; }
        else $_SESSION['user']=$u;
    }
    if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['csrf']??'invalid',$_SERVER['HTTP_X_CSRF_TOKEN']??''))fail('Token tidak valid',403);
    if($a==='session') {
        $_SESSION['csrf']??=bin2hex(random_bytes(32));
        out(['user'=>$u,'csrf'=>$_SESSION['csrf']]);
    }
    if($a==='categories')out(q('SELECT * FROM kategori')->fetchAll());
    if($a==='stats')out(q('SELECT status,COUNT(*) jumlah FROM pengaduan GROUP BY status')->fetchAll());
    if($_SERVER['REQUEST_METHOD']==='POST') {
        if(in_array($a,['register','staff'])) {
            if($a==='staff')need(['admin']);
            $email=val('email');
            $pass=val('password');
            if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($pass)<8)fail('Email atau kata sandi tidak valid');
            q('INSERT INTO users(nama,email,password,role) VALUES(?,?,?,?)',[val('nama'),$email,password_hash($pass,PASSWORD_DEFAULT),$a==='staff'?'petugas':'masyarakat']);
            out(['ok'=>true]);
        }
        if($a==='login') {
            $r=q('SELECT * FROM users WHERE email=?',[val('email')])->fetch();
            if(!$r||!$r['aktif']||!password_verify(val('password'),$r['password']))fail('Email atau kata sandi salah',401);
            unset($r['password']);
            session_regenerate_id(true);
            $_SESSION['user']=$r;
            out(['user'=>$r]);
        }
        if($a==='logout') {
            session_destroy();
            out(['ok'=>true]);
        }
        if($a==='profile_save') {
            $u=need();
            $email=val('email');
            if(!filter_var($email,FILTER_VALIDATE_EMAIL))fail('Email tidak valid');
            q('UPDATE users SET nama=?,email=? WHERE id=?',[val('nama'),$email,$u['id']]);
            out(['ok'=>true]);
        }
        if($a==='password_save') {
            $u=need();
            $r=q('SELECT password FROM users WHERE id=?',[$u['id']])->fetch();
            if(!password_verify(val('lama'),$r['password'])||strlen(val('baru'))<8)fail('Password lama salah atau password baru terlalu pendek');
            q('UPDATE users SET password=? WHERE id=?',[password_hash(val('baru'),PASSWORD_DEFAULT),$u['id']]);
            session_regenerate_id(true);
            out(['ok'=>true]);
        }
        if($a==='user_edit') {
            $u=need(['admin']); $id=(int)val('id');
            if($id===$u['id'])fail('Gunakan menu profil untuk akun sendiri');
            $email=val('email'); if(!filter_var($email,FILTER_VALIDATE_EMAIL))fail('Email tidak valid');
            q('UPDATE users SET nama=?,email=?,aktif=? WHERE id=?',[val('nama'),$email,isset($_POST['aktif'])?1:0,$id]);
            out(['ok'=>true]);
        }
        if($a==='master_edit') {
            need(['admin']); $table=val('table');
            if(!in_array($table,['kategori','instansi'],true))fail('Tabel tidak valid');
            if(isset($_POST['hapus']))q("DELETE FROM $table WHERE id=?",[val('id')]);
            else q("UPDATE $table SET nama=? WHERE id=?",[val('nama'),val('id')]);
            out(['ok'=>true]);
        }
        if($a==='rating') {
            $u=need(['masyarakat']); $r=report(val('id')); $n=(int)val('nilai');
            if($r['status']!=='Selesai'||$n<1||$n>5)fail('Penilaian tidak valid');
            q('INSERT INTO penilaian(pengaduan_id,nilai,ulasan) VALUES(?,?,?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai),ulasan=VALUES(ulasan)',[$r['id'],$n,trim($_POST['ulasan']??'')]);
            out(['ok'=>true]);
        }
        if($a==='create') {
            $u=need(['masyarakat']);
            $blob=$mime=null;
            if(isset($_FILES['bukti'])&&$_FILES['bukti']['error']!==UPLOAD_ERR_NO_FILE) {
                $f=$_FILES['bukti'];
                if($f['error']||$f['size']>2000000)fail('Foto maksimal 2 MB');
                $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                if(!in_array($mime,['image/jpeg','image/png']))fail('Format foto tidak valid');
                $blob=file_get_contents($f['tmp_name']);
            }
            $t=bin2hex(random_bytes(12));
            q('INSERT INTO pengaduan(tiket,user_id,kategori,judul,lokasi,isi,rahasia,bukti,mime) VALUES(?,?,?,?,?,?,?,?,?)',[$t,$u['id'],val('kategori'),val('judul'),val('lokasi'),val('isi'),isset($_POST['rahasia'])?1:0,$blob,$mime]);
            out(['tiket'=>$t]);
        }
        if($a==='track') {
            $u=need();
            $r=q('SELECT id FROM pengaduan WHERE tiket=?',[val('tiket')])->fetch();
            if(!$r)fail('Tidak ditemukan',404);
            out(report($r['id']));
        }
        if(in_array($a,['kategori','instansi'])) {
            need(['admin']);
            q("INSERT INTO $a(nama) VALUES(?)",[val('nama')]);
            out(['ok'=>true]);
        }
        if($a==='update') {
            $u=need(['admin','petugas']);
            $r=report(val('id'));
            $s=val('status');
            if(!in_array($s,['Dikirim','Menunggu verifikasi','Terverifikasi','Diproses','Selesai','Ditolak','Perlu revisi']))fail('Status salah');
            $staff=$r['petugas_id'];
            if($u['role']==='admin'&&!empty($_POST['petugas_id'])) {
                $staff=val('petugas_id');
                if(!q("SELECT id FROM users WHERE id=? AND role='petugas'",[$staff])->fetch())fail('Petugas tidak valid');
            }
            $pdo->beginTransaction();
            q('UPDATE pengaduan SET status=?,petugas_id=? WHERE id=?',[$s,$staff,$r['id']]);
            if(!empty($_POST['isi']))q('INSERT INTO tanggapan(pengaduan_id,user_id,isi) VALUES(?,?,?)',[$r['id'],$u['id'],val('isi')]);
            q('INSERT INTO audit_log(user_id,pengaduan_id,aksi) VALUES(?,?,?)',[$u['id'],$r['id'],'Status: '.$s]);
            $pdo->commit();
            out(['ok'=>true]);
        }
        fail('Aksi tidak tersedia',404);
    }
    if($a==='notifications') {
        $u=need();
        $where=$u['role']==='admin'?'1=1':($u['role']==='petugas'?'p.petugas_id=?':'p.user_id=?');
        out(q('SELECT l.aksi,l.dibuat,p.judul FROM audit_log l JOIN pengaduan p ON p.id=l.pengaduan_id WHERE '.$where.' ORDER BY l.id DESC LIMIT 30',$u['role']==='admin'?[]:[$u['id']])->fetchAll());
    }
    if($a==='reports') {
        $u=need();
        $sql='SELECT id,tiket,judul,status,dibuat FROM pengaduan';
        $args=[];
        if($u['role']!=='admin') {
            $sql.=$u['role']==='petugas'?' WHERE petugas_id=?':' WHERE user_id=?';
            $args[]=$u['id'];
        }
        out(q($sql.' ORDER BY id DESC',$args)->fetchAll());
    }
    if($a==='detail') {
        $r=report($_GET['id']??0);
        $r['rating']=q('SELECT nilai,ulasan FROM penilaian WHERE pengaduan_id=?',[$r['id']])->fetch();
        $r['tanggapan']=q('SELECT t.isi,t.dibuat,u.nama FROM tanggapan t JOIN users u ON u.id=t.user_id WHERE pengaduan_id=? ORDER BY t.id',[$r['id']])->fetchAll();
        out($r);
    }
    if($a==='photo') {
        $r=report($_GET['id']??0);
        $f=q('SELECT bukti,mime FROM pengaduan WHERE id=?',[$r['id']])->fetch();
        if(!$f['mime'])fail('Tidak ada foto',404);
        header('Content-Type: '.$f['mime']);
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo $f['bukti'];
        exit;
    }
    if($a==='users') {
        need(['admin']);
        out(q('SELECT id,nama,email,role,aktif FROM users')->fetchAll());
    }
    if($a==='instansi') {
        need(['admin']);
        out(q('SELECT * FROM instansi')->fetchAll());
    }
    fail('Tidak ditemukan',404);
}
catch(Throwable $e) {
    error_log($e->getMessage());
    fail('Terjadi kesalahan server atau data sudah terdaftar.',500);
}
