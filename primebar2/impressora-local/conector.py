"""PrimeGest: local-only Windows print bridge; no third-party Python modules."""
import argparse
import hmac
import json
import os
import pathlib
import secrets
import subprocess
import sys
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import urlsplit

PORT = 18765
BASE = pathlib.Path(__file__).resolve().parent
MAX_BODY = 65536

class BridgeError(Exception):
    pass

class WindowsPrinter:
    def call(self, action, payload=None):
        try:
            p = subprocess.run(
                ['powershell.exe', '-NoLogo', '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass', '-File', str(BASE / 'imprimir.ps1'), action],
                input=json.dumps(payload or {}, ensure_ascii=False).encode('utf-8'),
                capture_output=True, timeout=35, creationflags=getattr(subprocess, 'CREATE_NO_WINDOW', 0))
        except subprocess.TimeoutExpired as exc:
            raise BridgeError('Tempo limite do driver. Confira a fila antes de tentar novamente.') from exc
        except OSError as exc:
            raise BridgeError('Não foi possível acessar o serviço de impressão do Windows.') from exc
        if p.returncode:
            raise BridgeError('O driver não confirmou a operação. Confira a impressora e a fila do Windows.')
        try:
            return json.loads(p.stdout.decode('utf-8-sig'))
        except (ValueError, UnicodeError) as exc:
            raise BridgeError('Resposta inválida do driver. Confira a fila de impressão.') from exc

    def add_device(self):
        # Open only the fixed Windows wizard. The user chooses and installs the device.
        try:
            previous = getattr(self, '_wizard', None)
            if previous is not None and previous.poll() is None:
                return {'opened': True}
            self._wizard = subprocess.Popen(['rundll32.exe', 'printui.dll,PrintUIEntry', '/il'],
                                            stdin=subprocess.DEVNULL, stdout=subprocess.DEVNULL,
                                            stderr=subprocess.DEVNULL)
        except OSError as exc:
            raise BridgeError('Não foi possível abrir o assistente de impressoras do Windows.') from exc
        return {'opened': True}

    def printers(self):
        return self.call('list')

    def print(self, job):
        return self.call('print', job)

    def approve(self, printer, origin):
        return self.call('pair', {'printer': printer, 'origin': origin}).get('approved') is True


def validate_job(d):
    if not isinstance(d, dict) or set(d) != {'printer', 'paper', 'text'}:
        raise ValueError('Dados de impressão inválidos.')
    name, paper, text = d['printer'], d['paper'], d['text']
    if not isinstance(name, str) or not 1 <= len(name) <= 255 or any(ord(c) < 32 for c in name):
        raise ValueError('Impressora inválida.')
    if type(paper) is not int or paper not in (58, 80):
        raise ValueError('Bobina inválida.')
    if not isinstance(text, str) or not 1 <= len(text) <= 24000 or len(text.splitlines()) > 600 or any(len(line) > 500 for line in text.splitlines()):
        raise ValueError('Comprovante vazio ou grande demais.')
    if any((ord(c) < 32 and c not in '\n\r') or 127 <= ord(c) <= 159 for c in text):
        raise ValueError('Caracteres de controle não permitidos.')
    return d


