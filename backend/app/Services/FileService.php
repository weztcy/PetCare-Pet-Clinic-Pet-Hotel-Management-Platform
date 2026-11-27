<?php
namespace App\Services;
class FileService extends Store
{
    public function upload($file,array $d): array {
        if(!$file || !$file->isValid()) $this->fail('Pilih berkas yang valid.');
        if($file->getSize()>5*1024*1024) $this->fail('Ukuran berkas maksimal 5 MB.');
        $mime=$file->getMimeType();if(!in_array($mime,['image/jpeg','image/png','application/pdf'])) $this->fail('Hanya JPG, PNG, dan PDF diperbolehkan.');
        $pet=!empty($d['pet_id'])?(int)$d['pet_id']:null;$provider=!empty($d['provider_id'])?(int)$d['provider_id']:null;
        if(!empty($d['booking_id'])) {
            $b=$this->bookingAccess((int)$d['booking_id']);$m=$this->membership((int)$b['provider_id']);
            if($m['role']!=='doctor' || $this->actor['role']!=='doctor' || !in_array($b['status'],['checked_in','in_progress','completed'])) $this->fail('Lampiran pemeriksaan memerlukan dokter yang ditugaskan.',403);
            $pet=(int)$b['pet_id'];$provider=null;
        } elseif($pet) $this->petAccess($pet,true);elseif($provider) $this->membership($provider,true);else $this->fail('Berkas harus terkait hewan atau provider.');
        $key=bin2hex(random_bytes(24));$file->move(WRITEPATH.'uploads',$key);
        $id=$this->add('files',['owner_id'=>$this->actor['id'],'pet_id'=>$pet,'provider_id'=>$provider,'filename'=>$this->text(basename($file->getClientName()),255),'storage_key'=>$key,'mime'=>$mime,'size'=>$file->getSize(),'created_at'=>$this->now()]);
        $this->audit('file.uploaded','files',$id);
        return ['id'=>$id,'filename'=>$file->getClientName()];
    }
    public function access(int $id): array {
        $f=$this->row('files',$id);
        if(!$this->admin()) { if($f['pet_id']) $this->petAccess((int)$f['pet_id']);else $this->membership((int)$f['provider_id']); }
        return $f;
    }
}
