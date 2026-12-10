# Záloha WEB-Interia

Tento návod použite vždy na konci práce, pred vypnutím Codespace alebo pred väčšou úpravou webu.

## 1. Vytvorenie zálohy

1. Vo VS Code zvoľte **Terminal → New Terminal**. Dole sa otvorí nový terminál.
2. Ak v termináli nie ste v priečinku projektu, napíšte `cd /workspaces/WEB-Interia` a stlačte **Enter**.
3. Skopírujte iba tento príkaz: `./scripts/backup-full.sh`
4. Kliknite do **terminálu**, vložte tam príkaz a stlačte **Enter**. Samotné označenie alebo skopírovanie textu v návode zálohu nespustí.
5. Počkajte na správu `Full backup created:`. Pod ňou uvidíte presnú cestu k novému súboru `.tar.gz`. Ak terminál namiesto toho vypíše chybu, zálohu nepovažujte za hotovú.

## 2. Stiahnutie zálohy do PC

Priečinok `WEB-Interia-backups` v projekte je odkaz na zálohy uložené mimo projektu. Zmazanie Codespace môže odstrániť aj tieto zálohy, preto si archív stiahnite do PC.

1. Vo VS Code kliknite vľavo na ikonu súborov, teda **Explorer**.
2. V zozname priečinkov nájdite a otvorte `WEB-Interia-backups`.
3. Ak vidíte len staré zálohy, kliknite hore v **Exploreri** na **↻ Refresh (Obnoviť)**. Vyberte súbor `.tar.gz` s rovnakým dátumom a časom, aký vypísal terminál. Súbor `-git-status.txt` nie je záloha.
4. Kliknite na tento súbor pravým tlačidlom myši.
5. Kliknite na **Download**.
6. Počkajte na stiahnutie a súbor si nechajte uložený v PC, napríklad v priečinku `Dokumenty/WEB-Interia-zalohy`.

## 3. Obnova zálohy v PC

1. Nájdite v PC stiahnutý súbor `.tar.gz`.
2. Rozbaľte ho do nového prázdneho priečinka, napríklad `WEB-Interia-obnova`.
3. Vo VS Code zvoľte **File** -> **Open Folder**.
4. Vyberte priečinok `WEB-Interia`, ktorý vznikol po rozbalení zálohy.
5. V otvorenom priečinku spustite web ako obvykle.

Nerozbaľujte zálohu priamo cez aktuálny projekt. Najskôr ju vždy rozbaľte do nového priečinka.

## Automatická záloha pri štarte

Pri spustení webu cez `./start.sh` alebo `start.bat` sa plná záloha vytvorí automaticky, pokiaľ nie je vypnutá nastavením `WEB_AUTO_BACKUP=0`. Samotné otvorenie Codespace novú zálohu nevytvorí. Ak chcete uložiť aktuálnu prácu pred zatvorením, použite postup v časti 1.