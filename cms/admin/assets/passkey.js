/*
 * 3.16.0: entrare con l'impronta, il volto o il PIN del dispositivo (passkey). Lo usano la pagina di accesso del pannello,
 * Il mio accesso, la pagina Utenti e l'area dei commerciali del CRM. Niente gestori in linea: solo attributi.
 *
 *   [data-passkey-entra]       pulsante "Entra con l'impronta o il volto": data-url (dove mandare), data-campo e data-valore
 *                              (il gettone della pagina, se c'è). Nascosto (hidden) finché il browser non sa fare le passkey.
 *   [data-passkey-blocco]      contenitore da mostrare insieme al pulsante (la riga "oppure").
 *   form[data-passkey-aggiungi]  modulo "Aggiungi questo dispositivo": nome, password e gettone; manda a action.
 *   [data-passkey-msg]         dove scrivere i messaggi (role=alert o status).
 *   [data-passkey-invito]      invito dopo l'accesso: si mostra solo se il dispositivo ha impronta, volto o PIN.
 *   [data-passkey-no]          "No, grazie": data-url, data-campo, data-valore; [data-passkey-chiudi] chiude e basta.
 */
(function () {
  'use strict';
  // Va all'indirizzo; se cambia solo l'ancora (account.php -> account.php#passkey) il browser non ricarica: lo fa lui.
  function vai(u) {
    var a = document.createElement('a'); a.href = u;
    if (a.href.split('#')[0] === location.href.split('#')[0]) { if (a.hash) location.hash = a.hash; location.reload(); return; }
    location.href = a.href;
  }
  var puo = !!(window.PublicKeyCredential && navigator.credentials && navigator.credentials.create);

  function b64u(buf) {
    var b = new Uint8Array(buf), s = '';
    for (var i = 0; i < b.length; i++) s += String.fromCharCode(b[i]);
    return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }
  function daB64u(s) {
    s = String(s).replace(/-/g, '+').replace(/_/g, '/');
    while (s.length % 4) s += '=';
    var t = atob(s), b = new Uint8Array(t.length);
    for (var i = 0; i < t.length; i++) b[i] = t.charCodeAt(i);
    return b.buffer;
  }
  function manda(url, dati) {
    var corpo = new URLSearchParams();
    Object.keys(dati).forEach(function (k) { if (dati[k] !== undefined && dati[k] !== null) corpo.append(k, dati[k]); });
    return fetch(url, { method: 'POST', body: corpo, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.text().then(function (t) { var j = null; try { j = JSON.parse(t); } catch (e) {} return j || { errore: 'Il sito non ha risposto come doveva (codice ' + r.status + '). Ricarica la pagina e riprova.' }; }); });
  }
  function scrivi(el, testo, errore) {
    if (!el) return;
    el.hidden = !testo;
    el.textContent = testo || '';
    el.setAttribute('role', errore ? 'alert' : 'status');
    el.className = el.className.replace(/\s*pk-msg-(errore|ok)/g, '') + (testo ? (errore ? ' pk-msg-errore' : ' pk-msg-ok') : '');
  }
  function perche(e, crea) {
    var n = e && e.name;
    if (n === 'NotAllowedError' || n === 'AbortError') return crea ? 'Operazione annullata o tempo scaduto. Riprova quando sei pronto.' : 'Accesso annullato o tempo scaduto. Riprova, oppure entra con nome e password.';
    if (n === 'InvalidStateError') return 'Questo dispositivo è già registrato per il tuo accesso.';
    if (n === 'SecurityError') return 'Il browser non permette di usare l\'impronta da questo indirizzo. Apri il sito dal suo indirizzo con https.';
    if (n === 'NotSupportedError') return 'Questo dispositivo non sa usare l\'impronta, il volto o il PIN per i siti.';
    return 'Non è andata: ' + ((e && e.message) || 'errore sconosciuto') + '. Riprova.';
  }
  function gettone(el, dati) {
    var c = el.getAttribute('data-campo'), v = el.getAttribute('data-valore');
    if (c && v) dati[c] = v;
    return dati;
  }

  // ---------------------------------------------------------------- Entrare
  document.querySelectorAll('[data-passkey-entra]').forEach(function (btn) {
    if (!puo) return;
    btn.hidden = false;
    var blocco = btn.closest('[data-passkey-blocco]'); if (blocco) blocco.hidden = false;
    var msg = document.querySelector(btn.getAttribute('data-msg') || '[data-passkey-msg]');
    btn.addEventListener('click', function () {
      var url = btn.getAttribute('data-url');
      btn.disabled = true;
      scrivi(msg, 'Segui le istruzioni del telefono o del computer: impronta, volto o PIN.', false);
      manda(url, gettone(btn, { passkey: 'opzioni' })).then(function (o) {
        if (!o || !o.opzioni) throw { messaggio: (o && o.errore) || 'Il sito non ha preparato l\'accesso. Ricarica la pagina.' };
        var p = o.opzioni;
        return navigator.credentials.get({ publicKey: { challenge: daB64u(p.challenge), rpId: p.rpId, userVerification: p.userVerification, timeout: p.timeout, allowCredentials: [] } });
      }).then(function (c) {
        var r = c.response;
        return manda(url, gettone(btn, { passkey: 'entra', id: b64u(c.rawId), clientDataJSON: b64u(r.clientDataJSON), authenticatorData: b64u(r.authenticatorData), signature: b64u(r.signature), userHandle: r.userHandle ? b64u(r.userHandle) : '' }));
      }).then(function (r) {
        if (r && r.vai) { scrivi(msg, 'Fatto: entro...', false); vai(r.vai); return; }
        throw { messaggio: (r && r.errore) || 'Non è andata. Entra con nome e password.' };
      }).catch(function (e) {
        btn.disabled = false;
        scrivi(msg, e && e.messaggio ? e.messaggio : perche(e, false), true);
      });
    });
  });

  // ---------------------------------------------------------------- Aggiungere un dispositivo
  document.querySelectorAll('form[data-passkey-aggiungi]').forEach(function (f) {
    var msg = f.querySelector('[data-passkey-msg]');
    var invia = f.querySelector('button[type=submit]');
    if (!puo) {
      if (invia) invia.disabled = true;
      scrivi(msg, 'Questo browser non sa usare l\'impronta, il volto o il PIN per i siti. Prova con un browser aggiornato (Chrome, Safari, Edge, Firefox).', true);
      return;
    }
    f.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var dati = {};
      new FormData(f).forEach(function (v, k) { dati[k] = v; });
      dati.azione = 'passkey_opzioni';
      if (invia) invia.disabled = true;
      scrivi(msg, 'Segui le istruzioni del dispositivo: impronta, volto o PIN.', false);
      manda(f.action, dati).then(function (o) {
        if (!o || !o.opzioni) throw { messaggio: (o && o.errore) || 'Il sito non ha preparato la registrazione. Ricarica la pagina.' };
        var p = o.opzioni;
        p.challenge = daB64u(p.challenge);
        p.user.id = daB64u(p.user.id);
        p.excludeCredentials = (p.excludeCredentials || []).map(function (c) { return { type: 'public-key', id: daB64u(c.id) }; });
        return navigator.credentials.create({ publicKey: p });
      }).then(function (c) {
        var r = c.response, d = {};
        Object.keys(dati).forEach(function (k) { if (k !== 'password' && k !== 'nome') d[k] = dati[k]; });
        d.azione = 'passkey_registra';
        d.clientDataJSON = b64u(r.clientDataJSON);
        d.attestationObject = b64u(r.attestationObject);
        return manda(f.action, d);
      }).then(function (r) {
        if (r && r.ok) { vai(r.vai || location.href); return; }
        throw { messaggio: (r && r.errore) || 'Non è andata. Riprova.' };
      }).catch(function (e) {
        if (invia) invia.disabled = false;
        scrivi(msg, e && e.messaggio ? e.messaggio : perche(e, true), true);
      });
    });
  });

  // ---------------------------------------------------------------- L'invito dopo l'accesso con la password
  document.querySelectorAll('[data-passkey-invito]').forEach(function (box) {
    if (!puo || !PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable) return;
    PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().then(function (si) { if (si) box.hidden = false; }).catch(function () {});
    box.querySelectorAll('[data-passkey-chiudi]').forEach(function (b) { b.addEventListener('click', function () { box.hidden = true; }); });
    box.querySelectorAll('[data-passkey-no]').forEach(function (b) {
      b.addEventListener('click', function () {
        box.hidden = true;
        manda(b.getAttribute('data-url'), gettone(b, { azione: 'passkey_invito_no' }));
      });
    });
  });
})();
