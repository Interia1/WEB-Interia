# Sprava filtrov katalogu

## Administrator: definicie

1. Otvorte `/interna/kategorie` cez internu navigaciu **Kategorie a filtre**.
   Na kazdej stranke internej administracie otvori odkaz **E-shop** na lavom okraji zakaznicky katalog.
   Pri rolovani zostava v strede vysky obrazovky aj na mobile.
2. Rozbalte riadok **Kategória: názov** alebo vytvorte novu kategoriu s jedinecnym kodom.
   Nadpisy **Kategória: názov** a **Filter: názov** su priamo v deliacich ciarach,
   na sirokej obrazovke priblizne 2 cm od laveho okraja. Samotne nazvy su
   kurzivou; nazov kategorie je vacsi ako nazov filtra.
3. Cez **Pridať filter** hned pod nazvom rozbalenej kategorie pridajte parameter:
   nazov, typ, poradie, povinnost a viditelnost filtra.
4. Pre vyber zo zoznamu zadajte moznosti po riadkoch (najviac 100).
   Pre cislo mozete pridat jednotku a mozete zapnut alebo vypnut
   zobrazenie rozsahu od/do; treti typ je ano/nie.
5. Ulozte. Filtre sa zobrazia podla poradia v rozbalovacej ponuke
  prislusnej kategorie pod vyhladavanim.

Definicie moze menit iba administrator. Spravca obsahu moze vyplnat hodnoty
produktov, nie menit definicie. Typ alebo moznost, ktoru uz pouzivaju produkty,
sa neda odstranit bez predchadzajucej upravy hodnot. Vypnutie **Zobrazit filter**
skryje ovladanie pre zakaznika, ale zachova udaje v detaile produktu.
Ak je zapnute **Zobrazit filter**, ale ciselny filter nema zapnuty rozsah,
upozornenie vysvetli, preco sa v katalogu nezobrazi. Pri vybere zo zoznamu
treba zadat aspon jednu moznost; prazdny zoznam sa neda ulozit.
S JavaScriptom sa filter ulozi bez nacitania celej stranky. Rozbalene kategorie,
pozicia aj rozpracovane hodnoty ostatnych filtrov zostanu zachovane. Vysledok
ulozenia alebo chyba sa zobrazi priamo pri filtri. Zmenene poradie sa v editore
premietne pri dalsom nacitani, aby sa filter pri ukladani nepresunul.
Filter pod kurzorom ma vyraznejsie sive pozadie. Pri uprave ma cely filter modre pozadie,
tmavomodry ram a hrubsi pruh vlavo. Po zmene zvyraznenie pod mysou zostane,
az kym kurzor neopusti filter. Sive ciary oddeluju filtre, hrubsie modre ciary kategorie.
Trojuholnik pri poliach filtrov a produktov otvori napovedu prejdenim mysou,
kliknutim alebo klavesnicou.

Novy povinny parameter sa nevyplni existujucim produktom automaticky.
Pri ich dalsom ulozeni bude povinny; doplnit ho mozno hromadnou upravou.
Ak produkt neprejde kontrolou, formular vypise dovody a oznaci chybajuce
povinne udaje pri poliach.

## Rychle vyplnanie

- V sprave produktov vyberte kod kategorie zo zoznamu. Jej parametre sa zobrazia
  v kompaktnych riadkoch, medzi poliami mozno prechadzat klavesom Tab.
- Pri vytvarani cez ikonu kopirovania v zozname produktov sa prevezme kategoria
  a parametre zdrojoveho produktu. Nazov, kod a cenu zadavate nanovo.
- **Hromadne parametre**: vyberte kategoriu, oznacte produkty na aktualnej stranke
  (najviac 50), vyplnte spolocne hodnoty a ulozte.
- Prazdne polia pri hromadnej uprave znamenaju **bez zmeny**, nie vymazanie.
  Hodnota **Nie** je skutocna hodnota, nie prazdne pole.
- Pri chybe sa hromadna uprava neulozi ani jednemu produktu. Prechod na inu
  stranku hromadneho vyberu nezachovava neulozeny vyber produktov.
