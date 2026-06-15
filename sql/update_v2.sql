-- =============================================
-- ZIUA TINERETULUI 2026 - UPDATE v2
-- Adauga: Categoria 2 + Categoria 3 + tipuri noi de task
-- =============================================
-- Importati DUPA ce ati importat schema.sql
-- =============================================

SET NAMES utf8mb4;

-- ---------------------------------------------
-- 1. EXTINDE SCHEMA
-- ---------------------------------------------

-- Adauga coloane noi pentru imagini-indiciu, timer si explicatii
ALTER TABLE `tasks`
    ADD COLUMN `image_url`     VARCHAR(255) NULL AFTER `hint_text`,
    ADD COLUMN `timer_seconds` INT UNSIGNED NULL AFTER `image_url`,
    ADD COLUMN `explanation`   TEXT NULL AFTER `timer_seconds`;

-- Adauga tipurile 'video' si 'timer'
ALTER TABLE `tasks`
    MODIFY COLUMN `type` ENUM('text','image','quiz','placeholder','video','timer') NOT NULL;

-- Coloane similare pentru intrebari (in caz ca o intrebare are imagine)
ALTER TABLE `questions`
    ADD COLUMN `image_url` VARCHAR(255) NULL AFTER `hint_text`;

-- ---------------------------------------------
-- 2. ACTIVEAZA CATEGORIA 2
-- ---------------------------------------------
UPDATE `categories`
   SET `is_active` = 1,
       `intro_text` = 'După plecarea de la Cacica – aprofundăm experiența de la Bazilică prin câteva întrebări scurte.'
 WHERE `position` = 2;

-- TASK 1 - QUIZ DESPRE CACICA
INSERT INTO `tasks` (`category_id`,`position`,`title`,`type`,`intro_text`,`is_active`)
VALUES (
  (SELECT id FROM categories WHERE position=2),
  1,
  'Atenția la Cacica',
  'quiz',
  'Tocmai am vizitat Bazilica Sfintei Fecioare Maria din Cacica. Următoarele întrebări vă verifică atenția la cele văzute și auzite.',
  1
);

SET @c2t1 = (SELECT id FROM tasks WHERE category_id=(SELECT id FROM categories WHERE position=2) AND position=1);

INSERT INTO `questions` (`task_id`,`position`,`question_text`,`type`,`options_json`,`correct_answer`,`penalty_per_wrong`) VALUES
(@c2t1, 1, 'În ce zonă a țării se află Bazilica din Cacica?', 'multiple_choice',
 '[{"key":"A","text":"Moldova"},{"key":"B","text":"Bucovina"},{"key":"C","text":"Transilvania"},{"key":"D","text":"Banat"}]',
 'B', 60),
(@c2t1, 2, 'În ce an a fost ridicată Biserica din Cacica la rangul de Bazilică Minor?', 'multiple_choice',
 '[{"key":"A","text":"1988"},{"key":"B","text":"1995"},{"key":"C","text":"2000"},{"key":"D","text":"2010"}]',
 'C', 60);

-- TASK 2 - TEXT
INSERT INTO `tasks` (`category_id`,`position`,`title`,`type`,`intro_text`,`accepted_answers`,`max_attempts`,`penalty_seconds`,`hint_text`,`is_active`)
VALUES (
  (SELECT id FROM categories WHERE position=2),
  2,
  'Resursa de la Cacica',
  'text',
  'Pe lângă Bazilică, Cacica este renumită și pentru o resursă naturală extrasă din pământ de secole, exploatată într-un loc transformat astăzi în obiectiv turistic. Ce resursă?',
  'sare|sarea',
  3,
  300,
  'Indiciu: este albă și o folosim zilnic în bucătărie. La Cacica există o salină faimoasă.',
  1
);

-- ---------------------------------------------
-- 3. ACTIVEAZA CATEGORIA 3
-- ---------------------------------------------
UPDATE `categories`
   SET `is_active` = 1,
       `intro_text` = 'În parcul Ariniș – etapă dinamică, în aer liber, care combină gândirea logică, spiritul de observație, colaborarea și reflecția personală.'
 WHERE `position` = 3;

SET @c3 = (SELECT id FROM categories WHERE position=3);

-- TASK 1 - INTUITIE (text + imagine indiciu)
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`accepted_answers`,`max_attempts`,`penalty_seconds`,`hint_text`,`image_url`,`explanation`,`is_active`)
VALUES (
  @c3, 1, 'Intuiție', 'text',
  'Acest task se bazează pe intuiția voastră. Gândiți-vă bine înainte de a răspunde. Aveți 3 încercări. După 3 răspunsuri greșite, primiți penalizare de 5 minute, apoi se deblochează indiciile.\n\nCe lipsește din șirul?\n\nB M E P M _ C',
  'P',
  3, 300,
  'Hint 1: Nu toți sunt chemați, dar cei care răspund devin punte între cer și oameni.\n\nHint 2: Enumeră semnele văzute prin care obții harurile nevăzute. Observi ceva?',
  'tasks/cat3task1.png',
  'Șirul reprezintă inițialele celor 7 sacramente: Botezul, Mirul, Euharistia, Pocăința, Maslul, Preoția, Căsătoria.',
  1
);

-- TASK 2 - FOTO AUTOCAR (image)
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`is_active`)
VALUES (
  @c3, 2, 'Foto autocar', 'image',
  'Realizați o fotografie lângă mașina sau autocarul cu care ați venit. Încărcați imaginea aici și așteptați validarea pentru a putea trece mai departe.',
  1
);

