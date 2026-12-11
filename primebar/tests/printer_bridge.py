"""Test real loopback HTTP and authentication with a simulated printer driver."""
import importlib.util
import json
import pathlib
import threading
import urllib.request
import urllib.error
from http.server import ThreadingHTTPServer

p = pathlib.Path(__file__).resolve().parents[1] / 'impressora-local' / 'conector.py'
spec = importlib.util.spec_from_file_location('bridge', p)
b = importlib.util.module_from_spec(spec); spec.loader.exec_module(b)
class Fake:
    jobs = []
    approved = False
    def approve(self, printer, origin): return self.approved
    def printers(self): return {'printers': ['Térmica Bar', 'Térmica Boate'], 'default': 'Térmica Bar'}
    def print(self, job): self.jobs.append(job); return {'queued': True}
backend = Fake(); origin='https://lucascorrea.pro'; token='a'*64
server=ThreadingHTTPServer(('127.0.0.1',0),b.make_handler(origin,token,backend))
thread=threading.Thread(target=server.serve_forever,daemon=True);thread.start()
url=f'http://127.0.0.1:{server.server_port}'
def request(path, data=None, *, org=origin, key=token, method='POST', extra=None):
    headers={'Origin':org,'X-PrimeGest-Key':key,'Content-Type':'application/json',**(extra or {})}
    req=urllib.request.Request(url+path,data=None if data is None else json.dumps(data).encode(),headers=headers,method=method)
    try:
        with urllib.request.urlopen(req,timeout=3) as r:return r.status,r.headers,json.loads(r.read() or '{}')
    except urllib.error.HTTPError as r:return r.code,r.headers,json.loads(r.read() or '{}')
try:
    status, headers, body=request('/printers',method='OPTIONS',extra={'Access-Control-Request-Method':'POST','Access-Control-Request-Private-Network':'true'})
    assert status==204 and headers['Access-Control-Allow-Origin']==origin
    assert request('/printers',method='OPTIONS',org='https://outro.example',extra={'Access-Control-Request-Method':'POST'})[0]==403
    assert request('/printers',{},key='wrong')[0]==403
    assert request('/printers',{},org='https://outro.example')[0]==403
    assert request('/printers',{},extra={'Host':'outro.example'})[0]==403
    assert request('/printers',{})[2]['printers']==['Térmica Bar','Térmica Boate']
    assert request('/discover',{},key='')[2]=={'ok':True,'printers':['Térmica Bar','Térmica Boate'],'default':'Térmica Bar'}
    assert request('/discover',{},org='https://outro.example',key='')[0]==403
    assert request('/pair',{'printer':'Térmica Bar'},key='')[0]==403
    assert request('/pair',{'printer':'Térmica Bar'},org='https://outro.example',key='')[0]==403
    backend.approved=True
    assert request('/pair',{'printer':'inexistente'},key='')[0]==422
    assert request('/pair',{'printer':'Térmica Bar'},key='')[2]=={'ok':True,'key':token,'printer':'Térmica Bar'}
    assert request('/pair',{'printer':'Térmica Bar','other':1},key='')[0]==400
    job={'printer':'Térmica Bar','paper':80,'text':'PRIME BAR\nÁgua com gás\nR$ 5,00'}
    assert request('/print',job)[2]['queued'] is True and backend.jobs==[job]
    assert request('/print',{**job,'paper':40})[0]==400
    assert request('/print',{**job,'text':'\x1bCODE'})[0]==400
    assert request('/print',{**job,'text':'x'*24001})[0]==400
    assert request('/print',job,key='wrong')[0]==403
    assert request('/exec',{})[0]==404
    assert len(backend.jobs)==1
    print('20 verificações HTTP do conector aprovadas (driver simulado).')
finally:
    server.shutdown();server.server_close();thread.join()
