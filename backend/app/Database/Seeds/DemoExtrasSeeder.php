<?php
namespace App\Database\Seeds;
use CodeIgniter\Database\Seeder;
class DemoExtrasSeeder extends Seeder {
    public function run() {
        foreach($this->db->table('providers')->whereIn('type',['hotel','both'])->notLike('name','QA Integration')->get()->getResultArray() as $p) {
            if($this->db->table('addons')->where('provider_id',$p['id'])->countAllResults()) continue;
            foreach([['Grooming sebelum pulang',85000],['Makanan khusus',45000],['Waktu bermain ekstra',35000]] as [$name,$price]) $this->db->table('addons')->insert(['provider_id'=>$p['id'],'name'=>$name,'price'=>$price,'description'=>'Tambahan satu kali selama masa penitipan.','active'=>1]);
        }
    }
}
