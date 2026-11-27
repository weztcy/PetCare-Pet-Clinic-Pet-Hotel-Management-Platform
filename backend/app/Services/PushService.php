<?php
namespace App\Services;
class PushService extends Store
{
    private function request(string $url,array $data,array $headers): array {
        $context=stream_context_create(['http'=>['method'=>'POST','header'=>implode("\r\n",$headers),'content'=>$this->json($data),'timeout'=>15,'ignore_errors'=>true]]);
        $body=file_get_contents($url,false,$context);$status=$http_response_header[0]??'';
        if(!str_contains($status,'200')) throw new \RuntimeException('Push HTTP delivery failed: '.$status);
        return json_decode($body,true,512,JSON_THROW_ON_ERROR);
    }
    private function accessToken(array $account): string {
        $b64=fn($x)=>rtrim(strtr(base64_encode($x),'+/','-_'),'=');
        $header=$b64($this->json(['alg'=>'RS256','typ'=>'JWT']));$claims=$b64($this->json(['iss'=>$account['client_email'],'scope'=>'https://www.googleapis.com/auth/firebase.messaging','aud'=>'https://oauth2.googleapis.com/token','iat'=>time(),'exp'=>time()+3600]));
        openssl_sign($header.'.'.$claims,$sig,$account['private_key'],'SHA256');$jwt=$header.'.'.$claims.'.'.$b64($sig);
        $body=http_build_query(['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$jwt]);
        $context=stream_context_create(['http'=>['method'=>'POST','header'=>'Content-Type: application/x-www-form-urlencoded','content'=>$body,'timeout'=>15,'ignore_errors'=>true]]);
        $r=json_decode(file_get_contents('https://oauth2.googleapis.com/token',false,$context),true);
        return $r['access_token']??throw new \RuntimeException('Firebase OAuth failed');
    }
    public function deliver(): void {
        $path=getenv('FCM_SERVICE_ACCOUNT');$project=getenv('FCM_PROJECT_ID');$access=null;
        foreach($this->db->query("SELECT o.*,n.user_id,n.title,n.body,n.link,u.preferences FROM outbox o JOIN notifications n ON n.id=o.notification_id JOIN users u ON u.id=n.user_id WHERE o.status='pending' AND o.attempts<3 ORDER BY o.id LIMIT 20")->getResultArray() as $job) {
            $tokens=$this->db->table('device_tokens')->where('user_id',$job['user_id'])->get()->getResultArray();
            if(!$project || !$path || !is_file($path) || !$tokens || !(json_decode($job['preferences']??'{}',true)['push']??false)) { $this->change('outbox',(int)$job['id'],['status'=>'skipped','updated_at'=>$this->now()]);continue; }
            try {
                $access??=$this->accessToken(json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR));
                foreach($tokens as $t) $this->request('https://fcm.googleapis.com/v1/projects/'.rawurlencode($project).'/messages:send',['message'=>['token'=>$t['token'],'notification'=>['title'=>$job['title'],'body'=>$job['body']],'data'=>['path'=>$job['link']]]],['Authorization: Bearer '.$access,'Content-Type: application/json']);
                $this->change('outbox',(int)$job['id'],['status'=>'sent','attempts'=>(int)$job['attempts']+1,'updated_at'=>$this->now()]);
            } catch(\Throwable $e) { $attempt=(int)$job['attempts']+1;$this->change('outbox',(int)$job['id'],['attempts'=>$attempt,'status'=>$attempt>=3?'failed':'pending','last_error'=>substr($e->getMessage(),0,500),'updated_at'=>$this->now()]);log_message('error','PetCare push failed for outbox {id}',['id'=>$job['id']]); }
        }
    }
}
