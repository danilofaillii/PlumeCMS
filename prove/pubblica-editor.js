// 2.64.0: "Pubblica" nell'editor per le prove. Per articoli e pagine, se manca il titolo per Google, la descrizione o l'immagine, si apre
// la finestra "Ti mancano N cose" (proposta 24) al posto della conferma: qui si sceglie "Pubblica lo stesso", come farebbe chi vuole
// pubblicare comunque. Senza la finestra resta la conferma di sempre (la accettano pnConferme o il gestore dei dialoghi della prova).
// uso: await require('./pubblica-editor.js')(p)  ->  'mancano' | 'ok' | 'tempo'
module.exports = async function pubblicaEditor(p, attesa = 5000) {
  await p.click('#ed-pubblica');
  const fine = Date.now() + attesa;
  while (Date.now() < fine) {
    if (await p.locator('#ed-dialogo-mancano[open]').count()) { await p.click('#ed-mancano-pubblica'); return 'mancano'; }
    const s = await p.locator('#ed-stato').innerText().catch(() => '');
    if (/Pubblicata|Pubblico/.test(s)) return 'ok';
    await p.waitForTimeout(150);
  }
  return 'tempo';
};
