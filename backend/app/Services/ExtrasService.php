<?php
namespace App\Services;
class ExtrasService extends Store {
    public function charge(int $booking,array $d): array {
        $b=$this->bookingAccess($booking);$m=$this->membership((int)$b['provider_id']);
        if($m['role']==='doctor' || $b['kind']!=='hotel' || !in_array($b['status'],['checked_in','checked_out'])) $this->fail('Biaya tambahan hanya untuk masa penitipan aktif/selesai.',403);
        $this->required($d,['amount','reason']);if(!is_numeric($d['amount']) || (int)$d['amount']!=$d['amount'] || (int)$d['amount']<1 || (int)$d['amount']>100000000) $this->fail('Nominal biaya tidak valid.');
        $id=$this->add('extra_charges',['booking_id'=>$booking,'author_id'=>$this->actor['id'],'amount'=>$d['amount'],'reason'=>$this->text($d['reason']),'created_at'=>$this->now()]);
        $this->audit('charge.proposed','extra_charges',$id,null,$d);$this->notify((int)$b['customer_id'],'Persetujuan biaya tambahan',$b['code'].' · '.$d['reason'],'/bookings/'.$booking);
        return $this->row('extra_charges',$id);
    }
    public function update(int $id,array $d): array {
        $this->required($d,['status']);$c=$this->row('extra_charges',$id);$b=$this->bookingAccess((int)$c['booking_id']);
        return $this->transaction(function() use($c,$b,$id,$d) {
            $current=$this->db->query('SELECT * FROM extra_charges WHERE id=? FOR UPDATE',[$id])->getRowArray();$to=$d['status'];
            if(in_array($to,['accepted','rejected'])) {if((int)$b['customer_id']!==(int)$this->actor['id'] || $current['status']!=='proposed') $this->fail('Biaya ini tidak dapat ditanggapi.',403);}
            elseif($to==='paid') {$m=$this->membership((int)$b['provider_id']);if($m['role']==='doctor' || $current['status']!=='accepted') $this->fail('Persetujuan pemilik diperlukan sebelum pencatatan pembayaran.',403);$this->required($d,['receipt']);}
            else $this->fail('Status biaya tidak valid.');
            $update=['status'=>$to];if($to==='accepted')$update['accepted_at']=$this->now();if($to==='paid')$update['paid_at']=$this->now();$this->change('extra_charges',$id,$update);
            $this->audit('charge.'.$to,'extra_charges',$id,$current,$update+['receipt'=>$d['receipt']??null]);return $this->row('extra_charges',$id);
        });
    }
}
