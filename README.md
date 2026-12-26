# Foto

Sito di gallerie fotografiche di eventi (cortei, presìdi, iniziative), con foto di più autori, download degli originali (singoli o ZIP) e audio opzionale per evento. È la ricostruzione da zero del vecchio sito statico su GitHub Pages (progetto `oldFoto`, analisi e decisioni in `..\oldFoto\AnalyzeForRefactor.md`).

> **Questo README descrive il progetto così com'è oggi**, non come sarà a fine piano. Roadmap e stato di avanzamento: [`todo.md`](todo.md); piano in corso: [`implementationPlan-gestioneFotoFuoriDaGit.md`](implementationPlan-gestioneFotoFuoriDaGit.md).

## How to use

Sviluppo locale con Docker, sito su **http://localhost:88**:

```bash
docker compose -f docker-compose.dev.yml up -d --build   # prima volta e dopo ogni modifica al codice (il codice sta nell'immagine)
docker compose -f docker-compose.dev.yml exec app php artisan migrate
# copia le foto di prova in storage/app/public/rickymandich/<AAAA MM GG - descrizione>/
docker compose -f docker-compose.dev.yml exec app php artisan media:sync
docker compose -f docker-compose.dev.yml logs -f worker   # generazione delle versioni
docker compose -f docker-compose.dev.yml down             # ferma tutto (con -v cancella anche il database)
```

