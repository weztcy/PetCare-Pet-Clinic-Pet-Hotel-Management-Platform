<?php
namespace App\Services;
class CatalogService extends Store
{
    public function providers(array $q): array {
        $b=$this->db->table('providers')->where('status','verified');
        if(!empty($q['q'])) $b->groupStart()->like('name',$q['q'])->orLike('city',$q['q'])->orLike('description',$q['q'])->orWhereIn('id',array_column($this->db->table('services')->select('provider_id')->like('name',$q['q'])->get()->getResultArray(),'provider_id')?:[0])->groupEnd();
        if(!empty($q['type'])) $b->whereIn('type',[$q['type'],'both']);
        if(!empty($q['city'])) $b->like('city',$q['city']);
        if(!empty($q['facility'])) $b->like('facilities',$q['facility']);
        $rows=$b->orderBy('rating','DESC')->orderBy('id')->get(100)->getResultArray();
        $dated = !empty($q['check_in']) && !empty($q['check_out']);
        $hotelFilters = $dated || !empty($q['species']) || !empty($q['kennel_type']);
        $type = $hotelFilters ? 'hotel' : ($q['type'] ?? '');
        $maxPrice = isset($q['max_price']) && $q['max_price'] !== '' ? (float) $q['max_price'] : null;
        $booking = new BookingService($this->actor);
        $result = [];
        foreach ($rows as $row) {
            $provider = $this->decode($row);
            $id = (int) $provider['id'];
            $prices = [];
            if ($type !== 'hotel' && in_array($provider['type'], ['clinic', 'both'], true)) {
                $service = $this->db->table('services')->selectMin('price')->where(['provider_id' => $id, 'active' => 1])->get()->getRowArray();
                if ($service['price'] !== null) $prices[] = $service['price'];
            }
            if ($type !== 'clinic' && in_array($provider['type'], ['hotel', 'both'], true)) {
                $rooms = $dated
                    ? $booking->availability($id, $q)
                    : $this->db->table('kennels')->where(['provider_id' => $id, 'active' => 1])->get()->getResultArray();
                foreach ($rooms as $room) {
                    if ($dated && $room['available'] < 1) continue;
                    if (!empty($q['species']) && !in_array($room['species'], [$q['species'], 'Semua'], true)) continue;
                    if (!empty($q['kennel_type']) && mb_stripos((string) $room['name'], $q['kennel_type']) === false) continue;
                    $prices[] = $room['price'];
                }
            }
            $provider['min_price'] = $prices ? min($prices) : null;
            if (($hotelFilters || $maxPrice !== null) && $provider['min_price'] === null) continue;
            if ($maxPrice !== null && (float) $provider['min_price'] > $maxPrice) continue;
            $result[] = $provider;
        }
        return $result;
    }
    public function detail(int $id): array {
        $p=$this->row('providers',$id);
        if($p['status']!=='verified') $this->membership($id);
        $p=$this->decode($p);
        foreach(['services','doctors','kennels','schedules','schedule_exceptions','addons'] as $t) {
            $p[$t]=array_map(fn($x)=>$this->decode($x),$this->db->table($t)->where('provider_id',$id)->get()->getResultArray());
            if($t==='doctors') foreach($p[$t] as &$d) unset($d['user_id']);
        }
        $p['reviews']=$this->db->query("SELECT r.rating,r.comment,r.reply,r.created_at,u.name FROM reviews r JOIN users u ON u.id=r.customer_id WHERE r.provider_id=? AND r.status='published' ORDER BY r.id DESC",[$id])->getResultArray();
        return $p;
    }
    public function pets(): array {
        if($this->actor['role']==='customer') $b=$this->db->table('pets')->where('owner_id',$this->actor['id']);
        elseif($this->admin()) $b=$this->db->table('pets');
        else {
            $ids=$this->db->query("SELECT DISTINCT b.pet_id FROM bookings b JOIN provider_members m ON m.provider_id=b.provider_id WHERE m.user_id=? AND b.status NOT IN ('draft','cancelled','rejected','expired') AND (m.role<>'doctor' OR b.doctor_id IN (SELECT id FROM doctors WHERE user_id=?))",[$this->actor['id'],$this->actor['id']])->getResultArray();
            $b=$this->db->table('pets')->whereIn('id',array_column($ids,'pet_id')?:[0]);
        }
        return $b->orderBy('id')->get()->getResultArray();
    }
    public function savePet(array $d,?int $id=null): array {
        $this->role(['customer']);
        if($id) $this->petAccess($id,true);
        $this->required($d,['name','species','breed','birth_date','sex','weight']);
        $this->date($d['birth_date']);
        if($d['birth_date']>(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d') || !is_numeric($d['weight']) || $d['weight']<=0 || $d['weight']>500) $this->fail('Tanggal lahir atau berat hewan tidak valid.');
        if(!in_array($d['sex'],['male','female']) || !in_array($d['species'],$this->config('categories',['Kucing','Anjing','Kelinci','Burung','Lainnya']))) $this->fail('Spesies atau jenis kelamin tidak valid.');
        $data=array_intersect_key($d,array_flip(['name','species','breed','birth_date','sex','weight','image','allergies','conditions','medications','notes','archived']));
        foreach($data as $k=>$v) if(is_string($v)) $data[$k]=$this->text($v,in_array($k,['name','breed'])?100:2000);
        if(!empty($data['image']) && !preg_match('#^(https://|/assets/[a-z0-9]+\.jpg$)#',$data['image'])) $this->fail('Foto harus menggunakan URL HTTPS.');
        $data['updated_at']=$this->now();
        if($id) $this->change('pets',$id,$data); else $id=$this->add('pets',$data+['owner_id'=>$this->actor['id'],'created_at'=>$this->now()]);
        $this->audit('pet.saved','pets',$id,null,$data);
        return $this->row('pets',$id);
    }
    public function myProviders(): array {
        if($this->admin()) return array_map(fn($x)=>$this->decode($x),$this->db->table('providers')->get()->getResultArray());
        return array_map(fn($x)=>$this->decode($x),$this->db->query('SELECT p.*,m.role AS member_role FROM providers p JOIN provider_members m ON m.provider_id=p.id WHERE m.user_id=?',[$this->actor['id']])->getResultArray());
    }
    public function saveProvider(array $d,?int $id): array {
        if($id) $this->membership($id,true); else $this->role(['customer','provider','admin','super_admin']);
        $this->required($d,['name','type','city','address','phone']);
        if(!in_array($d['type'],['clinic','hotel','both'])) $this->fail('Tipe penyedia tidak valid.');
        $data=array_intersect_key($d,array_flip(['name','type','city','address','phone','description','image','facilities','hours','policy','auto_confirm','timezone']));
        if(isset($data['auto_confirm']) && !in_array((string)$data['auto_confirm'],['0','1'],true)) $this->fail('Pilihan persetujuan tidak valid.');
        if(isset($data['timezone']) && !in_array($data['timezone'],\DateTimeZone::listIdentifiers())) $this->fail('Zona waktu tidak valid.');
        if(isset($data['facilities'])) $data['facilities']=$this->json(is_array($data['facilities'])?$data['facilities']:explode(',',$data['facilities']));
        foreach($data as $k=>$v) if(is_string($v)) $data[$k]=$this->text($v,match($k){'name'=>150,'city'=>100,'phone'=>30,'hours'=>180,default=>5000});
        return $this->transaction(function() use($id,$data) {
            if($id) $this->change('providers',$id,$data);
            else {
                $id=$this->add('providers',$data+['status'=>'pending','created_at'=>$this->now()]);
                $this->add('provider_members',['provider_id'=>$id,'user_id'=>$this->actor['id'],'role'=>'manager']);
                if($this->actor['role']==='customer') $this->change('users',(int)$this->actor['id'],['role'=>'provider']);
            }
            $this->audit('provider.saved','providers',$id,null,$data);
            return $this->decode($this->row('providers',$id));
        });
    }
    public function saveResource(string $table,int $provider,array $d,?int $id): array {
        $this->membership($provider,true);
        $allowed=[
            'services'=>['name','description','duration','price','active','requirements'],
            'addons'=>['name','description','price','active'],
            'doctors'=>['name','specialization','bio','image','active','user_id'],
            'schedules'=>['doctor_id','weekday','start_time','end_time','slot_duration','capacity','active'],
            'schedule_exceptions'=>['doctor_id','date','reason'],
            'kennels'=>['name','species','size','capacity','blocked_units','price','facilities','active','minimum_age_months','requires_vaccine']
        ];
        if(!isset($allowed[$table])) $this->fail('Resource tidak valid.');
        if($id && (int)$this->row($table,$id)['provider_id']!==$provider) $this->fail('Resource bukan milik provider.',403);
        $data=array_intersect_key($d,array_flip($allowed[$table]));
        $this->required($data,match($table){'services'=>['name','price','duration'],'addons'=>['name','price'],'doctors'=>['name','specialization'],'schedules'=>['doctor_id','weekday','start_time','end_time','slot_duration','capacity'],'schedule_exceptions'=>['doctor_id','date','reason'],'kennels'=>['name','species','capacity','price']});
        if(isset($data['price']) && (int)$data['price']!=$data['price']) $this->fail('Harga IDR harus bilangan bulat.');
        foreach(['active','requires_vaccine'] as $boolean) if(isset($data[$boolean]) && !in_array((string)$data[$boolean],['0','1'],true)) $this->fail('Status harus berupa 0 atau 1.');
        foreach(['duration','slot_duration','capacity','blocked_units','minimum_age_months','weekday'] as $integer) if(isset($data[$integer]) && (!is_numeric($data[$integer]) || (int)$data[$integer]!=$data[$integer])) $this->fail("Nilai $integer harus bilangan bulat.");
        foreach(['duration','slot_duration'] as $minutes) if(isset($data[$minutes]) && ($data[$minutes]<5 || $data[$minutes]>480)) $this->fail('Durasi harus 5–480 menit.');
        if(isset($data['capacity']) && $data['capacity']>1000) $this->fail('Kapasitas maksimal 1000 unit.');
        if(isset($data['blocked_units'],$data['capacity']) && $data['blocked_units']>$data['capacity']) $this->fail('Unit diblokir tidak boleh melebihi kapasitas.');
        foreach(['price','duration','slot_duration','capacity','blocked_units','minimum_age_months'] as $k) if(isset($data[$k]) && (!is_numeric($data[$k]) || $data[$k]<0 || $data[$k]>100000000 || (in_array($k,['duration','slot_duration','capacity']) && $data[$k]<1))) $this->fail("Nilai $k tidak valid.");
        if(isset($data['doctor_id']) && (int)$this->row('doctors',(int)$data['doctor_id'])['provider_id']!==$provider) $this->fail('Dokter tidak sesuai provider.');
        if(!empty($data['user_id'])) {
            $u=$this->row('users',(int)$data['user_id']);
            $m=$this->db->table('provider_members')->where(['provider_id'=>$provider,'user_id'=>$u['id'],'role'=>'doctor'])->get()->getRowArray();
            if(!$m) $this->fail('Akun dokter harus merupakan anggota provider.');
        }
        if($table==='schedules') {
            if($data['weekday']<0 || $data['weekday']>6 || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/',$data['start_time']) || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/',$data['end_time']) || $data['end_time']<=$data['start_time']) $this->fail('Jam atau hari praktik tidak valid.');
            $over=$this->db->table('schedules')->where(['doctor_id'=>$data['doctor_id'],'weekday'=>$data['weekday'],'active'=>1])->where('start_time <',$data['end_time'])->where('end_time >',$data['start_time']);
            if($id) $over->where('id !=',$id);
            if($over->countAllResults()) $this->fail('Jadwal dokter bertumpang tindih.',409);
        }
        if($table==='schedule_exceptions') $this->date($data['date']);
        if(isset($data['facilities'])) $data['facilities']=$this->json(is_array($data['facilities'])?$data['facilities']:explode(',',$data['facilities']));
        foreach($data as $k=>$v) if(is_string($v)) $data[$k]=$this->text($v,5000);
        // Serialize configuration writes with checkout on the provider row.
        return $this->transaction(function() use($provider,$table,$data,$id) {
            $this->db->query('SELECT id FROM providers WHERE id=? FOR UPDATE',[$provider]);
            if($table==='kennels' && $id) {
                $new=(int)$data['capacity']-(int)($data['blocked_units']??0);
                if($new<0) $this->fail('Unit diblokir melebihi kapasitas.');
                $active=$this->db->query("SELECT start_at,end_at FROM bookings WHERE kennel_id=? AND status IN ('draft','pending_confirmation','awaiting_payment','confirmed','checked_in') AND (hold_until IS NULL OR hold_until>UTC_TIMESTAMP())",[$id])->getResultArray();
                $counts=[]; foreach($active as $b) for($t=strtotime($b['start_at']);$t<strtotime($b['end_at']);$t+=86400) $counts[date('Y-m-d',$t)]=($counts[date('Y-m-d',$t)]??0)+1;
                if($counts && max($counts)>$new) $this->fail('Kapasitas baru lebih kecil dari reservasi aktif.',409);
            }
            $before=$id?$this->row($table,$id):null;
            if($id) $this->change($table,$id,$data); else $id=$this->add($table,$data+['provider_id'=>$provider]);
            $this->audit('catalog.saved',$table,$id,$before,$data);
            return $this->decode($this->row($table,$id));
        });
    }
}
