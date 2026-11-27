<?php
namespace App\Services;
class Store
{
    public $db;
    public ?array $actor;
    public function __construct(?array $actor=null) { $this->db=db_connect(); $this->actor=$actor; }
    public function now(): string { return gmdate('Y-m-d H:i:s'); }
    public function fail(string $msg,int $code=422): never { throw new \DomainException($msg,$code); }
    public function row(string $table,int|string $id): array { return $this->db->table($table)->where('id',$id)->get()->getRowArray() ?? $this->fail('Data tidak ditemukan.',404); }
    public function add(string $table,array $data): int { $this->db->table($table)->insert($data); return (int)$this->db->insertID(); }
    public function change(string $table,int $id,array $data): void { $this->db->table($table)->where('id',$id)->update($data); }
    public function json(mixed $x): string { return json_encode($x,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR); }
    public function decode(array $r): array { foreach(['facilities','snapshot','preferences','before_data','after_data','value'] as $k) if(isset($r[$k]) && is_string($r[$k])) $r[$k]=json_decode($r[$k],true); return $r; }
    public function required(array $d,array $fields): void { foreach($fields as $f) if(!isset($d[$f]) || trim((string)$d[$f])==='') $this->fail("Kolom $f wajib diisi."); }
    public function text(string $v,int $max=5000): string { if(mb_strlen($v)>$max) $this->fail("Teks melebihi $max karakter."); return trim($v); }
    public function date(string $d): string { $x=\DateTimeImmutable::createFromFormat('!Y-m-d',$d); if(!$x || $x->format('Y-m-d')!==$d) $this->fail('Format tanggal tidak valid.'); return $d; }
    public function role(array $roles): void { if(!$this->actor || !in_array($this->actor['role'],$roles,true)) $this->fail('Anda tidak memiliki izin untuk tindakan ini.',403); }
    public function admin(): bool { return in_array($this->actor['role']??'', ['admin','super_admin'],true); }
    public function membership(int $provider, bool $manager=false): array {
        if($this->admin()) return ['role'=>'manager'];
        $m=$this->db->table('provider_members')->where(['provider_id'=>$provider,'user_id'=>$this->actor['id']??0])->get()->getRowArray();
        if(!$m || ($manager && $m['role']!=='manager')) $this->fail('Akses penyedia ini tidak diizinkan.',403);
        return $m;
    }
    public function petAccess(int $id,bool $write=false): array {
        $p=$this->row('pets',$id);
        if((int)$p['owner_id']===(int)($this->actor['id']??0)) return $p;
        if($write) $this->fail('Hanya pemilik yang dapat mengubah profil hewan.',403);
        if($this->admin()) return $p;
        $q=$this->db->query("SELECT b.id FROM bookings b JOIN provider_members m ON m.provider_id=b.provider_id WHERE b.pet_id=? AND m.user_id=? AND b.status NOT IN ('draft','cancelled','rejected','expired') AND (m.role <> 'doctor' OR b.doctor_id IN (SELECT id FROM doctors WHERE user_id=?)) LIMIT 1",[$id,$this->actor['id']??0,$this->actor['id']??0])->getRowArray();
        if(!$q) $this->fail('Anda tidak memiliki relasi layanan untuk hewan ini.',403);
        return $p;
    }
    public function bookingAccess(int $id): array {
        $b=$this->row('bookings',$id);
        if((int)$b['customer_id']===(int)($this->actor['id']??0) || $this->admin()) return $b;
        $m=$this->membership((int)$b['provider_id']);
        if($m['role']==='doctor') {
            $d=$b['doctor_id']?$this->row('doctors',(int)$b['doctor_id']):null;
            if(!$d || (int)$d['user_id']!==(int)$this->actor['id']) $this->fail('Janji tidak ditugaskan kepada Anda.',403);
        }
        return $b;
    }
    public function transaction(callable $fn): mixed {
        $this->db->transException(true)->transBegin();
        try { $x=$fn(); if(!$this->db->transStatus()) throw new \RuntimeException('Transaction failed'); $this->db->transCommit(); return $x; }
        catch(\Throwable $e) { $this->db->transRollback(); throw $e; }
    }
    public function audit(string $action,string $table,int $id,mixed $before=null,mixed $after=null): void {
        $this->add('audit_logs',['actor_id'=>$this->actor['id']??null,'action'=>$action,'entity_type'=>$table,'entity_id'=>$id,'before_data'=>$before===null?null:$this->json($before),'after_data'=>$after===null?null:$this->json($after),'created_at'=>$this->now()]);
    }
    public function notify(int $user,string $title,string $body,string $link='/bookings',?string $key=null): void {
        if($key && $this->db->table('notifications')->where('dedupe_key',$key)->countAllResults()) return;
        $id=$this->add('notifications',['user_id'=>$user,'title'=>$title,'body'=>$body,'type'=>'activity','link'=>$link,'dedupe_key'=>$key,'created_at'=>$this->now()]);
        $this->add('outbox',['notification_id'=>$id]);
    }
    public function config(string $key,mixed $default=null): mixed { $r=$this->db->table('settings')->where('name',$key)->get()->getRowArray(); return $r?json_decode($r['value'],true):$default; }
}
