# Piano: logo Hexmire

## In breve
Il logo del sito diventa la cornice Hexmire (servita da mandich.dev) con dentro il simbolo del sito (`public/icon.svg`).

## Passi
1. Nuovo stage `icon-builder` e `generate-icons.sh`.
2. nginx: `/favicon.ico` dalle icone generate, `manifest-src` nella CSP.
3. Layout: apple-touch, manifest e logo nell'header.
4. Workflow: `LOGO_CACHEBUST`. README e `todo.md`.

## Verifica da fare dopo il merge
1. Build dell'immagine: nel log deve comparire "Cornice scaricata" (o l'avviso della copia di riserva).
2. Controllare header, scheda del browser e icona aggiunta alla schermata Home.
