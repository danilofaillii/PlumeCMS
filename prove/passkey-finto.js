// 3.16.0: un dispositivo finto per le prove delle passkey (mai nel prodotto). Scrive a mano quello che un telefono manda al sito:
// la registrazione (attestationObject in CBOR con la chiave COSE) e la firma di un accesso, con chiavi vere di node:crypto.
// Serve alle prove che vogliono richieste "sbagliate apposta": origine diversa, contatore indietro, firma manomessa, sfida riusata.
// Con la chiave privata di una credenziale dell'autenticatore virtuale di Chromium (WebAuthn.getCredentials, privateKey in PKCS8)
// firma come quella credenziale.
const crypto = require('crypto');

const b64u = b => Buffer.from(b).toString('base64').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
const daB64u = s => Buffer.from(String(s).replace(/-/g, '+').replace(/_/g, '/'), 'base64');
const sha = x => crypto.createHash('sha256').update(x).digest();

// CBOR minimo: interi, byte (Buffer), testo, elenchi, mappe (Map per avere chiavi intere).
function testa(tipo, n) {
  if (n < 24) return Buffer.from([(tipo << 5) | n]);
  if (n < 256) return Buffer.from([(tipo << 5) | 24, n]);
  if (n < 65536) { const b = Buffer.alloc(3); b[0] = (tipo << 5) | 25; b.writeUInt16BE(n, 1); return b; }
  const b = Buffer.alloc(5); b[0] = (tipo << 5) | 26; b.writeUInt32BE(n, 1); return b;
}
function cbor(v) {
  if (Buffer.isBuffer(v)) return Buffer.concat([testa(2, v.length), v]);
  if (typeof v === 'number') return v >= 0 ? testa(0, v) : testa(1, -1 - v);
  if (typeof v === 'string') { const b = Buffer.from(v, 'utf8'); return Buffer.concat([testa(3, b.length), b]); }
  if (Array.isArray(v)) return Buffer.concat([testa(4, v.length), ...v.map(cbor)]);
  if (v instanceof Map) { const p = [testa(5, v.size)]; for (const [k, x] of v) p.push(cbor(k), cbor(x)); return Buffer.concat(p); }
  if (v === true) return Buffer.from([0xf5]); if (v === false) return Buffer.from([0xf4]); if (v === null) return Buffer.from([0xf6]);
  throw new Error('cbor: tipo');
}

/** Una chiave nuova: { tipo: 'ec' | 'rsa', bit }. Ritorna { privata, cose, alg }. */
function chiave(tipo = 'ec', bit = 2048) {
  if (tipo === 'rsa') {
    const { privateKey, publicKey } = crypto.generateKeyPairSync('rsa', { modulusLength: bit });
    const j = publicKey.export({ format: 'jwk' });
    return { privata: privateKey, alg: -257, cose: new Map([[1, 3], [3, -257], [-1, daB64u(j.n)], [-2, daB64u(j.e)]]) };
  }
  const { privateKey, publicKey } = crypto.generateKeyPairSync('ec', { namedCurve: 'P-256' });
  const j = publicKey.export({ format: 'jwk' });
  return { privata: privateKey, alg: -7, cose: new Map([[1, 2], [3, -7], [-1, 1], [-2, daB64u(j.x)], [-3, daB64u(j.y)]]) };
}

/** Dalla chiave privata (PKCS8 base64) di Chromium. */
function daChromium(cred) {
  return { privata: crypto.createPrivateKey({ key: Buffer.from(cred.privateKey, 'base64'), format: 'der', type: 'pkcs8' }), id: Buffer.from(cred.credentialId, 'base64'), handle: cred.userHandle ? Buffer.from(cred.userHandle, 'base64') : null };
}

function datiDispositivo(rpId, segni, contatore, extra) {
  const c = Buffer.alloc(4); c.writeUInt32BE(contatore >>> 0);
  return Buffer.concat([sha(rpId), Buffer.from([segni]), c, extra || Buffer.alloc(0)]);
}

/**
 * La risposta di navigator.credentials.create(): o = { challenge, origin, rpId, k (chiave()), id (Buffer), tipo, segni, contatore, fmt, cose }.
 * Ritorna i campi da mandare al sito (clientDataJSON, attestationObject in base64url).
 */
function registrazione(o) {
  const k = o.k || chiave();
  const id = o.id || crypto.randomBytes(32);
  const cd = Buffer.from(JSON.stringify({ type: o.tipo || 'webauthn.create', challenge: o.challenge, origin: o.origin, crossOrigin: false }));
  const lung = Buffer.alloc(2); lung.writeUInt16BE(id.length);
  const cred = Buffer.concat([Buffer.alloc(16), lung, id, o.cose !== undefined ? (Buffer.isBuffer(o.cose) ? o.cose : cbor(o.cose)) : cbor(k.cose)]);
  const ad = datiDispositivo(o.rpId, o.segni !== undefined ? o.segni : 0x45, o.contatore || 0, cred);
  const att = cbor(new Map([['fmt', o.fmt || 'none'], ['attStmt', new Map()], ['authData', ad]]));
  return { campi: { clientDataJSON: b64u(cd), attestationObject: b64u(att) }, k, id };
}

/** La risposta di navigator.credentials.get(): o = { challenge, origin, rpId, privata, id, handle, contatore, segni, tipo }. */
function accesso(o) {
  const cd = Buffer.from(JSON.stringify({ type: o.tipo || 'webauthn.get', challenge: o.challenge, origin: o.origin, crossOrigin: false }));
  const ad = datiDispositivo(o.rpId, o.segni !== undefined ? o.segni : 0x05, o.contatore || 0);
  const firma = crypto.sign('sha256', Buffer.concat([ad, sha(cd)]), o.privata);
  return { id: b64u(o.id), clientDataJSON: b64u(cd), authenticatorData: b64u(ad), signature: b64u(firma), userHandle: o.handle ? b64u(o.handle) : '' };
}

module.exports = { b64u, daB64u, cbor, chiave, daChromium, registrazione, accesso, sha };
