// 2.48.1: la tela dell'editor si riempie anche se editor.js arriva in ritardo. uso: node prove/prova-editor-tela.js <base> [utente] [password] [id pagina]
const { chromium } = require('playwright');
(async () => {
  const B=process.argv[2], U=process.argv[3]||'prova', P=process.argv[4]||'Collaudo-Officina-2026', ID=process.argv[5]||'1', ritardo=2500;
  const b = await chromium.launch(); const p = await b.newPage({viewport:{width:1400,height:900}});
  const err=[]; p.on('pageerror', e=>err.push(e.message));
  await p.goto(B+'/admin/login.php'); await p.fill('#username',U); await p.fill('#password',P); await p.click('button[type=submit]'); await p.waitForLoadState('networkidle');
  await p.route('**/assets/editor/editor.js*', async r => { await new Promise(x=>setTimeout(x, ritardo)); await r.continue(); });
  let ok=0; const N=5;
  for (let i=0;i<N;i++) { await p.goto(B+'/admin/editor.php?tipo=pagine&id='+ID+''); await p.waitForTimeout(ritardo+3000);
    const fr=p.frames().find(f=>f!==p.mainFrame()); const n = fr ? await fr.locator('#ed-pagina [data-ed-id]').count() : -1; if (n>0) ok++; }
  console.log((ok===N?'':'KO ') + 'tela piena ' + ok + ' su ' + N + (err.length? ' errori: '+err.join(' | '):'')); console.log(ok + ' su ' + N + (ok===N?' OK':''));
  await b.close();
})();