Il database è MariaDB (porta 3307 sull'host per i client SQL). Pagine pubbliche non ancora implementate: per ora si verifica con i test e con `GET http://localhost:88/download/zip?eventi[]=AAAA-MM-GG`.

Sul server (`foto.mandich.dev`): `bash/upload-event.sh "<cartella-evento>" rickymandich` invia un evento (con la percentuale sul totale dell'evento), `bash/upload-all.sh` li invia tutti (setup iniziale), poi `cd ~/sites/foto && docker compose exec -T app php artisan media:sync`. Il deploy parte da un push sul branch `laravel`.

Dettagli nelle sezioni seguenti; come è fatto il compose di sviluppo (e in cosa differisce da quello di `unlimiteddb`) è spiegato al punto 7.5 del piano.

## Stato attuale

Tutti i piani da **01 a 09** sono stati implementati e verificati con la suite di test Pest (59 test passati, 187 asserzioni):

- **Piano 01**: Layout Blade con tema scuro, componenti base (`layout`, `icon`, `badge`, `button`), icone Heroicons SVG integrate, pagine d'errore (404, 419, 429, 500, 503) e comando `php artisan media:demo`.
- **Piano 02**: Gestione logica e query di selezione `GallerySelection` per evento, autore o selezioni multiple in AND con generazione ZIP coerente.
- **Piano 03**: Home page (`/`) con elenco degli eventi dal più recente, copertine con responsive `srcset`, badge conteggi e paginazione.
- **Piano 04**: Pagina della galleria (`/eventi/{data}` e `/galleria`) lato server con visualizzazione carosello e griglia, chip filtri autore e download ZIP.
- **Piano 05**: Visualizzatore foto interattivo vanilla JS a scroll-snap: carosello con gestione memoria, tastiera (frecce, Home, End, Spazio, G, F), fullscreen e autoplay.
- **Piano 06**: Riproduttore audio di sottofondo della selezione con coda Fisher-Yates, supporto Media Session API e volume memorizzato in localStorage.
- **Piano 07**: Pagine autori (`/autori` e `/autori/{slug}`) con markdown sanificato, link contatti sicuri e selezione multi-evento per download/visualizzazione combinata.
- **Piano 08**: Open Graph e Twitter card responsive per foto specifiche (`?f=`), indicizzazione disattivata per default con header `X-Robots-Tag` e sitemap dinamica (`/sitemap.xml`).
- **Piano 09**: Content Security Policy (CSP) senza CDN, security headers (`X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`), compressione gzip e cache immutabile degli asset.

## Come funziona

Foto e audio stanno **fuori da git**, nel disk `public` di Laravel (`storage/app/public`), con questa struttura (uguale sul PC e sul server):

```
storage/app/public/
├── <autore>/
│   ├── autore.md                          # dati dell'autore, facoltativo (esempio: docs/autore.example.md)
│   └── <AAAA MM GG - descrizione>/        # una galleria: un autore, un evento
│       ├── *.JPG                          # originali (jpg, jpeg, png, webp)
│       └── *.mp3                          # audio opzionale (mp3, aac, m4a, ogg, wav)
└── _derived/{web,thumb}/<id foto>.webp    # versioni generate: non modificare a mano
```

Flusso di lavoro:

1. Si invia la cartella dell'evento al server con `bash/upload-event.sh <cartella-evento> <autore>` (rsync su SSH, riprende se interrotto; mostra la percentuale sul totale dell'evento). Per il setup iniziale `bash/upload-all.sh` invia in sequenza tutti gli eventi presenti in `storage/app/public` (e gli `autore.md`), senza fermarsi se uno fallisce.
2. Sul server `php artisan media:sync` scansiona il disco (**il filesystem è la source of truth**) e allinea il database; parte da solo all'avvio del worker, a ogni deploy e ogni giorno, e si può lanciare a mano subito dopo un upload.
3. Per ogni foto nuova o modificata `media:sync` mette in coda `GeneratePhotoVersionsJob`, che crea la versione **web** (lato lungo 1920 px) e la **miniatura** (480 px) in WebP qualità 80. L'originale resta quello scaricabile.
4. nginx serve originali e versioni da `/storage/...`; gli originali si scaricano uno a uno (link con `download`) o in ZIP.

Regole della sincronizzazione (`app/Services/Media/MediaSynchronizer.php`):

- Gli eventi si identificano dalla **data** (un evento al giorno); un evento può avere una galleria per autore. Il titolo dell'evento è quello della prima galleria in ordine alfabetico di cartella autore; se i titoli differiscono (a parte maiuscole e spazi) `media:sync` stampa un avviso.
- Cartelle che iniziano con `_` o `.` non sono mai autori; cartelle evento con nome non conforme, data non valida o data duplicata per lo stesso autore sono ignorate con un avviso.
- Se un file, una galleria o un autore spariscono dal disco vengono tolti dal database e vengono cancellate le versioni generate, **mai gli originali**. Gli eventi rimasti senza gallerie vengono eliminati.
- È **idempotente**: senza modifiche sul disco non cambia nulla e non mette in coda job. Una foto viene rielaborata se cambiano dimensione o data di modifica, o se mancano le versioni su disco.
- Protezione: se non trova nessuna cartella autore ma il database contiene dati, si ferma (storage non montato?). `--allow-empty` forza.
- `--dry-run` esegue tutto in una transazione che viene annullata: niente scritture, niente job.

`autore.md` ha un front matter YAML con `nome` e `recapiti` (tutti facoltativi) seguito da una descrizione in markdown: vedi [`docs/autore.example.md`](docs/autore.example.md).

## Comandi

```bash
php artisan media:sync               # allinea il DB con le cartelle su disco
php artisan media:sync --dry-run     # mostra cosa cambierebbe, senza scrivere
php artisan media:sync --allow-empty # consente la sincronizzazione senza cartelle autore
php artisan queue:work               # elabora la coda (generazione delle versioni)
composer test                        # test Pest
```

Download ZIP: `GET /download/zip?eventi[]=2025-09-20&autori[]=anna` (almeno uno dei due parametri; le selezioni si combinano in AND; max 6 richieste al minuto per IP). Risposta 422 senza parametri o con date non valide, 404 se non ci sono foto.

## Stack

| Livello | Tecnologia |
|---|---|
| Backend | PHP 8.2+, Laravel 12 |
| Immagini | Intervention Image 3 (driver GD), WebP |
| ZIP | `maennchen/zipstream-php` (streaming, modalità STORE) |
| Front matter | `symfony/yaml` |
| Test | Pest 3 |
| Frontend | Blade, Tailwind CSS 4, Vite 7 |
| Code, cache, sessioni | driver `database` |
| Infrastruttura | Docker (php-fpm + nginx + worker supervisord), Traefik su VM Oracle, deploy con GitHub Actions → ghcr.io (stesso schema di `unlimiteddb`) |

## Struttura del codice

| Percorso | Contenuto |
|---|---|
| `config/photos.php` | disk, cartella `_derived`, estensioni, parametri delle versioni, regex del nome cartella evento |
| `.env-overrides` | variabili d'ambiente NON sensibili, tracciate in Git; caricate da `bootstrap/app.php` prima del `.env` (vincono su di esso). Oggi vuoto; niente segreti |
| `database/migrations/` | `authors`, `events`, `galleries`, `photos`, `tracks` (le colonne dei nomi file usano una collation esatta su MariaDB, vedi `app/Support/DatabaseCollation.php`) |
| `app/Models/` | `Author`, `Event`, `Gallery`, `Photo`, `Track`; `Photo::url()` e `Track::url()` costruiscono gli URL pubblici (`app/Support/PublicUrl.php`) |
| `app/Services/Media/MediaSynchronizer.php` | logica di `media:sync` |
| `app/Services/Media/PhotoVersionGenerator.php` | creazione di web e miniatura |
| `app/Jobs/GeneratePhotoVersionsJob.php` | job in coda (uno alla volta, timeout 120 s, 3 tentativi) |
| `app/Http/Controllers/DownloadController.php` | ZIP in streaming |
| `tests/Feature/Media/` | test di sincronizzazione, versioni e ZIP; helper in `tests/Pest.php` |
| `docker/`, `Dockerfile`, `docker-compose*.yml`, `deploy/`, `.github/workflows/` | infrastruttura |
| `bash/upload-event.sh` | invio di un evento al server |
| `bash/upload-all.sh` | invio di tutti gli eventi locali (setup iniziale) |

## Setup locale

Prerequisiti: PHP 8.2+ con estensioni `gd` (con jpeg e webp) ed `exif`, Composer, Node 20+ e un database raggiungibile (vedi `.env.example`; i test usano SQLite in memoria).

```bash
composer install     # la prima volta dopo aver aggiunto le dipendenze: composer update intervention/image maennchen/zipstream-php symfony/yaml
composer run setup   # crea .env, genera la chiave, migra, builda gli asset
composer run dev     # server, code e Vite insieme
composer test        # test Pest
```

In alternativa con Docker: `docker compose -f docker-compose.dev.yml up -d --build` (sito su http://localhost:88, MariaDB sulla porta 3307, worker incluso). Metti le foto di prova in `storage/app/public/<autore>/<AAAA MM GG - descrizione>/` e lancia `docker compose -f docker-compose.dev.yml exec app php artisan media:sync`.

## Variabili d'ambiente

`.env` (non tracciato, contiene i segreti; base: `.env.example`) e `.env-overrides` (tracciato, solo valori non sensibili, stesso meccanismo di `unlimiteddb`). `bootstrap/app.php` carica `.env-overrides` **prima** del `.env`, quindi le sue variabili vincono, anche su quelle impostate dal compose (`environment`). Il file finisce nell'immagine Docker (non è in `.dockerignore`): dopo averlo modificato serve una nuova build.

## Deploy (VM Oracle)

Come `unlimiteddb`: push sul branch `laravel` → GitHub Actions costruisce l'immagine `ghcr.io/rickymandich/foto:laravel` → la VM la scarica con `~/scripts/deploy-image.sh foto laravel`, che usa `deploy/pre-deploy.sh` e `deploy/post-deploy.sh`. Un push che tocca solo file `.md` non avvia il deploy. Sito in `~/sites/foto` su `foto.mandich.dev` (DNS già puntato alla VM). Il `.env` di produzione si crea a mano sul server.

Note di infrastruttura:

- Gli originali arrivano da rsync e restano dell'utente host (file 644, cartelle 755): il container li legge, scrive solo in `storage/app/public/_derived` (l'entrypoint non fa `chown -R` su tutto `storage`).
- La VM ha meno di 1 GB di RAM: un solo worker, una foto alla volta (`--memory=200`, `memory_limit=256M`). `retry_after` della coda (180 s) deve restare superiore al timeout del job (120 s).
- `media:sync` parte da solo in tre momenti: all'avvio del container `worker` (programma `media-sync-boot` di `docker/supervisor/worker.conf`, vale anche dopo un riavvio della VM), a ogni deploy (`deploy/post-deploy.sh`, dopo `migrate`) e ogni giorno a mezzanotte (`Schedule::command('media:sync')->daily()` in `routes/console.php`, eseguito dal programma `laravel-schedule` = `schedule:work` nel worker). Dopo un upload si può lanciarlo a mano per non aspettare: `docker compose exec -T -u www-data app php artisan media:sync` (`-u www-data` per non creare file di log del root). Se due sincronizzazioni si sovrappongono, la seconda esce con "Una sincronizzazione è già in corso" (lock): innocuo. In sviluppo (`docker-compose.dev.yml`) il worker non ha supervisord, quindi niente scheduler né sync all'avvio: si lancia a mano.
- Il database di produzione è MariaDB dedicato (servizio `db` di `docker-compose.yml`); resta da verificare in Fase 0.1 che la RAM della VM basti.

## Convenzioni di sviluppo

- Non modificare mai i file dei framework e delle dipendenze (`vendor/`, `node_modules/`).
- Leggere e rispettare le regole in `.agent/rules/*.md` se presenti (oggi non ce ne sono).
- Flusso per ogni modifica non banale: analisi, piano `implementationPlan-{cosaDaFare}.md` nella radice, esecuzione, rinomina in `implementationPlan-V-{cosaDaFare}.md`. Per modifiche molto piccole il piano non serve.
- Tenere aggiornati `todo.md` e questo README di pari passo con il codice effettivamente implementato.

## Logo e icone

Il logo del sito è la cornice personale (`https://mandich.dev/main-logo.svg`) con dentro `public/icon.svg`, il ritratto del fotografo ridisegnato a tracciati vettoriali (nessuna immagine incorporata) e ritagliato a esagono. Lo stage `icon-builder` del `Dockerfile` scarica la cornice, la compone con `docker/icons/compose-logo.py` (riserva: `docker/icons/main-logo.svg`) e genera le icone in `public/build/icons`. Header, apple-touch e manifest usano il logo composto; così come le favicon della scheda. Build-arg: `LOGO_URL`, `LOGO_CACHEBUST`. Senza Docker la cartella non esiste e l'header mostra solo il nome.

## Test, build e notifiche

- Il workflow di deploy esegue in ordine `test` (`composer test` su PHP 8.2), `build` e `deploy`: se un passo fallisce i successivi non partono.
- `test` e `build` mandano su Telegram inizio, successo ed errore con `.github/notify.sh`. Servono i secret della repo `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID` (senza, i messaggi vengono saltati).
- Le notifiche del deploy (inizio, riuscito, fallito con vecchia versione online, sito down) le manda `~/scripts/deploy-image.sh` sul server, che legge `~/scripts/telegram.env`.

### Quando il deploy viene saltato

- Push di soli file `.md`: il workflow non parte.
- Solo `bash/*.sh`, `.github/` o il numero di versione in `.env-overrides` (oltre ai `.md`): girano i test, ma non build e deploy. Lo decide `.github/needs-deploy.sh`, confrontando con l'ultimo deploy riuscito.
- Di conseguenza una modifica al workflow che cambia la build ha effetto al primo deploy: per farlo subito, Actions → workflow di deploy → «Run workflow».

### Commit e workflow dal terminale

`bash bash/all.sh -m "messaggio"` fa commit e push, poi lancia `bash/watch-run.sh`, che mostra l'avanzamento del workflow e il log di ogni job appena finisce (serve `gh` autenticato). Con `-n` committa solo ciò che è già in staging.
