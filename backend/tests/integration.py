"""End-to-end HTTP checks against a running LOCAL demo. Uses only Python standard library.
Creates isolated QA accounts/provider; never point this script at production.
Run: python backend/tests/integration.py
"""
import concurrent.futures, datetime as dt, hashlib, hmac, json, os, re, time, uuid
from urllib.request import Request, urlopen
from urllib.error import HTTPError

BASE=os.getenv('PETCARE_TEST_URL','http://127.0.0.1:8180/api/')
MAIL=os.getenv('PETCARE_MAIL_URL','http://127.0.0.1:8125')
SECRET=os.getenv('PAYMENT_WEBHOOK_SECRET','local-demo-webhook-change-before-deploy')
run=uuid.uuid4().hex[:9]
results=[]

def request(path,method='GET',data=None,token=None,headers=None):
    raw=json.dumps(data,separators=(',',':')).encode() if data is not None else None
    h={'Content-Type':'application/json',**(headers or {})}
    if token: h['Authorization']='Bearer '+token
    try:
        with urlopen(Request(BASE+path,data=raw,method=method,headers=h),timeout=25) as r: return r.status,json.load(r).get('data')
    except HTTPError as e:
        try: body=json.load(e)
        except Exception: body={}
        return e.code,body.get('error',body)

def ok(name,condition,detail=''):
    results.append({'test':name,'passed':bool(condition),'detail':str(detail) if not condition else ''})
    print(('PASS ' if condition else 'FAIL ')+name+((' '+str(detail)) if not condition else ''),flush=True)
    if not condition: raise AssertionError(name+' '+str(detail))

def call(path,method='GET',data=None,token=None):
    status,body=request(path,method,data,token)
    if status!=200: raise AssertionError((path,status,body))
    return body

def login(email): return call('auth/login','POST',{'email':email,'password':'PetCare2026!'})['token']

def upload_file(token,pet_id,filename,content):
    boundary='PetCareBoundary'+uuid.uuid4().hex
    body=(f'--{boundary}\r\nContent-Disposition: form-data; name="pet_id"\r\n\r\n{pet_id}\r\n--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="{filename}"\r\nContent-Type: application/octet-stream\r\n\r\n').encode()+content+f'\r\n--{boundary}--\r\n'.encode()
    try:
        with urlopen(Request(BASE+'files',data=body,method='POST',headers={'Authorization':'Bearer '+token,'Content-Type':'multipart/form-data; boundary='+boundary}),timeout=25) as r:return r.status,json.load(r)['data']
    except HTTPError as e:return e.code,json.load(e)

def verify_email(email):
    for _ in range(10):
        messages=json.load(urlopen(MAIL+'/api/v1/messages'))['messages']
        for m in messages:
            if any(a['Address'].lower()==email.lower() for a in m['To']):
                msg=json.load(urlopen(MAIL+'/api/v1/message/'+m['ID']))
                match=re.search(r'token=([a-f0-9]{64})',msg.get('Text',''))
                if match:
                    call('auth/consume','POST',{'kind':'verify','token':match.group(1)})
                    return
        time.sleep(.3)
    raise AssertionError('Verification email not found: '+email)

def new_customer(label):
    email=f'qa-{run}-{label}@petcare.test'
    r=call('auth/register','POST',{'name':'QA '+label,'email':email,'phone':'081234567890','password':'PetCare2026!'})
    verify_email(email)
    token=login(email)
    pet=call('pets','POST',{'name':'QA Momo '+label,'species':'Kucing','breed':'British Shorthair','birth_date':'2023-01-01','sex':'female','weight':4.5},token)
    return token,pet

