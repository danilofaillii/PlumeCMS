#!/usr/bin/env python3
"""Un server IMAP finto per le prove del CRM (2.50.0): legge i messaggi da <cartella>/INBOX/<uid>.eml.

uso: python3 -I prove/imap-finto.py <porta> <cartella>
  utente e password: casella@crm-prova.it / Imap-Prova-2026 (o quelli di <cartella>/credenziali.txt, "utente password")
  <cartella>/uidvalidity.txt   il numero UIDVALIDITY (di partenza 1)
  <cartella>/modo.txt          normale | malformato | riga_enorme | letterale_enorme | lento | bye | rifiuta
  <cartella>/comandi.log       ogni comando ricevuto (la password nascosta): le prove controllano che il CRM non usi mai
                               STORE, COPY, MOVE, EXPUNGE, DELETE e che legga con BODY.PEEK.
Mai nel prodotto. Solo 127.0.0.1, senza TLS (sicurezza "nessuna" nelle impostazioni del CRM).
"""
import os
import re
import socketserver
import sys
import threading
import time

PORTA = int(sys.argv[1])
DIR = sys.argv[2]
os.makedirs(os.path.join(DIR, 'INBOX'), exist_ok=True)
BLOCCO = threading.Lock()


def leggi(nome, predef=''):
    try:
        with open(os.path.join(DIR, nome), encoding='utf-8') as f:
            return f.read().strip()
    except OSError:
        return predef


def registra(riga):
    with BLOCCO, open(os.path.join(DIR, 'comandi.log'), 'a', encoding='utf-8') as f:
        f.write(riga + '\n')


def messaggi():
    out = {}
    for f in os.listdir(os.path.join(DIR, 'INBOX')):
        m = re.match(r'^(\d+)\.eml$', f)
        if m:
            out[int(m.group(1))] = os.path.join(DIR, 'INBOX', f)
    return dict(sorted(out.items()))


def parole(s):
    """Atomi e stringhe fra virgolette (con \\" e \\\\)."""
    out = []
    i = 0
    while i < len(s):
        if s[i] == ' ':
            i += 1
            continue
        if s[i] == '"':
            j = i + 1
            buf = ''
            while j < len(s) and s[j] != '"':
                if s[j] == '\\' and j + 1 < len(s):
                    j += 1
                buf += s[j]
                j += 1
            out.append(buf)
            i = j + 1
        else:
            j = s.find(' ', i)
            j = len(s) if j < 0 else j
            out.append(s[i:j])
            i = j
    return out


