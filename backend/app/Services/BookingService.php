<?php
namespace App\Services;
class BookingService extends Store
{
    private const ACTIVE="('draft','pending_confirmation','awaiting_payment','confirmed','checked_in','in_progress')";
    public function expire(): void {
        $expired=$this->db->query("SELECT id,provider_id FROM bookings WHERE status IN ('draft','pending_confirmation','awaiting_payment') AND hold_until IS NOT NULL AND hold_until<UTC_TIMESTAMP() LIMIT 100")->getResultArray();
        foreach($expired as $row) $this->transaction(function() use($row) {
            $this->db->query('SELECT id FROM providers WHERE id=? FOR UPDATE',[$row['provider_id']]);
            $b=$this->db->query('SELECT * FROM bookings WHERE id=? FOR UPDATE',[$row['id']])->getRowArray();
            if(!in_array($b['status'],['draft','pending_confirmation','awaiting_payment']) || !$b['hold_until'] || strtotime($b['hold_until'].' UTC')>=time()) return;
            $this->change('bookings',(int)$b['id'],['status'=>'expired','updated_at'=>$this->now()]);
            $this->db->table('payments')->where('booking_id',$b['id'])->whereIn('status',['unpaid','pending','failed'])->update(['status'=>'expired']);
            $this->audit('booking.expired','bookings',(int)$b['id'],['status'=>$b['status']],['status'=>'expired']);
            $this->notify((int)$b['customer_id'],'Waktu pemesanan berakhir',$b['code'].' · silakan pilih jadwal baru.','/bookings/'.$b['id'],'expired-'.$b['id']);
        });
    }
    private function occupied(string $field,int $id,string $start,string $end,?int $exclude=null): int {
        $q="SELECT COUNT(*) AS n FROM bookings WHERE $field=? AND start_at<? AND end_at>? AND status IN ".self::ACTIVE." AND (hold_until IS NULL OR hold_until>UTC_TIMESTAMP())";
        $args=[$id,$end,$start]; if($exclude) { $q.=' AND id<>?'; $args[]=$exclude; }
        return (int)$this->db->query($q,$args)->getRowArray()['n'];
    }
    private function timezone(int $provider): \DateTimeZone { return new \DateTimeZone($this->row('providers',$provider)['timezone']); }
    public function slots(int $provider,array $q): array {
        $this->required($q,['date']); $this->date($q['date']);
        $tz=$this->timezone($provider); $date=new \DateTimeImmutable($q['date'],$tz);
        $rows=$this->db->table('schedules')->where(['provider_id'=>$provider,'weekday'=>$date->format('w'),'active'=>1]);
        if(!empty($q['doctor_id'])) $rows->where('doctor_id',$q['doctor_id']);
        $result=[];
        $duration=30;
        if(!empty($q['service_id'])) { $svc=$this->row('services',(int)$q['service_id']); if((int)$svc['provider_id']!==$provider || !$svc['active']) $this->fail('Layanan tidak tersedia.'); $duration=(int)$svc['duration']; }
        foreach($rows->get()->getResultArray() as $s) {
            $doctor=$this->row('doctors',(int)$s['doctor_id']); if(!$doctor['active']) continue;
            if($this->db->table('schedule_exceptions')->where(['doctor_id'=>$s['doctor_id'],'date'=>$q['date']])->countAllResults()) continue;
            $t=new \DateTimeImmutable($q['date'].' '.$s['start_time'],$tz); $end=new \DateTimeImmutable($q['date'].' '.$s['end_time'],$tz);
            for(;$t->modify("+$duration minutes")<=$end;$t=$t->modify('+'.$s['slot_duration'].' minutes')) {
                if($t->getTimestamp()<=time()) continue;
                $finish=$t->modify("+$duration minutes");
                $startUtc=$t->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                $endUtc=$finish->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                $free=max(0,(int)$s['capacity']-$this->occupied('doctor_id',(int)$s['doctor_id'],$startUtc,$endUtc,isset($q['exclude'])?(int)$q['exclude']:null));
                $result[]=['doctor_id'=>(int)$s['doctor_id'],'doctor_name'=>$doctor['name'],'start_at'=>$startUtc,'end_at'=>$endUtc,'label'=>$t->format('H:i'),'available'=>$free,'timezone'=>$tz->getName()];
            }
        }
        return $result;
    }
    public function availability(int $provider,array $q): array {
        $this->required($q,['check_in','check_out']); $this->date($q['check_in']);$this->date($q['check_out']);
        $start=new \DateTimeImmutable($q['check_in'],$this->timezone($provider)); $end=new \DateTimeImmutable($q['check_out'],$this->timezone($provider));
        $n=(int)$start->diff($end)->format('%r%a'); if($n<1 || $n>90) $this->fail('Penitipan harus 1–90 malam.');
        $rows=$this->db->table('kennels')->where(['provider_id'=>$provider,'active'=>1])->get()->getResultArray();
        foreach($rows as &$r) {
            $r=$this->decode($r); $r['nights']=$n; $r['total']=(int)$r['price']*$n;$r['calendar']=[];
            for($d=$start;$d<$end;$d=$d->modify('+1 day')) {
                $a=$d->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'); $b=$d->modify('+1 day')->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                $r['calendar'][]=['date'=>$d->format('Y-m-d'),'available'=>max(0,(int)$r['capacity']-(int)$r['blocked_units']-$this->occupied('kennel_id',(int)$r['id'],$a,$b,isset($q['exclude'])?(int)$q['exclude']:null))];
            }
            $r['available']=min(array_column($r['calendar'],'available'));
        }
        return $rows;
    }
    public function create(array $d): array {
        $this->role(['customer']); $this->required($d,['kind','provider_id','pet_id','idempotency_key']);
        if(!$this->actor['verified_at']) $this->fail('Verifikasi email terlebih dahulu sebelum memesan.',403);
        if(strlen($d['idempotency_key'])>100) $this->fail('Kunci permintaan terlalu panjang.');
        if(!in_array($d['kind'],['clinic','hotel'])) $this->fail('Jenis pemesanan tidak valid.');
        $pet=$this->petAccess((int)$d['pet_id'],true); if($pet['archived']) $this->fail('Hewan telah diarsipkan.');
        $existing=$this->db->table('bookings')->where(['customer_id'=>$this->actor['id'],'idempotency_key'=>$d['idempotency_key']])->get()->getRowArray();
        if($existing) return $this->detail((int)$existing['id']);
        return $this->transaction(function() use($d,$pet) {
            $p=$this->db->query('SELECT * FROM providers WHERE id=? FOR UPDATE',[$d['provider_id']])->getRowArray();
            if(!$p || $p['status']!=='verified' || !in_array($p['type'],[$d['kind'],'both'])) $this->fail('Penyedia belum aktif untuk layanan ini.');
            $existing=$this->db->table('bookings')->where(['customer_id'=>$this->actor['id'],'idempotency_key'=>$d['idempotency_key']])->get()->getRowArray();
            if($existing) return $this->detail((int)$existing['id']);
            $b=['kind'=>$d['kind'],'customer_id'=>$this->actor['id'],'pet_id'=>$pet['id'],'provider_id'=>$p['id'],'status'=>'draft','notes'=>$this->text($d['notes']??''),'emergency_contact'=>$this->text($d['emergency_contact']??'',150),'idempotency_key'=>$d['idempotency_key'],'created_at'=>$this->now(),'hold_until'=>gmdate('Y-m-d H:i:s',time()+60*(int)$this->config('hold_minutes',15))];
            $snapshot=['policy'=>$p['policy'],'auto_confirm'=>(bool)$p['auto_confirm'],'timezone'=>$p['timezone'],'cancellation_hours'=>24,'refund_percent'=>100];
            if($d['kind']==='clinic') {
                $this->required($d,['service_id','doctor_id','date','start_at']);
                $svc=$this->row('services',(int)$d['service_id']); if((int)$svc['provider_id']!==(int)$p['id'] || !$svc['active']) $this->fail('Layanan tidak aktif.');
                $slot=null; foreach($this->slots((int)$p['id'],array_intersect_key($d,array_flip(['date','doctor_id','service_id']))) as $s) if($s['start_at']===$d['start_at'] && $s['available']>0) $slot=$s;
                if(!$slot) $this->fail('Slot sudah terisi atau jadwal ditutup. Pilih slot lain.',409);
                $b+=['service_id'=>$svc['id'],'doctor_id'=>$d['doctor_id'],'start_at'=>$slot['start_at'],'end_at'=>$slot['end_at'],'total'=>(int)$svc['price']];
                $snapshot+=['name'=>$svc['name'],'unit_price'=>(int)$svc['price'],'quantity'=>1,'doctor'=>$slot['doctor_name']];
            } else {
                $this->required($d,['kennel_id','check_in','check_out','emergency_contact']);
                $room=null; foreach($this->availability((int)$p['id'],array_intersect_key($d,array_flip(['check_in','check_out']))) as $r) if((int)$r['id']===(int)$d['kennel_id']) $room=$r;
                if(!$room || $room['available']<1) $this->fail('Kandang penuh pada periode tersebut.',409);
                if($room['species']!==$pet['species'] && $room['species']!=='Semua') $this->fail('Tipe kandang tidak sesuai spesies hewan.');
                $age=(new \DateTimeImmutable($pet['birth_date']))->diff(new \DateTimeImmutable($d['check_in']));
                if(($age->y*12+$age->m)<(int)$room['minimum_age_months']) $this->fail('Usia hewan belum memenuhi persyaratan.');
                if($room['requires_vaccine'] && !$this->db->table('vaccinations')->where('pet_id',$pet['id'])->where('next_due_at >=',$d['check_out'])->countAllResults()) $this->fail('Kandang ini memerlukan bukti vaksin yang masih berlaku.');
                $tz=new \DateTimeZone($p['timezone']); $utc=new \DateTimeZone('UTC');
                $b+=['kennel_id'=>$room['id'],'start_at'=>(new \DateTimeImmutable($d['check_in'],$tz))->setTimezone($utc)->format('Y-m-d H:i:s'),'end_at'=>(new \DateTimeImmutable($d['check_out'],$tz))->setTimezone($utc)->format('Y-m-d H:i:s'),'total'=>$room['total']];
                if($d['check_in']<(new \DateTimeImmutable('now',$tz))->format('Y-m-d')) $this->fail('Tanggal check-in sudah lewat.');
                $snapshot+=['name'=>$room['name'],'unit_price'=>(int)$room['price'],'quantity'=>$room['nights'],'check_in_time'=>'14:00','check_out_time'=>'12:00'];
            }
            $snapshot['addons']=[];
            if($d['kind']==='hotel' && !empty($d['addon_ids'])) {
                if(!is_array($d['addon_ids']) || count($d['addon_ids'])>20) $this->fail('Pilihan add-on tidak valid.');
                foreach(array_unique($d['addon_ids']) as $extra) {
                    $a=$this->row('addons',(int)$extra);
                    if((int)$a['provider_id']!==(int)$p['id'] || !$a['active']) $this->fail('Add-on tidak tersedia.');
                    $snapshot['addons'][]=['id'=>$a['id'],'name'=>$a['name'],'price'=>(int)$a['price']];$b['total']+=(int)$a['price'];
                }
            }
            $b['code']='PC-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3))); $b['snapshot']=$this->json($snapshot);
            $id=$this->add('bookings',$b);
            $this->add('payments',['booking_id'=>$id,'amount'=>$b['total'],'currency'=>'IDR','method'=>'manual','status'=>'unpaid','created_at'=>$this->now(),'reference'=>'PAY-'.strtoupper(bin2hex(random_bytes(8)))]);
            $this->audit('booking.held','bookings',$id,null,$b);
            return $this->detail($id);
        });
    }
    private function lock(int $id): array {
        $b=$this->bookingAccess($id);
        $p=$this->db->query('SELECT * FROM providers WHERE id=? FOR UPDATE',[$b['provider_id']])->getRowArray();
        $b=$this->db->query('SELECT * FROM bookings WHERE id=? FOR UPDATE',[$id])->getRowArray();
        return [$b,$p];
    }
    private function revalidate(array $b,array $p): void {
        if($p['status']!=='verified') $this->fail('Penyedia sedang tidak aktif.',409);
        if($b['hold_until'] && strtotime($b['hold_until'].' UTC')<time()) $this->fail('Waktu checkout telah habis.',409);
        $tz=new \DateTimeZone($p['timezone']);
        if($b['kind']==='clinic') {
            $date=(new \DateTimeImmutable($b['start_at'],new \DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d');
            $found=false; foreach($this->slots((int)$p['id'],['date'=>$date,'doctor_id'=>$b['doctor_id'],'service_id'=>$b['service_id'],'exclude'=>$b['id']]) as $s) if($s['start_at']===$b['start_at'] && $s['available']>0) $found=true;
            if(!$found) $this->fail('Jadwal berubah atau kapasitas tidak tersedia.',409);
        } else {
            $k=$this->row('kennels',(int)$b['kennel_id']); if(!$k['active']) $this->fail('Kandang dinonaktifkan.',409);
            for($t=strtotime($b['start_at']);$t<strtotime($b['end_at']);$t+=86400) if($this->occupied('kennel_id',(int)$k['id'],gmdate('Y-m-d H:i:s',$t),gmdate('Y-m-d H:i:s',$t+86400),(int)$b['id'])>=(int)$k['capacity']-(int)$k['blocked_units']) $this->fail('Kapasitas kandang berubah.',409);
        }
    }
    public function transition(int $id,array $d): array {
        $this->required($d,['status']);
        return $this->transaction(function() use($id,$d) {
            [$b,$p]=$this->lock($id); $to=$d['status']; $old=$b['status'];
            $customer=(int)$b['customer_id']===(int)$this->actor['id'];
            if($customer) { if(!in_array($to,['submitted','cancelled'])) $this->fail('Tindakan tidak diizinkan untuk customer.',403); }
            else { $m=$this->membership((int)$b['provider_id']); if($m['role']==='doctor' && !in_array($to,['in_progress','completed'])) $this->fail('Tindakan memerlukan staf atau manager.',403); }
            if($to==='submitted') { if($old!=='draft') $this->fail('Booking sudah dikirim.',409); $this->revalidate($b,$p); $to=$p['auto_confirm']?'awaiting_payment':'pending_confirmation'; }
            else {
                $map=['draft'=>['cancelled'],'pending_confirmation'=>['awaiting_payment','rejected','cancelled'],'awaiting_payment'=>['cancelled'],'confirmed'=>['checked_in','cancelled','no_show'],'checked_in'=>$b['kind']==='hotel'?['checked_out']:['in_progress'],'in_progress'=>['completed']];
                if(!in_array($to,$map[$old]??[])) $this->fail('Perubahan status tidak valid.',409);
                if(in_array($to,['cancelled','rejected'])) $this->required($d,['reason']);
                if($customer && $old==='confirmed' && strtotime($b['start_at'].' UTC')-time()<24*3600) $this->fail('Pembatalan mandiri ditutup 24 jam sebelum layanan. Hubungi penyedia.',409);
                if($to==='no_show' && strtotime($b['start_at'].' UTC')+1800>time()) $this->fail('No-show hanya dapat dicatat 30 menit setelah jadwal.');
                if($to==='awaiting_payment') $this->revalidate($b,$p);
                if(in_array($to,['checked_in','checked_out'])) $this->required($d,['note']);
            }
            $update=['status'=>$to,'updated_at'=>$this->now()];
            if(in_array($to,['cancelled','rejected'])) $update['hold_until']=null;
            $this->change('bookings',$id,$update);
            if(!empty($d['note'])) $this->add('boarding_updates',['booking_id'=>$id,'author_id'=>$this->actor['id'],'type'=>$to,'note'=>$this->text($d['note']),'created_at'=>$this->now()]);
            $this->audit('booking.'.$to,'bookings',$id,['status'=>$old],['status'=>$to,'reason'=>$d['reason']??null,'note'=>$d['note']??null]);
            $this->notify((int)$b['customer_id'],'Status pemesanan diperbarui',$b['code'].' · '.str_replace('_',' ',$to),'/bookings/'.$id);
            foreach($this->db->table('provider_members')->where('provider_id',$b['provider_id'])->get()->getResultArray() as $member) {
                if((int)$member['user_id']===(int)$this->actor['id']) continue;
                if($member['role']==='doctor') {$assigned=$b['doctor_id']?$this->row('doctors',(int)$b['doctor_id']):null;if(!$assigned || (int)$assigned['user_id']!==(int)$member['user_id']) continue;}
                $this->notify((int)$member['user_id'],'Pembaruan layanan '.$b['code'],str_replace('_',' ',$to),'/bookings/'.$id);
            }
            if($to==='cancelled') {
                $payment=$this->db->table('payments')->where('booking_id',$id)->get()->getRowArray();
                if($payment['status']==='paid') $this->notify((int)$b['customer_id'],'Pembayaran menunggu peninjauan refund','Pemesanan dibatalkan. Penyedia akan meninjau pengembalian dana sesuai kebijakan.','/bookings/'.$id);
            }
            return $this->detail($id);
        });
    }
    public function listing(array $q=[]): array {
        $this->expire();
        $b=$this->db->table('bookings b')->select('b.*,p.name AS provider_name,p.image AS provider_image,pet.name AS pet_name,pet.species,pet.image AS pet_image,u.name AS customer_name,pay.status AS payment_status,pay.id AS payment_id')->join('providers p','p.id=b.provider_id')->join('pets pet','pet.id=b.pet_id')->join('users u','u.id=b.customer_id')->join('payments pay','pay.booking_id=b.id');
        if($this->actor['role']==='customer') $b->where('b.customer_id',$this->actor['id']);
        elseif(!$this->admin()) {
            $ids=array_column($this->db->table('provider_members')->where('user_id',$this->actor['id'])->get()->getResultArray(),'provider_id'); $b->whereIn('b.provider_id',$ids?:[0]);
            if($this->actor['role']==='doctor') $b->whereIn('b.doctor_id',array_column($this->db->table('doctors')->where('user_id',$this->actor['id'])->get()->getResultArray(),'id')?:[0]);
        }
        foreach(['kind','status','provider_id'] as $k) if(!empty($q[$k])) $b->where('b.'.$k,$q[$k]);
        $from = !empty($q['from']) ? $this->date($q['from']) : null;
        $to = !empty($q['to']) ? $this->date($q['to']) : null;
        if ($from) $b->where('b.start_at >=', (new \DateTimeImmutable($from))->modify('-1 day')->format('Y-m-d 00:00:00'));
        if ($to) $b->where('b.start_at <=', (new \DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d 23:59:59'));
        $bookings = array_map(fn($x)=>$this->decode($x),$b->orderBy('b.start_at','DESC')->orderBy('b.id','DESC')->get()->getResultArray());
        if (!$from && !$to) return $bookings;
        return array_values(array_filter($bookings, static function (array $booking) use ($from, $to): bool {
            $date = self::localDate($booking, $booking['start_at']);
            return (!$from || $date >= $from) && (!$to || $date <= $to);
        }));
    }
    public static function localDate(array $booking, string $utc): string {
        $timezone = new \DateTimeZone($booking['snapshot']['timezone'] ?? 'Asia/Jakarta');
        return (new \DateTimeImmutable($utc, new \DateTimeZone('UTC')))->setTimezone($timezone)->format('Y-m-d');
    }
    public function detail(int $id): array {
        $b=$this->decode($this->bookingAccess($id));
        $b['pet']=$this->row('pets',(int)$b['pet_id']); $b['provider']=$this->decode($this->row('providers',(int)$b['provider_id']));
        if ($b['doctor_id'] && empty($b['snapshot']['doctor'])) {
            $b['snapshot']['doctor'] = $this->row('doctors', (int) $b['doctor_id'])['name'];
        }
        $b['payment']=$this->db->table('payments')->where('booking_id',$id)->get()->getRowArray();
        $b['updates']=$this->db->query('SELECT bu.*,u.name AS author FROM boarding_updates bu JOIN users u ON u.id=bu.author_id WHERE booking_id=? ORDER BY id DESC',[$id])->getResultArray();
        $b['history']=array_map(fn($x)=>$this->decode($x),$this->db->table('audit_logs')->select('action,before_data,after_data,created_at')->where(['entity_type'=>'bookings','entity_id'=>$id])->orderBy('id','DESC')->get()->getResultArray());
        $b['refunds']=$this->db->table('refunds')->where('payment_id',$b['payment']['id'])->get()->getResultArray();
        $b['review']=$this->db->table('reviews')->where('booking_id',$id)->get()->getRowArray();
        $b['extra_charges']=$this->db->table('extra_charges')->where('booking_id',$id)->get()->getResultArray();
        $b['payment_mode']=getenv('PAYMENT_MODE')?:'manual';
        return $b;
    }
    public function pay(int $id,array $d,bool $simulation=false): array {
        $base=$this->row('payments',$id); $booking=$this->bookingAccess((int)$base['booking_id']);
        if($simulation) { if(getenv('PAYMENT_MODE')!=='simulation') $this->fail('Pembayaran simulasi dinonaktifkan.',403); if((int)$booking['customer_id']!==(int)$this->actor['id']) $this->fail('Bukan pembayaran Anda.',403); }
        else { $m=$this->membership((int)$booking['provider_id']); if($m['role']==='doctor') $this->fail('Dokter tidak dapat mencatat pembayaran.',403); $this->required($d,['receipt']); }
        return $this->settle($id, $simulation?'SIM-'.bin2hex(random_bytes(12)):'MAN-'.bin2hex(random_bytes(12)),(int)$base['amount'], $simulation?'simulation':'manual',$d);
    }
    public function settle(int $id,string $event,int $amount,string $method,array $payload): array {
        return $this->transaction(function() use($id,$event,$amount,$method,$payload) {
            $pay=$this->row('payments',$id); $b=$this->row('bookings',(int)$pay['booking_id']);
            $p=$this->db->query('SELECT * FROM providers WHERE id=? FOR UPDATE',[$b['provider_id']])->getRowArray();
            $b=$this->db->query('SELECT * FROM bookings WHERE id=? FOR UPDATE',[$b['id']])->getRowArray();
            $pay=$this->db->query('SELECT * FROM payments WHERE id=? FOR UPDATE',[$id])->getRowArray();
            $seen=$this->db->table('payment_events')->where('event_id',$event)->get()->getRowArray();
            if($seen) { if((int)$seen['payment_id']!==$id) $this->fail('Referensi event sudah digunakan.',409); return ['duplicate'=>true,'status'=>$pay['status']]; }
            if((int)$pay['amount']!==$amount) $this->fail('Nominal pembayaran tidak sesuai.',409);
            if(in_array($pay['status'],['paid','partially_refunded','refunded'])) return ['duplicate'=>true,'status'=>$pay['status']];
            if($method!=='gateway') {
                if($b['status']!=='awaiting_payment') $this->fail('Booking belum siap dibayar.',409);
                $this->revalidate($b,$p);
            }
            $this->add('payment_events',['event_id'=>$event,'payment_id'=>$id,'payload'=>$this->json($payload),'created_at'=>$this->now()]);
            $this->change('payments',$id,['status'=>'paid','method'=>$method,'paid_at'=>$this->now()]);
            $requiresReview=in_array($b['status'],['cancelled','rejected','expired']);
            if(!$requiresReview) {
                try { $this->revalidate($b,$p); }
                catch(\DomainException) { $requiresReview=true; }
            }
            if(!$requiresReview) {
                $this->change('bookings',(int)$b['id'],['status'=>'confirmed','hold_until'=>null,'updated_at'=>$this->now()]);
                $this->audit('booking.confirmed','bookings',(int)$b['id'],['status'=>$b['status']],['status'=>'confirmed','payment_id'=>$id]);
            }
            else $this->audit('payment.requires_review','payments',$id,null,['reason'=>'Pembayaran diterima setelah booking tidak tersedia. Refund harus ditinjau.']);
            $this->audit('payment.paid','payments',$id,null,['amount'=>$amount,'method'=>$method,'event'=>$event]);
            $this->notify((int)$b['customer_id'],'Pembayaran diterima',$b['code'].($requiresReview?' · perlu peninjauan penyedia':' · pemesanan terkonfirmasi'),'/bookings/'.$b['id']);
            return ['status'=>'paid','requires_review'=>$requiresReview];
        });
    }
    public function refund(int $id,array $d): array {
        $this->required($d,['amount','reason']);
        $pay=$this->row('payments',$id); $b=$this->bookingAccess((int)$pay['booking_id']); $this->membership((int)$b['provider_id'],true);
        return $this->transaction(function() use($id,$d,$b) {
            $this->db->query('SELECT id FROM providers WHERE id=? FOR UPDATE',[$b['provider_id']]);
            $pay=$this->db->query('SELECT * FROM payments WHERE id=? FOR UPDATE',[$id])->getRowArray();
            $amount=(int)$d['amount']; if($amount<=0 || !is_numeric($d['amount']) || $amount!=$d['amount'] || $amount>(int)$pay['amount']-(int)$pay['refunded_amount'] || !in_array($pay['status'],['paid','partially_refunded'])) $this->fail('Nominal refund tidak valid.');
            if($pay['method']==='gateway') $this->fail('Refund gateway harus diproses pada gateway lalu direkonsiliasi oleh operator. Integrasi gateway belum dipilih.',409);
            $this->add('refunds',['payment_id'=>$id,'amount'=>$amount,'reason'=>$this->text($d['reason']),'status'=>'processed','actor_id'=>$this->actor['id'],'created_at'=>$this->now()]);
            $refunded=(int)$pay['refunded_amount']+$amount;
            $this->change('payments',$id,['refunded_amount'=>$refunded,'status'=>$refunded===(int)$pay['amount']?'refunded':'partially_refunded']);
            $this->audit('payment.refunded','payments',$id,null,['amount'=>$amount,'reason'=>$d['reason']]);
            $this->notify((int)$b['customer_id'],'Refund diproses','Refund '.$b['code'].' sebesar Rp '.number_format($amount,0,',','.'),'/bookings/'.$b['id']);
            return $this->row('payments',$id);
        });
    }
    public function gatewayEvent(array $d): array {
        $this->required($d,['payment_id','event_id','amount','status']);
        if(!is_numeric($d['amount']) || (int)$d['amount']!=$d['amount'] || strlen($d['event_id'])>150) $this->fail('Event pembayaran tidak valid.');
        if($d['status']==='paid') return $this->settle((int)$d['payment_id'],$d['event_id'],(int)$d['amount'],'gateway',$d);
        if(!in_array($d['status'],['pending','failed','expired'])) $this->fail('Status event pembayaran tidak valid.');
        return $this->transaction(function() use($d) {
            $payment=$this->row('payments',(int)$d['payment_id']);$b=$this->row('bookings',(int)$payment['booking_id']);
            $this->db->query('SELECT id FROM providers WHERE id=? FOR UPDATE',[$b['provider_id']]);
            $b=$this->db->query('SELECT * FROM bookings WHERE id=? FOR UPDATE',[$b['id']])->getRowArray();
            $payment=$this->db->query('SELECT * FROM payments WHERE id=? FOR UPDATE',[$payment['id']])->getRowArray();
            $seen=$this->db->table('payment_events')->where('event_id',$d['event_id'])->get()->getRowArray();
            if($seen) {if((int)$seen['payment_id']!==(int)$payment['id']) $this->fail('ID event digunakan pembayaran lain.',409);return ['duplicate'=>true,'status'=>$payment['status']];}
            if((int)$payment['amount']!==(int)$d['amount']) $this->fail('Nominal tidak sesuai.',409);
            $this->add('payment_events',['event_id'=>$d['event_id'],'payment_id'=>$payment['id'],'payload'=>$this->json($d),'created_at'=>$this->now()]);
            if(!in_array($payment['status'],['paid','refunded','partially_refunded'])) {
                $this->change('payments',(int)$payment['id'],['status'=>$d['status'],'method'=>'gateway']);
                if($d['status']==='expired' && in_array($b['status'],['draft','pending_confirmation','awaiting_payment'])) $this->change('bookings',(int)$b['id'],['status'=>'expired','updated_at'=>$this->now()]);
                $this->audit('payment.'.$d['status'],'payments',(int)$payment['id'],['status'=>$payment['status']],['status'=>$d['status']]);
            }
            return ['status'=>$this->row('payments',(int)$payment['id'])['status']];
        });
    }
    public function reschedule(int $id,array $d): array {
        $this->required($d,['date','start_at','doctor_id','reason']);
        return $this->transaction(function() use($id,$d) {
            [$b,$p]=$this->lock($id);
            if($b['kind']!=='clinic' || !in_array($b['status'],['confirmed','awaiting_payment'])) $this->fail('Booking tidak dapat dijadwal ulang.');
            if(strtotime($b['start_at'].' UTC')-time()<86400) $this->fail('Penjadwalan ulang minimal 24 jam sebelum layanan.');
            $slot=null; foreach($this->slots((int)$p['id'],array_merge($d,['service_id'=>$b['service_id'],'exclude'=>$id])) as $s) if($s['start_at']===$d['start_at'] && $s['available']>0) $slot=$s;
            if(!$slot) $this->fail('Slot baru tidak tersedia.',409);
            $snapshot = json_decode($b['snapshot'], true, 512, JSON_THROW_ON_ERROR);
            $snapshot['doctor'] = $slot['doctor_name'];
            $snapshot['timezone'] = $slot['timezone'];
            $this->change('bookings',$id,['start_at'=>$slot['start_at'],'end_at'=>$slot['end_at'],'doctor_id'=>$slot['doctor_id'],'snapshot'=>$this->json($snapshot),'updated_at'=>$this->now()]);
            $this->audit('booking.rescheduled','bookings',$id,['start_at'=>$b['start_at']],['start_at'=>$slot['start_at'],'reason'=>$d['reason']]);
            $this->notify((int)$b['customer_id'],'Jadwal konsultasi berubah',$b['code'].' · periksa jadwal terbaru.','/bookings/'.$id);
            return $this->detail($id);
        });
    }
}
