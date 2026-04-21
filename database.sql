-- ================================================================
-- FISHSTORE — Sklep Wędkarski
-- Schemat bazy danych + dane przykładowe
-- ================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

CREATE DATABASE IF NOT EXISTS `fishstore`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `fishstore`;

-- ----------------------------------------------------------------
-- Tabela: roles
-- ----------------------------------------------------------------
DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id`         TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(30)      NOT NULL,
  `label`      VARCHAR(60)      NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `roles` (`id`,`name`,`label`) VALUES
(1, 'user',  'Klient'),
(2, 'admin', 'Administrator');

-- ----------------------------------------------------------------
-- Tabela: users
-- ----------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `role_id`    TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `name`       VARCHAR(100)     NOT NULL,
  `email`      VARCHAR(191)     NOT NULL,
  `password`   VARCHAR(255)     NOT NULL,
  `phone`      VARCHAR(20)      DEFAULT NULL,
  `created_at` TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY  `uq_users_email` (`email`),
  KEY `idx_users_role`  (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Hasło dla obu kont: Admin123! (bcrypt cost=12)
INSERT INTO `users` (`role_id`,`name`,`email`,`password`,`phone`) VALUES
(2, 'Administrator',  'admin@fishstore.pl',  '$2y$12$eImiTXuWVxfM37uY4JANjQ==', ''),
(1, 'Marek Wędkarz',  'marek@example.com',   '$2y$12$eImiTXuWVxfM37uY4JANjQ==', '');
-- UWAGA: po imporcie uruchom reset_passwords.php aby ustawić prawdziwe hashe

-- ----------------------------------------------------------------
-- Tabela: categories
-- ----------------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(100) NOT NULL,
  `slug`        VARCHAR(100) NOT NULL,
  `icon`        VARCHAR(10)  NOT NULL DEFAULT '🎣',
  `description` TEXT,
  `sort_order`  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categories` (`id`,`name`,`slug`,`icon`,`description`,`sort_order`) VALUES
(1, 'Wędki',             'wedki',             '🎣', 'Wędki spinningowe, karpiowe, gruntowe, muchowe', 1),
(2, 'Kołowrotki',        'kolowrotki',        '⚙️', 'Kołowrotki spinningowe, karpiowe i muchowe',     2),
(3, 'Przynęty',          'przynety',          '🐛', 'Sztuczne przynęty, gumki, woblery, jigi',        3),
(4, 'Żyłki i Plecionki', 'zyłki',             '🧵', 'Żyłki monofilamentowe, plecionki, fluorocarbon', 4),
(5, 'Akcesoria',         'akcesoria',         '🧰', 'Haczyki, ciężarki, sygnalizatory, skrzynki',     5),
(6, 'Odzież',            'odziez',            '🧥', 'Kurtki, spodnie, buty wędkarskie',               6);

