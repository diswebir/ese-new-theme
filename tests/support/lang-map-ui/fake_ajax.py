"""Fake admin-ajax for the language-map browser tests (#33).

Serves es_lm_list / save / row / check_queue / check / bulk / dismiss / import_preview /
import_apply with the response shapes of inc/LanguageMap/AjaxController.php over the
mockup's 26 sample rows. STATE controls latency ('delay', only for 'delay_actions' when set), failures ('fail': 'net' |
'nonce' | 'html', or 'fail_actions' to fail only some actions) and records 'calls', each list
request's q ('lists') and its (q, page) ('pages').
"""
import json, time, re, urllib.parse
from email.parser import BytesParser
from email.policy import default
B='http://ese-new-theme.test'
RAW=[
 [1,'page','صفحه اصلی','/','/en/','ok','/ar/','ok'],
 [2,'page','درباره ما','/about-us/','/en/about-us/','ok','/ar/about-us/','ok'],
 [3,'page','تماس با ما','/contact/','/en/contact-us/','ok','',''],
 [4,'page','فروشگاه محصولات','/shop/','/en/shop/','ok','/ar/shop/','301'],
 [5,'page','گواهینامه‌ها و استانداردها','/certificates/','','','',''],
 [6,'cat','چراغ‌های پارکی','/product-category/park-lights/','/en/product-category/park-lights/','ok','/ar/product-category/park-lights/','404'],
 [7,'cat','پایه چراغ','/product-category/lighting-poles/','','','',''],
 [8,'cat','پروژکتور LED','/product-category/led-floodlights/','/en/product-category/led-floodlights/','ok','/ar/product-category/led-floodlights/','ok'],
 [9,'cat','چراغ خیابانی','/product-category/street-lights/','/en/product-category/street-lights/','ok','/ar/product-category/street-lights/','unk'],
 [10,'cat','بولارد','/product-category/bollards/','/en/product-category/bollards/','unk','',''],
 [11,'product','چراغ پارکی مدل نگین','/product/negin-park-light/','/en/product/negin-park-light/','ok','/ar/product/negin-park-light/','ok'],
 [12,'product','چراغ پارکی مدل آوا','/product/ava-park-light/','/en/product/ava-park-light/','ok','',''],
 [13,'product','پایه چراغ تزئینی ۶ متری','/product/decorative-pole-6m/','','','/ar/product/decorative-pole-6m/','unk'],
 [14,'product','پایه چراغ خیابانی دوبازو ۹ متری','/product/double-arm-pole-9m/','/en/product/double-arm-pole-9m/','ok','/ar/product/double-arm-pole-9m/','ok'],
 [15,'product','پروژکتور LED ۲۰۰ وات','/product/led-flood-200w/','/en/product/led-floodlight-200w/','ok','/ar/product/led-flood-200w/','404'],
 [16,'product','چراغ خیابانی LED مدل آسمان ۱۵۰ وات','/product/aseman-street-150w/','/en/product/aseman-street-light/','301','',''],
 [17,'product','بولارد LED استیل','/product/steel-led-bollard/','','','',''],
 [18,'project','نورپردازی بوستان ناژوان','/projects/nazhvan-park/','/en/projects/nazhvan-park/','ok','/ar/projects/nazhvan-park/','unk'],
 [19,'project','روشنایی بلوار کشاورز','/projects/keshavarz-blvd/','','','',''],
 [20,'project','نورپردازی پل خواجو','/projects/khaju-bridge/','/en/projects/khaju-bridge/','ok','/ar/projects/khaju-bridge/','ok'],
 [21,'project','روشنایی میدان نقش جهان','/projects/naqsh-e-jahan-square/','/en/projects/naqsh-e-jahan-square/','ok','',''],
 [22,'post','راهنمای انتخاب IP چراغ خیابانی','/blog/ip-rating-guide/','/en/blog/ip-rating-guide/','ok','/ar/blog/ip-rating-guide/','ok'],
 [23,'post','مقایسه چراغ LED و سدیمی','/blog/led-vs-sodium/','','','',''],
 [24,'post','استاندارد ارتفاع پایه چراغ در معابر','/blog/pole-height-standard/','/en/blog/pole-height-standards/','404','',''],
 [25,'job','کارشناس فروش پروژه','/jobs/project-sales-expert/','','','',''],
 [26,'job','تکنسین برق صنعتی','/jobs/industrial-electrician/','','','',''],
]
SUG={3:{'ar':['/ar/contact/',.88]},5:{'en':['/en/certifications/',.81]},7:{'en':['/en/product-category/lighting-poles/',1],'ar':['/ar/product-category/lighting-poles/',1]},12:{'ar':['/ar/product/ava-garden-light/',.74]},13:{'en':['/en/product/decorative-lighting-pole-6m/',.86]},19:{'en':['/en/projects/keshavarz-boulevard/',.91]},21:{'ar':['/ar/projects/naqsh-e-jahan/',.83]},23:{'en':['/en/blog/led-vs-sodium-lamps/',.94],'ar':['/ar/blog/led-vs-sodium/',.97]}}
NOW=int(time.time())
H={'ok':('ok',200,''),'301':('redirect',301,B+'/en/store/'),'404':('broken',404,''),'unk':('unchecked',None,''),'':('unchecked',None,'')}
ROWS={}
for i,t,ti,fa,en,es,ar,as_ in RAW:
    r={'key':'p:%d'%(1200+i*7),'id':i,'type':t,'title':ti,'fa':B+fa}
    for l,u,s in (('en',en,es),('ar',ar,as_)):
        h,c,f=H[s]
        r[l]={'url':B+u if u else '','health':h,'code':c,'final':f,'checked':(NOW-3*3600) if s not in ('unk','') else 0}
    ROWS[r['key']]=r
