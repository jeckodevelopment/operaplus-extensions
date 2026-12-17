# Verbale conclusivo — Audit di sicurezza Opera+

Data di chiusura: 11 dicembre 2026  
Esito: **completato nel perimetro concordato**. Chiusura approvata dal referente il 11 dicembre 2026.

## 1. Oggetto e perimetro

Revisione del codice di Opera+ Extensions e Opera+ Template, inclusi gli override e i confini di integrazione con Joomla, Atlas e JD Learn. Sono escluse l'amministrazione GitHub, la configurazione dell'hosting e la verifica indipendente della sicurezza interna di Joomla core o JD Learn. Il verbale non costituisce una certificazione di sicurezza né un penetration test.

## 2. Interventi ed evidenze

| Area | Esito e riferimento |
|---|---|
| ACL, CSRF, caricamenti e gallerie | Hardening e test; Extensions #47, #69; Template #172 |
| XSS e query SQL | Hardening e test; Extensions #48, Template #173 |
| Privacy, esecuzione e richieste outbound | Hardening e test; Extensions #49, Template #174 |
| Risorse, HTTP e API native | Hardening e test; Extensions #50, #51, Template #175, #176 |
| Dipendenze, CI e pacchetti | Pin, build riproducibili, lockfile npm e digest MySQL; Extensions #52, #67, Template #177, #190 |
| Diagnostica e regressioni | Errori sanitizzati; Extensions #55, Template #181 |
| Sitemap | Ripristino della selezione nativa e regression test HTTP; Extensions #64, #65 |
| Gallerie | Avviso sulla natura pubblica dei file e inventario conservativo; Extensions #69 |

Dettaglio tecnico: [registro dell'audit](audit-register.md), [gallerie](gallery-controls.md), [supply chain](supply-chain.md) e documentazione associata nei due repository.

## 3. Collaudi

Il referente ha dichiarato superati **33/33 casi funzionali** nello staging, inclusa la conferma della sitemap contenuti (HTTP 200, 17 URL nel riscontro del referente). Non attribuire a tale collaudo il significato di una verifica completa di tutte le combinazioni ACL.

| Repository | Ultimo commit applicativo auditato | CI |
|---|---|---|
| Extensions | `930009c98b9389d612721ce1b52b8ca93f1aebad` | [Qualità](https://github.com/jeckodevelopment/operaplus-extensions/actions/runs/48888849424), [lifecycle](https://github.com/jeckodevelopment/operaplus-extensions/actions/runs/48888849417), [upload](https://github.com/jeckodevelopment/operaplus-extensions/actions/runs/48888849360): tutti superati |
| Template | `735297f0a795e56b303fa85cbe1fabf4a68c8b1e` | [Qualità](https://github.com/jeckodevelopment/tpl_operaplus/actions/runs/48882530991), [lifecycle](https://github.com/jeckodevelopment/tpl_operaplus/actions/runs/48882531063): entrambi superati |

Lifecycle su Joomla 6.0.0 e 6.2.1. Test di installazione, upgrade, gestione gallerie, CSRF, permessi, rendering di articoli riservati, metadati privati, form aula e visibilità dei feedback quiz; distinguere test unitari/fixture, prove native e dichiarazioni del collaudatore.

## 4. Release stabili

- [Opera+ Extensions 2.4.1](https://github.com/jeckodevelopment/operaplus-extensions/releases/tag/v2.4.1): SHA-256 del pacchetto cumulativo `3443cd75a8c8f6b0aeef844348a680dc2588b80b57edfd284190d2f38e7817e1`. [Pubblicazione e feed verificati](https://github.com/jeckodevelopment/operaplus-extensions/actions/runs/48880098855).
- [Opera+ Template 2.4.2](https://github.com/jeckodevelopment/tpl_operaplus/releases/tag/v2.4.2): SHA-256 `1f969e10c569cd21229ba7005c8edcd00e186a0f264857df30e85897a63b4335`. [Pubblicazione](https://github.com/jeckodevelopment/tpl_operaplus/actions/runs/48880064965) e [feed verificato](https://github.com/jeckodevelopment/tpl_operaplus/actions/runs/48880884200).

Le successive modifiche CI e l'intervento #69 sono su main; la #69 non è inclusa nell'asset stabile 2.4.1 già pubblicato. Non è stato pubblicato un nuovo pacchetto stabile né eseguita una installazione in produzione.

## 5. Riconciliazione delle issue

| Issue | Stato conclusivo |
|---|---|
| [Extensions #57](https://github.com/jeckodevelopment/operaplus-extensions/issues/57) | Completata nel perimetro concordato |
| [Extensions #59](https://github.com/jeckodevelopment/operaplus-extensions/issues/59) | Completata nel perimetro concordato |
| [Extensions #60](https://github.com/jeckodevelopment/operaplus-extensions/issues/60) | Completata |
| [Extensions #61](https://github.com/jeckodevelopment/operaplus-extensions/issues/61) | Release completata |
| [Template #184](https://github.com/jeckodevelopment/tpl_operaplus/issues/184) | Completata nel perimetro concordato |
| [Template #185](https://github.com/jeckodevelopment/tpl_operaplus/issues/185) | Release completata |
| [Extensions #56](https://github.com/jeckodevelopment/operaplus-extensions/issues/56), [#58](https://github.com/jeckodevelopment/operaplus-extensions/issues/58), [Template #182](https://github.com/jeckodevelopment/tpl_operaplus/issues/182), [#183](https://github.com/jeckodevelopment/tpl_operaplus/issues/183) | Archiviate come non pianificate, non dichiarate superate |

## 6. Limiti ed esito finale

Nessuna nuova vulnerabilità concreta dimostrata nel codice esaminato alla chiusura. Restano documentate le seguenti limitazioni: nessuna prova live completa con due redattori o due studenti; i permessi interni di JD Learn restano responsabilità del componente; immagini e metadati delle gallerie sono pubblici secondo la scelta approvata; limite candidati sitemap applicato dopo la lettura dal database; sicurezza effettiva di hosting, log, filesystem, header, CSP e protezione dei branch non attestata; ambiente CI e tool upstream non completamente ermetici.

Le verifiche non svolte non sono conteggiate come superate. Il 100% indica la conclusione del perimetro concordato, non l'assenza assoluta di vulnerabilità. Nessun ulteriore intervento implementativo richiesto nell'ambito concordato. Eventuali nuovi interventi richiedono una motivazione concreta e approvazione del referente.
