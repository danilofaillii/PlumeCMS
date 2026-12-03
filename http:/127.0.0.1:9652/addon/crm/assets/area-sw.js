/*
 * Addon CRM (2.54.0): il service worker dell'area dei commerciali. Lo serve includes/area.php all'indirizzo /crm/sw.js, con i
 * segnaposto sostituiti (versione, file, pagina "senza rete", ambito). Tiene in memoria SOLO i file grafici dell'area e la pagina
 * "senza rete": le pagine e i dati dei clienti non entrano mai nella memoria del telefono. Senza rete, una pagina dell'area apre
 * la pagina "senza rete". Un file nuovo (versione nuova) butta la memoria vecchia.
 */
'use strict';
var VERSIONE = __VERSIONE__;
var FILE = __FILE__;
var SENZA_RETE = __SENZA_RETE__;
var AMBITO = __AMBITO__;

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(VERSIONE).then(function (c) { return c.addAll(FILE); }).then(function () { return self.skipWaiting(); }));
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (k) {
    return Promise.all(k.filter(function (n) { return n.indexOf('plume-crm-') === 0 && n !== VERSIONE; }).map(function (n) { return caches.delete(n); }));
  }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('fetch', function (e) {
  var r = e.request;
  if (r.method !== 'GET') return;
  var u = new URL(r.url);
  if (u.origin !== self.location.origin) return;
  // Le pagine: sempre dalla rete (mai in memoria); senza rete, la pagina "senza rete".
  if (r.mode === 'navigate') {
    if (u.pathname.indexOf(AMBITO) !== 0) return;
    e.respondWith(fetch(r).catch(function () { return caches.match(SENZA_RETE); }));
    return;
  }
  // I file grafici dell'elenco: dalla memoria, altrimenti dalla rete. Tutto il resto (dati, JSON) non si tocca.
  var nome = u.pathname + u.search;
  if (FILE.indexOf(nome) === -1) return;
  e.respondWith(caches.match(nome).then(function (m) { return m || fetch(r); }));
});