- Zmena kategorie produktu odstrani pri uspesnom ulozeni hodnoty starej kategorie.

## Nakupny katalog

Na `/eshop/katalog` sa vyber kategorie, moznosti filtra a zoradenie prejavia
bez obnovy celej stranky. Vyhladavanie a ciselne rozsahy pockaju 250 ms po pisani.
Starsia odpoved nikdy neprepise novsi vyber. Pri chybe sa zachovaju predosle
vysledky a zobrazi sa chyba; poziadavku mozno zopakovat tlacidlom hladania.

Moznosti jedneho filtra sa spajaju cez ALEBO, rozne parametre cez A ZAROVEN.
Ciselne hranice su vratane zadanej hodnoty. Pri cislach sa od-do zobrazi iba
ak je to povolene nastavenim filtra. Vyberove filtre ponukaju cele nastavenie
moznosti zoznamu z administracie; zoznam sa nezuzuje po kazdom zaskrtnuti,
aby sa dali rychlo kombinovat aj alternativy bez hodnoty v aktualnom vysledku.
Dlhe zoznamy maju lokalne hladanie.

Ukazkove kategorie maju zapnute filtre **S príplatkom**, **Príplatok bez DPH**
a **Príplatok s DPH**; zapina ich aj ProductSeeder. Dovody priplatku sa
ponukaju iba vtedy, ked ich pouziva produkt v danej kategorii. Sumy sa
filtruju rozsahom od/do. Viditelnost mozno zmenit v **Kategorie a filtre**.

Aktivne filtre sa daju zrusit jednotlivo alebo naraz. Stav je ulozeny v URL,
funguje jeho zdielanie, strankovanie aj historia prehliadaca.
Bez JavaScriptu zostava verejny formular odosielatelny tlacidlom hladania.

Kazdy produkt ma volitelny jedinecny kod tovaru (najviac 10 znakov), predajnu
jednotku, minimalne a davkove objednavacie mnozstvo; spravca obsahu ich meni
v sprave produktu. Mnozstvo musi byt nasobkom davky; davka sa vo verejnom
katalogu nezobrazuje. Parameter **S príplatkom** ponuka pat dovodov a spolu
s cenou bez DPH a s DPH sa v katalogu zobrazi jasne cervenym textom. Existujucim
ukazkovym produktom migracia doplni testovacie kody a mnozstva, ostatnym
ponecha kod prazdny a minimum 1 ks. Cena produktu sa zadava bez DPH; katalog
a detail zobrazuju zakladnu cenu bez DPH aj s docasnou sadzbou 23 % DPH,
zaokruhlenu na centy. Iba prihlaseny ucet s rolou Partner vidi aj ukazkove
partnerske ceny bez DPH a s DPH. Ostatni vidia v strede vysky riadka iba zakladne ceny.
Kosik pouziva ceny bez DPH podla nakupnej roly. Partner nakupuje za partnersku
jednotkovu cenu (10 % zlava, zaokruhlenie na cent pred nasobenim mnozstvom).
Host a bezny zakaznik nakupuju za zakladnu cenu. Sprostredkovanie cenu nemeni.

Lokalne modely: host bez prihlasenia, zakaznik `zakaznik@interia.test`,
nakupny partner `partner1@interia.test` a sprostredkovatel `sprostredkovatel@interia.test`.
Nove partnerske ucty doplni `php artisan db:seed --class=DemoPartnerAccountsSeeder`
po migracii bez prepisania existujucich uctov. Heslo nastavi administrator
v sprave pouzivatelov. Tam moze zakaznikovi aj partnerovi povolit
sprostredkovanie a zapisat podmienky, odmenu a povolenie konfiguratora porezu.
Ide o evidenciu dohody, nie o vypocet provizie alebo spustenie konfiguratora.

