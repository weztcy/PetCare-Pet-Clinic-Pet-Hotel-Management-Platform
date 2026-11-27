<?php
namespace App\Controllers;
use App\Services\{Store,AuthService,CatalogService,BookingService,ClinicalService,OperationsService,FileService};
class Api extends BaseController
{
    public function dispatch(string $path='') {
        $method=strtoupper($this->request->getMethod());$path=trim($path,'/');$d=[];
        try {
            if(str_contains($this->request->getHeaderLine('Content-Type'),'application/json')) $d=$this->request->getJSON(true)??[];
            else $d=$this->request->getPost();
            if(!is_array($d)) throw new \DomainException('Payload tidak valid.',422);
            $q=$this->request->getGet();$auth=new AuthService();$actor=null;
            $token=preg_replace('/^Bearer\s+/i','',$this->request->getHeaderLine('Authorization'));
            if($token) $actor=$auth->authenticate($token);
            $auth->actor=$actor;$s=new Store($actor);$catalog=new CatalogService($actor);$book=new BookingService($actor);$clinical=new ClinicalService($actor);$ops=new OperationsService($actor);
            if($path==='health' && $method==='GET') { $s->db->query('SELECT 1'); return $this->response->setJSON(['data'=>['status'=>'ok','service'=>'PetCare API','database'=>'ok','time'=>gmdate('c')]]); }
            if(str_starts_with($path,'auth/') && $method==='POST') {
                $key='petcare-auth-'.hash('sha256',$this->request->getIPAddress().'|'.($d['email']??''));
                if(!service('throttler')->check($key,20,60)) $s->fail('Terlalu banyak percobaan. Coba lagi dalam satu menit.',429);
            }
            $result=null;$matched=true;
            if($path==='auth/login' && $method==='POST') $result=$auth->login($d);
            elseif($path==='auth/register' && $method==='POST') $result=$auth->register($d);
            elseif($path==='auth/forgot' && $method==='POST') $result=$auth->requestReset($d);
            elseif($path==='auth/consume' && $method==='POST') $result=$auth->consume($d);
            elseif($path==='providers' && $method==='GET') $result=$catalog->providers($q);
            elseif(preg_match('#^providers/(\d+)$#',$path,$m) && $method==='GET') $result=$catalog->detail((int)$m[1]);
            elseif(preg_match('#^providers/(\d+)/(slots|availability)$#',$path,$m) && $method==='GET') { $p=$s->row('providers',(int)$m[1]);if($p['status']!=='verified') $s->membership((int)$p['id']);$result=$m[2]==='slots'?$book->slots((int)$m[1],$q):$book->availability((int)$m[1],$q); }
            elseif($path==='content' && $method==='GET') $result=['banner'=>$s->config('banner'),'privacy'=>$s->config('privacy'),'terms'=>$s->config('terms'),'help'=>$s->config('help'),'categories'=>$s->config('categories')];
            elseif($path==='webhooks/payment' && $method==='POST') {
                $stamp=$this->request->getHeaderLine('X-PetCare-Timestamp');$sig=$this->request->getHeaderLine('X-PetCare-Signature');$secret=getenv('PAYMENT_WEBHOOK_SECRET');
                if(!$secret || !ctype_digit($stamp) || abs(time()-(int)$stamp)>300 || !hash_equals(hash_hmac('sha256',$stamp.'.'.$this->request->getBody(),$secret),$sig)) $s->fail('Tanda tangan webhook tidak valid.',401);
                $s->required($d,['payment_id','event_id','amount','status']);
                $result=$book->gatewayEvent($d);
            }
            else {
                if(!$actor) $s->fail('Silakan masuk terlebih dahulu.',401);
                if($path==='me' && $method==='GET') $result=$actor;
                elseif($path==='me' && $method==='PATCH') $result=$auth->profile($d);
                elseif($path==='auth/logout' && $method==='POST') { $s->db->table('tokens')->where('token_hash',hash('sha256',$token))->delete();$result=['message'=>'Berhasil keluar.']; }
                elseif($path==='auth/verify' && $method==='POST') { $auth->sendAction((int)$actor['id'],'verify');$result=['message'=>'Tautan verifikasi dikirim ke email.']; }
                elseif($path==='pets' && $method==='GET') $result=$catalog->pets();
                elseif($path==='pets' && $method==='POST') $result=$catalog->savePet($d);
                elseif(preg_match('#^pets/(\d+)$#',$path,$m) && $method==='PATCH') $result=$catalog->savePet($d,(int)$m[1]);
                elseif(preg_match('#^pets/(\d+)$#',$path,$m) && $method==='GET') $result=$clinical->history((int)$m[1]);
                elseif($path==='bookings' && $method==='GET') $result=$book->listing($q);
                elseif($path==='bookings' && $method==='POST') $result=$book->create($d);
                elseif(preg_match('#^bookings/(\d+)$#',$path,$m) && $method==='GET') $result=$book->detail((int)$m[1]);
                elseif(preg_match('#^bookings/(\d+)/status$#',$path,$m) && $method==='POST') $result=$book->transition((int)$m[1],$d);
                elseif(preg_match('#^bookings/(\d+)/reschedule$#',$path,$m) && $method==='POST') $result=$book->reschedule((int)$m[1],$d);
                elseif(preg_match('#^bookings/(\d+)/updates$#',$path,$m) && $method==='POST') $result=$clinical->boarding((int)$m[1],$d);
                elseif(preg_match('#^bookings/(\d+)/review$#',$path,$m) && $method==='POST') $result=$ops->review((int)$m[1],$d);
                elseif(preg_match('#^payments/(\d+)/(simulate|record|refund)$#',$path,$m) && $method==='POST') $result=$m[2]==='refund'?$book->refund((int)$m[1],$d):$book->pay((int)$m[1],$d,$m[2]==='simulate');
                elseif($path==='medical-records' && $method==='POST') $result=$clinical->record($d);
                elseif($path==='vaccinations' && $method==='POST') $result=$clinical->record($d,true);
                elseif($path==='dashboard' && $method==='GET') $result=$ops->dashboard($q);
                elseif($path==='my-providers' && $method==='GET') $result=$catalog->myProviders();
                elseif($path==='providers' && $method==='POST') $result=$catalog->saveProvider($d,null);
                elseif(preg_match('#^providers/(\d+)$#',$path,$m) && $method==='PATCH') $result=$catalog->saveProvider($d,(int)$m[1]);
                elseif(preg_match('#^manage/(\d+)/(services|doctors|schedules|schedule_exceptions|kennels|addons)(?:/(\d+))?$#',$path,$m) && in_array($method,['POST','PATCH'])) $result=$catalog->saveResource($m[2],(int)$m[1],$d,isset($m[3])?(int)$m[3]:null);
                elseif(preg_match('#^bookings/(\d+)/charges$#',$path,$m) && $method==='POST') $result=(new \App\Services\ExtrasService($actor))->charge((int)$m[1],$d);
                elseif(preg_match('#^charges/(\d+)$#',$path,$m) && $method==='PATCH') $result=(new \App\Services\ExtrasService($actor))->update((int)$m[1],$d);
                elseif(preg_match('#^manage/(\d+)/staff$#',$path,$m) && in_array($method,['POST','GET'])) $result=$ops->staff((int)$m[1],$method==='POST'?$d:null);
                elseif($path==='notifications' && $method==='GET') $result=$s->db->table('notifications')->where('user_id',$actor['id'])->orderBy('id','DESC')->get(100)->getResultArray();
                elseif($path==='notifications/read' && $method==='POST') { $b=$s->db->table('notifications')->where('user_id',$actor['id']);if(!empty($d['id'])) $b->where('id',$d['id']);$b->update(['read_at'=>$s->now()]);$result=['message'=>'Notifikasi ditandai dibaca.']; }
                elseif($path==='devices' && $method==='POST') { $s->required($d,['token']);$s->db->table('device_tokens')->where(['user_id'=>$actor['id'],'token'=>$d['token']])->delete();$s->add('device_tokens',['user_id'=>$actor['id'],'token'=>$s->text($d['token'],512),'created_at'=>$s->now()]);$result=['message'=>'Perangkat terdaftar.']; }
                elseif($path==='files' && $method==='POST') $result=(new FileService($actor))->upload($this->request->getFile('file'),$d);
                elseif($path==='files' && $method==='GET') { $s->membership((int)($q['provider_id']??0));$result=$s->db->table('files')->select('id,filename,mime,size,created_at')->where('provider_id',$q['provider_id'])->get()->getResultArray(); }
                elseif(preg_match('#^files/(\d+)$#',$path,$m) && $method==='GET') { $f=(new FileService($actor))->access((int)$m[1]);return $this->response->download(WRITEPATH.'uploads/'.$f['storage_key'],null)->setFileName($f['filename']); }
                elseif($path==='admin/users' && $method==='GET') $result=$ops->users();
                elseif(preg_match('#^admin/users/(\d+)$#',$path,$m) && $method==='PATCH') $result=$ops->userStatus((int)$m[1],$d);
                elseif(preg_match('#^admin/providers/(\d+)$#',$path,$m) && $method==='PATCH') $result=$ops->verifyProvider((int)$m[1],$d);
                elseif($path==='admin/audit' && $method==='GET') { $s->role(['admin','super_admin']);$b=$s->db->table('audit_logs a')->select('a.*,u.name AS actor')->join('users u','u.id=a.actor_id','left');if(!empty($q['q'])) $b->like('a.action',$q['q']);$result=array_map(fn($x)=>$s->decode($x),$b->orderBy('a.created_at','DESC')->orderBy('a.id','DESC')->get()->getResultArray()); }
                elseif($path==='admin/settings' && in_array($method,['GET','PATCH'])) $result=$ops->settings($method==='PATCH'?$d:null);
                elseif($path==='tickets' && in_array($method,['GET','POST'])) $result=$ops->tickets($method==='POST'?$d:null);
                elseif(preg_match('#^tickets/(\d+)$#',$path,$m) && $method==='PATCH') $result=$ops->tickets($d,(int)$m[1]);
                elseif($path==='account/export' && $method==='GET') { $s->role(['customer']);$pets=$catalog->pets();$histories=[];foreach($pets as $p) $histories[]=$clinical->history((int)$p['id']);$result=['account'=>$actor,'pets'=>$histories,'bookings'=>$book->listing()]; }
                else $matched=false;
            }
            if(!$matched) $s->fail('Endpoint tidak ditemukan.',404);
            return $this->response->setHeader('Cache-Control','no-store')->setJSON(['data'=>$result]);
        } catch(\DomainException $e) { return $this->response->setStatusCode(in_array($e->getCode(),[400,401,403,404,409,422,429])?$e->getCode():422)->setJSON(['error'=>['message'=>$e->getMessage()]]); }
        catch(\Throwable $e) { log_message('error','PetCare API {method} {path}: {error}',['method'=>$method,'path'=>$path,'error'=>$e->__toString()]);return $this->response->setStatusCode(500)->setJSON(['error'=>['message'=>'Terjadi kesalahan server. Silakan coba lagi.']]); }
    }
}
