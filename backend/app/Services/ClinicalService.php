<?php
namespace App\Services;
class ClinicalService extends Store
{
    public function history(int $pet): array {
        $p=$this->petAccess($pet); $this->audit('medical.viewed','pets',$pet);
        $q=$this->db->table('medical_records m')->select('m.*,u.name AS author,p.name AS provider_name')->join('users u','u.id=m.author_id')->join('providers p','p.id=m.provider_id')->where('m.pet_id',$pet);
        if((int)$p['owner_id']===(int)$this->actor['id']) $q->where('m.visibility','published');
        elseif(!$this->admin()) $q->whereIn('m.provider_id',array_column($this->db->table('provider_members')->where('user_id',$this->actor['id'])->get()->getResultArray(),'provider_id')?:[0]);
        $v=$this->db->table('vaccinations v')->select('v.*,u.name AS author,p.name AS provider_name')->join('users u','u.id=v.author_id')->join('providers p','p.id=v.provider_id')->where('v.pet_id',$pet);
        if((int)$p['owner_id']!==(int)$this->actor['id'] && !$this->admin()) $v->whereIn('v.provider_id',array_column($this->db->table('provider_members')->where('user_id',$this->actor['id'])->get()->getResultArray(),'provider_id')?:[0]);
        return ['pet'=>$p,'records'=>$q->orderBy('m.id','DESC')->get()->getResultArray(),'vaccinations'=>$v->orderBy('next_due_at')->get()->getResultArray(),'files'=>$this->db->table('files')->select('id,filename,mime,size,created_at')->where('pet_id',$pet)->get()->getResultArray()];
    }
    public function record(array $d,bool $vaccine=false): array {
        $this->required($d,['booking_id']); $b=$this->bookingAccess((int)$d['booking_id']);
        $m=$this->membership((int)$b['provider_id']);
        // Admin/manager cannot impersonate a medical professional.
        if(!$vaccine && ($this->actor['role']!=='doctor' || $m['role']!=='doctor')) $this->fail('Hanya dokter yang dapat menulis rekam pemeriksaan.',403);
        if($vaccine && !in_array($m['role'],['doctor','staff'])) $this->fail('Vaksinasi harus dicatat dokter atau staf berwenang.',403);
        if($b['kind']!=='clinic' || !in_array($b['status'],['checked_in','in_progress','completed'])) $this->fail('Catatan hanya dapat dibuat untuk kunjungan yang sudah check-in.');
        $data=['pet_id'=>$b['pet_id'],'booking_id'=>$b['id'],'provider_id'=>$b['provider_id'],'author_id'=>$this->actor['id'],'created_at'=>$this->now()];
        if($vaccine) {
            $this->required($d,['vaccine_name','administered_at','next_due_at']); $this->date($d['administered_at']);$this->date($d['next_due_at']);
            $today=(new \DateTimeImmutable('now',new \DateTimeZone($this->row('providers',(int)$b['provider_id'])['timezone'])))->format('Y-m-d');
            if($d['next_due_at']<=$d['administered_at'] || $d['administered_at']>$today) $this->fail('Tanggal vaksin tidak valid.');
            $data+=array_intersect_key($d,array_flip(['vaccine_name','batch','administered_at','next_due_at'])); $table='vaccinations';
        } else {
            $this->required($d,['complaint','findings','diagnosis','treatment','instructions']);
            if(isset($d['visibility']) && !in_array($d['visibility'],['published','internal'])) $this->fail('Visibilitas tidak valid.');
            $data+=array_intersect_key($d,array_flip(['complaint','findings','diagnosis','treatment','instructions','follow_up','visibility','revision_of']));
            if(!empty($data['follow_up'])) $this->date($data['follow_up']); else $data['follow_up']=null;
            if(!empty($data['revision_of'])) {
                $old=$this->row('medical_records',(int)$data['revision_of']);
                if((int)$old['booking_id']!==(int)$b['id']) $this->fail('Revisi harus terkait kunjungan yang sama.');
            }
            $table='medical_records';
        }
        foreach($data as $k=>$val) if(is_string($val)) $data[$k]=$this->text($val,5000);
        return $this->transaction(function() use($table,$data,$b) {
            $id=$this->add($table,$data); $this->audit('medical.created',$table,$id,null,$data);
            if(($data['visibility']??'published')==='published') $this->notify((int)$b['customer_id'],'Catatan kesehatan baru','Riwayat kesehatan sahabat kecilmu telah diperbarui.','/pets/'.$b['pet_id']);
            return $this->row($table,$id);
        });
    }
    public function boarding(int $id,array $d): array {
        $b=$this->bookingAccess($id); $m=$this->membership((int)$b['provider_id']);
        if($m['role']==='doctor' || $b['kind']!=='hotel' || $b['status']!=='checked_in') $this->fail('Pembaruan memerlukan reservasi hotel yang sedang menginap.',403);
        $this->required($d,['type','note']);
        $new=$this->add('boarding_updates',['booking_id'=>$id,'author_id'=>$this->actor['id'],'type'=>$this->text($d['type'],30),'note'=>$this->text($d['note']),'created_at'=>$this->now()]);
        $this->notify((int)$b['customer_id'],'Kabar dari pet hotel',$this->text($d['note'],5000),'/bookings/'.$id);
        $this->audit('boarding.update','boarding_updates',$new,null,$d);
        return $this->row('boarding_updates',$new);
    }
}