V sprave produktu pod cenou je samostatna sekcia **Príplatok k produktu**.
Vyberte alebo napiste druh a zadajte pevnu sumu bez DPH v mene produktu.
Po ulozeni produktu sa novy nazov ponukne aj pri dalsich produktoch. V zozname
zostane aj po odstraneni priplatku z produktu. Pri vybere druhu sa predvyplni
posledna ulozena suma bez DPH v rovnakej mene. Sumu mozno prepisat bez zmeny
ostatnych produktov; samotne otvorenie produktu jeho ulozenu cenu neprepise.
Napriklad dovozny priplatok 50 EUR sa pri 23 % DPH zobrazi ako 61,50 EUR s DPH.
Obe sumy sa zobrazia jasne cervenym textom bez tucneho pisma nad kosikom, ale nemenia cenu ani sucet kosika.
Na pocitaci oznam siaha od lavej hrany kosika po pravu hranu dostupnosti.
Skracuje sa iba popis; po prejdeni mysou nad priplatok alebo zamerani klavesnicou
sa cely nazov aj obe sumy zobrazia v cervenej bubline. Sumy zostavaju citatelne aj v riadku.
Vyplneny priplatok ma v tomto ozname prednost pred starsimi parametrami kategorie.
Na odstranenie samostatneho priplatku vyprazdnite obe polia a ulozte produkt.
V zozname sa kod zobrazuje pod dvoma riadkami nazvu vpravo, pred sekciou
nakupu. Samotny kod ma vyhradenych 10 rovnomerne sirokych pozicii; kody su
v jednom riadku zarovnane zlava s malym odstupom od spodneho okraja riadka.
Na pocitaci je spodna hrana ovladania kosika zarovnana so spodkom textu kodu.
Oznacenia **Názov**, **Kód tovaru** a **Košíky** su v hlavicke zoznamu, ktora pri rolovani
zostava pri rolovani hned pod poctom poloziek. Navigacia, vyhladavanie a kategorie
sa posuvaju so strankou. Pri produktoch sa zobrazuje iba kod.
Pole kodu je blizko praveho okraja pola nazvu. Ak sa kod na uzkej obrazovke
nezmesti, jeho plne znenie je dostupne v popise.
Obrazok zostava v strede polozky; nazov a oblubene zacinaju pri jeho hornom
okraji. Na uzsich obrazovkach je riadok vyssi, aby sa udaje neprekryvali.
Starsie dlhsie kody sa automaticky nemenia; pri uprave produktu ich treba
skratit na najviac 10 znakov. Vynimkou su dva povodne ukazkove kody,
ktore sa migraciou upravia, iba ak ich nikto nezmenil.
V lokalnom a testovacom prostredi sa pri seedovani pridaju aj dva produkty
oznacene ako ukazka na overenie viacriadkovych nazvov. Ich ceny su testovacie;
opakovane seedovanie tychto dvoch produktov neprepise pripadne zmeny.
Nazov produktu v zozname sa zalomi najneskor po 60 znakoch, podla moznosti
vyuzije na pocitaci aj polovicu volneho miesta smerom ku kosiku. Ak je v tomto
priestore priplatok, nazov zostane vo svojom stlpci. Text sa zalamuje
medzi slovami; na uzsej obrazovke sa moze zalomit aj skor. Zobrazia sa
najviac dva riadky; cely nazov zostava dostupny v popise odkazu. Pri zapnutom
JavaScripte sa zalomenie prisposobi sirke nazvu, aj po zmene velkosti okna.

