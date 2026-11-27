<?php
namespace App\Database\Seeds;
use CodeIgniter\Database\Seeder;
use App\Services\Store;
class DemoSeeder extends Seeder
{
    public function run() {
        if($this->db->table('users')->countAllResults()>0) { echo "Demo data already present; seeding skipped.\n";return; }
        $s=new Store();$hash=password_hash('PetCare2026!',PASSWORD_DEFAULT);$now=$s->now();
        $user=function($name,$email,$role='customer') use($s,$hash,$now) { return $s->add('users',['name'=>$name,'email'=>$email,'phone'=>'0812'.str_pad((string)random_int(10000000,99999999),8,'0'),'password_hash'=>$hash,'role'=>$role,'status'=>'active','verified_at'=>$now,'address'=>'Jl. Cendana No. 12, Jakarta Selatan','preferences'=>'{"in_app":true,"push":false,"reminders":true}','created_at'=>$now]); };
        $nabila=$user('Nabila Putri','customer@petcare.test');$admin=$user('Aditya Pratama','admin@petcare.test','admin');$super=$user('Super Administrator','superadmin@petcare.test','super_admin');
        $names=['Raka Pradana','Citra Lestari','Dimas Saputra','Ayu Maharani','Fajar Nugroho','Dewi Anggraini','Bima Prakoso','Salsa Amalia','Rizky Ramadhan','Intan Permata','Arief Hidayat','Putri Anindya','Farhan Hakim','Nadia Safira','Reza Firmansyah','Maya Kartika','Gilang Purnama','Anisa Rahma','Yoga Setiawan','Tiara Kusuma','Iqbal Maulana','Vina Oktavia','Andi Wijaya','Laras Wulandari','Kevin Santoso','Dinda Amelia','Bagas Wicaksono','Rani Puspita','Hafiz Abdullah','Shinta Dewanti','Ilham Fauzi','Yasmin Azzahra','Rio Mahendra','Alia Zahra','Daffa Alfarizi','Nisa Khairunnisa'];
        $customers=[$nabila];foreach($names as $i=>$n) $customers[]=$user($n,'customer'.($i+2).'@petcare.test');
        $pets=[];$species=['Kucing','Anjing','Kucing','Kelinci'];$breeds=['British Shorthair','Golden Retriever','Persia','Holland Lop'];$petnames=['Momo','Milo','Luna','Oyen','Chiko','Bella','Coco','Leo','Mochi','Snowy','Max','Cleo','Boba','Oreo','Kiki','Simba','Ruby','Poppy','Nala','Bunny'];
        foreach($customers as $i=>$owner) for($j=0;$j<($i===0?3:2);$j++) {
            $k=$i===0?$j:($i+$j)%4;$name=$i===0?$petnames[$j]:$petnames[($i*2+$j)%count($petnames)];
            $id=$s->add('pets',['owner_id'=>$owner,'name'=>$name,'species'=>$species[$k],'breed'=>$breeds[$k],'birth_date'=>date('Y-m-d',strtotime('-'.(12+($i+$j)%48).' months')),'sex'=>$j%2?'male':'female','weight'=>$k===1?22.5:4.2+$j/2,'image'=>'/assets/'.($k===1?'dog':($k===3?'rabbit':'cat'.($j%3+1))).'.jpg','allergies'=>$j===0?'Sensitif terhadap makanan laut':'Tidak ada alergi yang diketahui','conditions'=>'Sehat, aktif, dan nafsu makan baik','medications'=>'Tidak ada','notes'=>'Menyukai camilan dan perhatian. Gunakan carrier saat bepergian.','created_at'=>$now,'updated_at'=>$now]);
            $pets[$owner][]=$id;
        }
        $providerNames=['Pawfect Veterinary Clinic','The Cat House Hotel','Petwell Animal Care','Happy Tails Pet Resort','Klinik Hewan Sahabat','Whiskers Pet Hotel','Paws & Claws Care','Cozy Paws Boarding','Jakarta Animal Hospital','Bunny & Friends Stay','Bloom Vet Clinic','Little Paws Pet Care'];
        $cities=['Jakarta Selatan','Jakarta Selatan','Bandung','Tangerang','Jakarta Barat','Bekasi','Depok','Bogor','Jakarta Pusat','Bandung','Tangerang','Jakarta Selatan'];
        $providerIds=[];$doctorIds=[];$serviceIds=[];$kennelIds=[];$managerIds=[];$doctorUsers=[];
        foreach($providerNames as $i=>$name) {
            $type=$i%2===0?'clinic':'hotel';if($i===11) $type='both';
            $p=$s->add('providers',['name'=>$name,'type'=>$type,'city'=>$cities[$i],'address'=>'Jl. '.['Kemang Raya','Cipete Raya','Dago','Gading Serpong','Kebon Jeruk','Galaxy','Margonda','Pajajaran','Menteng','Setiabudi','Alam Sutera','Ampera'][$i].' No. '.(12+$i*3).', '.$cities[$i],'phone'=>'021-7788'.(1000+$i),'description'=>$type==='clinic'?'Perawatan sepenuh hati untuk sahabat kecil Anda. Tim dokter berpengalaman, pemeriksaan menyeluruh, dan fasilitas yang nyaman untuk setiap kunjungan.':'Rumah kedua yang hangat dan nyaman. Ruang bermain, staf penyayang, serta kabar harian untuk memastikan Anda bepergian dengan tenang.','image'=>'/assets/'.($type==='clinic'?'clinic':'hotel').'.jpg','facilities'=>$s->json($type==='clinic'?['Dokter berpengalaman','Laboratorium','Ruang tunggu nyaman','Parkir']:['Ruangan ber-AC','CCTV 24 jam','Area bermain','Update harian']),'hours'=>$type==='clinic'?'Senin–Minggu · 08.00–18.00':'Check-in 14.00 · Check-out 12.00','policy'=>'Pembatalan gratis hingga 24 jam sebelum layanan. Satu hewan per kandang. Pembayaran penuh sebelum kedatangan. Refund ditinjau dan dicatat oleh penyedia.','status'=>$i===10?'pending':'verified','auto_confirm'=>$i===4?0:1,'rating'=>0,'created_at'=>$now]);
            $providerIds[]=$p;
            $manager=$user($i===0?'Sarah Prameswari':'Manager '.$name,$i===0?'provider@petcare.test':'provider'.($i+1).'@petcare.test','provider');$managerIds[$p]=$manager;
            $s->add('provider_members',['provider_id'=>$p,'user_id'=>$manager,'role'=>'manager']);
            $staff=$user('Staf '.$name,$i===0?'staff@petcare.test':'staff'.($i+1).'@petcare.test','staff');$s->add('provider_members',['provider_id'=>$p,'user_id'=>$staff,'role'=>'staff']);
            if(in_array($type,['clinic','both'])) {
                foreach(['Konsultasi Umum','Vaksinasi & Pemeriksaan','Pemeriksaan Kulit','Dental Care'] as $j=>$sn) $serviceIds[$p][]=$s->add('services',['provider_id'=>$p,'name'=>$sn,'description'=>['Pemeriksaan kondisi dan konsultasi kesehatan hewan.','Pemeriksaan sebelum vaksinasi dan konsultasi jadwal vaksin.','Pemeriksaan alergi, kulit, dan bulu.','Pemeriksaan kebersihan gigi dan mulut.'][$j],'duration'=>30,'price'=>[150000,250000,200000,350000][$j]+$i*5000,'requirements'=>'Bawa buku vaksin dan riwayat kesehatan.','active'=>1]);
                for($j=0;$j<2;$j++) {
                    $dn=['drh. Amelia Putri','drh. Budi Santoso','drh. Citra Wulandari','drh. Danu Pratama'][($i+$j)%4];
                    $du=$user($dn,$i===0&&$j===0?'doctor@petcare.test':'doctor'.$p.'-'.$j.'@petcare.test','doctor');$doctorUsers[$p][]=$du;
                    $s->add('provider_members',['provider_id'=>$p,'user_id'=>$du,'role'=>'doctor']);
                    $did=$s->add('doctors',['provider_id'=>$p,'user_id'=>$du,'name'=>$dn,'specialization'=>$j===0?'Hewan kecil & penyakit dalam':'Dermatologi & vaksinasi','bio'=>'Dokter hewan dengan pengalaman lebih dari 8 tahun. Mengutamakan kenyamanan hewan dan komunikasi yang jelas dengan pemilik.','image'=>'/assets/doctor.jpg','active'=>1]);$doctorIds[$p][]=$did;
                    for($day=0;$day<7;$day++) $s->add('schedules',['provider_id'=>$p,'doctor_id'=>$did,'weekday'=>$day,'start_time'=>'08:00:00','end_time'=>'18:00:00','slot_duration'=>30,'capacity'=>1,'active'=>1]);
                }
            }
            if(in_array($type,['hotel','both'])) foreach(['Cozy Cat Suite','Happy Dog Room','Bunny Garden'] as $j=>$room) $kennelIds[$p][]=$s->add('kennels',['provider_id'=>$p,'name'=>$room,'species'=>['Kucing','Anjing','Kelinci'][$j],'size'=>['M · 90 × 80 cm','L · 180 × 150 cm','M · 120 × 90 cm'][$j],'capacity'=>[8,6,4][$j],'blocked_units'=>0,'price'=>[125000,175000,95000][$j]+$i*3000,'facilities'=>'["AC","CCTV","Makan 2x sehari","Update foto"]','minimum_age_months'=>3,'requires_vaccine'=>0,'active'=>1]);
        }
        for($i=0;$i<180;$i++) {
            $owner=$customers[$i%count($customers)];if($i<18) $owner=$nabila;
            $petId=$pets[$owner][$i%count($pets[$owner])];$pet=$s->row('pets',$petId);$kind=$i%3===0?'hotel':'clinic';
            $possible=$kind==='clinic'?array_keys($doctorIds):array_keys($kennelIds);$p=$possible[$i%count($possible)];if($p===11) $p=$possible[0];
            $provider=$s->row('providers',$p);$offset=$i<18?($i-9):(($i%65)-45);
            $local=date('Y-m-d',strtotime(($offset>=0?'+':'').$offset.' days'));$hour=8+($i%9);$start=gmdate('Y-m-d H:i:s',strtotime($local.' '.$hour.':00:00 +0700'));$end=gmdate('Y-m-d H:i:s',strtotime($start.' UTC')+1800);
            $past=$offset<0;$status=$past?($i%13===0?'cancelled':($kind==='clinic'?'completed':'checked_out')):(['confirmed','confirmed','awaiting_payment','pending_confirmation','confirmed'][$i%5]);
            $b=['code'=>'PC-DEMO-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),'kind'=>$kind,'customer_id'=>$owner,'pet_id'=>$petId,'provider_id'=>$p,'start_at'=>$start,'end_at'=>$end,'status'=>$status,'hold_until'=>in_array($status,['awaiting_payment','pending_confirmation'])?gmdate('Y-m-d H:i:s',time()+86400):null,'notes'=>'Mohon ditangani dengan lembut. '.$pet['name'].' sedikit pemalu di tempat baru.','emergency_contact'=>'Nabila · 081234567890','idempotency_key'=>'seed-'.$i,'created_at'=>gmdate('Y-m-d H:i:s',time()-($i+1)*3600)];
            if($kind==='clinic') { $b['doctor_id']=$doctorIds[$p][$i%2];$b['service_id']=$serviceIds[$p][$i%4];$svc=$s->row('services',$b['service_id']);$total=(int)$svc['price'];$sn=$svc['name'];$qty=1;$author=$doctorUsers[$p][$i%2]; }
            else { $kn=null;foreach($kennelIds[$p] as $k) if($s->row('kennels',$k)['species']===$pet['species']) $kn=$k;if(!$kn) $kn=$kennelIds[$p][0];$b['kennel_id']=$kn;$k=$s->row('kennels',$kn);$b['start_at']=gmdate('Y-m-d H:i:s',strtotime($local.' 00:00:00 +0700'));$b['end_at']=gmdate('Y-m-d H:i:s',strtotime($b['start_at'].' UTC')+86400*2);$total=(int)$k['price']*2;$sn=$k['name'];$qty=2; }
            $b['total']=$total;$b['snapshot']=$s->json(['name'=>$sn,'unit_price'=>$total/$qty,'quantity'=>$qty,'policy'=>$provider['policy'],'timezone'=>'Asia/Jakarta','auto_confirm'=>true,'cancellation_hours'=>24,'refund_percent'=>100]);
            $bid=$s->add('bookings',$b);$paid=in_array($status,['completed','checked_out','confirmed']);
            $pay=$s->add('payments',['booking_id'=>$bid,'amount'=>$total,'currency'=>'IDR','method'=>$paid?'simulation':'manual','status'=>$paid?'paid':'unpaid','reference'=>'PAY-DEMO-'.$bid,'created_at'=>$b['created_at'],'paid_at'=>$paid?$b['created_at']:null]);
            $s->audit('booking.seeded','bookings',$bid,null,['status'=>$status]);
            if($kind==='clinic' && $status==='completed') {
                $s->add('medical_records',['pet_id'=>$petId,'booking_id'=>$bid,'provider_id'=>$p,'author_id'=>$author,'complaint'=>'Pemeriksaan kesehatan rutin dan konsultasi nutrisi.','findings'=>'Suhu 38.2°C, denyut jantung dan respirasi normal. Kondisi kulit dan bulu baik.','diagnosis'=>'Kondisi umum sehat. Perlu menjaga berat badan ideal.','treatment'=>'Pemeriksaan fisik menyeluruh dan edukasi nutrisi.','instructions'=>'Porsi makan teratur, air bersih selalu tersedia, dan aktivitas bermain harian.','follow_up'=>date('Y-m-d',strtotime('+30 days')),'visibility'=>'published','created_at'=>$b['created_at']]);
                if(($i%2===0 || $owner===$nabila) && !$s->db->table('vaccinations')->where('pet_id',$petId)->countAllResults()) $s->add('vaccinations',['pet_id'=>$petId,'booking_id'=>$bid,'provider_id'=>$p,'author_id'=>$author,'vaccine_name'=>$pet['species']==='Kucing'?'Feline Tricat':'Rabies','batch'=>'VAC-2026-'.(100+$i),'administered_at'=>date('Y-m-d',strtotime('-'.(30+$i).' days')),'next_due_at'=>date('Y-m-d',strtotime('+'.(3+$i%30).' days')),'created_at'=>$b['created_at']]);
                if($i%4===0) $s->add('reviews',['booking_id'=>$bid,'provider_id'=>$p,'customer_id'=>$owner,'rating'=>$i%5===0?4:5,'comment'=>'Dokternya ramah dan sabar. Penjelasan jelas, tempat bersih, dan hewan saya merasa nyaman. Terima kasih!','created_at'=>$b['created_at']]);
            }
            if($kind==='hotel' && $past && $status==='checked_out') $s->add('boarding_updates',['booking_id'=>$bid,'author_id'=>$managerIds[$p],'type'=>'daily','note'=>$pet['name'].' makan dengan lahap, bermain aktif, dan beristirahat dengan nyaman. Barang bawaan lengkap.','created_at'=>$b['created_at']]);
        }
        // One current boarding stay for operational demo.
        $stay=$this->db->table('bookings')->where(['kind'=>'hotel','customer_id'=>$nabila,'status'=>'confirmed'])->get()->getRowArray();if($stay) $s->change('bookings',(int)$stay['id'],['status'=>'checked_in']);
        $s->db->query("UPDATE providers p SET rating=COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.provider_id=p.id),0)");
        foreach(['hold_minutes'=>15,'reminder_days'=>7,'banner'=>'Teman terbaik untuk sahabat kecilmu.','privacy'=>'Data pribadi dan kesehatan hewan digunakan untuk layanan yang Anda pesan. Akses dibatasi berdasarkan peran dan hubungan layanan. Ajukan ekspor atau penghapusan akun melalui Bantuan; transaksi dan rekam profesional mengikuti kebijakan retensi.','terms'=>'Satu hewan per reservasi. Harga dan kebijakan disimpan saat pemesanan. Pembatalan mandiri paling lambat 24 jam sebelum layanan. Refund memerlukan peninjauan penyedia.','help'=>'Hubungi penyedia untuk keadaan mendesak. Buat tiket di menu Bantuan untuk kendala akun, transaksi, atau layanan.','categories'=>['Kucing','Anjing','Kelinci','Burung','Lainnya']] as $k=>$v) $s->add('settings',['name'=>$k,'value'=>$s->json($v)]);
        $s->notify($nabila,'Selamat datang di PetCare!','Semua kebutuhan sahabat kecilmu, kini dalam satu tempat.','/');
        $s->notify($nabila,'Waktunya cek jadwal vaksin','Lihat pengingat vaksin Momo dan konsultasikan jadwal berikutnya dengan dokter.','/health');
        $s->add('tickets',['user_id'=>$nabila,'subject'=>'Pertanyaan kebijakan penitipan','message'=>'Apakah saya dapat membawa makanan favorit Momo saat menginap?','status'=>'resolved','response'=>'Tentu. Beri label nama hewan dan jumlah porsi pada kemasan, lalu informasikan saat check-in.','created_at'=>$now]);
        echo "Demo seeded: ".$s->db->table('users')->countAllResults()." users, 12 providers, ".$s->db->table('pets')->countAllResults()." pets, 180 bookings.\n";
    }
}