-- ----------------------------------------------------------------
-- Tabela: products
-- ----------------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id`          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED   NOT NULL,
  `name`        VARCHAR(255)   NOT NULL,
  `slug`        VARCHAR(255)   NOT NULL,
  `description` TEXT,
  `price`       DECIMAL(10,2)  NOT NULL,
  `old_price`   DECIMAL(10,2)  DEFAULT NULL COMMENT 'Przekreślona cena (promocja)',
  `stock`       INT UNSIGNED   NOT NULL DEFAULT 0,
  `image`       VARCHAR(255)   DEFAULT NULL,
  `badge`       VARCHAR(30)    DEFAULT NULL COMMENT 'Np. NOWOŚĆ, BESTSELLER, -20%',
  `rating`      DECIMAL(2,1)   NOT NULL DEFAULT 0.0,
  `rating_count` INT UNSIGNED  NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)     NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_active`   (`is_active`),
  FULLTEXT KEY `ft_products` (`name`,`description`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `products`
  (`id`,`category_id`,`name`,`slug`,`description`,`price`,`old_price`,`stock`,`image`,`badge`,`rating`,`rating_count`,`is_active`)
VALUES
-- WĘDKI
(1,  1, 'Wędka Spinningowa ProCast X3 270cm',
     'wedka-spinningowa-procast-x3-270',
     'Profesjonalna wędka spinningowa z wysokomodularnego grafitu IM8. Długość 270cm, akcja Fast, test 10-35g. Korkowy uchwyt, pierścienie SiC Fuji. Idealna na szczupaki, sandacze i okonie.',
     319.99, 399.99, 14, NULL, 'BESTSELLER', 4.8, 127, 1),

(2,  1, 'Wędka Karpiowa CarpMaster Pro 360cm',
     'wedka-karpiowa-carpmaster-pro-360',
     'Solidna wędka karpiowa 360cm o mocy 3.5lb TC. Pierścienie SiC, szybkie złącze Fuji K-Series. Sprzedawana jako komplet 2 wędek w pokrowcu transportowym.',
     549.00, NULL, 6,  NULL, 'NOWOŚĆ', 4.9, 43, 1),

(3,  1, 'Wędka Teleskopowa Travel Pro 600cm',
     'wedka-teleskopowa-travel-pro-600',
     'Kompaktowa wędka teleskopowa dla podróżników — złożona tylko 60cm, rozłożona 600cm. Lekka konstrukcja z grafitu 24T, pierścienie ze stali szlachetnej.',
     149.99, 179.99, 19, NULL, '-17%', 4.3, 88, 1),

(4,  1, 'Wędka Muchowa Streamline 270cm',
     'wedka-muchowa-streamline-270',
     '4-sekcyjna wędka muchowa klasy 5/6 o długości 270cm. Akcja Progressive, piękna espozycja o wadze zaledwie 82g. Dla zaawansowanych muchówkarzy.',
     429.00, NULL, 8,  NULL, NULL, 4.6, 31, 1),

-- KOŁOWROTKI
(5,  2, 'Kołowrotek Shimano Ultegra 4000XG',
     'kolowrotek-shimano-ultegra-4000xg',
     'Flagowy kołowrotek klasy premium — 11+1 łożysk kulkowych, przekładnia 6.2:1, szpula Ci4+ z grafitu. Hamulec frontowy MagnumLite 11kg. Szpula zapasowa w zestawie.',
     649.00, NULL, 7,  NULL, 'TOP', 5.0, 64, 1),

(6,  2, 'Kołowrotek Daiwa Freams LT 3000',
     'kolowrotek-daiwa-freams-lt-3000',
     'Lekka seria LT (Light & Tough). 5+1 łożysk, przekładnia 5.3:1, ZAION® rotor, szpula aluminiowa ABS. Doskonały stosunek ceny do jakości.',
     289.00, 349.00, 11, NULL, '-17%', 4.7, 92, 1),

(7,  2, 'Kołowrotek Karpiowy BigRun 6500',
     'kolowrotek-karpiowy-bigrun-6500',
     'Kołowrotek karpiowy z systemem Baitrunner. 5+1 łożysk, szpula aluminiowa głęboka, hamulec 15kg. Sprawdzony w trudnych warunkach.',
     319.00, NULL, 9,  NULL, NULL, 4.5, 56, 1),

-- PRZYNĘTY
(8,  3, 'Zestaw Gumek Bass Attack 20szt',
     'zestaw-gumek-bass-attack-20szt',
     'Profesjonalny zestaw 20 gumowych przynęt — twistery i rippery w 5 sprawdzonych kolorach (chartreuse, motor oil, white pearl, red tail, natural). Rozmiary 7cm i 10cm.',
     54.99, NULL, 48, NULL, 'BESTSELLER', 4.6, 203, 1),

(9,  3, 'Wobler Salmo Perch 12cm/28g',
     'wobler-salmo-perch-12cm',
     'Pływający wobler imitujący okonia. Głębokość pracy 1.5-4m, trójkotwiczki VMC, żywotność farby 3D. Idealny na sandacze i szczupaki.',
     44.90, 54.90, 32, NULL, '-18%', 4.8, 147, 1),

(10, 3, 'Jigi Tungsten Finezja 5-20g (10szt)',
     'jigi-tungsten-finezja-set',
     'Zestaw 10 jigów wolframowych — precyzyjny odlew, mniejsza objętość niż ołów. Zawiera wagi: 5g×2, 7g×2, 10g×3, 14g×2, 20g×1.',
     42.99, NULL, 55, NULL, NULL, 4.4, 78, 1),

(11, 3, 'Przynęty Pływające Crayfish 8cm (5szt)',
     'przynety-crayfish-8cm',
     'Imitacja raczka — doskonała na okonie i klenie. Miękki materiał XL Soft, wbudowany rattler, zapach waniliowy. Opakowanie 5 sztuk.',
     29.99, NULL, 67, NULL, 'NOWOŚĆ', 4.2, 34, 1),

-- ŻYŁKI
(12, 4, 'Żyłka Fluorocarbon Ghost 0.25mm 200m',
     'zyłka-fluorocarbon-ghost-025',
     'Prawdziwy fluorocarbon o niewidoczności w wodzie. Wytrzymałość 5.8kg, minimalny pamięć, doskonała odporność na ścieranie. Do przyponów i spinningowania.',
     49.99, NULL, 73, NULL, NULL, 4.7, 88, 1),

(13, 4, 'Plecionka PowerBraid 8x 0.12mm 300m',
     'plecionka-powerbraid-8x-012-300m',
     '8-splotowa plecionka klasy premium. Minimalne rozciąganie, wysoka czułość. 0.12mm / 12.5kg wytrzymałości. 300m, kolor: fluo limonka.',
     79.90, 99.00, 41, NULL, '-19%', 4.9, 115, 1),

(14, 4, 'Żyłka Monofilament ClearLine 0.30mm 600m',
     'zyłka-clearline-030-600m',
     'Ekonomiczna żyłka monofilamentowa wysokiej jakości. 0.30mm / 9.2kg, 600m nawoju, kolor przezroczysty, mała pamięć kształtu.',
     34.99, NULL, 88, NULL, NULL, 4.3, 142, 1),

-- AKCESORIA
(15, 5, 'Sygnalizator Brań Delkim TX-i Plus',
     'sygnalizator-bran-delkim-txi',
     'Elektroniczny sygnalizator brań klasy premium z systemem identyfikacji szybkości. Wodoodporny IP67, wielokolorowe LED, głośnik + wibracja. Kompatybilny z alarmami bezprzewodowymi.',
     289.00, NULL, 12, NULL, 'TOP', 4.9, 67, 1),

(16, 5, 'Zestaw Haczyków Karpiowych ESP Raptor (200szt)',
     'haczyki-esp-raptor-zestaw-200',
     'Zestaw 200 haczyków karpiowych Raptor w rozmiarach 4, 6, 8. Podwójnie ostrzony kut, powłoka teflonowa, wzmocniony trzon.',
     39.99, 49.99, 94, NULL, '-20%', 4.7, 184, 1),

(17, 5, 'Skrzynka Wędkarska Plano Guide 3700',
     'skrzynka-plano-guide-3700',
     'Profesjonalna skrzynka organizacyjna z 4 przegródkami regulowanymi + 1 stała. Wymiary 36×23×5cm, wodoodporna uszczelka, zatrzaski.',
     89.99, NULL, 23, NULL, NULL, 4.5, 56, 1),

(18, 5, 'Ciężarki Karpiowe Method 50-100g (10szt)',
     'ciezarki-karpiowe-method',
     'Zestaw 10 ciężarków koszyczkowych do metody. Dostępne wagi: 50g, 60g, 70g, 80g, 100g (po 2 sztuki). Ramki płaskie do zagniatania.',
     24.99, NULL, 110, NULL, NULL, 4.4, 77, 1),

-- ODZIEŻ
(19, 6, 'Kurtka Wędkarska Nash Scope OPS',
     'kurtka-nash-scope-ops',
     'Kurtka wędkarska klasy premium. Membrana 10 000mm HH, 10 000g/m² oddychalność. Kaptur regulowany, 8 kieszeni, mankiety Velcro. Dostępna w rozmiarach M-XXXL.',
     599.00, NULL, 5,  NULL, 'PREMIUM', 4.8, 29, 1),

(20, 6, 'Spodnie Termoaktywne Daiwa 200g/m²',
     'spodnie-termoaktywne-daiwa',
     'Ocieplane spodnie wędkarskie na jesień/zimę. Materiał stretch, gumka w pasie + szelki. Wzmocnienia na kolanach, odblaskowe logo.',
     199.00, 249.00, 8,  NULL, '-20%', 4.3, 44, 1);

-- ----------------------------------------------------------------
-- Tabela: orders
-- ----------------------------------------------------------------
DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED    DEFAULT NULL,
  `first_name`  VARCHAR(80)     NOT NULL,
  `last_name`   VARCHAR(80)     NOT NULL,
  `email`       VARCHAR(191)    NOT NULL,
  `phone`       VARCHAR(20)     NOT NULL,
  `address`     VARCHAR(255)    NOT NULL,
  `city`        VARCHAR(100)    NOT NULL,
  `postal_code` VARCHAR(10)     NOT NULL,
  `total_price` DECIMAL(10,2)   NOT NULL,
  `status`      ENUM('pending','paid','processing','shipped','delivered','cancelled')
                                NOT NULL DEFAULT 'pending',
  `payment_ref` VARCHAR(64)     DEFAULT NULL COMMENT 'Symulowany numer ref. płatności',
  `notes`       TEXT,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_orders_user`   (`user_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------------------------------------------
-- Tabela: order_items
-- ----------------------------------------------------------------
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `order_id`      INT UNSIGNED  NOT NULL,
  `product_id`    INT UNSIGNED  NOT NULL,
  `product_name`  VARCHAR(255)  NOT NULL,
  `product_price` DECIMAL(10,2) NOT NULL,
  `quantity`      INT UNSIGNED  NOT NULL,
  `subtotal`      DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_oi_order`   (`order_id`),
  KEY `idx_oi_product` (`product_id`),
  CONSTRAINT `fk_oi_order`   FOREIGN KEY (`order_id`)   REFERENCES `orders`(`id`)   ON DELETE CASCADE,
  CONSTRAINT `fk_oi_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