Tlacidlo **Detail** na konci riadka otvori produkt. V administracii produktu
v casti **Súbory v katalógu** mozno pre kazdu skupinu nahrat viac suborov,
pridat HTTP(S) odkazy (jeden na riadok) a zapnut **Zobraziť v katalógu**.
Vypnutie skupiny jej obsah zachova. Ak je zapnuta aspon jedna neprazdna skupina,
je sipka za detailom aktivna. Inak je siva, s popisom **Bez príloh**.
Mysou, dotykom alebo klavesom Enter rozbalite
sipku a potom skupinu. Otvorenu sipku spaja kratka zvisla ciara s panelom
hlavnych skupin, aby bolo jasne, ku ktoremu produktu patri. Subory vybranej
skupiny maju samostatny oramovany panel vpravo; ak tam nie je dost miesta,
otvori sa vlavo. Prvy subor je na urovni vybranej skupiny, dalsie su pod nim.
Odkaz na subor sa otvori v novej karte alebo okne;
formaty, ktore prehliadac nevie zobrazit, sa stiahnu.
Pri prejdeni mysou na nazov obrazka alebo PDF sa otvori nahlad. Pri PDF
prehliadac lokalne vykresli prvu stranu; **Otvoriť prílohu** otvori cely dokument.
Ak zabezpecenie stranky nepovoli nacitanie externeho PDF alebo je dokument
chraneny heslom, zostava dostupny povodny odkaz. Koliesko
meni priblizenie, tahanie lavym tlacidlom posuva obrazok a stlacenie kolieska
obnovi povodny pohlad. Klik na obrazok pripne nahlad aj po odchode mysi;
klik mimo obrazka alebo Escape ho zatvori. Kliknutim na nazov prilohy sa okno
pripne aj na dotykovej obrazovke.
Po dosiahnuti obrazka sa nepripnuty nahlad zavrie hned pri opusteni samotneho
obrazka, aj ked kurzor zostane v prazdnom okraji okna.
Menu s vybranou skupinou zostava viditelne aj nad nahladom. Po kliknuti
do okna dokumentacie zostane rozbalene aj po odchode mysou. Zatvorenie
pripnuteho okna cez **Zavrieť**, Escape alebo klik mimo okna a menu zavrie aj zoznam.
Po odchode z nahladu zostane rozbalene az do kliknutia mimo menu, stlacenia
Escape alebo vyberu ineho menu.
Vsetky skupiny priloh pouzivaju rovnaku listu na presun, oba dolne uchyty
a spodny pas miniatur na prepinanie medzi viditelnymi prilohami produktu.
Pri prechode mysou po miniaturach aj pri prepinani sipkami sa v ponuke
otvori skupina zobrazenej prilohy a zvyrazni sa jej nazov.
Pri jedinej polozke zostane miniatura aj pocitadlo 1 / 1 viditelne; sipky su neaktivne.
Predvolene okno priloh na pocitaci zacina pri lavom hornom okraji a zabera
tri stvrtiny sirky obrazovky, aby vpravo zostal priestor pre ponuku priloh.
Vlastna ulozena poloha a velkost maju prednost, rovnako ako vo fotogalerii. Pri modeloch, archivoch alebo
webovych odkazoch bez priameho nahladu sa zobrazi nazov a **Otvoriť prílohu**.

Prihlaseni pouzivatelia si mozu ukladat oblubene produkty a vytvarat pomenovane
kosiky. Tlacidlo **Do kosika** pridava do predvoleneho kosika; prejdenim mysou
na sipku alebo kliknutim na nu mozno polozku pridat do ineho kosika bez zmeny
predvoleneho; zoznam je oznaceny „Pridať do košíka:“. Kosiky, ktore uz
obsahuju dany produkt, maju zelene pozadie a fajku; oznacenie sa aktualizuje
po uspesnej zmene mnozstva. Pole mnozstva ma pevnu sirku na pat cislic a medzeru medzi tisickami (napr. `12 345`),
aby tlacidla pri zmene poctu zostali zarovnane. Podrzanim mysou na tlacidle plus alebo minus sa
po kratkej pauze mnozstvo postupne meni; po pusteni sa opakovanie zastavi.
V hlavicke mozno predvoleny kosik prepinat a otvorit spravu kosikov, kde ich
mozno vytvorit, premenovat alebo po potvrdeni odstranit aj s polozkami.
Po odstraneni posledneho kosika vznikne novy prazdny. Udaje su ulozene k uctu,
viacere pridania rovnakeho produktu v jednom kosiku sa scitaju a polozku mozno
odstranit. Minimum sa kontroluje aj na serveri, maximum je 100 000 ks jedneho
produktu v jednom kosiku. Hlavicka zobrazuje aktualne ceny predvoleneho kosika
oddelene podla mien; objednavka a platba este nie su k dispozicii. Hostia sa
musia najprv prihlasit.

