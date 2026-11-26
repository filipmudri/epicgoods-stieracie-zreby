# EPICGOODS – Stieracie žreby (demo)

Demo konfigurátora a stieracieho žrebu pre e-shop [epicgoods.dev](https://epicgoods.dev/), postavené na **Laravel 12**.

- **Administrácia** (`/marketing/stieracie-zreby`) – nastavenie výhier: emoji, názov, typ (zľava 1 – 7 € / darček / bez výhry), hodnota a percentuálna šanca. Každú ďalšiu výhru pridáš novým riadkom.
- **Zákaznícky pop-up** – po kliknutí na „Zobraziť žreb“ sa podľa aktuálnych nastavení vygeneruje žreb s tromi emoji, ktorý sa zotiera myšou (alebo prstom). Keď sú odkryté všetky tri emoji, zobrazí sa výsledok a vygenerovaný kupón.

## Spustenie

Požiadavky: PHP 8.2+ (rozšírenia `pdo_sqlite`, `intl`, `mbstring`), Composer. Node.js nie je potrebný – frontend je už zbuildený v `public/build`.

```bash
composer run setup     # composer install, .env, APP_KEY, SQLite DB, migrácie + predvolené výhry
php artisan serve      # http://localhost:8000
```

Alebo ručne:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite          # Windows: type nul > database\database.sqlite
php artisan migrate --seed
php artisan serve
```

Testy: `php artisan test`

Úprava frontendu: `npm install && npm run dev` (alebo `npm run build`).

> Na Windows skontroluj, že v `php.ini` máš povolené `extension=pdo_sqlite`, `extension=intl` a `extension=fileinfo`.

## Nasadenie na Render.com (zadarmo)

Repozitár obsahuje `Dockerfile` (PHP 8.4 + Apache) a `render.yaml` (Blueprint).

1. Render Dashboard → **New → Blueprint** → vyber tento GitHub repozitár → **Apply**.
2. Po builde (cca 3 – 5 min) je demo na adrese `https://<názov>.onrender.com`.

Poznámky k free plánu:

- Služba sa po 15 min nečinnosti uspí; prvé načítanie potom trvá cca minútu.
- Disk je dočasný – pri každom štarte sa vytvorí čistá SQLite databáza s predvolenými výhrami (`docker/entrypoint.sh`), takže hodnotiteľ vždy začína s čistým demom.
- `APP_KEY` sa vygeneruje pri štarte, ak nie je zadaný v Environment.

## Ako to funguje

Demo má dve časti (prepína sa v tmavej lište úplne hore):

| Stránka | URL | Čo robí |
|---|---|---|
| Administrácia žrebu | `/marketing/stieracie-zreby` | nastavenie výhier, štatistiky, testovací žreb („Zobraziť žreb“) |
| Košík (zákazník) | `/objednavka` | simulácia objednávky, uplatnenie kupónu zo žrebu |
| Ďakovná stránka | `/objednavka/{číslo}/dakujeme` | žreb k objednávke nad 50 € – otvorí sa automaticky |

```
[Admin] Zobraziť žreb ─POST /marketing/stieracie-zreby/nahlad──► testovací žreb z AKTUÁLNEHO formulára (bez uloženia)
[Admin] Uložiť ────────PUT  /marketing/stieracie-zreby─────────► validácia (súčet = 100 %, unikátne emoji, zľava 1–7 €)
[Zákazník] objednávka ─POST /objednavka─────────────────────────► objednávka; ak je suma > 50 €, vylosuje sa k nej žreb
[Zákazník] stieranie ──POST /zreby/{uuid}/policka───────────────► zapamätá zotreté políčka (pokračovanie po zatvorení)
[Zákazník] 3/3 políčka ─POST /zreby/{uuid}/odhalit──────────────► výhra + kupón (až teraz, nie skôr)
[Zákazník] kupón ──────GET  /kupony/{kód}  +  POST /objednavka──► zľava/darček v ďalšej objednávke, kupón sa označí ako použitý
```

### Backend (`app/`)

| Súbor | Účel |
|---|---|
| `Enums/PrizeType.php` | typy výhier: `discount`, `gift`, `none` |
| `Models/ScratchPrize.php` | nastavenie výhry (emoji, názov, typ, hodnota, šanca, poradie) |
| `Models/ScratchTicket.php` | žreb – objednávka (1:1), snapshot výhry, symboly, zotreté políčka, kupón, platnosť, použitie kupónu |
| `Models/Order.php` | zjednodušená objednávka (položky, medzisúčet, zľava, kupón) |
| `Services/ScratchCard/PrizeDrawer.php` | vážený náhodný výber; šance sa prevedú na celé čísla (32,5 % → 3250) |
| `Services/ScratchCard/SymbolGenerator.php` | výhra = 3 rovnaké emoji; prehra = nikdy 3 rovnaké (často 2 rovnaké – „takmer výhra“) |
| `Services/ScratchCard/CouponGenerator.php` | kódy typu `EPIC-2EUR-7KQ9MX`, `EPIC-GIFT-H3TZ8R` (bez zameniteľných znakov 0/O, 1/I/L) |
| `Services/ScratchCard/ScratchCardService.php` | ukladanie nastavení, náhľad, vytvorenie žrebu, postup stierania, odhalenie |
| `Services/Shop/CheckoutService.php` | výpočet košíka v centoch, overenie kupónu, objednávka + žreb |
| `Http/Requests/*` | validácia nastavení výhier a objednávky |

Rozhodnutia:

- **Jeden žreb na objednávku.** Žreb sa vylosuje pri vytvorení objednávky a je k nej pevne priradený – zatvorením a znovuotvorením sa nedá „prelosovať“. Zotreté políčka si server pamätá.
- **Výsledok sa losuje na serveri** a kupón sa klientovi vydá až po zotretí všetkých políčok – nedá sa vyčítať z odpovede skôr.
- **Testovací žreb v administrácii** používa aktuálny (aj neuložený) stav formulára, je označený „Test“ a jeho kupón sa v pokladni nedá uplatniť.
- **Kupón:** jednorazový, platí 30 dní (`SCRATCH_COUPON_VALID_DAYS`), nedá sa kombinovať; zľava nikdy neprekročí hodnotu tovaru. Nárok na nový žreb sa počíta zo sumy **po** zľave.
- **Žreb dostane objednávka NAD 50 €** (50,00 € presne ešte nie) – hranica je v `config/scratch.php`.
- **Žreb si drží snapshot výhry** – zmena nastavení neovplyvní už vydané žreby.

### Frontend (`resources/`)

Blade + čistý JavaScript (Vite), bez frameworku.

- `js/scratch-card.js` – stieracia vrstva na `<canvas>` (`destination-out`), Pointer Events (myš, pero, dotyk). Každé políčko sa odkryje samostatne, keď je zotretých 75 % jeho stredu (náročnosť sa nastavuje konštantami na začiatku súboru); po odkrytí všetkých troch vrstva zmizne.
- `js/thanks.js`, `js/checkout.js` – banner so žrebom podľa jeho stavu (nový / rozotretý / výhra / prehra) a košík so živým prepočtom, kupónom a ukazovateľom „ešte X € do žrebu“.
- `js/emoji.js` – emoji ako 3D obrázky Microsoft Fluent Emoji (MIT, `public/emoji/`), aby vyzerali rovnako na každom systéme; vlastné emoji mimo sady sa zobrazia ako systémové.
- `js/scratch-modal.js` – pop-up: žreb (nový aj rozotretý), „pop“ pri každom odkrytom políčku, zvýraznenie tretieho políčka pri dvoch rovnakých, výsledok s kupónom (kopírovanie, „Uplatniť v košíku“), konfety, Esc / klik mimo, focus trap.
- `js/sound.js` – zvuky cez Web Audio API (bez audio súborov): šúchanie počas stierania podľa rýchlosti ťahu, „šuch“ pri odhalení, znelka pri výhre, krátky tón pri prehre. V pop-upe je tlačidlo na stlmenie (pamätá si ho v `localStorage`).
- `js/prize-editor.js` – editor riadkov, výber emoji, živý súčet percent s grafom rozdelenia a tlačidlom „Dorovnať“, štatistiky (podiel výherných žrebov, priemerná zľava na žreb, darčeky), „Zahodiť zmeny“, chyby validácie priamo pri poliach.
- `css/app.css` – dizajnové tokeny prevzaté z epicgoods.dev (`--sf-pink #f5005e`, `--sf-ink`, Inter, zaoblenia 8/10/15 px, promo lišta, hlavička, navigácia, pätička s farebnou linkou).

Pop-up vychádza z Figma návrhu (tmavé pozadie s neónovou ružovo-fialovou žiarou ako na banneroch e-shopu); doplnený je „papierový“ žreb s číslom, indikátor odkrytých políčok, tlačidlo „Odhaliť naraz“ (prístupnosť) a obrazovky výhry/prehry.

Logo sa načítava priamo z `epicgoods.dev`; ak nie je dostupné, zobrazí sa textový wordmark.

Na Windows spúšťaj server cez `php artisan serve --no-reload` (bez prepínača môže PHP z php.new/Herd Lite padať na „Unable to start curl module“).
