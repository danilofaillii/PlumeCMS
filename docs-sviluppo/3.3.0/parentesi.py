#!/usr/bin/env python3
"""3.3.0: dentro una parentesi già aperta, "capitolo N (manuale X)" diventa "capitolo N, manuale X" (niente parentesi doppie).
uso: python3 docs-sviluppo/3.3.0/parentesi.py cms/docs/manuale-*.md (dopo dividi-manuale.py)"""
import re, sys
for f in sys.argv[1:]:
    out = []
    for riga in open(f, encoding='utf-8').read().split('\n'):
        if riga.startswith('!['):
            out.append(riga); continue
        res, prof, i = '', 0, 0
        while i < len(riga):
            m = re.match(r' \(manuale (generale|widget|marketing|CRM|sicurezza)\)', riga[i:])
            if m and prof >= 1:
                res += ', manuale ' + m.group(1); i += len(m.group(0)); continue
            if m:
                res += m.group(0); i += len(m.group(0)); continue
            c = riga[i]
            prof += 1 if c == '(' else (-1 if c == ')' and prof > 0 else 0)
            res += c; i += 1
        out.append(res)
    open(f, 'w', encoding='utf-8').write('\n'.join(out))