Pri nasadeni migracie viacerych kosikov na existujucu databazu zapnite rezim
udrzby a zastavte vsetky procesy, ktore mozu zapisovat do databazy (vratane
front a externych integracii), az do ukoncenia migracie. Migracia prenesie
existujuce polozky do predvoleneho kosika; rollback nie je mozny, pokial ma
niektory pouzivatel viac kosikov.

Kategorie tvoria jeden vodorovne posuvatelny riadok pod vyhladavanim.
Prejdenie mysou na kategoriu okamzite vyberie jej produkty a otvori filtre.
Po odchode z tlacidla aj ponuky sa filtre zavru az po jednej sekunde; navrat
do ponuky alebo na tlacidlo toto zatvorenie zrusi. Na dotykovom zariadeni
sa ponuka ovlada kliknutim. Na desktope maju filtre vyhradeny priestor vpravo
od katalogu; priestor zostava volny aj po ich zatvoreni pre buducu reklamu
a produkty nemenia sirku. Na uzkej obrazovke sa filtre zobrazuju nad kategoriami. Neprekryvaju
produkty ani tlacidla. Ponuka ma obmedzenu vysku a vlastne rolovanie;
na mobile sa polia zoradia do jedneho stlpca. Klik mimo alebo Escape ponuku zavrie.
Ciselne rozsahy a hladanie moznosti maju kompaktne polia nezavisle od vysky
hlavneho vyhladavania.
Escape vrati klavesnicove zameranie na kategoriu. Zaskrtnutie aj odskrtnutie sa
prejavi okamzite bez potvrdenia a ponuka zostane otvorena. Vybrane hodnoty sa
zobrazuju v jednom vodorovne posuvatelnom riadku pod kategoriami; prazdny sumar
nezabera miesto. Stav je ulozeny v URL, nie ako trvale nastavenie uctu.

## Obrazovy prehlad Sortiment

Odkaz **Sortiment** nad **Filtre** otvara panel po kratkom podrzani mysi alebo
kliknuti. Kliknutie panel ponecha otvoreny; zatvara sa krizikom, kliknutim mimo
alebo klavesom Escape. Sipka dole na odkaze presunie fokus do hladania.
Panel ma vlastne rolovanie a prisposobuje pocet stlpcov sirke obrazovky.

Hladanie kategorii a parametrov ignoruje diakritiku. Kategorie maju pocet
produktov a ukazkovy obrazok prevzaty z produktu; bez obrazka sa pouzije ikona.
Rozbalitelne skupiny obsahuju existujuce verejne filtre, vratane ciselnych
rozsahov. Vyber sa potvrdi cez **Zobrazit produkty** a otvori katalog s filtrami
v URL. Vyhladavanie a zoradenie sa zachovaju. Pri otvoreni panela sa vybrane
hodnoty zosynchronizuju s aktualnym formularom katalogu.

Samostatny strom podkategorii zatial v datovom modeli nie je. Panel nevytvara
fiktivne podkategorie: pouziva skupiny parametrov spravovane administratorom.
Sluzba `CatalogAssortment` nacitava data hromadne iba pri HTML odpovedi;
bezne AJAX filtrovanie tento prehlad znovu negeneruje.

## Databaza a nasadenie

Spustite `php artisan migrate`. Migracia
`2026_09_16_000000_create_catalog_parameters.php` prevezme existujuce kategorie
bez zmeny produktov alebo adries. Pri novej instalacii ich vytvori aj ProductSeeder.
Realne parametre sa nevymyslaju automaticky: nastavuje ich administrator.

- `catalog_categories`: kody a nazvy kategorii.
- `catalog_parameters`: typ, jednotka, povinnost, poradie a moznosti parametra.
- `product_parameter_values`: typovo overene hodnoty s indexmi pre vyber a rozsah.

Katalog filtruje, radi a strankuje priamo v SQL, najviac 30 produktov na stranku.
Dotazy na hodnoty a kategorie su hromadne, nie jeden dotaz na kazdy produkt.
Text v tomto katalogu sa hlada cez SQL v nazve, kode, kategorii, popisoch
a dostupnosti. Hlavny nasepkavac nadalej pouziva existujuci Laravel Scout.
Pre velke objemy textov treba samostatne odmerat fulltextove vyhladavanie;
SQL obsahove hladanie nema garantovanu konstantnu odozvu.