STATE={'delay':0,'delay_actions':None,'fail':None,'fail_actions':None,'lastCheck':NOW-3*3600,'calls':[],'lists':[],'pages':[]}
def st(r):
    bad=any(r[l]['url'] and r[l]['health'] in('broken','redirect') for l in('en','ar'))
    miss=any(not r[l]['url'] for l in('en','ar'))
    unk=any(r[l]['url'] and r[l]['health']=='unchecked' for l in('en','ar'))
    return 'bad' if bad else 'miss' if miss else 'unk' if unk else 'ok'
def parse(req):
    ct=req.headers.get('content-type','')
    body=req.post_data_buffer or b''
    msg=BytesParser(policy=default).parsebytes(b'Content-Type: '+ct.encode()+b'\r\n\r\n'+body)
    out={}
    for part in msg.iter_parts():
        name=part.get_param('name',header='content-disposition')
        fn=part.get_filename()
        raw=part.get_payload(decode=True) or b''
        out[name]= raw if fn else raw.decode('utf-8')  # the browser sends UTF-8 without a charset
    return out
def lst(d):
    typ=d.get('type','all'); s=d.get('status','all'); q=d.get('q',''); per=int(d.get('per',10)); page=int(d.get('page',1))
    rows=list(ROWS.values())
    base=[r for r in rows if (not q or q in r['title'] or q in r['fa'])]
    tcounts={'all':len(base)}
    for r in base: tcounts[r['type']]=tcounts.get(r['type'],0)+1
    bt=[r for r in base if typ=='all' or r['type']==typ]
    sc={'all':len(bt),'ok':0,'miss':0,'bad':0,'unk':0}
    for r in bt: sc[st(r)]+=1
    f=[r for r in bt if s=='all' or st(r)==s]
    sk=d.get('sort',''); rev=d.get('dir')=='desc'
    if sk=='title': f.sort(key=lambda r:r['title'],reverse=rev)
    elif sk=='status': f.sort(key=lambda r:'bmuo'.index(st(r)[0]) if st(r)[0] in 'bmuo' else 9,reverse=rev)
    elif sk in('en','ar'): f.sort(key=lambda r:r[sk]['url'],reverse=rev)
    elif sk=='type': f.sort(key=lambda r:r['type'],reverse=rev)
    tot=len(f); pr=f[(page-1)*per:page*per]
    cov={'rows':len(rows)}
    for l in('en','ar'):
        c={'set':0,'ok':0,'unk':0,'bad':0}
        for r in rows:
            if r[l]['url']:
                c['set']+=1; h=r[l]['health']; c['ok' if h=='ok' else 'unk' if h=='unchecked' else 'bad']+=1
        cov[l]=c
    sug={}
    if d.get('sug')=='1':
        for r in pr:
            o=SUG.get(r['id'],{})
            for l,(u,p) in o.items():
                if not r[l]['url']: sug.setdefault(r['key'],{})[l]={'url':B+u,'score':p}
    clean=[{k:v for k,v in r.items() if k!='id'} for r in pr]
    return {'rows':clean,'total':tot,'counts':{'types':tcounts,'statuses':sc},'coverage':cov,'suggestions':sug,'lastCheck':STATE['lastCheck']}