def make_handler(origin, token, backend):
    gate = threading.Lock()
    class Handler(BaseHTTPRequestHandler):
        protocol_version = 'HTTP/1.0'
        def log_message(self, *args):
            pass  # Never log keys, receipt contents or customer data.
        def send_json(self, code, obj):
            data = json.dumps(obj, ensure_ascii=False).encode('utf-8')
            self.send_response(code)
            if self.headers.get('Origin') == origin:
                self.send_header('Access-Control-Allow-Origin', origin)
                self.send_header('Vary', 'Origin')
            self.send_header('Cache-Control', 'no-store')
            self.send_header('Content-Type', 'application/json; charset=utf-8')
            self.send_header('Content-Length', str(len(data)))
            self.end_headers()
            try:
                self.wfile.write(data)
            except (BrokenPipeError, ConnectionResetError):
                pass
        def permitted(self):
            return (self.headers.get('Origin') == origin and
                    self.headers.get('Host') == f'127.0.0.1:{self.server.server_port}')
        def do_OPTIONS(self):
            if not self.permitted() or self.path not in ('/discover', '/pair', '/printers', '/print', '/add-device') or self.headers.get('Access-Control-Request-Method') != 'POST':
                self.send_json(403, {'ok': False, 'error': 'Origem não autorizada.'}); return
            self.send_response(204)
            self.send_header('Access-Control-Allow-Origin', origin)
            self.send_header('Vary', 'Origin')
            self.send_header('Access-Control-Allow-Methods', 'POST, OPTIONS')
            self.send_header('Access-Control-Allow-Headers', 'Content-Type, X-PrimeGest-Key')
            self.send_header('Access-Control-Allow-Private-Network', 'true')
            self.send_header('Cache-Control', 'no-store')
            self.end_headers()
        def do_POST(self):
            key = self.headers.get('X-PrimeGest-Key', '')
            if not self.permitted():
                self.send_json(403, {'ok': False, 'error': 'Origem não autorizada.'}); return
            if self.path not in ('/discover', '/pair', '/add-device') and not hmac.compare_digest(key.encode('utf-8'), token.encode('utf-8')):
                self.send_json(403, {'ok': False, 'error': 'Pareamento não autorizado.', 'code': 'PAIR_REQUIRED'}); return
            if self.path not in ('/discover', '/pair', '/printers', '/print', '/add-device'):
                self.send_json(404, {'ok': False, 'error': 'Operação desconhecida.'}); return
            try:
                size = int(self.headers.get('Content-Length', '0'))
                if not 1 <= size <= MAX_BODY or self.headers.get_content_type() != 'application/json':
                    raise ValueError('Formato de requisição inválido.')
                self.connection.settimeout(5)
                d = json.loads(self.rfile.read(size))
                if self.path in ('/printers', '/discover', '/add-device'):
                    if d != {}: raise ValueError('Consulta inválida.')
                elif self.path == '/pair':
                    if not isinstance(d, dict) or set(d) != {'printer'}:
                        raise ValueError('Pareamento inválido.')
                    name = d['printer']
                    if not isinstance(name, str) or not 1 <= len(name) <= 255 or any(ord(c) < 32 for c in name):
                        raise ValueError('Impressora inválida.')
                else:
                    validate_job(d)
            except (ValueError, OSError) as exc:
                self.send_json(400, {'ok': False, 'error': 'Solicitação inválida.'}); return
            if not gate.acquire(blocking=False):
                self.send_json(409, {'ok': False, 'error': 'Conector ocupado. Confira a operação anterior.'}); return
            try:
                if self.path in ('/printers', '/discover'):
                    result = backend.printers()
                    # Discovery is read-only. Never disclose the pairing key.
                    result = {'printers': result.get('printers', []), 'default': result.get('default', ''), 'devices': result.get('devices', [])}
                elif self.path == '/add-device':
                    result = backend.add_device()
                elif self.path == '/pair':
                    available = backend.printers().get('printers', [])
                    if d['printer'] not in available:
                        self.send_json(422, {'ok': False, 'error': 'Impressora não encontrada. Atualize a lista.'}); return
                    if not backend.approve(d['printer'], origin):
                        self.send_json(403, {'ok': False, 'error': 'Pareamento não autorizado no Windows. Tente novamente.'}); return
                    result = {'key': token, 'printer': d['printer']}
                else:
                    result = backend.print(d)
                self.send_json(200, {'ok': True, **result})
            except BridgeError as exc:
                self.send_json(503, {'ok': False, 'error': str(exc)})
            except Exception:
                self.send_json(500, {'ok': False, 'error': 'Falha local. Confira a fila de impressão antes de repetir.'})
            finally:
                gate.release()
    return Handler


def main():
    parser = argparse.ArgumentParser(description='Conector local de impressão PrimeGest')
    parser.add_argument('--origin', default='https://lucascorrea.pro', help='Origem HTTPS exata do PrimeGest, sem caminho')
    parser.add_argument('--reset-key', action='store_true', help='Gera nova chave de pareamento')
    args = parser.parse_args()
    parsed = urlsplit(args.origin)
    if parsed.scheme != 'https' or not parsed.hostname or parsed.username or parsed.password or parsed.path or parsed.query or parsed.fragment or '*' in args.origin:
        parser.error('Informe a origem HTTPS exata, sem barra final, exemplo: https://lucascorrea.pro')
    if os.name != 'nt':
        parser.error('Este conector requer Windows.')
    path = pathlib.Path(os.environ.get('LOCALAPPDATA', str(pathlib.Path.home()))) / 'PrimeGest' / 'chave-impressora.txt'
    path.parent.mkdir(parents=True, exist_ok=True)
    if args.reset_key or not path.exists():
        path.write_text(secrets.token_hex(32), encoding='ascii')
    token = path.read_text(encoding='ascii').strip()
    if len(token) != 64 or any(c not in '0123456789abcdef' for c in token):
        parser.error('Chave inválida. Execute novamente com --reset-key.')
    server = ThreadingHTTPServer(('127.0.0.1', PORT), make_handler(args.origin, token, WindowsPrinter()))
    print('\nPrimeGest | Conector de impressao local\n')
    print('Site autorizado:', args.origin)
    print('Abra Configuracoes > Impressao termica no PrimeGest. Selecione a impressora e confirme o pareamento no Windows.')
    print('\nMantenha esta janela aberta. Ctrl+C encerra o conector.\n', flush=True)
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()

if __name__ == '__main__':
    main()
