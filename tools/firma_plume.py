#!/usr/bin/env python3
"""
2.43.0: la firma dei pacchetti ufficiali di plumeCMS (Ed25519), punto 7 di docs-sviluppo/hubble-protocollo.md.

Nel manifest.json di un pacchetto:
  "impronte_voci": {"<nome nello zip>": "<sha256>", ...}   ogni voce dello zip tranne manifest.json e le cartelle
  "firma_plume": "<base64>"                                la firma Ed25519 dei byte del manifest SENZA firma_plume, scritto
                                                           con chiavi ordinate, separators=(',', ':'), ensure_ascii=False
La chiave segreta si legge dalla variabile d'ambiente PLUME_FIRMA_CHIAVE: base64 della chiave segreta sodium da 64 byte (seme e
chiave pubblica) oppure del solo seme da 32. Senza la variabile il pacchetto esce senza firma e chi costruisce lo dice.
Le chiavi pubbliche accettate dal CMS stanno in cms/includes/firma-plume.php (la prima: tools/firma-pubblica.txt).
La firma la verifica il motore degli aggiornamenti (agg_firma_plume_verifica() in cms/includes/aggiornamenti.php): i motori fino
alla 2.42.0 non conoscono le due voci e le ignorano.

Da riga di comando:
  python3 tools/firma_plume.py firma <pacchetto.zip>      rifirma lo zip (impronte e firma ricalcolate), sul posto
  python3 tools/firma_plume.py togli <pacchetto.zip>      toglie la firma (le impronte restano)
  python3 tools/firma_plume.py controlla <pacchetto.zip> [chiave pubblica base64]   dice se la firma torna
  python3 tools/firma_plume.py nuova-chiave <cartella>    una coppia di chiavi NUOVA (solo per le prove: segreta.txt e pubblica.txt)
"""
import base64, hashlib, json, os, subprocess, sys, zipfile

QUI = os.path.dirname(os.path.abspath(__file__))


def canonico(m):
    """I byte firmati: il manifest senza firma_plume, chiavi ordinate, niente spazi, caratteri non ASCII come sono."""
    senza = {k: v for k, v in m.items() if k != 'firma_plume'}
    return json.dumps(senza, sort_keys=True, separators=(',', ':'), ensure_ascii=False).encode('utf-8')


def chiave_segreta():
    """Il seme da 32 byte dalla variabile d'ambiente, oppure None."""
    b = os.environ.get('PLUME_FIRMA_CHIAVE', '').strip()
    if not b:
        return None
    try:
        k = base64.b64decode(b, validate=True)
    except Exception:
        sys.exit('ERRORE: PLUME_FIRMA_CHIAVE non è un base64 valido')
    if len(k) not in (32, 64):
        sys.exit('ERRORE: PLUME_FIRMA_CHIAVE deve essere la chiave segreta sodium da 64 byte (o il seme da 32), in base64')
    return k[:32]


def _firma_bytes(seme, dati):
    try:
        from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey
        return Ed25519PrivateKey.from_private_bytes(seme).sign(dati)
    except ImportError:
        # Senza la libreria cryptography si firma con sodium di PHP (c'è dalla 7.2).
        codice = ('$s=base64_decode($argv[1]);$k=sodium_crypto_sign_seed_keypair($s);'
                  'echo base64_encode(sodium_crypto_sign_detached(stream_get_contents(STDIN),sodium_crypto_sign_secretkey($k)));')
        r = subprocess.run(['php', '-r', codice, base64.b64encode(seme).decode()], input=dati, capture_output=True, check=True)
        return base64.b64decode(r.stdout)


def pubblica_di(seme):
    try:
        from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PrivateKey
        from cryptography.hazmat.primitives import serialization
        return Ed25519PrivateKey.from_private_bytes(seme).public_key().public_bytes(serialization.Encoding.Raw, serialization.PublicFormat.Raw)
    except ImportError:
        r = subprocess.run(['php', '-r', 'echo base64_encode(sodium_crypto_sign_publickey(sodium_crypto_sign_seed_keypair(base64_decode($argv[1]))));',
                            base64.b64encode(seme).decode()], capture_output=True, check=True)
        return base64.b64decode(r.stdout)


