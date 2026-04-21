# 🎣 FishStore — Sklep Wędkarski

Profesjonalny sklep internetowy napisany w czystym PHP 8+, MySQL, HTML/CSS/JS.
Projekt szkolny na poziomie małego realnego e-commerce.

---

## 📁 Struktura projektu

```
fishstore/
│
├── index.php                    ← Strona główna
├── database.sql                 ← Schemat bazy + seed (20 produktów)
├── reset_passwords.php          ← Uruchom 1x po imporcie DB
│
├── includes/                    ← Shared templates i helpers
│   ├── config.php               ← Konfiguracja, PDO, sesja, stałe
│   ├── helpers.php              ← Funkcje globalne (e, csrf, flash, cart…)
│   ├── header.php               ← Nagłówek HTML (topbar, nav, logo)
│   ├── footer.php               ← Stopka HTML
│   ├── product_card.php         ← Karta produktu (partial)
│   ├── admin_header.php         ← Header panelu admina
│   └── admin_footer.php         ← Footer panelu admina
│
├── pages/                       ← Strony sklepu (użytkownik)
│   ├── products.php             ← Lista produktów (filtr, search, paginacja)
│   ├── product.php              ← Szczegóły produktu
│   ├── cart.php                 ← Koszyk
│   ├── cart_ajax.php            ← API koszyka (AJAX/fetch)
│   ├── checkout.php             ← Formularz zamówienia + zapis do DB
│   ├── order_success.php        ← Potwierdzenie zamówienia
│   ├── orders.php               ← Historia zamówień użytkownika
│   ├── login.php                ← Logowanie
│   ├── register.php             ← Rejestracja
│   └── logout.php               ← Wylogowanie
│
├── admin/                       ← Panel administracyjny
│   ├── index.php                ← Dashboard (statystyki, ostatnie zamówienia)
│   └── pages/
│       ├── products.php         ← Lista produktów (CRUD)
│       ├── products_add.php     ← Dodaj produkt
│       ├── products_edit.php    ← Edytuj produkt
│       ├── orders.php           ← Zarządzanie zamówieniami
│       ├── categories.php       ← Zarządzanie kategoriami
│       └── users.php            ← Lista użytkowników
│
├── assets/
│   ├── css/
│   │   ├── style.css            ← Główny CSS (importuje poniższe)
│   │   ├── tokens.css           ← Design tokens (zmienne CSS)
│   │   ├── layout.css           ← Kontener, typografia, narzędzia
│   │   ├── components.css       ← Przyciski, formularze, odznaki, flash
│   │   ├── header.css           ← Topbar, header, nav, footer
│   │   ├── shop.css             ← Hero, produkty, koszyk, checkout, auth
│   │   └── admin.css            ← Panel admina
│   ├── js/
│   │   ├── main.js              ← Cart AJAX, nawigacja, walidacja, hasło
│   │   └── admin.js             ← Sidebar mobile, admin UI
│   └── img/
│       └── placeholder.svg      ← Fallback dla brakujących zdjęć
│
├── uploads/                     ← Zdjęcia produktów (puste, tworzone przy uploadzie)
└── README.md
```

---

## 🚀 Uruchomienie w XAMPP (krok po kroku)

### 1. Skopiuj pliki

```
C:\xampp\htdocs\fishstore\
```

### 2. Uruchom XAMPP

- Uruchom **Apache** i **MySQL** w XAMPP Control Panel.

### 3. Zaimportuj bazę danych

1. Otwórz przeglądarkę → `http://localhost/phpmyadmin`
2. Kliknij **Nowy** → wpisz nazwę `fishstore` → kliknij **Utwórz**
3. Wejdź w zakładkę **Import**
4. Wybierz plik `fishstore/database.sql`
5. Kliknij **Importuj** (na dole)

### 4. Skonfiguruj połączenie z DB

