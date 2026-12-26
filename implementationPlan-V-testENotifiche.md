# Implementation plan — test prima del deploy e notifiche Telegram (eseguito)

1. Job `test` prima di `build` nel workflow di deploy (in unlimiteddb c'era già).
2. `.github/notify.sh`: notifiche di inizio, successo ed errore per test e build; errore del job di deploy.
3. README e todo.

## Da fare a mano
- Secret della repo: `TELEGRAM_BOT_TOKEN` e `TELEGRAM_CHAT_ID`.
- Sul server: nuovo `~/scripts/deploy-image.sh` e file `~/scripts/telegram.env` con le stesse due variabili (`chmod 600`).