def firma_manifest(m, voci, avvisa=True, nome=''):
    """m: il manifest (dict, si cambia sul posto); voci: {nome: bytes} di ogni voce dello zip tranne manifest.json.
    Scrive impronte_voci e, con la chiave, firma_plume. Ritorna True se firmato."""
    m['impronte_voci'] = {n: hashlib.sha256(d).hexdigest() for n, d in sorted(voci.items())}
    m.pop('firma_plume', None)
    seme = chiave_segreta()
    if seme is None:
        if avvisa:
            print(f'avviso: {nome or "pacchetto"} SENZA firma di plumeCMS (manca PLUME_FIRMA_CHIAVE): l\'aggiornamento automatico, '
                  'Installa ora e il comando di Hubble non lo installano; caricato a mano si può, con un avviso.')
        return False
    m['firma_plume'] = base64.b64encode(_firma_bytes(seme, canonico(m))).decode()
    return True


def _leggi(percorso):
    with zipfile.ZipFile(percorso) as z:
        m = json.loads(z.read('manifest.json'))
        voci = {}
        info = {}
        for i in z.infolist():
            if i.filename == 'manifest.json':
                continue
            info[i.filename] = i
            if not i.filename.endswith('/'):
                voci[i.filename] = z.read(i.filename)
        dirs = {n: z.read(n) for n in info if n.endswith('/')}
    return m, voci, info, dirs


def riscrivi(percorso, m, voci, info, dirs):
    """Riscrive lo zip con il manifest nuovo e le stesse voci (stessi permessi e date)."""
    tmp = percorso + '.firma-tmp'
    with zipfile.ZipFile(tmp, 'w', zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        im = zipfile.ZipInfo('manifest.json', date_time=__import__('time').localtime()[:6])
        im.compress_type = zipfile.ZIP_DEFLATED
        im.external_attr = 0o100644 << 16
        z.writestr(im, json.dumps(m, ensure_ascii=False, indent=1))
        for n, i in info.items():
            z.writestr(i, dirs[n] if n in dirs else voci[n])
    os.replace(tmp, percorso)


def rifirma_zip(percorso, avvisa=True):
    """Ricalcola impronte e firma di un pacchetto già fatto (dopo un cambio del manifest). Ritorna True se firmato."""
    m, voci, info, dirs = _leggi(percorso)
    ok = firma_manifest(m, voci, avvisa, os.path.basename(percorso))
    riscrivi(percorso, m, voci, info, dirs)
    return ok


def controlla(percorso, pubbliche):
    m, voci, _, _ = _leggi(percorso)
    if 'firma_plume' not in m:
        return 'senza firma'
    from cryptography.hazmat.primitives.asymmetric.ed25519 import Ed25519PublicKey
    firma = base64.b64decode(m['firma_plume'])
    buona = False
    for p in pubbliche:
        try:
            Ed25519PublicKey.from_public_bytes(base64.b64decode(p)).verify(firma, canonico(m))
            buona = True
        except Exception:
            pass
    if not buona:
        return 'firma sbagliata'
    iv = m.get('impronte_voci') or {}
    if set(iv) != set(voci):
        return 'voci diverse dalle impronte'
    for n, d in voci.items():
        if hashlib.sha256(d).hexdigest() != iv[n]:
            return 'voce cambiata: ' + n
    return 'firma valida'


def main():
    if len(sys.argv) < 3:
        print(__doc__)
        sys.exit(2)
    cosa, arg = sys.argv[1], sys.argv[2]
    if cosa == 'firma':
        print('firmato' if rifirma_zip(arg) else 'senza firma (manca PLUME_FIRMA_CHIAVE)')
    elif cosa == 'togli':
        m, voci, info, dirs = _leggi(arg)
        m.pop('firma_plume', None)
        riscrivi(arg, m, voci, info, dirs)
        print('firma tolta')
    elif cosa == 'controlla':
        pub = sys.argv[3:] or [open(os.path.join(QUI, 'firma-pubblica.txt')).read().strip()]
        print(controlla(arg, pub))
    elif cosa == 'nuova-chiave':
        seme = os.urandom(32)
        os.makedirs(arg, exist_ok=True)
        with open(os.path.join(arg, 'segreta.txt'), 'w') as f:
            f.write(base64.b64encode(seme + pubblica_di(seme)).decode())
        with open(os.path.join(arg, 'pubblica.txt'), 'w') as f:
            f.write(base64.b64encode(pubblica_di(seme)).decode())
        print('chiavi scritte in', arg)
    else:
        print(__doc__)
        sys.exit(2)


if __name__ == '__main__':
    main()