def handle(req):
    d=parse(req); a=d.get('action'); STATE['calls'].append(a)
    if a=='es_lm_list': STATE['lists'].append(d.get('q',''))
    if a=='es_lm_list': STATE['pages'].append((d.get('q',''),int(d.get('page',1))))
    if STATE['fail'] and STATE['fail_actions'] and a not in STATE['fail_actions']: pass
    elif STATE['fail']=='net': return None
    if STATE['fail_actions'] and a not in STATE['fail_actions']: pass
    elif STATE['fail']=='nonce': return (403,{'success':False,'data':{'code':'bad_nonce','message':'نشست منقضی شده است؛ صفحه را دوباره بارگذاری کنید.'}})
    elif STATE['fail']=='html': return (500,'<html>Fatal error</html>')
    elif STATE['fail']=='msg': return (400,{'success':False,'data':{'code':'x','message':STATE.get('fail_msg') or 'خطا'}})
    if a=='es_lm_list': return (200,{'success':True,'data':lst(d)})
    if a=='es_lm_save':
        r=ROWS[d['key']]; l=d['lang']; prev=r[l]['url']; u=d['url']
        r[l]={'url':u,'health':'unchecked','code':None,'final':'','checked':0}
        return (200,{'success':True,'data':{'row':{'key':r['key'],'en':r['en'],'ar':r['ar']},'previous':prev}})
    if a=='es_lm_row':
        r=ROWS[d['key']]
        hl={'fa':r['fa']}
        for l in('en','ar'):
            if r[l]['url'] and r[l]['health']=='ok': hl[l]=r[l]['url']
        hist=[{'t':NOW-3600*4,'l':'en','code':200},{'t':NOW-3600*30,'l':'ar','code':404}]
        return (200,{'success':True,'data':{'key':r['key'],'type':r['type'],'id':r['id'],'modified':NOW-86400*3,'title':r['title'],'fa':r['fa'],'thumb':'','edit':B+'/wp-admin/post.php?post=1&action=edit','state':{'key':r['key'],'en':r['en'],'ar':r['ar']},'history':hist,'hreflang':hl}})
    if a=='es_lm_check_queue':
        jobs=[{'key':r['key'],'lang':l} for r in ROWS.values() for l in('en','ar') if r[l]['url']]
        return (200,{'success':True,'data':{'jobs':jobs}})
    if a=='es_lm_check':
        jobs=json.loads(d['jobs']); res=[]
        for j in jobs:
            r=ROWS[j['key']]; c=r[j['lang']]
            if c['health']=='unchecked': c.update(health='ok',code=200,checked=NOW)
            res.append({'key':j['key'],'lang':j['lang'],'health':c['health'],'code':c['code'],'final':c['final'],'checked':NOW})
        STATE['lastCheck']=NOW
        return (200,{'success':True,'data':{'results':res,'lastCheck':NOW}})
    if a=='es_lm_import_preview':
        rows=[{'state':'new','title':'تماس با ما','fa':B+'/contact/','lang':'ar','old':'','url':B+'/ar/contact/'},
              {'state':'chg','title':'فروشگاه محصولات','fa':B+'/shop/','lang':'ar','old':B+'/ar/shop/','url':B+'/ar/store/'},
              {'state':'bad','title':'بولارد','fa':B+'/product-category/bollards/','lang':'en','old':'','url':'https://other.com/en/x/','why':'دامنه باید ese-new-theme.test باشد.'},
              {'state':'same','title':'درباره ما','fa':B+'/about-us/','lang':'en','old':B+'/en/about-us/','url':B+'/en/about-us/'}]
        return (200,{'success':True,'data':{'token':'abc123','summary':{'new':1,'chg':1,'bad':1,'same':1},'rows':rows}})
    if a=='es_lm_import_apply': return (200,{'success':True,'data':{'applied':2,'rejected':1}})
    if a=='es_lm_bulk':
        if d.get('op')=='clear':
            keys=json.loads(d['keys']); prev={}
            for k in keys:
                prev[k]={l:ROWS[k][l]['url'] for l in('en','ar')}
                for l in('en','ar'): ROWS[k][l]={'url':'','health':'unchecked','code':None,'final':'','checked':0}
            return (200,{'success':True,'data':{'done':len(keys),'previous':prev,'rejected':[]}})
        items=json.loads(d['items']); out=[]
        for it in items:
            r=ROWS[it['key']]; r[it['lang']]={'url':it['url'],'health':'unchecked','code':None,'final':'','checked':0}; out.append({'key':r['key'],'en':r['en'],'ar':r['ar']})
        return (200,{'success':True,'data':{'done':len(items),'rows':out,'rejected':[]}})
    if a=='es_lm_dismiss': return (200,{'success':True,'data':{}})
    return (400,'0')
def install(page, b=None):
    import threading
    def route(rt):
        req=rt.request
        res=handle(req)
        act=STATE['calls'][-1] if STATE['calls'] else ''
        if STATE['delay'] and (not STATE['delay_actions'] or act in STATE['delay_actions']): time.sleep(STATE['delay'])
        if res is None: return rt.abort('failed')
        code,body=res
        rt.fulfill(status=code, content_type='application/json' if not isinstance(body,str) else 'text/html', body=json.dumps(body,ensure_ascii=False) if not isinstance(body,str) else body)
    page.route('**/admin-ajax.php', route)
