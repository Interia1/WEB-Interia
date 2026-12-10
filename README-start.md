# WEB-Interia - Spustenie na PC aj mobile

Toto je novy, jednoduchy postup bez obchadzok.

## Co sa spusta

- Laravel server na porte `8000`
- Meilisearch na porte `7700` pri spusteni cez Docker Compose
- Host `0.0.0.0` (dostupne na PC aj na mobile v rovnakej sieti)
- V Codespaces sa lokalny Meilisearch spusti pri starte kontajnera a index produktov sa obnovi; vyzaduje nainstalovany program `meilisearch`.
- V Codespaces sa pre web pouziva verejna URL portu `8000`

## Odporucane spustenie s vyhladavanim

```bash
docker compose up -d --build
docker compose exec app php artisan scout:sync-index-settings
docker compose exec app php artisan scout:import "App\\Models\\Product"
```

Prve dva Scout prikazy staci spustit po prvom nasadeni alebo po zmene nastaveni indexu. Dalsie vytvorene, upravene a vymazane produkty synchronizuje Scout automaticky.

## Windows

1. Otvorte priecinok `WEB-Interia`.
2. Spustite `start.bat` (alebo `OTVOR_WEB.bat`).
3. Skript vypise:
   - PC URL: `http://127.0.0.1:8000`
   - Mobile URL: `http://<LAN_IP>:8000`

## Mac / Linux

1. V termine prejdite do projektu:

```bash
cd WEB-Interia
```

2. Spustite:

```bash
chmod +x start.sh
./start.sh
```

3. Skript vypise:
   - PC URL: `http://127.0.0.1:8000`
   - Mobile URL: `http://<LAN_IP>:8000`

## Codespaces (PC aj mobil)

Pri starte aj pripojeni sa aplikacia spusta automaticky. Ak sa stranka neotvori,
start mozete zopakovat prikazom `bash .devcontainer/codespace-start.sh`.

1. Spustite `./start.sh` v Codespace terminali.
2. Otvorte URL portu `8000` z panelu Ports.
3. Port `8000` musi byt `Public`.

Poznamka:
- Nepouzivajte `localhost` v mobile.
- V mobile otvarajte bud `http://<LAN_IP>:8000` (lokalna siet), alebo Codespaces public URL.

## Ak to nefunguje

1. Overte, ze bezi server na 8000:

```bash
curl -I http://127.0.0.1:8000
```

2. Ak je port obsadeny inou appkou, zastavte ju.
3. V Codespaces nastavte port 8000 na Public a otvorte URL z panelu Ports.
4. Ak sa produkt neda ulozit pre chybu Meilisearch, overte `curl http://127.0.0.1:7700/health`.
   Chyby lokalneho vyhladavania najdete v `/tmp/web-interia-meilisearch.log`; po obnoveni sluzby
   spustite `php artisan scout:sync-index-settings` a `php artisan scout:import 'App\Models\Product'`.