Lokaly test s 5000 produktmi a vyberovym filtrom nameral priblizne 13-20 ms,
7 SQL dotazov a asi 28 kB odpovede. Ide o SQLite test bez siete a prehliadaca,
nie o garanciu produkcnej latencie.

Tieto obrazovky su lokalna sprava katalogu. Automaticky prenos parametrov
z OBERON-u nie je sucastou tejto zmeny; buduci konektor musi mapovat hodnoty
na rovnake definicie a validovat ich sluzbou `ProductParameters`.

## Overenie

```bash
php artisan test --compact
node --test tests/Unit/catalog-filters.test.cjs
node --test tests/Unit/catalog-assortment.test.cjs
```

Testy kontroluju opravnenia, povinne hodnoty, rozsahy, kombinovanie filtrov,
kopirovanie, atomicke hromadne upravy, strankovanie a obmedzeny pocet SQL dotazov.
JavaScript testy overuju oneskorene odpovede, debounce, chyby a historiu.
V tomto vyvojovom kontajneri nie je Node na PATH; dostupny je aj Node dodany s VS Code.
Chromium bol overeny cez Playwright pri sirkach 1600, 1000, 390 a 320 px.
Kontrola zahrnula snimky, otvorenie kategorie bez posunu produktov, hranice
rozbalovacej ponuky, automaticke zaskrtnutie a odskrtnutie, sumar, URL a Escape.
Chybajuce kniznice a testovacie pisma boli rozbalene len do docasneho priecinka,
bez systemovej instalacie alebo pridavania zavislosti do projektu.
Fotografie pridajte v sprave produktu do skupiny **Fotogaléria produktu**
a zapnite **Zobraziť v katalógu**. Mozete vybrat viac suborov JPG/JPEG, PNG,
WebP aj PDF z pocitaca alebo vlozit priame odkazy. Pri PDF sa zobrazi prva
strana; cez **Otvoriť PDF** otvorite cely dokument. V spodnom pase mozete
prejdenim mysou alebo kliknutim na miniaturu fotografie ci polozku PDF priamo prepnut nahlad.
Aktivna polozka ma modry ramik. V hlavnom katalogu sa pri prejdeni mysou
nad prvym obrazkom produktu caka pol sekundy. Na pocitaci sa galeria otvara
vpravo pod hlavnym menu, s malym odstupom od dolneho a praveho okraja.
Nalavo zostane aspon 23 % sirky pre zoznam produktov.
Po prejdeni na miniaturu dalsieho produktu vlavo sa otvoreny nahlad
prepne okamzite. Kliknutie a prepinanie v galerii su tiez okamzite. Nahlad otvorte
prejdenim mysou alebo kliknutim na miniaturu. Ako prvy sa zobrazi hlavny
obrazok, ak je zadany, inak prva fotografia galerie. Sipky prepnu fotografiu,
koliesko priblizi obrazok a tahanim ho posuniete. Nahlad zatvorite cez
**Zavrieť** alebo Escape. Bez fotografie zostane iba ikona balicka.

Na pocitaci potiahnite hornu listu **Presunúť okno** pre premiestnenie alebo
lavy alebo pravy dolny roh pre zmenu velkosti. Poloha a rozmery platia pre dalsie produkty
pocas navstevy e-shopu. Prihlaseny pouzivatel s overenym e-mailom ich moze cez
**Uložiť nastavenia okna** pouzit aj pri dalsich navstevach. V **Môj účet**
moze ulozene nastavenie zrusit. Aj priamo v liste galerie a priloh je
**Obnoviť predvolené nastavenie**: obnovi polohu a velkost, pre prihlaseny
overeny ucet zrusi aj jeho ulozene nastavenie. Okno obrazkov a okno dokumentacie
si pamataju polohu a velkost samostatne; ulozenie ani obnovenie jedneho nezmeni druhe.
Na malej obrazovke ostava povodny nahlad.
