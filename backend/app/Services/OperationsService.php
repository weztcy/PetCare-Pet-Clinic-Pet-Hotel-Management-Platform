<?php
namespace App\Services;
class OperationsService extends Store
{
    public function dashboard(array $q=[]): array {
        $bookings=(new BookingService($this->actor))->listing($q); $now=$this->now();
        $payments=[];$trend=[];$status=[];$popular=[];$today=0;
        $paymentRows = $bookings ? $this->db->table('payments')->whereIn('booking_id', array_column($bookings, 'id'))->get()->getResultArray() : [];
        $paymentsByBooking = array_column($paymentRows, null, 'booking_id');
        foreach($bookings as $b) {
            $pay=$paymentsByBooking[$b['id']];$payments[]=$pay+['code'=>$b['code'],'provider_name'=>$b['provider_name'],'pet_name'=>$b['pet_name']];
            $serviceDate = BookingService::localDate($b, $b['start_at']);
            if ($serviceDate === BookingService::localDate($b, $now)) $today++;
            $trend[$serviceDate]??=['date'=>$serviceDate,'bookings'=>0,'revenue'=>0];$trend[$serviceDate]['bookings']++;
            if(in_array($pay['status'],['paid','partially_refunded','refunded'])) $trend[$serviceDate]['revenue']+=(int)$pay['amount']-(int)$pay['refunded_amount'];
            $status[$b['status']]=($status[$b['status']]??0)+1;$popular[$b['snapshot']['name']]=($popular[$b['snapshot']['name']]??0)+1;
        }
        ksort($trend);arsort($popular);
        $revenue=array_sum(array_map(fn($p)=>in_array($p['status'],['paid','partially_refunded','refunded'])?(int)$p['amount']-(int)$p['refunded_amount']:0,$payments));
        $refunds=array_sum(array_column($payments,'refunded_amount'));
        $pets=(new CatalogService($this->actor))->pets();
        $vaccines = $pets ? $this->db->table('vaccinations v')->select('v.*, p.name AS pet_name, p.image AS pet_image')
            ->join('pets p', 'p.id=v.pet_id')->whereIn('v.pet_id', array_column($pets, 'id'))
            ->where('v.next_due_at >=', gmdate('Y-m-d', time() - 86400 * 7))
            ->where('v.next_due_at <=', gmdate('Y-m-d', time() + 86400 * 45))
            ->orderBy('v.next_due_at')->orderBy('v.id')->get()->getResultArray() : [];
        $stats=['bookings'=>count($bookings),'pets'=>count($pets),'revenue'=>$revenue,'refunds'=>$refunds,'booking_value'=>array_sum(array_column($bookings,'total')),'upcoming'=>count(array_filter($bookings,fn($b)=>$b['start_at']>$now && in_array($b['status'],['confirmed','awaiting_payment','pending_confirmation']))),'today'=>$today,'active_hotel'=>count(array_filter($bookings,fn($b)=>$b['kind']==='hotel' && $b['status']==='checked_in')),'cancelled'=>($status['cancelled']??0),'no_show'=>($status['no_show']??0),'pending_payments'=>count(array_filter($payments,fn($p)=>in_array($p['status'],['unpaid','pending'])))];
        if($this->admin()) $stats+=['users'=>$this->db->table('users')->countAllResults(),'providers'=>$this->db->table('providers')->where('status','verified')->countAllResults(),'pending_providers'=>$this->db->table('providers')->where('status','pending')->countAllResults()];
        $occupancy=[];
        foreach((new CatalogService($this->actor))->myProviders() as $p) {
            if (!in_array($p['type'], ['hotel', 'both'], true)) continue;
            $local = new \DateTimeImmutable('now', new \DateTimeZone($p['timezone']));
            foreach((new BookingService($this->actor))->availability((int)$p['id'],['check_in'=>$local->format('Y-m-d'),'check_out'=>$local->modify('+7 days')->format('Y-m-d')]) as $k) $occupancy[]=['provider'=>$p['name'],'name'=>$k['name'],'capacity'=>(int)$k['capacity'],'calendar'=>$k['calendar']];
        }
        return ['stats'=>$stats,'bookings'=>$bookings,'payments'=>$payments,'trend'=>array_values($trend),'status'=>$status,'popular'=>$popular,'vaccines'=>$vaccines,'occupancy'=>$occupancy];
    }
    public function users(): array { $this->role(['admin','super_admin']); return $this->db->table('users')->select('id,name,email,phone,role,status,verified_at,created_at')->orderBy('id')->get()->getResultArray(); }
    public function userStatus(int $id,array $d): array {
        $this->role(['admin','super_admin']); $u=$this->row('users',$id); $this->required($d,['status','reason']);
        if($id===(int)$this->actor['id'] || $u['role']==='super_admin' || ($u['role']==='admin' && $this->actor['role']!=='super_admin')) $this->fail('Tindakan membutuhkan hak akses lebih tinggi.',403);
        if(!in_array($d['status'],['active','inactive'])) $this->fail('Status akun tidak valid.');
        $data=['status'=>$d['status']];
        if(isset($d['role'])) { $this->role(['super_admin']); if(!in_array($d['role'],['customer','provider','doctor','staff','admin'])) $this->fail('Role tidak valid.');$data['role']=$d['role']; }
        $this->change('users',$id,$data);$this->db->table('tokens')->where('user_id',$id)->delete();
        $this->audit('user.updated','users',$id,['status'=>$u['status'],'role'=>$u['role']],$data+['reason'=>$d['reason']]);
        return ['message'=>'Akun diperbarui.'];
    }
    public function verifyProvider(int $id,array $d): array {
        $this->role(['admin','super_admin']);$this->required($d,['status','reason']);
        if(!in_array($d['status'],['verified','rejected','suspended','pending'])) $this->fail('Status verifikasi tidak valid.');
        return $this->transaction(function() use($id,$d) {
            $p=$this->db->query('SELECT * FROM providers WHERE id=? FOR UPDATE',[$id])->getRowArray();if(!$p) $this->fail('Provider tidak ditemukan.',404);
            $this->change('providers',$id,['status'=>$d['status']]);$this->audit('provider.verified','providers',$id,['status'=>$p['status']],$d);
            foreach($this->db->table('provider_members')->where(['provider_id'=>$id,'role'=>'manager'])->get()->getResultArray() as $m) $this->notify((int)$m['user_id'],'Verifikasi penyedia diperbarui',$p['name'].' · '.$d['status'].' · '.$d['reason'],'/manage/profile');
            return $this->decode($this->row('providers',$id));
        });
    }
    public function staff(int $provider,?array $d=null): array {
        $this->membership($provider,true);
        if($d) {
            $this->required($d,['name','email','role']); if(!in_array($d['role'],['doctor','staff'])) $this->fail('Role staf tidak valid.');
            if(!filter_var($d['email'],FILTER_VALIDATE_EMAIL)) $this->fail('Email tidak valid.');
            $u=$this->db->table('users')->where('email',strtolower($d['email']))->get()->getRowArray();
            if($u && $u['role']!==$d['role']) $this->fail('Role akun yang sudah ada berbeda.');
            if(!$u) {
                $id=$this->add('users',['name'=>$this->text($d['name'],150),'email'=>strtolower($d['email']),'role'=>$d['role'],'status'=>'active','password_hash'=>password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT),'verified_at'=>$this->now(),'created_at'=>$this->now()]);
                $u=$this->row('users',$id);
            }
            if(!$this->db->table('provider_members')->where(['provider_id'=>$provider,'user_id'=>$u['id']])->countAllResults()) $this->add('provider_members',['provider_id'=>$provider,'user_id'=>$u['id'],'role'=>$d['role']]);
            (new AuthService($this->actor))->sendAction((int)$u['id'],'reset');$this->audit('staff.invited','users',(int)$u['id'],null,['provider_id'=>$provider,'role'=>$d['role']]);
        }
        return $this->db->query('SELECT u.id,u.name,u.email,m.role,u.status FROM provider_members m JOIN users u ON u.id=m.user_id WHERE m.provider_id=?',[$provider])->getResultArray();
    }
    public function settings(?array $d=null): array {
        $this->role(['admin','super_admin']);
        if($d) {
            $this->role(['super_admin']);
            foreach($d as $key=>$value) {
                if(!in_array($key,['hold_minutes','reminder_days','privacy','terms','help','categories','banner'])) continue;
                if($key==='hold_minutes' && (!is_numeric($value) || $value<5 || $value>60)) $this->fail('Hold harus 5–60 menit.');
                if($key==='reminder_days' && (!is_numeric($value) || $value<1 || $value>30)) $this->fail('Pengingat harus 1–30 hari.');
                $r=$this->db->table('settings')->where('name',$key)->get()->getRowArray();
                if($r) $this->change('settings',(int)$r['id'],['value'=>$this->json($value)]); else $this->add('settings',['name'=>$key,'value'=>$this->json($value)]);
            }
            $this->audit('settings.updated','settings',0,null,$d);
        }
        return array_column(array_map(fn($x)=>$this->decode($x),$this->db->table('settings')->get()->getResultArray()),'value','name');
    }
    public function tickets(?array $d=null,?int $id=null): array {
        if($d) {
            if($id) { $this->role(['admin','super_admin']);$this->required($d,['status','response']);if(!in_array($d['status'],['open','in_progress','resolved'])) $this->fail('Status tiket tidak valid.');$this->change('tickets',$id,['status'=>$d['status'],'response'=>$this->text($d['response']),'updated_at'=>$this->now()]);$this->audit('ticket.updated','tickets',$id,null,$d); }
            else { $this->required($d,['subject','message']);$this->add('tickets',['user_id'=>$this->actor['id'],'subject'=>$this->text($d['subject'],180),'message'=>$this->text($d['message']),'created_at'=>$this->now()]); }
        }
        $b=$this->db->table('tickets t')->select('t.*,u.name AS user_name')->join('users u','u.id=t.user_id');if(!$this->admin()) $b->where('t.user_id',$this->actor['id']);return $b->orderBy('id','DESC')->get()->getResultArray();
    }
    public function review(int $id,array $d): array {
        $b=$this->bookingAccess($id);
        if(isset($d['reply'])) { $this->membership((int)$b['provider_id'],true);$r=$this->db->table('reviews')->where('booking_id',$id)->get()->getRowArray();if(!$r) $this->fail('Ulasan tidak ditemukan.');$this->change('reviews',(int)$r['id'],['reply'=>$this->text($d['reply'],2000)]); }
        else {
            if((int)$b['customer_id']!==(int)$this->actor['id'] || !in_array($b['status'],['completed','checked_out'])) $this->fail('Ulasan hanya untuk layanan Anda yang selesai.',403);
            if(!is_numeric($d['rating']??null) || $d['rating']<1 || $d['rating']>5 || (int)$d['rating']!=$d['rating']) $this->fail('Rating harus 1–5.');
            if($this->db->table('reviews')->where('booking_id',$id)->countAllResults()) $this->fail('Ulasan sudah diberikan.',409);
            $this->add('reviews',['booking_id'=>$id,'provider_id'=>$b['provider_id'],'customer_id'=>$this->actor['id'],'rating'=>$d['rating'],'comment'=>$this->text($d['comment']??'',2000),'created_at'=>$this->now()]);
            $this->db->query("UPDATE providers SET rating=(SELECT AVG(rating) FROM reviews WHERE provider_id=? AND status='published') WHERE id=?",[$b['provider_id'],$b['provider_id']]);
        }
        return ['message'=>'Ulasan disimpan.'];
    }
}