class Gestore(socketserver.StreamRequestHandler):
    def scrivi(self, s):
        self.wfile.write(s.encode('utf-8', 'surrogateescape') if isinstance(s, str) else s)
        self.wfile.flush()

    def riga(self):
        r = self.rfile.readline(65536)
        if not r:
            raise ConnectionError()
        r = r.decode('utf-8', 'replace').rstrip('\r\n')
        # Letterali: {n} alla fine, poi n byte, poi il resto della riga.
        while True:
            m = re.search(r'\{(\d+)\}$', r)
            if not m:
                return r
            n = int(m.group(1))
            self.scrivi('+ avanti\r\n')
            dati = self.rfile.read(n).decode('utf-8', 'replace')
            resto = self.rfile.readline(65536).decode('utf-8', 'replace').rstrip('\r\n')
            r = r[:m.start()] + '"' + dati.replace('\\', '\\\\').replace('"', '\\"') + '"' + resto

    def handle(self):
        modo = leggi('modo.txt', 'normale')
        cred = leggi('credenziali.txt', 'casella@crm-prova.it Imap-Prova-2026').split(' ', 1)
        if modo == 'bye':
            self.scrivi('* BYE vado via\r\n')
            return
        self.scrivi('* OK [CAPABILITY IMAP4rev1] server finto pronto\r\n')
        dentro = False
        try:
            while True:
                r = self.riga()
                if not r:
                    continue
                pezzi = r.split(' ', 2)
                tag = pezzi[0]
                cmd = (pezzi[1] if len(pezzi) > 1 else '').upper()
                arg = pezzi[2] if len(pezzi) > 2 else ''
                registra(tag + ' ' + cmd + ' ' + (re.sub(r'^(\S+|"[^"]*")\s.*$', r'\1 ***', arg) if cmd == 'LOGIN' else arg))
                if cmd == 'CAPABILITY':
                    self.scrivi('* CAPABILITY IMAP4rev1\r\n%s OK fatto\r\n' % tag)
                elif cmd == 'NOOP':
                    self.scrivi('%s OK fatto\r\n' % tag)
                elif cmd == 'LOGIN':
                    p = parole(arg)
                    if modo == 'rifiuta' or len(p) < 2 or p[0] != cred[0] or p[1] != cred[1]:
                        self.scrivi('%s NO [AUTHENTICATIONFAILED] credenziali sbagliate\r\n' % tag)
                    else:
                        dentro = True
                        if modo == 'lento':
                            time.sleep(40)
                        self.scrivi('%s OK dentro\r\n' % tag)
                elif cmd == 'LOGOUT':
                    self.scrivi('* BYE ciao\r\n%s OK fatto\r\n' % tag)
                    return
                elif not dentro:
                    self.scrivi('%s BAD prima entra\r\n' % tag)
                elif cmd in ('SELECT', 'EXAMINE'):
                    nome = (parole(arg) or [''])[0]
                    if nome.upper() != 'INBOX':
                        self.scrivi('%s NO [NONEXISTENT] cartella che non c\'è\r\n' % tag)
                        continue
                    if modo == 'malformato':
                        self.scrivi('questa non è una risposta IMAP\r\n%s OK forse\r\n' % tag)
                        continue
                    ms = messaggi()
                    nxt = (max(ms) + 1) if ms else 1
                    self.scrivi('* %d EXISTS\r\n* OK [UIDVALIDITY %s] numeri\r\n* OK [UIDNEXT %d] prossimo\r\n%s OK [%s] aperta\r\n'
                                % (len(ms), leggi('uidvalidity.txt', '1'), nxt, tag, 'READ-ONLY' if cmd == 'EXAMINE' else 'READ-WRITE'))
                elif cmd == 'UID':
                    sotto = arg.split(' ', 1)
                    sc = sotto[0].upper()
                    resto = sotto[1] if len(sotto) > 1 else ''
                    ms = messaggi()
                    if sc == 'SEARCH':
                        if modo == 'riga_enorme':
                            self.scrivi('* SEARCH ')
                            for _ in range(400):
                                self.scrivi('1 ' * 5000)
                            self.scrivi('\r\n%s OK fatto\r\n' % tag)
                            continue
                        m = re.match(r'UID (\d+):(\*|\d+)', resto, re.I)
                        if m:
                            da = int(m.group(1))
                            a = max(ms) if m.group(2) == '*' and ms else (int(m.group(2)) if m.group(2) != '*' else 0)
                            uid = [u for u in ms if da <= u <= a]
                            if m.group(2) == '*' and ms and not uid:
                                uid = [max(ms)]  # come i server veri: n:* dà sempre almeno l'ultimo
                        else:
                            uid = list(ms)
                        self.scrivi('* SEARCH %s\r\n%s OK fatto\r\n' % (' '.join(map(str, uid)), tag))
                    elif sc == 'FETCH':
                        m = re.match(r'(\d+) \(UID BODY\.PEEK\[\]<0\.(\d+)>\)', resto)
                        if not m:
                            self.scrivi('%s BAD fetch che non conosco\r\n' % tag)
                            continue
                        u, mx = int(m.group(1)), int(m.group(2))
                        if modo == 'letterale_enorme':
                            self.scrivi('* 1 FETCH (UID %d BODY[]<0> {50000000}\r\n' % u)
                            for _ in range(200):
                                self.scrivi(b'x' * 65536)
                            return
                        if u in ms:
                            with open(ms[u], 'rb') as f:
                                dati = f.read()[:mx]
                            seq = list(ms).index(u) + 1
                            self.scrivi(('* %d FETCH (UID %d BODY[]<0> {%d}\r\n' % (seq, u, len(dati))).encode() + dati + b')\r\n')
                        self.scrivi('%s OK fatto\r\n' % tag)
                    else:
                        self.scrivi('%s OK %s fatto (finto)\r\n' % (tag, sc))
                else:
                    self.scrivi('%s OK fatto (finto)\r\n' % tag)
        except (ConnectionError, BrokenPipeError, ConnectionResetError):
            return


class Server(socketserver.ThreadingTCPServer):
    allow_reuse_address = True
    daemon_threads = True


Server(('127.0.0.1', PORTA), Gestore).serve_forever()