Otwórz plik `includes/config.php` i sprawdź ustawienia:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'fishstore');
define('DB_USER', 'root');
define('DB_PASS', '');   // XAMPP domyślnie — brak hasła
```

Jeśli masz ustawione hasło dla roota MySQL, wpisz je w `DB_PASS`.

### 5. Ustaw hasła demo

Otwórz w przeglądarce:
```
http://localhost/fishstore/reset_passwords.php
```

Zobaczysz potwierdzenie ustawienia haseł. **Następnie usuń ten plik!**

### 6. Ustaw uprawnienia do folderu uploads

W XAMPP na Windows — folder `uploads/` powinien być zapisywalny automatycznie.
Na Linux/macOS:
```bash
chmod 775 fishstore/uploads/
```

### 7. Gotowe!

Otwórz:
- **Sklep**: `http://localhost/fishstore/`
- **Admin**: `http://localhost/fishstore/admin/`

---

## 🔐 Dane logowania (demo)

| Rola  | E-mail                  | Hasło     |
|-------|-------------------------|-----------|
| Admin | admin@fishstore.pl      | Admin123! |
| User  | marek@example.com       | Admin123! |

---

## ✅ Funkcjonalności

### Sklep
- [x] Strona główna z hero, kategoriami, featured products
- [x] Lista produktów z filtrowaniem po kategoriach
- [x] Wyszukiwarka produktów (LIKE w nazwie + opisie)
- [x] Sortowanie (cena, data, ocena, nazwa)
- [x] Paginacja (9 produktów/strona)
- [x] Widok szczegółowy produktu z galerią i zakładkami
- [x] Podobne produkty w tej samej kategorii

### Koszyk
- [x] Dodawanie produktów (AJAX — bez przeładowania strony)
- [x] Zmiana ilości w koszyku (AJAX)
- [x] Usuwanie produktów (AJAX z animacją)
- [x] Licznik koszyka w menu (aktualizowany dynamicznie)
- [x] Darmowa dostawa od 299 zł (pasek postępu)
- [x] Przechowywanie w sesji PHP

### Zamówienia
- [x] Pełny formularz checkout z walidacją
- [x] Zapis do tabel orders + order_items
- [x] Symulacja płatności (status: paid, numer ref.)
- [x] Potwierdzenie zamówienia z animowaną ikoną sukcesu
- [x] Historia zamówień zalogowanego użytkownika

### Użytkownicy
- [x] Rejestracja z walidacją + siłą hasła
- [x] Logowanie z ochroną session fixation
- [x] Wylogowanie (pełne zniszczenie sesji)
- [x] Role: user / admin
- [x] Ochrona stron (require_login, require_admin)

### Panel Admina
- [x] Dashboard ze statystykami (produkty, przychody, zamówienia, użytkownicy)
- [x] Lista produktów z wyszukiwarką
- [x] Dodawanie produktów z uploadem zdjęć (drag & drop)
- [x] Edycja produktów (zmiana zdjęcia, ceny, kategorii)
- [x] Miękkie usuwanie produktów (is_active = 0)
- [x] Zarządzanie zamówieniami (zmiana statusu inline)
- [x] Filtrowanie zamówień po statusie
- [x] Zarządzanie kategoriami (CRUD)
- [x] Lista użytkowników

### Bezpieczeństwo
- [x] PDO Prepared Statements (ochrona przed SQL Injection)
- [x] htmlspecialchars / e() na wszystkich outputach (ochrona przed XSS)
- [x] CSRF token w każdym formularzu POST
- [x] password_hash() / password_verify() (bcrypt cost=12)
- [x] session_regenerate_id() przy logowaniu
- [x] Weryfikacja MIME type przy uploadzie zdjęć
- [x] Walidacja danych (backend + frontend)

---

## 🎨 Design

- **Dark theme** z zielonym akcentem `#00c896`
- **Fonty**: Barlow Condensed (display) + Barlow (body) — Google Fonts
- **Mobile-first** responsywność (breakpointy: 480, 768, 1024px)
- **Animacje**: hover na kartach, koszyk badge bump, flash slide-in, hero orb, SVG draw on success
- **CSS zmienne** — łatwa personalizacja przez edycję `tokens.css`
