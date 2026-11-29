#!/usr/bin/env python3
"""Un server TLS finto per la prova della console Hubble (2.43.0, mai su un server vero): mostra un certificato fatto al
momento che scade fra <giorni> giorni (autofirmato), così la console legge la scadenza.
uso: python3 -I prove/hubble-cert-finto.py <porta> <giorni> <cartella di lavoro>   (si ferma con un segnale)"""
import os
import socket
import ssl
import subprocess
import sys

PORTA, GIORNI, CARTELLA = int(sys.argv[1]), int(sys.argv[2]), sys.argv[3]
os.makedirs(CARTELLA, exist_ok=True)
chiave, cert = os.path.join(CARTELLA, 'chiave.pem'), os.path.join(CARTELLA, 'cert.pem')
subprocess.run(['openssl', 'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-keyout', chiave, '-out', cert,
                '-days', str(GIORNI), '-subj', '/CN=127.0.0.1'], check=True, capture_output=True)
ctx = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
ctx.load_cert_chain(cert, chiave)
s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
s.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
s.bind(('127.0.0.1', PORTA))
s.listen(5)
while True:
    c, _ = s.accept()
    try:
        t = ctx.wrap_socket(c, server_side=True)
        t.recv(1024)
        t.sendall(b'HTTP/1.1 200 OK\r\nContent-Length: 2\r\nConnection: close\r\n\r\nok')
        t.close()
    except Exception:
        c.close()