-- TASK 3 - STAR HAND (image)
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`image_url`,`is_active`)
VALUES (
  @c3, 3, 'Star hand', 'image',
  'Recreați imaginea de mai jos folosind mai multe persoane. Fiecare participant poate folosi o singură mână. Este nevoie de minim 5 persoane. Încărcați fotografia rezultată și așteptați validarea.\n\nDacă imaginea nu se afișează, căutați pe Google „star hand".',
  'tasks/cat3task3.jpg',
  1
);

-- TASK 4 - ATENTIA LA DETALII (text + imagine + coordonate)
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`accepted_answers`,`max_attempts`,`penalty_seconds`,`hint_text`,`image_url`,`explanation`,`is_active`)
VALUES (
  @c3, 4, 'Atenția la detalii', 'text',
  'Analizați următoarele indicii și descoperiți cuvântul:\n\n📍 (45.9748011, 23.7782952)',
  'primavara|primăvara|primavari|primăveri|primavere|primăvară',
  3, 300,
  'Hint 1: Introduceți coordonatele în Google Maps și faceți legătura cu imaginea.\n\nHint 2: Coordonatele indică o localitate al cărei nume sună a anotimp în engleză.',
  'tasks/cat3task4.png',
  'Coordonatele duc la Șpring, județul Alba. „Spring" în engleză înseamnă primăvară.',
  1
);

-- TASK 5 - CAUTARE IN TEREN (text)
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`accepted_answers`,`max_attempts`,`penalty_seconds`,`hint_text`,`is_active`)
VALUES (
  @c3, 5, 'Căutare în teren', 'text',
  'Nu căuta singur răspunsul dorit, drumul te duce la cineva potrivit. Ajungi acolo și, fără să întrebi, vei afla răspunsul chiar dacă nu-l ceri.\n\n📖 Referință: Luca 16,26',
  'bucurie|bucuria',
  3, 300,
  'Hint 1: Citește versetul Luca 16,26 și analizează harta parcului.\n\nHint 2: Prăpastia este lacul. Treci podul.',
  1
);

-- TASK 6 - COLABORARE VIDEO
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`is_active`)
VALUES (
  @c3, 6, 'Colaborare video', 'video',
  'Găsiți o altă echipă. Cântați împreună refrenul imnului Zilei Tineretului și filmați momentul. Încărcați filmarea aici și așteptați validarea.\n\n🎵 Imnul îl găsiți pe YouTube căutând „Imn Ziua Tineretului 2026".',
  1
);

-- TASK 7 - PORUNCA (text + imagine)
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`accepted_answers`,`max_attempts`,`penalty_seconds`,`hint_text`,`image_url`,`explanation`,`is_active`)
VALUES (
  @c3, 7, 'Porunca', 'text',
  'Privește indiciile vizuale de mai jos și descoperă răspunsul.',
  'iubirii|iubire|iubirea',
  3, 300,
  'Hint 1: Privește ora indicată pe ceas/imagine.\n\nHint 2: Caută în Biblie versetul Luca 10,27. Despre porunca cui este vorba?',
  'tasks/cat3task7.png',
  'Ora 10:27 trimite la Luca 10,27 – „Să iubești pe Domnul Dumnezeul tău... și pe aproapele tău ca pe tine însuți". Este porunca iubirii.',
  1
);

-- TASK 8 - MARTURIE (text - morse)
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`accepted_answers`,`max_attempts`,`penalty_seconds`,`hint_text`,`explanation`,`is_active`)
VALUES (
  @c3, 8, 'Ce implică viața de credință?', 'text',
  'Decodează mesajul de mai jos și răspunde la întrebare:\n\n-- .- .-. - ..- .-. .. .\n\nCe ar trebui să ofere un tânăr celor din jurul său?',
  'marturie|mărturie|marturia|mărturia',
  3, 300,
  'Hint 1: Codul este în alfabet Morse. Caută un decodor Morse online.\n\nHint 2: Tema acestui an este „Cu Isus, speranța devine ____".',
  'Codul Morse decodificat este „MĂRTURIE" – exact cuvântul-cheie al temei evenimentului.',
  1
);

-- TASK 9 - REFLECTIE (timer)
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`timer_seconds`,`is_active`)
VALUES (
  @c3, 9, 'Reflecție', 'timer',
  'Opriți-vă pentru 2 minute și observați mediul din jurul vostru: zgomotele, oamenii, natura, propriile gânduri. Lăsați tehnologia deoparte și fiți doar prezenți.\n\nDupă ce trec cele 2 minute, scrieți într-un cuvânt sau o propoziție scurtă starea pe care o aveți.',
  120,
  1
);

-- TASK 10 - DESCIFREAZA (text - caesar)
INSERT INTO `tasks`
(`category_id`,`position`,`title`,`type`,`intro_text`,`accepted_answers`,`max_attempts`,`penalty_seconds`,`hint_text`,`explanation`,`is_active`)
VALUES (
  @c3, 10, 'Descifrează', 'text',
  'Folosind același sistem de cifrare, descifrează:\n\nrugăciune → UXJDFLXQH\n\nmântuire → ?',
  'PDQWXLUH|pdqwxluh',
  3, 300,
  'Hint 1: Este un cifru Caesar. Numără câte poziții ai mutat fiecare literă.\n\nHint 2: Deplasarea este +3 (a→D, b→E, c→F, ...). Diacriticele se ignoră (ă→a, etc.).',
  'Cifru Caesar cu deplasare +3. „mantuire" devine „PDQWXLUH".',
  1
);
