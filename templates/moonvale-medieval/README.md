# Moonvale Medieval

Motyw MoonVale.pl w odcieniach atramentowego granatu, stali i jasnego błękitu. Panoramy Minecrafta i srebrny herb z koniem oraz półksiężycem nawiązują do treningu koni, twierdz, klanów i rozgrywki PvP.

## Podgląd i aktywacja

Prototyp pod adresem `/templates/moonvale-medieval/homepage.html` pokazuje przykładowe sekcje z `content.php`. Jest oznaczony jako `noindex`.

Na instalacji z aktualnymi `templates/equestria/`, `templates/default/` i `templates/shared/` wybierz w **Ustawieniach → Szablon** motyw **Moonvale Medieval**. Aktualizacja istniejącej instalacji wymaga także wersji `templates/equestria/theme.php` obsługującej dziedziczenie oprawy.

Strona główna korzysta z opublikowanych sekcji CMS. Przykładowe teksty możesz wykorzystać podczas edycji lub dodać poleceniem **Dodaj treści startowe motywu** w pustym edytorze strony głównej. Własne favicony, kolor przeglądarki i obraz udostępniania ustawione w panelu mają pierwszeństwo. Nowy herb i panorama znajdują się w `assets/img/`.

Motyw realizuje Fazę 1 / krok 2 oraz Fazę 2 / krok 3. Dziedziczy kontrakty prezentacji Equestrii, w tym profil gracza, sklep, kalendarz i panel.

## Sceny na stronie głównej

Wybór **Survival**, **Konie**, **Ekonomia**, **Klany** lub **PvP** zmienia panoramę, opis i herb o stałej wielkości. Pięć kafelków mieści się w jednym rzędzie na komputerze, a na telefonie układa się w dwa rzędy. Wersje pełne i mobilne wczytują się zgodnie z wyborem, a miniatury utrzymują rozmiar przycisków. Na komputerze tło i herb reagują na położenie kursora. Światło, mgła i iskry animują oprawę ujęć. Przycisk **Wstrzymaj animacje** zatrzymuje ruch, a systemowa preferencja ograniczenia ruchu pozostawia statyczną zmianę scen.

Otwarcie strony animuje kolejno nagłówek, opis i przyciski. Wybór ścieżki zmienia oświetlenie oraz efekt sceny. Przewijanie odsłania karty po kolei i uruchamia krótki refleks na początku sekcji. Zdjęcia sekcji poruszają się delikatnie w przeglądarkach obsługujących animacje przewijania. Wspólny przycisk pauzy zatrzymuje efekty sceny i wyłącza animacje sekcji.

## Ujęcia z galerii MoonVale

Motyw obsługuje lokalne zdjęcia w `uploads/branding/moonvale-medieval/`. Na MoonVale leśna aleja ze zdjęcia 13 trafia do sekcji `swiat`, a wybrzeże z balonami ze zdjęcia 1 do `mozliwosci`. Pozostałe sekcje korzystają z gradientowego tła. Motyw przypisuje zdjęcia według klucza sekcji. [Galeria MoonVale](https://moonvale.pl/gallery)

Sceny **Konie** i **PvP** korzystają z ujęcia przejazdu konnego (zdjęcie 16) i placu o zachodzie słońca (zdjęcie 32). Lokalne pliki `pasture*.webp` i `ramparts*.webp` mają pierwszeństwo przed grafikami zestawu podstawowego. Survival wykorzystuje nocną chatę (zdjęcie 34), a Ekonomia nocny jarmark z oświetlonymi stoiskami (zdjęcie 37, pliki `market-37*.webp`). Zestaw `trail-13.webp` i `coast-1.webp` uruchamia dekorację sekcji z miękkim wygaszaniem krawędzi. Instalator dostarcza oprawę z gradientami i standardowe sceny.

## Pochodzenie grafik

- **Klany** [citadel.webp](assets/img/citadel.webp). Zrzut Minecrafta udostępniony w `inspiration_sources/Zamki/4h9miqto90061.png` z osobnymi kadrami na telefony i miniatury.
- **PvP** [ramparts.webp](assets/img/ramparts.webp). Kadr z pliku `inspiration_sources/Zamki/img_6925e65964876.webp` przedstawia budowlę Castle autora OriginatorCreate. [Źródło budowli i zrzutu](https://store.abfielder.com/products/castle?variant=53933331644739).
- **Konie** [pasture.webp](assets/img/pasture.webp). Zrzut stada z Minecrafta autorstwa Harri. Zasoby gry należą do Mojang Studios. [Karta oryginalnego pliku](https://minecraft.wiki/w/File:Horse_herd.png).
- **Herb** [crest.webp](assets/img/crest.webp). Powstał we wbudowanym ImageGen. Prompt „Zaprojektuj pojedynczą herbową tarczę z głową konia z profilu i drobnym półksiężycem. Zastosuj czytelną sylwetkę, delikatną metalową fakturę i przezroczyste tło. Następnie zachowaj kształty oraz marginesy, nadając tarczy ciemnogranatowe pole, srebrne obramowanie i jasne znaki. Bez napisów i dodatkowych ozdób.”
- **Herby ścieżek**. Konie korzystają z oryginalnej atramentowej tarczy, używanej również w identyfikacji serwisu. W ImageGen powstały cztery warianty z tym samym srebrnym obrzeżem i półksiężycem. Survival otrzymał wilka na leśnej zieleni, Ekonomia sępa na ciemnej ochrze, Klany wieżę na śliwkowym polu, a PvP skrzyżowane miecze na bordo.
