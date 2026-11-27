<?php
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\Store;
class Reminders extends BaseCommand
{
    protected $group='PetCare'; protected $name='petcare:reminders'; protected $description='Expire holds, enqueue reminders and deliver configured Firebase push.';
    public function run(array $params) {
        $s=new Store();(new \App\Services\BookingService())->expire();
        $days=(int)$s->config('reminder_days',7);$until=gmdate('Y-m-d',time()+$days*86400);
        foreach($s->db->query('SELECT v.*,p.owner_id,p.name,u.preferences FROM vaccinations v JOIN pets p ON p.id=v.pet_id JOIN users u ON u.id=p.owner_id WHERE v.next_due_at BETWEEN UTC_DATE() AND ? AND p.archived=0',[$until])->getResultArray() as $v) { if((json_decode($v['preferences']??'{}',true)['reminders']??true)===false) continue;$s->notify((int)$v['owner_id'],'Pengingat vaksin '.$v['name'],$v['vaccine_name'].' dijadwalkan '.$v['next_due_at'].'. Hubungi dokter untuk konfirmasi.','/pets/'.$v['pet_id'],'vaccine-'.$v['id'].'-'.$v['next_due_at']); }
        foreach($s->db->query("SELECT * FROM bookings WHERE status='confirmed' AND start_at BETWEEN UTC_TIMESTAMP() AND DATE_ADD(UTC_TIMESTAMP(),INTERVAL 24 HOUR)")->getResultArray() as $b) $s->notify((int)$b['customer_id'],'Layananmu segera dimulai',$b['code'].' akan dimulai dalam 24 jam.','/bookings/'.$b['id'],'booking-reminder-'.$b['id'].'-'.$b['start_at']);
        (new \App\Services\PushService())->deliver();
        file_put_contents(WRITEPATH.'cache/worker-heartbeat',(string)time());
        CLI::write('PetCare worker healthy · '.gmdate('c'),'green');
    }
}
