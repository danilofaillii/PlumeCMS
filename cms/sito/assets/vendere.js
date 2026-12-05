// 3.0.0: i widget per vendere (includes/editor-widget-vendere*.php). Senza questo script ogni widget funziona lo stesso:
// le domande stanno in una pagina, i totali si vedono dopo l'invio, il calcolatore calcola al server.
// vvFormula ha la stessa grammatica e gli stessi limiti di includes/vendere-formula.php (la prova li confronta).
(function () {
  "use strict";
  if (window.wvPronto) return;
  window.wvPronto = true;

  // ---------------------------------------------------------------- formule
  var FUNZ = { se: [3, 3], min: [1, 20], max: [1, 20], arrotonda: [1, 2], arrotonda_su: [1, 2], arrotonda_giu: [1, 2], abs: [1, 1], radice: [1, 1] };
  var MAX = 1000, PEZZI = 300, LIVELLI = 30;

  function pezzi(f) {
    if (f.length > MAX) throw new Error("lunga");
    var out = [], i = 0, n = f.length, m;
    while (i < n) {
      var c = f.charAt(i);
      if (c === " " || c === "\t" || c === "\n" || c === "\r") { i++; continue; }
      if (/[0-9]/.test(c) || (c === "." && /[0-9]/.test(f.charAt(i + 1)))) {
        m = /^\d*(?:\.\d+)?/.exec(f.slice(i));
        if (!m || m[0] === "") throw new Error("numero");
        if (m[0].length > 20) throw new Error("numero");
        out.push(["n", parseFloat(m[0])]); i += m[0].length;
      } else if (/[A-Za-z_]/.test(c)) {
        m = /^[A-Za-z_][A-Za-z0-9_]*/.exec(f.slice(i));
        if (m[0].length > 40) throw new Error("nome");
        out.push(["v", m[0].toLowerCase()]); i += m[0].length;
      } else if (["<=", ">=", "==", "!="].indexOf(f.substr(i, 2)) >= 0) {
        out.push(["o", f.substr(i, 2)]); i += 2;
      } else if ("+-*/^%()<>,;".indexOf(c) >= 0) {
        out.push(["o", c === ";" ? "," : c]); i++;
      } else throw new Error("carattere");
      if (out.length > PEZZI) throw new Error("pezzi");
    }
    if (!out.length) throw new Error("vuota");
    return out;
  }

  function analizza(f, nomi) {
    var p = pezzi(f), st = { i: 0, liv: 0 }, ok = {};
    nomi.forEach(function (x) { ok[x] = true; });
    function op() {
      var t = p[st.i];
      for (var k = 0; k < arguments.length; k++) if (t && t[0] === "o" && t[1] === arguments[k]) { st.i++; return t[1]; }
      return null;
    }
    function confronto() { var a = somma(), o = op("<", ">", "<=", ">=", "==", "!="); return o ? ["b", o, a, somma()] : a; }
    function somma() { var a = prodotto(), o; while ((o = op("+", "-"))) a = ["b", o, a, prodotto()]; return a; }
    function prodotto() { var a = unario(), o; while ((o = op("*", "/"))) a = ["b", o, a, unario()]; return a; }
    function unario() {
      if (++st.liv > LIVELLI * 3) throw new Error("livelli");
      var o = op("-", "+"), x;
      if (o) { x = unario(); st.liv--; return o === "-" ? ["u", x] : x; }
      x = potenza(); st.liv--; return x;
    }
    function potenza() { var a = postfisso(); if (op("^")) a = ["b", "^", a, unario()]; return a; }
    function postfisso() { var a = primario(); if (op("%")) a = ["b", "/", a, ["n", 100]]; return a; }
    function primario() {
      var t = p[st.i];
      if (!t) throw new Error("fine");
      if (t[0] === "n") { st.i++; if (Math.abs(t[1]) > 1e15) throw new Error("grande"); return ["n", t[1]]; }
      if (t[0] === "v") {
        st.i++;
        if (op("(")) {
          if (!FUNZ.hasOwnProperty(t[1])) throw new Error("funzione");
          if (++st.liv > LIVELLI) throw new Error("parentesi");
          var arg = [confronto()];
          while (op(",")) { arg.push(confronto()); if (arg.length > 20) throw new Error("valori"); }
          if (!op(")")) throw new Error("chiusa");
          st.liv--;
          if (arg.length < FUNZ[t[1]][0] || arg.length > FUNZ[t[1]][1]) throw new Error("argomenti");
          return ["f", t[1], arg];
        }
        if (!ok.hasOwnProperty(t[1])) throw new Error("nome");
        return ["v", t[1]];
      }
      if (t[0] === "o" && t[1] === "(") {
        st.i++;
        if (++st.liv > LIVELLI) throw new Error("parentesi");
        var a = confronto();
        if (!op(")")) throw new Error("chiusa");
        st.liv--;
        return a;
      }
      throw new Error("simbolo");
    }
    var a = confronto();
    if (st.i < p.length) throw new Error("in piu");
    return a;
  }

  function arrotonda(x, d) {
    d = Math.max(0, Math.min(6, d || 0));
    var f = Math.pow(10, d);
    return (x < 0 ? -1 : 1) * Math.floor(Math.abs(x) * f + 0.5) / f;
  }

  function val(a, v) {
    var x, y, r;
    switch (a[0]) {
      case "n": return a[1];
      case "v": x = v[a[1]]; return typeof x === "number" && isFinite(x) ? x : 0;
      case "u": return -val(a[1], v);
      case "b":
        x = val(a[2], v); y = val(a[3], v);
        switch (a[1]) {
          case "+": r = x + y; break;
          case "-": r = x - y; break;
          case "*": r = x * y; break;
          case "/": if (y === 0) throw new Error("div0"); r = x / y; break;
          case "^":
            if (Math.abs(y) > 1000) throw new Error("esponente");
            if (x < 0 && Math.floor(y) !== y) throw new Error("radice");
            if (x === 0 && y < 0) throw new Error("div0");
            r = Math.pow(x, y); break;
          case "<": return x < y ? 1 : 0;
          case ">": return x > y ? 1 : 0;
          case "<=": return x <= y ? 1 : 0;
          case ">=": return x >= y ? 1 : 0;
          case "==": return Math.abs(x - y) < 1e-9 ? 1 : 0;
          case "!=": return Math.abs(x - y) < 1e-9 ? 0 : 1;
          default: throw new Error("op");
        }
        if (!isFinite(r) || Math.abs(r) > 1e300) throw new Error("infinito");
        return r;
      case "f":
        if (a[1] === "se") return val(a[2][0], v) !== 0 ? val(a[2][1], v) : val(a[2][2], v);
        var w = a[2].map(function (z) { return val(z, v); });
        var d = w.length > 1 ? arrotonda(w[1], 0) : 0, f;
        d = Math.max(0, Math.min(6, d));
        switch (a[1]) {
          case "min": return Math.min.apply(null, w);
          case "max": return Math.max.apply(null, w);
          case "abs": return Math.abs(w[0]);
          case "radice": if (w[0] < 0) throw new Error("radice"); return Math.sqrt(w[0]);
          case "arrotonda": return arrotonda(w[0], d);
          case "arrotonda_su": f = Math.pow(10, d); return Math.ceil(w[0] * f - 1e-9) / f;
          case "arrotonda_giu": f = Math.pow(10, d); return Math.floor(w[0] * f + 1e-9) / f;
        }
    }
    throw new Error("nodo");
  }

  // La formula con questi valori: un numero, oppure null (errore di scrittura o di calcolo).
  function vvFormula(f, valori) {
    try { var r = val(analizza(f, Object.keys(valori)), valori); return isFinite(r) ? r : null; } catch (e) { return null; }
  }
  window.vvFormula = vvFormula;

  // Numero all'italiana: 1.234,5.
  function numIt(x, dec) {
    dec = Math.max(0, Math.min(6, dec || 0));
    x = arrotonda(x, dec);
    var neg = x < 0, s = Math.abs(x).toFixed(dec), p = s.split(".");
    p[0] = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    s = p.join(",");
    return (neg && /[1-9]/.test(s) ? "-" : "") + s;
  }
  function euro(x, valuta) { x = arrotonda(x, 2); return numIt(x, Math.floor(x) === x ? 0 : 2) + " " + (valuta || "€"); }
  function intervallo(a, b, valuta) {
    return Math.abs(a - b) < 0.005 ? euro(a, valuta) : "da " + numIt(a, Math.floor(a) === a ? 0 : 2) + " a " + euro(b, valuta);
  }
  window.vvNumero = numIt;

  // ---------------------------------------------------------------- prezzi "120", "100-150", "x1,2"
  function prezzo(s) {
    s = String(s || "").replace(/[€\s ]/g, "").replace(/,/g, ".");
    var m;
    if ((m = /^[x×*](\d+(?:\.\d+)?)$/i.exec(s))) { var f = Math.min(100, parseFloat(m[1])); return { min: f, max: f, per: true }; }
    if ((m = /^(\d+(?:\.\d+)?)(?:-|–|a)(\d+(?:\.\d+)?)$/.exec(s))) { var a = Math.min(1e9, parseFloat(m[1])), b = Math.min(1e9, parseFloat(m[2])); return { min: Math.min(a, b), max: Math.max(a, b), per: false }; }
    if ((m = /^([+-]?\d+(?:\.\d+)?)$/.exec(s))) { var c = Math.max(-1e9, Math.min(1e9, parseFloat(m[1]))); return { min: c, max: c, per: false }; }
    return { min: 0, max: 0, per: false };
  }

  function json(el, attr) { try { return JSON.parse(el.getAttribute(attr) || "null"); } catch (e) { return null; } }

  // Nella tela dell'editor i moduli non partono.
  document.querySelectorAll("form[data-wv-anteprima]").forEach(function (f) {
    f.addEventListener("submit", function (e) { e.preventDefault(); });
  });

  // ---------------------------------------------------------------- passi (preventivo, trova)
  function passi(form, opzioni) {
    var fs = Array.prototype.slice.call(form.querySelectorAll(".wv-passo"));
    if (fs.length < 2) return null;
    var av = form.querySelector(".wv-avanzamento"), barra = av && av.querySelector(".wv-barra span"), nTesto = av && av.querySelector(".wv-passo-n");
    var ind = form.querySelector("[data-wv-indietro]"), ava = form.querySelector("[data-wv-avanti]"), inv = form.querySelector("[data-wv-invia]");
    var i = 0;
    form.classList.add("wv-js-passi");
    if (av) av.hidden = false;
    function valido(f) {
      var campi = f.querySelectorAll("input, select, textarea");
      for (var k = 0; k < campi.length; k++) if (!campi[k].checkValidity()) { campi[k].reportValidity(); return false; }
      return true;
    }
    function mostra(n, fuoco) {
      i = Math.max(0, Math.min(fs.length - 1, n));
      fs.forEach(function (f, k) { f.hidden = k !== i; });
      if (barra) barra.style.width = Math.round((i + 1) / fs.length * 100) + "%";
      if (nTesto) nTesto.textContent = "Passo " + (i + 1) + " di " + fs.length;
      if (ind) ind.hidden = i === 0;
      var ultimo = i === fs.length - 1;
      if (ava) ava.hidden = ultimo;
      if (inv) inv.hidden = !ultimo && !!ava;
      if (fuoco) { var primo = fs[i].querySelector("input:not([type=hidden]), select, textarea"); if (primo) primo.focus(); }
      if (opzioni && opzioni.cambio) opzioni.cambio(i);
    }
    if (ind) ind.addEventListener("click", function () { mostra(i - 1, true); });
    if (ava) ava.addEventListener("click", function () { if (valido(fs[i])) mostra(i + 1, true); });
    // Invio con il tasto sulla domanda: avanti, non spedire a metà.
    form.addEventListener("keydown", function (e) {
      if (e.key === "Enter" && e.target.tagName === "INPUT" && i < fs.length - 1 && ava) { e.preventDefault(); if (valido(fs[i])) mostra(i + 1, true); }
    });
    // Niente "avanti da solo" alla scelta: con le frecce della tastiera ogni freccia cambierebbe domanda.
    mostra(0, false);
    return { mostra: mostra, fine: function () { return fs.length - 1; } };
  }

  // ---------------------------------------------------------------- preventivo veloce
  document.querySelectorAll("form[data-wv-preventivo]").forEach(function (form) {
    var d = json(form, "data-wv-preventivo");
    if (!d) return;
    var out = form.querySelector("[data-wv-totale]");
    function calcola() {
      var b = prezzo(d.base), min = b.per ? 0 : b.min, max = b.per ? 0 : b.max, fmin = 1, fmax = 1, manca = false, risposte = 0;
      function piu(p, volte) { if (p.per) { fmin *= p.min; fmax *= p.max; } else { min += p.min * volte; max += p.max * volte; } }
      d.domande.forEach(function (q, i) {
        if (q.tipo === "singola") {
          var r = form.querySelector('input[name="r[' + i + ']"]:checked');
          if (r && q.opzioni[+r.value]) { piu(prezzo(q.opzioni[+r.value].prezzo), 1); risposte++; } else manca = true;
        } else if (q.tipo === "multipla") {
          form.querySelectorAll('input[name="r[' + i + '][]"]:checked').forEach(function (c) { if (q.opzioni[+c.value]) piu(prezzo(q.opzioni[+c.value].prezzo), 1); });
        } else if (q.tipo === "numero") {
          var n = form.querySelector('input[name="r[' + i + ']"]'), x = n ? parseFloat(String(n.value).replace(",", ".")) : NaN;
          if (isFinite(x) && n.checkValidity()) { piu(prezzo(q.prezzo), x); risposte++; } else manca = true;
        } else {
          var s = form.querySelector('input[name="r[' + i + ']"]:checked');
          if (s) { risposte++; if (s.value === "si") piu(prezzo(q.prezzo), 1); } else manca = true;
        }
      });
      var a = Math.max(0, arrotonda(min * fmin, 2)), c = Math.max(0, arrotonda(max * fmax, 2));
      // "almeno 0" non dice niente: finché manca una risposta e il conto è ancora a zero, l'invito a rispondere.
      if (out) out.textContent = !risposte || (manca && Math.max(a, c) === 0) ? "rispondi alle domande" : (manca ? "almeno " : "") + intervallo(Math.min(a, c), Math.max(a, c), d.valuta);
    }
    form.addEventListener("input", calcola);
    form.addEventListener("change", calcola);
    calcola();
    if (form.classList.contains("wv-a-passi")) passi(form);
  });

  // ---------------------------------------------------------------- prezzi mensili e annuali
  document.querySelectorAll("[data-wv-prezzi]").forEach(function (box) {
    var g = box.querySelector(".wv-periodo");
    if (!g) return;
    g.hidden = false;
    function metti(p) {
      box.setAttribute("data-periodo", p);
      g.querySelectorAll("button").forEach(function (b) { b.setAttribute("aria-pressed", b.getAttribute("data-periodo") === p ? "true" : "false"); });
      var k = p === "annuale" ? "data-a" : "data-m";
      box.querySelectorAll(".ew-prezzo-num[data-m], .wv-pp-alt[data-m]").forEach(function (n) { n.textContent = n.getAttribute(k); });
    }
    g.addEventListener("click", function (e) { var b = e.target.closest("button[data-periodo]"); if (b) metti(b.getAttribute("data-periodo")); });
  });

  // ---------------------------------------------------------------- configuratore
  document.querySelectorAll("form[data-wv-config]").forEach(function (form) {
    var out = form.querySelector("[data-wv-totale]"), riep = form.querySelector("[data-wv-riepilogo]");
    var box = form.closest(".wv-config"), foto = box && box.querySelector("[data-wv-foto]");
    var base = parseFloat(form.getAttribute("data-wv-base") || "0") || 0, valuta = form.getAttribute("data-valuta") || "€"; // non "data-base": moduli.js lo legge come indirizzo del sito per la sfida del captcha
    function calcola() {
      var tot = base, assoluto = null, righe = [], img = "";
      form.querySelectorAll(".wv-cf-gruppo").forEach(function (g) {
        var r = g.querySelector("input[type=radio]:checked");
        if (!r) return;
        if (r.hasAttribute("data-assoluto")) assoluto = parseFloat(r.getAttribute("data-assoluto"));
        else tot += parseFloat(r.getAttribute("data-prezzo") || "0") || 0;
        if (r.getAttribute("data-img")) img = r.getAttribute("data-img");
        var leg = g.querySelector("legend"), et = r.parentNode.querySelector("span");
        righe.push((leg ? leg.textContent : "") + ": " + (et ? et.firstChild.textContent.trim() : ""));
      });
      if (out) out.textContent = euro(assoluto !== null ? assoluto : Math.max(0, tot), valuta);
      if (riep && !form.querySelector('input[name="variante"]')) {
        riep.hidden = !righe.length;
        riep.innerHTML = "";
        righe.forEach(function (t) { var li = document.createElement("li"); li.textContent = t; riep.appendChild(li); });
      }
      if (foto) {
        var nuova = img || foto.getAttribute("data-base") || "";
        if (nuova && foto.getAttribute("src") !== nuova) { foto.setAttribute("src", nuova); foto.hidden = false; var seg = box.querySelector(".wv-cf-segnaposto"); if (seg) seg.hidden = true; }
      }
    }
    form.addEventListener("change", calcola);
    calcola();
  });

  // ---------------------------------------------------------------- calcolatore
  document.querySelectorAll("form[data-wv-calc]").forEach(function (form) {
    var d = json(form, "data-wv-calc");
    if (!d) return;
    var outN = form.querySelector("[data-wv-risultato]"), outF = form.querySelector("[data-wv-frase]");
    function campo(nome) { return form.querySelector('[data-nome="' + nome + '"]'); }
    function calcola() {
      var v = {}, testi = {};
      d.campi.forEach(function (c) {
        var el = campo(c.nome), x = el ? parseFloat(String(el.value).replace(",", ".")) : 0;
        if (!isFinite(x)) x = 0;
        if (el && el.min !== "" && x < parseFloat(el.min)) x = parseFloat(el.min);
        if (el && el.max !== "" && x > parseFloat(el.max)) x = parseFloat(el.max);
        v[c.nome] = x;
        testi[c.nome] = numIt(x, Math.floor(x) === x ? 0 : 2);
        if (el && el.type === "range") { var o = el.parentNode.querySelector("output"); if (o) o.textContent = testi[c.nome] + (o.getAttribute("data-unita") ? " " + o.getAttribute("data-unita") : ""); }
      });
      var r = vvFormula(d.formula, v);
      var s = r === null ? "-" : numIt(r, d.decimali) + (d.unita ? " " + d.unita : "");
      if (outN) outN.textContent = s;
      if (outF) {
        var frase = String(d.frase).split("{risultato}").join(s);
        Object.keys(testi).forEach(function (k) { frase = frase.split("{" + k + "}").join(testi[k]); });
        outF.textContent = frase;
      }
    }
    form.addEventListener("input", calcola);
    form.addEventListener("change", calcola);
    form.addEventListener("submit", function (e) { e.preventDefault(); calcola(); });
  });

  // ---------------------------------------------------------------- trova il servizio giusto
  document.querySelectorAll("[data-wv-trova]").forEach(function (box) {
    var d = json(box, "data-wv-trova"), form = box.querySelector("form");
    if (!d || !form) return;
    var ris = box.querySelectorAll(".wv-risultato");
    var guida = passi(form);
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (form.hasAttribute("data-wv-anteprima")) return;
      var punti = [];
      for (var k = 0; k < ris.length; k++) punti.push(0);
      for (var i = 0; i < d.domande.length; i++) {
        var r = form.querySelector('input[name="r[' + i + ']"]:checked');
        if (!r) { if (guida) guida.mostra(i, true); return; }
        (d.domande[i][+r.value] || []).forEach(function (n) { if (n < punti.length) punti[n]++; });
      }
      var max = Math.max.apply(null, punti), scelto = punti.indexOf(max);
      form.hidden = true;
      ris.forEach(function (x, k) { x.hidden = k !== scelto; });
      if (ris[scelto]) ris[scelto].focus();
      var url = box.getAttribute("data-stat");
      if (url && window.fetch) {
        var fd = new FormData();
        fd.append("azione", "trova"); fd.append("chiave", box.getAttribute("data-chiave")); fd.append("k", box.getAttribute("data-k"));
        fd.append("titoli", box.getAttribute("data-titoli")); fd.append("r", String(scelto));
        fetch(url, { method: "POST", body: fd, credentials: "same-origin" }).catch(function () {});
      }
    });
    box.addEventListener("click", function (e) {
      var a = e.target.closest("[data-wv-rifai]");
      if (!a || form.hasAttribute("data-wv-anteprima")) return;
      e.preventDefault();
      form.reset(); form.hidden = false;
      ris.forEach(function (x) { x.hidden = true; });
      if (guida) guida.mostra(0, true);
    });
  });

  // ---------------------------------------------------------------- buono regalo
  document.querySelectorAll("form[data-wv-buono]").forEach(function (form) {
    var box = form.closest(".wv-buono"), valuta = form.getAttribute("data-valuta") || "€";
    var imp = box.querySelector("[data-wv-br-importo]"), libero = form.querySelector("[data-wv-br-libero]");
    var campi = { da: box.querySelector("[data-wv-br-da]"), a: box.querySelector("[data-wv-br-a]"), msg: box.querySelector("[data-wv-br-msg]") };
    var pred = { da: campi.da ? campi.da.textContent : "", a: campi.a ? campi.a.textContent : "", msg: "" };
    function aggiorna() {
      var r = form.querySelector('input[name="importo"]:checked'), x = r ? r.value : "";
      if (libero) { libero.required = x === "libero"; libero.closest(".wv-campo").classList.toggle("wv-spento", x !== "libero"); }
      if (x === "libero") x = libero ? libero.value.replace(",", ".") : "";
      var n = parseFloat(x);
      if (imp) imp.textContent = isFinite(n) && n > 0 ? euro(n, valuta) : "- " + valuta;
      form.querySelectorAll("[data-wv-br-campo]").forEach(function (c) {
        var k = c.getAttribute("data-wv-br-campo");
        if (campi[k]) campi[k].textContent = c.value.trim() ? c.value.trim().slice(0, k === "msg" ? 600 : 100) : pred[k];
      });
    }
    form.addEventListener("input", aggiorna);
    form.addEventListener("change", aggiorna);
    if (libero) libero.addEventListener("focus", function () { var r = form.querySelector('input[name="importo"][value="libero"]'); if (r) { r.checked = true; aggiorna(); } });
    aggiorna();
  });

  // ---------------------------------------------------------------- spesso scelti insieme
  document.querySelectorAll("form[data-wv-insieme]").forEach(function (form) {
    var out = form.querySelector("[data-wv-totale]"), btn = form.querySelector("button[type=submit]");
    function calcola() {
      var c = 0, n = 0;
      form.querySelectorAll('input[name="p[]"]:checked').forEach(function (x) { c += parseInt(x.getAttribute("data-cent"), 10) || 0; n++; });
      if (out) out.textContent = numIt(c / 100, 2) + " €";
      if (btn) btn.disabled = n === 0;
    }
    form.addEventListener("change", calcola);
    calcola();
  });

  // ---------------------------------------------------------------- pagina del buono
  document.querySelectorAll("[data-wv-stampa]").forEach(function (b) { b.addEventListener("click", function () { window.print(); }); });

  // Dopo un invio, il fuoco sul messaggio di fatto o d'errore.
  var esito = document.querySelector(".wv .wv-ok, .wv .modulo-errore");
  // Il salto all'ancora (#wv-...) dopo il caricamento toglie il fuoco se l'ancora non si può focalizzare: l'ancora passa al
  // messaggio (che ha tabindex -1), così il browser stesso ci mette il fuoco; per sicurezza lo rimette anche lo script.
  if (esito && /[?&]wv=/.test(location.search)) {
    if (!esito.hasAttribute("tabindex")) esito.setAttribute("tabindex", "-1");
    var sez = esito.closest(".wv[id]");
    if (sez && location.hash === "#" + sez.id && !esito.id) { esito.id = sez.id; sez.removeAttribute("id"); }
    var metti = function () { setTimeout(function () { esito.focus({ preventScroll: false }); }, 0); };
    if (document.readyState === "complete") metti(); else window.addEventListener("load", metti);
  }
})();