def main():
    ok('Health and MySQL connectivity',call('health')['database']=='ok')
    ok('Anonymous access denied',request('pets')[0]==401)
    a,pet_a=new_customer('A');b,pet_b=new_customer('B');manager,_=new_customer('Manager')
    admin=login('admin@petcare.test');doctor=login('doctor@petcare.test');staff=login('staff@petcare.test')
    ok('Registration and verification delivered by email',call('me',token=a)['verified_at'] is not None)
    ok('Customer cannot read another pet',request('pets/'+str(pet_b['id']),token=a)[0]==403)
    ok('Invalid weight rejected',request('pets','POST',{'name':'Bad','species':'Kucing','breed':'Persia','birth_date':'2023-01-01','sex':'female','weight':-1},a)[0]==422)
    import base64
    png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=')
    status,file=upload_file(a,pet_a['id'],'qa-vaccine.png',png)
    ok('Private document upload validates real MIME',status==200,file)
    ok('Executable disguised as image rejected',upload_file(a,pet_a['id'],'bad.png',b'<?php echo "no"; ?>')[0]==422)
    ok('Cannot upload to another customer pet',upload_file(a,pet_b['id'],'other.png',png)[0]==403)
    try:
        with urlopen(Request(BASE+'files/'+str(file['id']),headers={'Authorization':'Bearer '+a}),timeout=20) as response: downloaded=response.read()
        ok('Owner can download private document',downloaded==png)
    except HTTPError as e:ok('Owner can download private document',False,e.code)
    ok('Other customer cannot download private document',request('files/'+str(file['id']),token=b)[0]==403)
    p=call('providers','POST',{'name':'QA Integration '+run,'type':'both','city':'Jakarta','address':'QA Local Test','phone':'021123456','timezone':'Asia/Jakarta','auto_confirm':1,'policy':'24 jam pembatalan; satu hewan per kandang.'},manager)
    ok('Pending providers hidden',not any(x['id']==p['id'] for x in call('providers')))
    call('admin/providers/'+str(p['id']),'PATCH',{'status':'verified','reason':'Isolated local integration tests'},admin)
    ok('Verified provider is discoverable',any(x['id']==p['id'] for x in call('providers')))
    svc=call(f'manage/{p["id"]}/services','POST',{'name':'QA Consultation','price':150000,'duration':30,'active':1},manager)
    call(f'manage/{p["id"]}/staff','POST',{'name':'QA Doctor','email':'doctor@petcare.test','role':'doctor'},manager)
    doctor_user=call('me',token=doctor)
    doc=call(f'manage/{p["id"]}/doctors','POST',{'name':'QA Assigned Doctor','specialization':'General','user_id':doctor_user['id'],'active':1},manager)
    start=(dt.datetime.now(dt.timezone(dt.timedelta(hours=7)))+dt.timedelta(days=50)).date()
    for weekday in range(7): call(f'manage/{p["id"]}/schedules','POST',{'doctor_id':doc['id'],'weekday':weekday,'start_time':'09:00','end_time':'12:00','slot_duration':30,'capacity':1,'active':1},manager)
    kennel=call(f'manage/{p["id"]}/kennels','POST',{'name':'QA Last Room','species':'Kucing','capacity':1,'price':100000,'active':1},manager)
    slot=call(f'providers/{p["id"]}/slots?date={start}&doctor_id={doc["id"]}&service_id={svc["id"]}')[0]
    def clinic(token,pet,chosen=slot,date=start):return request('bookings','POST',{'kind':'clinic','provider_id':p['id'],'pet_id':pet['id'],'doctor_id':doc['id'],'service_id':svc['id'],'date':str(date),'start_at':chosen['start_at'],'idempotency_key':uuid.uuid4().hex},token)
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        futures=[pool.submit(clinic,a,pet_a),pool.submit(clinic,b,pet_b)]
        responses=[f.result() for f in futures]
    ok('Concurrent final doctor slot: exactly one succeeds',sorted(r[0] for r in responses)==[200,409],responses)
    index=0 if responses[0][0]==200 else 1;winner=responses[index][1];winner_token=[a,b][index]
    attacker_token=[a,b][1-index];attacker_pet=[pet_a,pet_b][1-index]
    bypass=request('bookings','POST',{'kind':'clinic','provider_id':p['id'],'pet_id':attacker_pet['id'],'doctor_id':doc['id'],'service_id':svc['id'],'date':str(start),'start_at':slot['start_at'],'exclude':winner['id'],'idempotency_key':uuid.uuid4().hex},attacker_token)
    ok('Client cannot bypass slot capacity with exclude parameter',bypass[0]==409,bypass)
    ok('Cross-provider staff denied booking detail',request('bookings/'+str(winner['id']),token=staff)[0]==403)
    ok('Cross-provider catalog mutation denied',request(f'manage/{p["id"]}/services/{svc["id"]}','PATCH',svc,login('provider@petcare.test'))[0]==403)
    call('bookings/'+str(winner['id'])+'/status','POST',{'status':'submitted'},winner_token)
    def hotel(token,pet,checkin=start,checkout=start+dt.timedelta(days=3)):return request('bookings','POST',{'kind':'hotel','provider_id':p['id'],'pet_id':pet['id'],'kennel_id':kennel['id'],'check_in':str(checkin),'check_out':str(checkout),'emergency_contact':'QA 08123456','idempotency_key':uuid.uuid4().hex},token)
    with concurrent.futures.ThreadPoolExecutor(2) as pool:
        futures=[pool.submit(hotel,a,pet_a),pool.submit(hotel,b,pet_b)]
        responses=[f.result() for f in futures]
    ok('Concurrent final hotel unit: exactly one succeeds',sorted(r[0] for r in responses)==[200,409],responses)
    hotel_win=next(r[1] for r in responses if r[0]==200)
    bypass=request('bookings','POST',{'kind':'hotel','provider_id':p['id'],'pet_id':pet_a['id'],'kennel_id':kennel['id'],'check_in':str(start),'check_out':str(start+dt.timedelta(days=3)),'emergency_contact':'QA contact','exclude':hotel_win['id'],'idempotency_key':uuid.uuid4().hex},a)
    ok('Client cannot bypass nightly capacity with exclude parameter',bypass[0]==409,bypass)
    ok('Hotel nightly total calculated on server',int(float(hotel_win['total']))==300000)
    ok('Check-out date frees next night',hotel(a,pet_a,start+dt.timedelta(days=3),start+dt.timedelta(days=4))[0]==200)
    ok('Invalid hotel date range rejected',hotel(a,pet_a,start,start)[0]==422)
    payment=winner['payment'];event='QA-EVENT-'+run
    payload={'payment_id':payment['id'],'event_id':event,'amount':150000,'status':'paid'}
    def webhook(event_payload,valid=True):
        stamp=str(int(time.time()));raw=json.dumps(event_payload,separators=(',',':')).encode();sig=hmac.new(SECRET.encode(),stamp.encode()+b'.'+raw,hashlib.sha256).hexdigest()
        return request('webhooks/payment','POST',event_payload,headers={'X-PetCare-Timestamp':stamp,'X-PetCare-Signature':sig if valid else 'bad'})
    ok('Invalid webhook signature rejected',webhook(payload,False)[0]==401)
    response=webhook(payload);ok('Signed webhook works without customer browser',response[0]==200,response)
    repeat=webhook(payload);ok('Duplicate webhook is idempotent',repeat[0]==200 and repeat[1]['duplicate'])
    paid=call('bookings/'+str(winner['id']),token=winner_token)
    ok('Webhook confirms booking and records paid status',paid['status']=='confirmed' and paid['payment']['status']=='paid')
    call('bookings/'+str(winner['id'])+'/status','POST',{'status':'cancelled','reason':'QA cancellation after payment'},winner_token)
    ok('Cancellation retains paid transaction for refund review',call('bookings/'+str(winner['id']),token=winner_token)['payment']['status']=='paid')
    ok('Gateway refund requires selected gateway adapter',request('payments/'+str(payment['id'])+'/refund','POST',{'amount':150000,'reason':'QA gateway refund'},manager)[0]==409)
    code,refund_booking=clinic(winner_token,[pet_a,pet_b][index]);ok('Released slot can be booked again',code==200)
    call('bookings/'+str(refund_booking['id'])+'/status','POST',{'status':'submitted'},winner_token)
    call('payments/'+str(refund_booking['payment']['id'])+'/simulate','POST',{},winner_token)
    call('bookings/'+str(refund_booking['id'])+'/status','POST',{'status':'cancelled','reason':'QA simulation refund'},winner_token)
    payment=refund_booking['payment']
    refund=call('payments/'+str(payment['id'])+'/refund','POST',{'amount':150000,'reason':'QA full refund'},manager)
    ok('Full refund recorded once',refund['status']=='refunded')
    ok('Double refund rejected',request('payments/'+str(payment['id'])+'/refund','POST',{'amount':1,'reason':'QA duplicate'},manager)[0]==422)
    nextdate=start+dt.timedelta(days=5);slots=call(f'providers/{p["id"]}/slots?date={nextdate}&doctor_id={doc["id"]}&service_id={svc["id"]}')
    status,held=clinic(a,pet_a,slots[0],nextdate);ok('Checkout hold created',status==200)
    call(f'manage/{p["id"]}/schedule_exceptions','POST',{'doctor_id':doc['id'],'date':str(nextdate),'reason':'QA provider closes checkout schedule'},manager)
    ok('Closed schedule revalidated at submit',request(f'bookings/{held["id"]}/status','POST',{'status':'submitted'},a)[0]==409)
    future=start+dt.timedelta(days=7);s2=call(f'providers/{p["id"]}/slots?date={future}&doctor_id={doc["id"]}&service_id={svc["id"]}')[0]
    status,visit=clinic(a,pet_a,s2,future);ok('New clinical visit created',status==200)
    call(f'bookings/{visit["id"]}/status','POST',{'status':'submitted'},a)
    call(f'payments/{visit["payment"]["id"]}/simulate','POST',{},a)
    call(f'bookings/{visit["id"]}/status','POST',{'status':'checked_in','note':'QA arrival, condition stable'},manager)
    med={'booking_id':visit['id'],'complaint':'QA checkup','findings':'Stable','diagnosis':'Healthy','treatment':'Examination','instructions':'Routine care','visibility':'published'}
    ok('Customer cannot write professional medical record',request('medical-records','POST',med,a)[0]==403)
    record=call('medical-records','POST',med,doctor)
    revision=call('medical-records','POST',{**med,'diagnosis':'Healthy, addendum','revision_of':record['id']},doctor)
    ok('Medical correction creates immutable addendum',revision['revision_of']==record['id'])
    call('medical-records','POST',{**med,'diagnosis':'Internal-only note','visibility':'internal'},doctor)
    history=call('pets/'+str(pet_a['id']),token=a)
    ok('Customer sees published records, not internal notes',len(history['records'])==2 and all(r['visibility']=='published' for r in history['records']))
    vaccine=call('vaccinations','POST',{'booking_id':visit['id'],'vaccine_name':'QA Vaccine','administered_at':str(dt.date.today()),'next_due_at':str(dt.date.today()+dt.timedelta(days=5))},doctor)
    ok('Vaccine stores author and next due date',vaccine['author_id']==doctor_user['id'])
    ok('Ordinary admin cannot edit super admin settings',request('admin/settings','PATCH',{'hold_minutes':10},admin)[0]==403)
    note=call('notifications',token=a);ok('Transactional notification delivered in-app',len(note)>0)
    call('notifications/read','POST',{},a);ok('Notifications can be marked read',all(n['read_at'] for n in call('notifications',token=a)))
    report=call('dashboard?provider_id='+str(p['id']),token=manager);ok('Provider report scoped to membership',all(int(x['provider_id'])==int(p['id']) for x in report['bookings']))
    ok('Audit log available to admin only',request('admin/audit',token=a)[0]==403 and len(call('admin/audit',token=admin))>0)
    ok('Invalid password reset token rejected',request('auth/consume','POST',{'kind':'reset','token':'invalid','password':'PetCare2026!'})[0]==422)
    ok('Customer cannot edit provider configuration',request(f'manage/{p["id"]}/services/{svc["id"]}','PATCH',svc,a)[0]==403)
    call(f'bookings/{visit["id"]}/status','POST',{'status':'in_progress'},doctor)
    call(f'bookings/{visit["id"]}/status','POST',{'status':'completed'},doctor)
    review=call(f'bookings/{visit["id"]}/review','POST',{'rating':5,'comment':'QA verified visit review'},a)
    ok('Only completed customer visit can be reviewed',review['message']=='Ulasan disimpan.')
    ok('Duplicate review rejected',request(f'bookings/{visit["id"]}/review','POST',{'rating':5,'comment':'Duplicate'},a)[0]==409)
    call(f'bookings/{visit["id"]}/review','POST',{'reply':'Thank you for the QA visit'},manager)
    addon=call(f'manage/{p["id"]}/addons','POST',{'name':'QA Grooming','price':25000,'active':1},manager)
    hotel_date=start+dt.timedelta(days=20)
    status,stay=request('bookings','POST',{'kind':'hotel','provider_id':p['id'],'pet_id':pet_a['id'],'kennel_id':kennel['id'],'check_in':str(hotel_date),'check_out':str(hotel_date+dt.timedelta(days=2)),'emergency_contact':'QA contact','addon_ids':[addon['id']],'idempotency_key':'qa-addon-'+run},a)
    ok('Hotel add-on price snapshotted into total',status==200 and int(float(stay['total']))==225000,stay)
    repeated=call('bookings','POST',{'kind':'hotel','provider_id':p['id'],'pet_id':pet_a['id'],'idempotency_key':'qa-addon-'+run},a)
    ok('Booking retries use idempotency key',repeated['id']==stay['id'])
    call(f'bookings/{stay["id"]}/status','POST',{'status':'submitted'},a)
    call(f'payments/{stay["payment"]["id"]}/simulate','POST',{},a)
    call(f'bookings/{stay["id"]}/status','POST',{'status':'checked_in','note':'Arrival: healthy; carrier and food received'},manager)
    call(f'bookings/{stay["id"]}/updates','POST',{'type':'daily','note':'Eating and playing well'},manager)
    charge=call(f'bookings/{stay["id"]}/charges','POST',{'amount':50000,'reason':'QA approved extra playtime'},manager)
    ok('Extra charge cannot be paid before customer consent',request(f'charges/{charge["id"]}','PATCH',{'status':'paid','receipt':'QA'},manager)[0]==403)
    ok('Other customer cannot approve extra charge',request(f'charges/{charge["id"]}','PATCH',{'status':'accepted'},b)[0]==403)
    call(f'charges/{charge["id"]}','PATCH',{'status':'accepted'},a)
    call(f'charges/{charge["id"]}','PATCH',{'status':'paid','receipt':'QA receipt'},manager)
    call(f'bookings/{stay["id"]}/status','POST',{'status':'checked_out','note':'Picked up; healthy; belongings returned'},manager)
    stay=call(f'bookings/{stay["id"]}',token=a)
    ok('Hotel check-in, updates, charges and check-out persist',stay['status']=='checked_out' and len(stay['updates'])==3 and stay['extra_charges'][0]['status']=='paid')
    # Model gateway failure/expiry and late settlement using isolated checkout holds.
    gatewaydate=start+dt.timedelta(days=15)
    slot3=call(f'providers/{p["id"]}/slots?date={gatewaydate}&doctor_id={doc["id"]}&service_id={svc["id"]}')[0]
    _,gb=clinic(a,pet_a,slot3,gatewaydate)
    event_payload={'payment_id':gb['payment']['id'],'event_id':'QA-FAIL-'+run,'amount':150000,'status':'failed'}
    ok('Signed failed gateway event recorded',webhook(event_payload)[1]['status']=='failed')
    event_payload.update(event_id='QA-EXPIRE-'+run,status='expired')
    ok('Gateway expiry releases booking',webhook(event_payload)[0]==200 and call(f'bookings/{gb["id"]}',token=a)['status']=='expired')
    event_payload.update(event_id='QA-LATE-'+run,status='paid')
    late=webhook(event_payload)
    ok('Late payment is retained for review without rebooking capacity',late[0]==200 and late[1]['requires_review'] and call(f'bookings/{gb["id"]}',token=a)['status']=='expired')
    # Keep QA records/audit, hide isolated test providers from customer directory.
    for qa in call('my-providers',token=admin):
        if qa['name'].startswith('QA Integration '): call('admin/providers/'+str(qa['id']),'PATCH',{'status':'suspended','reason':'Completed isolated local QA; retain audit history'},admin)
    print(f'\n{len(results)} checks passed. Isolated QA provider #{p["id"]}.')

if __name__=='__main__':
    try: main()
    finally:
        from pathlib import Path
        out=Path(__file__).resolve().parent/'results'
        out.mkdir(exist_ok=True)
        (out/'integration.json').write_text(json.dumps({'run':run,'results':results},indent=2),encoding='utf-8')
