<?php
namespace App\Services;
class AuthService extends Store
{
    public function safe(array $u): array { unset($u['password_hash']); return $this->decode($u); }
    public function authenticate(string $token): array {
        $r=$this->db->query('SELECT u.* FROM tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? AND t.expires_at>UTC_TIMESTAMP() AND u.status=?',[hash('sha256',$token),'active'])->getRowArray();
        if(!$r) $this->fail('Silakan login kembali.',401);
        return $this->safe($r);
    }
    public function login(array $d): array {
        $this->required($d,['email','password']);
        $u=$this->db->table('users')->where('email',strtolower(trim($d['email'])))->get()->getRowArray();
        if(!$u || !password_verify($d['password'],$u['password_hash']) || $u['status']!=='active') $this->fail('Email atau kata sandi tidak sesuai.',401);
        $token=bin2hex(random_bytes(32));
        $this->add('tokens',['user_id'=>$u['id'],'token_hash'=>hash('sha256',$token),'expires_at'=>gmdate('Y-m-d H:i:s',time()+86400)]);
        $this->actor=$u; $this->audit('auth.login','users',(int)$u['id']);
        return ['token'=>$token,'user'=>$this->safe($u)];
    }
    public function register(array $d): array {
        $this->required($d,['name','email','password','phone']);
        if(!filter_var($d['email'],FILTER_VALIDATE_EMAIL)) $this->fail('Alamat email tidak valid.');
        if(strlen($d['password'])<10 || strlen($d['password'])>72) $this->fail('Kata sandi harus 10–72 karakter.');
        if(!preg_match('/^[+0-9 ()-]{7,30}$/',$d['phone'])) $this->fail('Nomor telepon tidak valid.');
        $email=strtolower(trim($d['email']));
        if($this->db->table('users')->where('email',$email)->countAllResults()) $this->fail('Email sudah terdaftar.',409);
        $id=$this->add('users',['name'=>$this->text($d['name'],150),'email'=>$email,'phone'=>$this->text($d['phone'],30),'password_hash'=>password_hash($d['password'],PASSWORD_DEFAULT),'role'=>'customer','status'=>'active','preferences'=>'{"in_app":true,"push":false}','created_at'=>$this->now()]);
        $this->sendAction($id,'verify');
        return $this->login($d);
    }
    public function sendAction(int $id,string $kind): void {
        $token=bin2hex(random_bytes(32)); $u=$this->row('users',$id);
        $this->db->table('action_tokens')->where(['user_id'=>$id,'kind'=>$kind])->delete();
        $this->add('action_tokens',['user_id'=>$id,'kind'=>$kind,'token_hash'=>hash('sha256',$token),'expires_at'=>gmdate('Y-m-d H:i:s',time()+1800)]);
        $url=(getenv('APP_ORIGIN')?:'http://localhost:5180').'/auth?kind='.$kind.'&token='.$token;
        $mail=\Config\Services::email();
        $mail->initialize(['protocol'=>'smtp','SMTPHost'=>getenv('MAIL_HOST')?:'mailpit','SMTPPort'=>(int)(getenv('MAIL_PORT')?:1025),'SMTPCrypto'=>'','mailType'=>'text','newline'=>"\r\n",'CRLF'=>"\r\n"]);
        $mail->setFrom('hello@petcare.local','PetCare'); $mail->setTo($u['email']);
        $mail->setSubject($kind==='verify'?'Verifikasi akun PetCare':'Reset kata sandi PetCare');
        $mail->setMessage("Halo {$u['name']},\nBuka tautan ini dalam 30 menit:\n$url\nAbaikan jika Anda tidak meminta tindakan ini.");
        if(!$mail->send()) log_message('error','PetCare email delivery failed for user {id}',['id'=>$id]);
    }
    public function requestReset(array $d): array {
        $u=$this->db->table('users')->where('email',strtolower(trim($d['email']??'')))->get()->getRowArray();
        if($u) $this->sendAction((int)$u['id'],'reset');
        return ['message'=>'Jika email terdaftar, tautan reset telah dikirim.'];
    }
    public function consume(array $d): array {
        $this->required($d,['token','kind']);
        $r=$this->db->table('action_tokens')->where(['token_hash'=>hash('sha256',$d['token']),'kind'=>$d['kind']])->where('expires_at >',$this->now())->get()->getRowArray();
        if(!$r) $this->fail('Tautan tidak valid atau sudah kedaluwarsa.');
        return $this->transaction(function() use($r,$d) {
            $locked=$this->db->query('SELECT * FROM action_tokens WHERE id=? FOR UPDATE',[$r['id']])->getRowArray();
            if(!$locked) $this->fail('Tautan sudah digunakan.');
            if($d['kind']==='reset') {
                if(strlen($d['password']??'')<10 || strlen($d['password']??'')>72) $this->fail('Kata sandi harus 10–72 karakter.');
                $this->change('users',(int)$r['user_id'],['password_hash'=>password_hash($d['password'],PASSWORD_DEFAULT)]);
                $this->db->table('tokens')->where('user_id',$r['user_id'])->delete();
            } else $this->change('users',(int)$r['user_id'],['verified_at'=>$this->now()]);
            $this->db->table('action_tokens')->where('id',$r['id'])->delete();
            return ['message'=>'Berhasil. Silakan masuk ke akun Anda.'];
        });
    }
    public function profile(array $d): array {
        $data=array_intersect_key($d,array_flip(['name','phone','address','preferences','photo']));
        if(isset($data['name']) && trim($data['name'])==='') $this->fail('Nama wajib diisi.');
        if(isset($data['phone']) && !preg_match('/^[+0-9 ()-]{7,30}$/',$data['phone'])) $this->fail('Nomor telepon tidak valid.');
        if(!empty($data['photo']) && (!filter_var($data['photo'],FILTER_VALIDATE_URL) || !str_starts_with($data['photo'],'https://') || strlen($data['photo'])>2000)) $this->fail('Foto profil harus menggunakan URL HTTPS yang valid.');
        foreach(['name','phone','address'] as $k) if(isset($data[$k])) $data[$k]=$this->text($data[$k],$k==='address'?500:150);
        if(isset($data['preferences'])) $data['preferences']=$this->json(array_intersect_key($data['preferences'],array_flip(['in_app','push','reminders'])));
        $data['updated_at']=$this->now(); $this->change('users',(int)$this->actor['id'],$data);
        return $this->safe($this->row('users',(int)$this->actor['id']));
    }
}
