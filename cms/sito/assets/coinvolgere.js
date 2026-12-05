/* 3.0.0: i widget per coinvolgere e navigare (includes/editor-widget-coinvolgere*.php). Senza questo script ogni widget resta
   leggibile e usabile: i form fanno un invio normale, il pannello laterale si apre con :target, le storie sono una galleria,
   il modulo a passi è il form intero. Con "meno movimento" niente rotazioni, avanzamenti da soli e coriandoli. */
(function () {
  "use strict";
  var poco = window.matchMedia && matchMedia("(prefers-reduced-motion: reduce)").matches;
  function $(s, r) { return (r || document).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }
  function leggi(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function scrivi(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* senza memoria: va bene lo stesso */ } }
  function sessione(k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) { return null; } }
  var FOCUS = 'a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"]),video[controls],iframe';
  function visibili(r) { return $$(FOCUS, r).filter(function (e) { return e.offsetWidth || e.offsetHeight || e.getClientRects().length; }); }
  /** Tab resta dentro il contenitore. */
  function trappola(e, r) {
    if (e.key !== "Tab") return;
    var f = visibili(r);
    if (!f.length) { e.preventDefault(); return; }
    var primo = f[0], ultimo = f[f.length - 1];
    if (e.shiftKey && (document.activeElement === primo || !r.contains(document.activeElement))) { e.preventDefault(); ultimo.focus(); }
    else if (!e.shiftKey && document.activeElement === ultimo) { e.preventDefault(); primo.focus(); }
  }
  /** Invio di un form del widget in JSON (intestazione X-Wc). */
  function invia(form) {
    return fetch(form.getAttribute("action"), { method: "POST", body: new FormData(form), credentials: "same-origin", headers: { "X-Wc": "1" } })
      .then(function (r) { return r.json(); });
  }
  function nelLaTela(el) { return el.hasAttribute("data-wc-anteprima"); }

  // ---------------- 1. Barra in alto ----------------
  $$("[data-wc-barra]").forEach(function (b) {
    var k = "wc-barra-" + b.getAttribute("data-wc-barra");
    var giorni = +b.getAttribute("data-giorni") || 0;
    var chiudi = $("[data-wc-chiudi]", b);
    if (chiudi) chiudi.addEventListener("click", function () {
      if (giorni > 0) scrivi(k, String(Date.now() + giorni * 86400000)); else sessione(k, "s");
      var w = b.closest(".ed-widget") || b;
      w.style.display = "none";
    });
    var msg = $$(".wc-bm", b), sec = +b.getAttribute("data-secondi") || 0;
    if (msg.length < 2 || !sec || poco) return;
    var i = 0, fermo = false, sopra = false, pausa = $("[data-wc-pausa]", b);
    if (pausa) {
      pausa.hidden = false;
      pausa.addEventListener("click", function () {
        fermo = !fermo;
        pausa.setAttribute("aria-pressed", fermo ? "true" : "false");
        $(".wc-sr", pausa).textContent = fermo ? "Fai ripartire i messaggi" : "Ferma i messaggi";
      });
    }
    b.addEventListener("mouseenter", function () { sopra = true; });
    b.addEventListener("mouseleave", function () { sopra = false; });
    b.addEventListener("focusin", function () { sopra = true; });
    b.addEventListener("focusout", function () { sopra = false; });
    setInterval(function () {
      if (fermo || sopra || document.hidden) return;
      msg[i].classList.remove("wc-bm-su"); msg[i].setAttribute("aria-hidden", "true");
      i = (i + 1) % msg.length;
      msg[i].classList.add("wc-bm-su"); msg[i].removeAttribute("aria-hidden");
    }, sec * 1000);
  });

  // ---------------- 2. Menu grande ----------------
  $$("[data-wc-mm]").forEach(function (nav) {
    nav.classList.add("wc-vivo");
    var soglia = +nav.getAttribute("data-soglia") || 0;
    var mq = soglia > 0 && window.matchMedia ? matchMedia("(max-width:" + soglia + "px)") : null;
    function telefono() { return !!(mq && mq.matches); }
    var tel = $(".wc-mm-tel", nav), voci = $$(".wc-mm-con", nav), timer = null;
    function posiziona(li) {
      var p = $(".wc-mm-pannello", li);
      if (p && p.classList.contains("wc-mm-l-piena") && !telefono()) p.style.top = Math.round(nav.getBoundingClientRect().bottom) + "px";
      else if (p) p.style.top = "";
    }
    function chiudi(li, fuoco) {
      if (!li.classList.contains("wc-mm-aperta")) return;
      li.classList.remove("wc-mm-aperta");
      var b = $(".wc-mm-apri", li); b.setAttribute("aria-expanded", "false");
      if (fuoco) b.focus();
    }
    function apri(li) {
      voci.forEach(function (x) { if (x !== li) chiudi(x); });
      li.classList.add("wc-mm-aperta");
      $(".wc-mm-apri", li).setAttribute("aria-expanded", "true");
      posiziona(li);
    }
    voci.forEach(function (li) {
      var b = $(".wc-mm-apri", li);
      b.addEventListener("click", function () { li.classList.contains("wc-mm-aperta") ? chiudi(li) : apri(li); });
      if (nav.classList.contains("wc-mm-passa")) {
        li.addEventListener("mouseenter", function () { if (telefono()) return; clearTimeout(timer); timer = setTimeout(function () { apri(li); }, 80); });
        li.addEventListener("mouseleave", function () { if (telefono()) return; clearTimeout(timer); timer = setTimeout(function () { chiudi(li); }, 220); });
      }
      li.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && li.classList.contains("wc-mm-aperta")) { e.preventDefault(); chiudi(li, true); }
        if (e.key === "ArrowDown" && (e.target === b || e.target.parentNode === li)) {
          e.preventDefault(); apri(li);
          var f = visibili($(".wc-mm-pannello", li)); if (f[0]) f[0].focus();
        }
      });
    });
    // Le frecce destra e sinistra passano fra le voci principali.
    var primi = $$(".wc-mm-lista > li > a", nav);
    primi.forEach(function (a, n) {
      a.addEventListener("keydown", function (e) {
        if (telefono()) return;
        var d = e.key === "ArrowRight" ? 1 : e.key === "ArrowLeft" ? -1 : e.key === "Home" ? -n : e.key === "End" ? primi.length - 1 - n : 0;
        if (!d) return;
        e.preventDefault(); primi[(n + d + primi.length) % primi.length].focus();
      });
    });
    document.addEventListener("click", function (e) { if (!nav.contains(e.target)) voci.forEach(function (li) { chiudi(li); }); });
    nav.addEventListener("focusout", function (e) { if (!telefono() && e.relatedTarget && !nav.contains(e.relatedTarget)) voci.forEach(function (li) { chiudi(li); }); });
    if (tel) tel.addEventListener("click", function () {
      var aperto = nav.classList.toggle("wc-mm-aperto");
      tel.setAttribute("aria-expanded", aperto ? "true" : "false");
    });
    nav.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && telefono() && nav.classList.contains("wc-mm-aperto") && !$(".wc-mm-aperta", nav)) { nav.classList.remove("wc-mm-aperto"); tel.setAttribute("aria-expanded", "false"); tel.focus(); }
    });
    window.addEventListener("resize", function () { var a = $(".wc-mm-aperta", nav); if (a) posiziona(a); });
  });

  // ---------------- 3. Pannello laterale ----------------
  var plAperto = null, plDa = null;
  function plChiudi() {
    if (!plAperto) return;
    plAperto.classList.remove("wc-pl-su");
    document.documentElement.classList.remove("wc-pl-blocca");
    document.removeEventListener("keydown", plTasti, true);
    if (location.hash === "#" + plAperto.id && history.replaceState) history.replaceState(null, "", location.pathname + location.search);
    var p = plAperto; plAperto = null;
    setTimeout(function () { if (!p.classList.contains("wc-pl-su")) p.setAttribute("aria-hidden", "true"); }, 320);
    if (plDa && plDa.focus) plDa.focus();
  }
  function plTasti(e) {
    if (!plAperto) return;
    if (e.key === "Escape") { e.preventDefault(); plChiudi(); return; }
    trappola(e, $(".wc-pl-finestra", plAperto));
  }
  function plApri(p, da) {
    if (plAperto && plAperto !== p) plChiudi();
    plAperto = p; plDa = da || document.activeElement;
    p.removeAttribute("aria-hidden");
    p.classList.add("wc-pl-su");
    document.documentElement.classList.add("wc-pl-blocca");
    document.addEventListener("keydown", plTasti, true);
    var fin = $(".wc-pl-finestra", p);
    setTimeout(function () { fin.focus(); }, 30);
  }
  var pannelli = $$("[data-wc-pl]").filter(function (p) { return !p.classList.contains("wc-pl-tela"); });
  if (pannelli.length) {
    pannelli.forEach(function (p) {
      if (location.hash !== "#" + p.id) p.setAttribute("aria-hidden", "true");
      $$(".wc-pl-velo,.wc-pl-chiudi", p).forEach(function (a) { a.addEventListener("click", function (e) { e.preventDefault(); plChiudi(); }); });
      // Il disegno può avere un link #chiudi (come i popup): chiude il pannello.
      $$('a[href="#chiudi"]', p).forEach(function (a) { a.addEventListener("click", function (e) { e.preventDefault(); plChiudi(); }); });
    });
    document.addEventListener("click", function (e) {
      var a = e.target.closest && e.target.closest("a[href*='#pannello-']");
      if (!a) return;
      var id = a.getAttribute("href").split("#")[1], p = document.getElementById(id);
      if (!p || !p.hasAttribute("data-wc-pl") || p.classList.contains("wc-pl-tela")) return;
      e.preventDefault();
      plApri(p, a);
    });
    var h = location.hash.slice(1), dalLink = h && document.getElementById(h);
    if (dalLink && dalLink.hasAttribute("data-wc-pl")) plApri(dalLink, null);
  }

  // ---------------- 4. Modulo a passi ----------------
  $$("[data-wc-passi]").forEach(function (box) {
    var cfg; try { cfg = JSON.parse(box.getAttribute("data-wc-passi")); } catch (e) { return; }
    var form = $("form", box), campi = form && $(".modulo-campi", form);
    if (!campi) return;
    var elementi = Array.prototype.slice.call(campi.children);
    if (!elementi.length) return;
    // I gruppi di campi: uno per passo, i campi che avanzano nell'ultimo.
    var passi = [], k = 0;
    (cfg.passi || []).forEach(function (p, n) {
      var gruppo = elementi.slice(k, n === cfg.passi.length - 1 ? elementi.length : k + Math.max(1, p.n | 0));
      k += gruppo.length;
      if (gruppo.length) passi.push({ t: p.t, el: gruppo });
    });
    if (k < elementi.length && passi.length) passi[passi.length - 1].el = passi[passi.length - 1].el.concat(elementi.slice(k));
    var fine = Array.prototype.slice.call(form.children).filter(function (c) { return c !== campi && !(c.tagName === "INPUT" && c.type === "hidden") && !c.classList.contains("esca"); });
    var ultimo = passi.length; // l'indice del passo finale (riepilogo, privacy, invio)
    var nomi = passi.map(function (p) { return p.t; }).concat([cfg.fine || "Controlla e invia"]);
    var testa = document.createElement("div");
    testa.className = "wc-mp-testa";
    testa.innerHTML = '<div class="wc-mp-barra" aria-hidden="true"><span></span></div><ol class="wc-mp-nomi"></ol><p class="wc-sr" aria-live="polite"></p>';
    nomi.forEach(function (t) { var li = document.createElement("li"); li.textContent = t; $(".wc-mp-nomi", testa).appendChild(li); });
    form.parentNode.insertBefore(testa, form);
    var titolo = document.createElement("h3");
    titolo.className = "wc-mp-passo-titolo"; titolo.tabIndex = -1;
    form.insertBefore(titolo, campi);
    var riep = document.createElement("ul");
    riep.className = "wc-mp-riepilogo";
    form.insertBefore(riep, campi.nextSibling);
    var errore = document.createElement("p");
    errore.className = "wc-mp-errore"; errore.setAttribute("role", "alert"); errore.hidden = true;
    var nav = document.createElement("div");
    nav.className = "wc-mp-nav";
    nav.innerHTML = '<button type="button" class="btn btn-indietro"></button><button type="button" class="btn btn-viola btn-avanti"></button>';
    var bInd = $(".btn-indietro", nav), bAv = $(".btn-avanti", nav);
    bInd.textContent = cfg.indietro || "Indietro"; bAv.textContent = cfg.avanti || "Avanti";
    form.appendChild(errore); form.appendChild(nav);
    var ora = 0;
    function etichetta(el) {
      var s = el.querySelector("legend") || el.querySelector(":scope > span");
      return s ? s.textContent.replace(/\(facoltativo\)/, "").trim() : "";
    }
    function valore(el) {
      var v = [];
      $$("input,select,textarea", el).forEach(function (c) {
        if (c.type === "checkbox" || c.type === "radio") { if (c.checked) { var t = c.closest("label"); v.push(el.classList.contains("spunta") ? "Sì" : (t ? t.textContent.trim() : c.value)); } }
        else if (c.tagName === "SELECT") { if (c.value) v.push(c.options[c.selectedIndex].text); }
        else if (c.type === "file") { if (c.files && c.files[0]) v.push(c.files[0].name); }
        else if (c.value.trim()) v.push(c.value.trim());
      });
      return v.join(", ");
    }
    function riempiRiepilogo() {
      riep.textContent = "";
      if (!cfg.riepilogo) { riep.hidden = true; return; }
      passi.forEach(function (p) {
        p.el.forEach(function (el) {
          var li = document.createElement("li"), b = document.createElement("b"), s = document.createElement("span");
          b.textContent = etichetta(el) || "Campo"; s.textContent = valore(el) || "(vuoto)";
          li.appendChild(b); li.appendChild(s); riep.appendChild(li);
        });
      });
      riep.hidden = false;
    }
    function mostra(n, fuoco) {
      ora = n;
      elementi.forEach(function (el) { el.classList.add("wc-nascosto"); });
      if (n < ultimo) passi[n].el.forEach(function (el) { el.classList.remove("wc-nascosto"); });
      campi.classList.toggle("wc-nascosto", n === ultimo);
      fine.forEach(function (el) { el.classList.toggle("wc-nascosto", n !== ultimo); });
      if (n === ultimo) riempiRiepilogo(); else riep.hidden = true;
      bInd.hidden = n === 0; bAv.hidden = n === ultimo;
      errore.hidden = true;
      titolo.textContent = nomi[n];
      $$(".wc-mp-nomi li", testa).forEach(function (li, i) {
        if (i === n) li.setAttribute("aria-current", "step"); else li.removeAttribute("aria-current");
        li.classList.toggle("wc-fatto", i < n);
      });
      $(".wc-mp-barra span", testa).style.width = Math.round((n + 1) * 100 / nomi.length) + "%";
      $(".wc-sr", testa).textContent = "Passo " + (n + 1) + " di " + nomi.length + ": " + nomi[n];
      if (fuoco) titolo.focus();
    }
    function valido() {
      var cattivo = null;
      passi[ora].el.forEach(function (el) { $$("input,select,textarea", el).forEach(function (c) { if (!cattivo && c.willValidate && !c.checkValidity()) cattivo = c; }); });
      if (!cattivo) return true;
      if (cattivo.reportValidity) cattivo.reportValidity();
      cattivo.focus();
      return false;
    }
    bAv.addEventListener("click", function () { if (valido()) mostra(ora + 1, true); });
    bInd.addEventListener("click", function () { mostra(ora - 1, true); });
    // Invio dentro un campo, prima dell'ultimo passo: va avanti invece di inviare.
    form.addEventListener("keydown", function (e) {
      if (e.key === "Enter" && ora < ultimo && e.target.tagName !== "TEXTAREA" && e.target.tagName !== "BUTTON") { e.preventDefault(); bAv.click(); }
    });
    // Dopo un errore del server (la pagina torna con il form): si riparte dal passo del campo sbagliato.
    var errato = $(".errato,[aria-invalid=true]", campi), parti = 0;
    if (errato) passi.forEach(function (p, i) { p.el.forEach(function (el) { if (el === errato || el.contains(errato)) parti = i; }); });
    else if ($(".modulo-errore", box)) parti = ultimo;
    box.classList.add("wc-vivo");
    mostra(parti, false);
  });

  // ---------------- 5. Sondaggio rapido ----------------
  function barre(box, voti, mia) {
    var ris = $(".wc-risultati", box);
    if (!ris || !voti) return;
    var tot = voti.reduce(function (a, b) { return a + b; }, 0);
    $$(".wc-ris", ris).forEach(function (li, i) {
      var pc = tot ? Math.round(voti[i] * 100 / tot) : 0;
      $(".wc-ris-num", li).innerHTML = "<b>" + pc + "%</b> <small>(" + voti[i] + (voti[i] === 1 ? " voto" : " voti") + ")</small>";
      $(".wc-ris-barra span", li).style.width = pc + "%";
      li.classList.toggle("wc-ris-mio", i === mia);
    });
    var t = $(".wc-ris-tot", ris); if (t) t.textContent = tot + (tot === 1 ? " voto" : " voti");
    ris.hidden = false;
  }
  $$("form[data-wc-sond]").forEach(function (form) {
    var box = form.closest(".wc-sond"), k = "wc-sond-" + form.getAttribute("data-wc-sond") + "-" + location.pathname;
    var msg = $(".wc-msg", form), grazie = $(".wc-sond-grazie", box);
    var gia = leggi(k);
    if (gia !== null && !nelLaTela(form)) {
      form.hidden = true;
      if ($(".wc-risultati", box)) { $(".wc-risultati", box).hidden = false; var r = $$(".wc-ris", box)[+gia]; if (r) r.classList.add("wc-ris-mio"); }
      if (grazie) grazie.hidden = false;
    }
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (nelLaTela(form)) { msg.textContent = "Nella tela il voto non conta: provalo sul sito."; return; }
      var s = $("input[name=scelta]:checked", form);
      if (!s) { msg.textContent = "Scegli una delle risposte."; return; }
      var b = $("button[type=submit]", form); b.disabled = true;
      invia(form).then(function (j) {
        if (j.esito === "ok" || j.esito === "gia" || j.esito === "chiuso") {
          scrivi(k, s.value);
          form.hidden = true;
          if (j.voti) barre(box, j.voti, +s.value);
          if (grazie) grazie.hidden = false;
          var a = $(".wc-risultati", box) || grazie;
          if (j.esito !== "ok" && a) { var p = document.createElement("p"); p.className = "wc-nota"; p.textContent = j.messaggio; a.appendChild(p); }
        } else { msg.textContent = j.messaggio || "Qualcosa non è andato: riprova."; b.disabled = false; }
      }).catch(function () { msg.textContent = "Connessione assente: riprova fra un momento."; b.disabled = false; });
    });
  });

  // ---------------- 6. Idee votate ----------------
  $$("form[data-wc-voto-idea]").forEach(function (form) {
    var box = form.closest(".wc-idee-box"), id = form.getAttribute("data-wc-voto-idea");
    var k = "wc-idea-" + (box ? box.id : "") + "-" + id, btn = $(".wc-voti-btn", form);
    if (leggi(k)) { btn.classList.add("wc-votato"); btn.setAttribute("aria-pressed", "true"); }
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (nelLaTela(form) || id === "0") return;
      if (btn.classList.contains("wc-votato")) return;
      btn.disabled = true;
      invia(form).then(function (j) {
        btn.disabled = false;
        if (j.esito === "ok" || j.esito === "gia") {
          scrivi(k, "1"); btn.classList.add("wc-votato"); btn.setAttribute("aria-pressed", "true");
          if (typeof j.voti === "number") $(".wc-voti-n", btn).textContent = j.voti;
        }
        btn.setAttribute("title", j.messaggio || "");
        annuncia(box, j.messaggio);
      }).catch(function () { btn.disabled = false; });
    });
  });
  function annuncia(box, t) {
    if (!box || !t) return;
    var a = $(".wc-annuncio", box);
    if (!a) { a = document.createElement("p"); a.className = "wc-sr wc-annuncio"; a.setAttribute("role", "status"); box.appendChild(a); }
    a.textContent = ""; setTimeout(function () { a.textContent = t; }, 50);
  }
  $$("form[data-wc-idea]").forEach(function (form) {
    form.classList.add("wc-vivo");
    var email = $("[data-wc-email]", form), privacy = $("input[name=privacy]", form), msg = $(".wc-msg", form);
    function cambia() {
      var c = email.value.trim() !== "";
      form.classList.toggle("wc-con-email", c);
      if (privacy) privacy.required = c;
    }
    email.addEventListener("input", cambia); cambia();
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (nelLaTela(form)) { msg.textContent = "Nella tela le idee non partono: provalo sul sito."; return; }
      var b = $("button[type=submit]", form); b.disabled = true;
      invia(form).then(function (j) {
        b.disabled = false;
        if (j.esito === "ok") {
          form.reset(); cambia();
          msg.textContent = form.getAttribute("data-grazie") || j.messaggio;
        } else msg.textContent = j.messaggio || "Qualcosa non è andato: riprova.";
      }).catch(function () { b.disabled = false; msg.textContent = "Connessione assente: riprova fra un momento."; });
    });
  });

  // ---------------- 7. Storie ----------------
  $$("[data-wc-storie]").forEach(function (box) {
    var storie = $$(".wc-st-storia", box), cerchi = $$(".wc-st-cerchio", box);
    if (!storie.length) return;
    box.classList.add("wc-vivo");
    var kv = "wc-storie-" + box.id;
    var viste = (leggi(kv) || "").split(",");
    cerchi.forEach(function (c, i) {
      if (viste.indexOf(storie[i].id) >= 0) c.classList.add("wc-st-visto");
      c.addEventListener("click", function (e) { e.preventDefault(); apri(i, c); });
    });
    var v = null, ora = 0, t0 = 0, fatto = 0, ferma = false, raf = 0, da = null, premuto = 0;
    var modello = $("template.wc-st-icone", box);
    function icona(n) { var s = modello && modello.content.querySelector(".ico-" + n); return s ? s.outerHTML : ""; }
    function segna(i) {
      if (viste.indexOf(storie[i].id) < 0) { viste.push(storie[i].id); scrivi(kv, viste.slice(-40).join(",")); }
      if (cerchi[i]) cerchi[i].classList.add("wc-st-visto");
    }
    function durata() { return (+storie[ora].getAttribute("data-secondi") || 5) * 1000; }
    function giro(t) {
      if (!v) return;
      var vid = $("video", v);
      var p = vid && vid.duration ? vid.currentTime / vid.duration : (ferma ? fatto : fatto + (t - t0) / durata());
      var barra = $$(".wc-st-barre i", v)[ora];
      if (barra) barra.style.width = Math.min(100, p * 100) + "%";
      if (!poco && !ferma && p >= 1) { vai(1); return; }
      raf = requestAnimationFrame(giro);
    }
    function mostra(i) {
      ora = i; fatto = 0; t0 = performance.now();
      var vecchia = $(".wc-st-storia", v); if (vecchia) vecchia.remove();
      var s = storie[i].cloneNode(true);
      s.removeAttribute("id");
      s.setAttribute("aria-label", "Storia " + (i + 1) + " di " + storie.length);
      $$("img", s).forEach(function (im) { im.loading = "eager"; });
      v.insertBefore(s, $(".wc-st-barre", v));
      $$(".wc-st-barre i", v).forEach(function (b, n) { b.style.width = n < i ? "100%" : "0"; });
      var vid = $("video", s);
      if (vid) { vid.preload = "auto"; vid.muted = true; if (!ferma) { var pr = vid.play(); if (pr && pr.catch) pr.catch(function () {}); } }
      segna(i);
      $(".wc-st-prec", v).hidden = i === 0;
      cancelAnimationFrame(raf); raf = requestAnimationFrame(giro);
    }
    function vai(d) {
      var n = ora + d;
      if (n < 0) n = 0;
      if (n >= storie.length) { chiudi(); return; }
      mostra(n);
    }
    function pausa(si) {
      if (si === ferma) return;
      var now = performance.now();
      if (si) fatto += (now - t0) / durata(); else t0 = now;
      ferma = si;
      var vid = v && $("video", v); if (vid) { if (si) vid.pause(); else { var pr = vid.play(); if (pr && pr.catch) pr.catch(function () {}); } }
      var b = v && $(".wc-st-ferma", v);
      if (b) { b.setAttribute("aria-pressed", si ? "true" : "false"); b.setAttribute("aria-label", si ? "Riprendi" : "Metti in pausa"); }
    }
    function tasti(e) {
      if (e.key === "Escape") { e.preventDefault(); chiudi(); }
      else if (e.key === "ArrowRight") { e.preventDefault(); vai(1); }
      else if (e.key === "ArrowLeft") { e.preventDefault(); vai(-1); }
      else if (e.key === " " && e.target.tagName !== "A" && e.target.tagName !== "BUTTON") { e.preventDefault(); pausa(!ferma); }
      else trappola(e, v);
    }
    function apri(i, origine) {
      da = origine; ferma = false;
      v = document.createElement("div");
      v.className = "wc-st-viewer";
      v.setAttribute("role", "dialog"); v.setAttribute("aria-modal", "true"); v.setAttribute("aria-label", "Storie"); v.tabIndex = -1;
      var barreHtml = storie.map(function () { return "<span><i></i></span>"; }).join("");
      v.innerHTML = '<div class="wc-st-barre" aria-hidden="true">' + barreHtml + '</div>'
        + '<span class="wc-st-zona wc-st-zona-p" aria-hidden="true"></span><span class="wc-st-zona wc-st-zona-s" aria-hidden="true"></span>'
        + '<button type="button" class="wc-st-ferma" aria-pressed="false" aria-label="Metti in pausa">' + '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" fill="currentColor"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>' + '</button>'
        + '<button type="button" class="wc-st-chiudi" aria-label="Chiudi le storie">' + (icona("croce") || "X") + '</button>'
        + '<button type="button" class="wc-st-prec" aria-label="Storia precedente">' + (icona("chevron-sinistra") || "&lsaquo;") + '</button>'
        + '<button type="button" class="wc-st-succ" aria-label="Storia successiva">' + (icona("chevron-destra") || "&rsaquo;") + '</button>';
      document.body.appendChild(v);
      document.documentElement.classList.add("wc-st-blocca");
      $(".wc-st-chiudi", v).addEventListener("click", chiudi);
      $(".wc-st-prec", v).addEventListener("click", function () { vai(-1); });
      $(".wc-st-succ", v).addEventListener("click", function () { vai(1); });
      $(".wc-st-ferma", v).addEventListener("click", function () { pausa(!ferma); });
      $(".wc-st-zona-p", v).addEventListener("click", function () { if (Date.now() - premuto < 300) vai(-1); });
      $(".wc-st-zona-s", v).addEventListener("click", function () { if (Date.now() - premuto < 300) vai(1); });
      // La pressione lunga (dito o mouse) mette in pausa finché non si stacca.
      var lungo = null;
      v.addEventListener("pointerdown", function (e) {
        if (e.target.closest("a,button,video")) return;
        premuto = Date.now();
        lungo = setTimeout(function () { pausa(true); v.setAttribute("data-lungo", "1"); }, 280);
      });
      function stacca() { clearTimeout(lungo); if (v && v.getAttribute("data-lungo")) { v.removeAttribute("data-lungo"); premuto = 0; pausa(false); } }
      v.addEventListener("pointerup", stacca); v.addEventListener("pointercancel", stacca);
      v.addEventListener("contextmenu", function (e) { if (!e.target.closest("a")) e.preventDefault(); });
      document.addEventListener("keydown", tasti, true);
      mostra(i);
      $(".wc-st-chiudi", v).focus();
    }
    function chiudi() {
      if (!v) return;
      cancelAnimationFrame(raf);
      document.removeEventListener("keydown", tasti, true);
      v.remove(); v = null;
      document.documentElement.classList.remove("wc-st-blocca");
      if (da) da.focus();
    }
  });

  // ---------------- 8. Video con capitoli ----------------
  $$("[data-wc-video]").forEach(function (box) {
    box.classList.add("wc-vivo");
    var video = $(".wc-vc-schermo video", box), facciata = $(".wc-vc-facciata", box);
    var cap = $$(".wc-vc-capitoli button", box);
    if (video) {
      // I sottotitoli: dal testo WebVTT della pagina a una traccia del video (un indirizzo blob:, niente file da caricare).
      var pre = $(".wc-vc-vtt", box);
      if (pre && window.Blob && window.URL) {
        var tr = document.createElement("track");
        tr.kind = "subtitles"; tr.srclang = box.getAttribute("data-lingua") || "it"; tr.label = "Sottotitoli"; tr.default = true;
        tr.src = URL.createObjectURL(new Blob([pre.textContent], { type: "text/vtt" }));
        video.appendChild(tr);
      }
      // I pulsanti a tempo: sopra il video quando è il loro momento.
      var lista = $(".wc-vc-link", box), sopra = $(".wc-vc-sopra", box), copie = [];
      if (lista && sopra) {
        lista.classList.add("wc-a-tempo");
        $$("a[data-da]", lista).forEach(function (a) { var c = a.cloneNode(true); c.hidden = true; sopra.appendChild(c); copie.push(c); });
      }
      var aggiorna = function () {
        var t = video.currentTime, attuale = -1;
        cap.forEach(function (b, i) { if (t >= +b.getAttribute("data-t")) attuale = i; });
        cap.forEach(function (b, i) { if (i === attuale) b.setAttribute("aria-current", "true"); else b.removeAttribute("aria-current"); });
        copie.forEach(function (c) { var da = +c.getAttribute("data-da"), a = +(c.getAttribute("data-a") || 0); c.hidden = !(t >= da && (!a || t < a)); });
      };
      video.addEventListener("timeupdate", aggiorna);
      video.addEventListener("seeked", aggiorna);
      cap.forEach(function (b) {
        b.addEventListener("click", function () {
          video.currentTime = +b.getAttribute("data-t");
          var p = video.play(); if (p && p.catch) p.catch(function () {});
          video.focus();
        });
      });
      var m = /^#t=(\d{1,6})$/.exec(location.hash);
      if (m) video.addEventListener("loadedmetadata", function () { video.currentTime = +m[1]; }, { once: true });
    } else if (facciata) {
      // YouTube o Vimeo: niente richieste prima del clic; un capitolo apre il video al suo punto.
      var carica = function (dove) {
        var src = facciata.getAttribute("data-src") || "";
        if (!/^https:\/\/(www\.youtube-nocookie\.com|player\.vimeo\.com)\//.test(src)) return;
        if (dove > 0) src += /vimeo/.test(src) ? "#t=" + dove + "s" : "&start=" + dove;
        var f = document.createElement("iframe");
        f.src = src; f.title = ($(".wc-titolo", box) || {}).textContent || "Video";
        f.allow = "autoplay; fullscreen; picture-in-picture"; f.allowFullscreen = true;
        var sch = $(".wc-vc-schermo", box); sch.textContent = ""; sch.appendChild(f);
        f.focus();
      };
      $(".wc-vc-play", facciata).addEventListener("click", function () { carica(0); });
      cap.forEach(function (b) {
        b.addEventListener("click", function () {
          cap.forEach(function (x) { x.removeAttribute("aria-current"); }); b.setAttribute("aria-current", "true");
          carica(+b.getAttribute("data-t"));
        });
      });
    }
  });

  // ---------------- 9. Raccolta link ----------------
  $$("[data-wc-link]").forEach(function (box) {
    box.addEventListener("click", function (e) {
      var a = e.target.closest && e.target.closest("a[data-wc-i]");
      if (!a || !navigator.sendBeacon) return;
      var d = new FormData();
      d.append("azione", "clic"); d.append("i", a.getAttribute("data-wc-i")); d.append("w", box.id.replace(/^wc-/, ""));
      d.append("wc_cfg", box.getAttribute("data-cfg")); d.append("wc_firma", box.getAttribute("data-firma")); d.append("pagina", box.getAttribute("data-pagina") || "/");
      try { navigator.sendBeacon(box.getAttribute("data-api"), d); } catch (x) { /* il link va lo stesso */ }
    });
  });

  // ---------------- 10. Obiettivo da raggiungere ----------------
  if (!poco && window.IntersectionObserver) {
    $$("[data-wc-festa]").forEach(function (box) {
      if (sessione("wc-festa-" + box.id)) return;
      var io = new IntersectionObserver(function (vv) {
        if (!vv[0].isIntersecting) return;
        io.disconnect(); sessione("wc-festa-" + box.id, "1");
        var f = document.createElement("div"); f.className = "wc-ob-festa"; f.setAttribute("aria-hidden", "true");
        var col = [getComputedStyle(box).getPropertyValue("--wc-a") || "#7c5cff", "#22d3ee", "#facc15", "#fb7185"];
        for (var i = 0; i < 40; i++) {
          var c = document.createElement("i");
          c.style.left = Math.random() * 100 + "%"; c.style.background = col[i % col.length].trim() || "#7c5cff";
          c.style.animationDelay = Math.random() * 0.6 + "s"; c.style.setProperty("--wc-h", (box.offsetHeight + 20) + "px");
          f.appendChild(c);
        }
        box.appendChild(f);
        setTimeout(function () { f.remove(); }, 3600);
      }, { threshold: 0.5 });
      io.observe(box);
    });
  }
})();
