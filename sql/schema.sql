-- =============================================
-- ZIUA TINERETULUI 2026 - SCHEMA BAZA DE DATE
-- =============================================
-- Importati acest fisier in phpMyAdmin (DirectAdmin)
-- dupa ce ati creat baza de date.
-- =============================================

SET NAMES utf8mb4;
SET time_zone = '+03:00';

-- ---------------------------------------------
-- TABEL: admins
-- ---------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admin_user` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------
-- TABEL: teams (echipe)
-- ---------------------------------------------
CREATE TABLE IF NOT EXISTS `teams` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(15) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `password_plain` VARCHAR(15) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_team_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------
-- TABEL: members (membrii echipei)
-- ---------------------------------------------
CREATE TABLE IF NOT EXISTS `members` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `team_id` INT UNSIGNED NOT NULL,
  `position` TINYINT UNSIGNED NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `age` TINYINT UNSIGNED NOT NULL,
  `parish` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_member_team` (`team_id`),
  CONSTRAINT `fk_member_team` FOREIGN KEY (`team_id`) REFERENCES `teams`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------
-- TABEL: categories
-- ---------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `position` TINYINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `intro_text` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_cat_pos` (`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------
-- TABEL: tasks
-- ---------------------------------------------
-- type: 'text', 'image', 'quiz'
CREATE TABLE IF NOT EXISTS `tasks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `position` TINYINT UNSIGNED NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `type` ENUM('text','image','quiz','placeholder') NOT NULL,
  `intro_text` MEDIUMTEXT NULL,
  `extra_text` MEDIUMTEXT NULL,
  `accepted_answers` TEXT NULL,
  `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `penalty_seconds` INT UNSIGNED NOT NULL DEFAULT 300,
  `hint_text` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_task_cat` (`category_id`),
  CONSTRAINT `fk_task_cat` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------
-- TABEL: questions (intrebari pentru quiz)
-- ---------------------------------------------
-- type: 'multiple_choice' (A/B/C...), 'text'
CREATE TABLE IF NOT EXISTS `questions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id` INT UNSIGNED NOT NULL,
  `position` TINYINT UNSIGNED NOT NULL,
  `question_text` TEXT NOT NULL,
  `type` ENUM('multiple_choice','text') NOT NULL DEFAULT 'multiple_choice',
  `options_json` TEXT NULL,
  `correct_answer` TEXT NOT NULL,
  `accepted_answers` TEXT NULL,
  `hint_text` TEXT NULL,
  `penalty_per_wrong` INT UNSIGNED NOT NULL DEFAULT 60,
  PRIMARY KEY (`id`),
  KEY `idx_q_task` (`task_id`),
  CONSTRAINT `fk_q_task` FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------
-- TABEL: task_progress (progresul unei echipe pe un task)
-- ---------------------------------------------
-- status: 'locked','available','in_progress','pending_validation','completed'
CREATE TABLE IF NOT EXISTS `task_progress` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `team_id` INT UNSIGNED NOT NULL,
  `task_id` INT UNSIGNED NOT NULL,
  `status` ENUM('available','in_progress','pending_validation','completed') NOT NULL DEFAULT 'in_progress',
  `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `answer_text` TEXT NULL,
  `image_path` VARCHAR(500) NULL,
  `penalty_until` DATETIME NULL,
  `started_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_team_task` (`team_id`,`task_id`),
  KEY `idx_tp_team` (`team_id`),
  KEY `idx_tp_task` (`task_id`),
  CONSTRAINT `fk_tp_team` FOREIGN KEY (`team_id`) REFERENCES `teams`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tp_task` FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------
-- TABEL: question_progress (progresul echipei pe fiecare intrebare a quiz-ului)
-- ---------------------------------------------
CREATE TABLE IF NOT EXISTS `question_progress` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `team_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
  `answer_given` TEXT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  `penalty_until` DATETIME NULL,
  `completed_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_team_q` (`team_id`,`question_id`),
  CONSTRAINT `fk_qp_team` FOREIGN KEY (`team_id`) REFERENCES `teams`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_qp_question` FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- DATE INITIALE
-- =============================================

-- Categorii
INSERT INTO `categories` (`position`,`title`,`intro_text`,`is_active`) VALUES
(1,'În drum spre Cacica (după Liturghie)','Prima etapă a zilei – după Sfânta Liturghie din Iugani. Lucrați în echipă și fiți atenți!',1),
(2,'După plecarea de la Cacica','Această categorie va fi disponibilă în curând.',0),
(3,'În parcul Ariniș','Această categorie va fi disponibilă în curând.',0),
(4,'Task-ul suprem (drumul către premiu)','Această categorie va fi disponibilă în curând.',0);

-- =============================================
-- TASK 1 – TERMENII SI CONDITIILE
-- =============================================
INSERT INTO `tasks` (`category_id`,`position`,`title`,`type`,`intro_text`,`extra_text`,`accepted_answers`,`max_attempts`,`penalty_seconds`,`hint_text`,`is_active`) VALUES
(1,1,'Termenii și condițiile de participare','text',
'Citiți cu atenție Termenii și Condițiile de participare. După ce ați finalizat de citit, oferiți răspunsul corect pentru a putea trece mai departe. Aveți 3 încercări posibile de răspuns, după care, veți primi o penalizare de 5 minute și un mic indiciu.',
'Participarea la evenimentul „Ziua Tineretului 2026 – Cu Isus, speranța devine mărturie" implică acceptarea integrală și necondiționată a tuturor termenilor și condițiilor prezentate în acest document. Acest regulament are rolul de a asigura desfășurarea armonioasă a activităților, de a crea un cadru sigur și organizat pentru toți participanții și de a susține scopul profund al evenimentului: creșterea spirituală și formarea unei comunități vii de tineri credincioși.
Evenimentul se desfășoară la nivel diecezan și are ca fundament tema „Cu Isus, speranța devine mărturie", inspirată din cuvintele: „Și voi dați mărturie, pentru că sunteți cu mine" (In 15,27), precum și din direcția pastorală „Euharistia ne hrănește speranța". Participarea presupune nu doar prezență fizică sau digitală, ci și deschidere interioară, reflecție sinceră și dorința de a trăi această experiență într-un mod autentic.
Prin înscrierea pe platforma dedicată sau prin implicarea în activitățile propuse, fiecare participant declară că înțelege natura formativă a evenimentului și își asumă responsabilitatea pentru propriul comportament. Se așteaptă respect reciproc, implicare activă și o atitudine constructivă în raport cu ceilalți participanți și organizatori.
Activitățile propuse în cadrul parcursului sunt concepute pentru a reflecta etapele unei vieți trăite în credință: întâlnirea cu Isus, hrănirea prin Euharistie și transformarea acestei experiențe într-o mărturie concretă în lume. Prin urmare, unele sarcini pot implica reflecții personale, dialoguri cu ceilalți, observații asupra realității cotidiene sau provocări care pun în lumină modul în care fiecare trăiește speranța în viața de zi cu zi.
Organizatorii își rezervă dreptul de a modifica structura activităților, ordinea etapelor sau condițiile de participare, în funcție de necesitățile logistice sau de situații neprevăzute. Aceste modificări nu vor altera esența experienței, ci vor urmări adaptarea optimă la contextul real.
Participanții sunt responsabili pentru utilizarea dispozitivelor proprii în cadrul activităților digitale. Organizatorii nu își asumă responsabilitatea pentru eventuale pierderi, defecțiuni sau probleme de conectivitate. Este recomandat ca fiecare participant să se asigure că are acces la resursele necesare pentru a parcurge etapele propuse.
Platforma digitală este structurată pe niveluri succesive, fiecare nivel reprezentând o etapă simbolică a parcursului spiritual: descoperire, aprofundare și mărturie. Fiecare sarcină rezolvată contribuie la progresul general și poate oferi indicii pentru etapele finale.
Este interzisă orice tentativă de fraudă, inclusiv distribuirea răspunsurilor, utilizarea de mijloace externe pentru obținerea avantajelor sau perturbarea activității altor participanți. Orice comportament de acest tip poate duce la descalificare imediată.
Datele colectate (precum nume, grup, răspunsuri) vor fi utilizate exclusiv în scop organizatoric și educativ, fără a fi distribuite către terți sau folosite în scopuri comerciale.
Participanții sunt încurajați să trateze fiecare sarcină nu ca pe o simplă obligație, ci ca pe o oportunitate de a reflecta asupra propriei vieți. Tema evenimentului invită la redescoperirea bucuriei de a fi cu Isus și la asumarea unui rol activ în societate, ca purtători ai speranței și constructori ai păcii.
Pe parcursul activităților, pot exista elemente ascunse sau mesaje subtile care recompensează atenția și implicarea autentică. Acestea nu sunt esențiale pentru finalizarea parcursului, dar pot influența experiența generală.
Dacă vezi asta înseamnă că ești cu adevărat atent. Pentru a trece la următorul task, cuvântul este „pace".
Continuând, este important de subliniat că acest eveniment nu este doar o competiție, ci un itinerar spiritual. Fiecare etapă este gândită pentru a provoca o întrebare, pentru a deschide o perspectivă sau pentru a încuraja o alegere conștientă. Într-o lume marcată de incertitudine și agitație, participanții sunt invitați să descopere cum speranța nu este doar un sentiment, ci o realitate care poate fi trăită și transmisă mai departe.
Evaluarea finală a participanților se va realiza pe baza unui sistem mixt, care poate include punctaj acumulat, corectitudinea răspunsurilor, implicarea în activități și capacitatea de a integra mesajul temei în parcursul personal. Organizatorii pot decide acordarea mai multor tipuri de premii, pentru a recunoaște diferite forme de implicare.
Premiile oferite au un caracter simbolic și educativ, reflectând valorile promovate în cadrul evenimentului. Câștigătorii nu sunt doar cei care finalizează cel mai rapid parcursul, ci cei care demonstrează o înțelegere profundă a mesajului transmis.
În cazul unor comportamente inadecvate, organizatorii își rezervă dreptul de a restricționa accesul la activități sau de a exclude participanți, fără obligația de a oferi compensații.
Prin continuarea participării, fiecare persoană confirmă că a citit, înțeles și acceptat termenii și condițiile prezentate, chiar dacă anumite secțiuni pot părea repetitive sau mai puțin relevante la o primă vedere.
Acest document este intenționat detaliat, pentru a încuraja atenția, discernământul și responsabilitatea – valori esențiale atât în cadrul acestui eveniment, cât și în viața de zi cu zi.
Cum se numește documentul prin care Papa Pius al XI-lea a instituit sărbătoarea Cristos Rege?',
'pace|Pace|PACE',3,300,
'Se pare că ai făcut cum face toată lumea, ai dat scroll până la capăt fără să citești... Dacă ai fi citit pe îndelete, poate ai fi descoperit ceva în plus. Hai să nu o mai luăm pe scurtătură. PS: ai grijă să nu dai scroll și vieții și să pierzi pe drum ceva esențial.',1);

-- TASK 2 – Sa facem cunostinta (image)
INSERT INTO `tasks` (`category_id`,`position`,`title`,`type`,`intro_text`,`is_active`) VALUES
(1,2,'Să facem cunoștință','image',
'Acum că ne-am lămurit cu termenii și condițiile, e timpul să imortalizăm acest moment. Adunați-vă toată gașca și faceți un selfie. Încărcați poza aici și așteptați validarea pentru a trece mai departe (nu va dura mai mult de câteva minute, cât timp există semnal). Nu uitați să zâmbiți!',
1);

-- TASK 3 – Atentia la Sf. Liturghie (quiz)
INSERT INTO `tasks` (`category_id`,`position`,`title`,`type`,`intro_text`,`is_active`) VALUES
(1,3,'Atenția la Sfânta Liturghie','quiz',
'Tocmai am încheiat primul moment al zilei: Sfânta Liturghie.\nAm fost acolo cu toții… dar am fost cu adevărat prezenți, cu trupul, cu mintea și cu inima?\nNi se întâmplă tuturor să fim distrași, obosiți sau cu gândul în altă parte. Nu e nimic neobișnuit. Important este să nu transformăm asta într-un obicei.\nPentru că, dacă stăm puțin să ne gândim… cum ar fi dacă și Isus ar fi prezent în viața noastră în același mod?\nUrmătoarele întrebări vor să valideze atenția pe care (sigur) ați acordat-o la Sf. Liturghie.',
1);

-- TASK 4 – Prima gazda a zilei (quiz)
INSERT INTO `tasks` (`category_id`,`position`,`title`,`type`,`intro_text`,`is_active`) VALUES
(1,4,'Prima gazdă a zilei','quiz',
'Să nu uităm cine au fost primii care ne-au găzduit în această zi.\nAm celebrat împreună Sfânta Liturghie în Biserica Sfânta Maria, Regina din Iugani.\nUrmătoarele întrebări ne provoacă să aflăm/aprofundăm informații despre istoria acestui sat și a acestei Biserici.\nInformații suplimentare se găsesc pe site-ul parohiei.\nLucrați în echipă!',
1);

-- TASK 5 – Diverse (placeholder)
INSERT INTO `tasks` (`category_id`,`position`,`title`,`type`,`intro_text`,`is_active`) VALUES
(1,5,'Diverse','placeholder',
'Acest task va fi disponibil în curând.',
1);

-- =============================================
-- INTREBARI - TASK 3 (Atentia la Sf. Liturghie)
-- =============================================
SET @t3 = (SELECT id FROM tasks WHERE category_id=1 AND position=3 LIMIT 1);

INSERT INTO `questions` (`task_id`,`position`,`question_text`,`type`,`options_json`,`correct_answer`,`penalty_per_wrong`) VALUES
(@t3,1,'A doua lectură a fost din Scrisoarea întâi a Sfântului Apostol Paul către?','multiple_choice',
'[{"key":"A","text":"Tesaloniceni"},{"key":"B","text":"Corinteni"},{"key":"C","text":"nu a fost din Scrisoarea Sf. Apostol Paul, ci din Faptele Apostolilor"},{"key":"D","text":"a fost din Scrisoarea a doua către Corinteni"},{"key":"E","text":"Filipeni"},{"key":"F","text":"Efeseni"}]',
'B',60);

INSERT INTO `questions` (`task_id`,`position`,`question_text`,`type`,`correct_answer`,`accepted_answers`,`hint_text`,`penalty_per_wrong`) VALUES
(@t3,2,'La psalmul responsorial, am răspuns împreună: „Vestiți printre neamuri ____ Domnului!"','text',
'minunile','minunile|Minunile|MINUNILE',
'Are 8 litere. Al doilea hint: învierea lui Lazăr.',60);

INSERT INTO `questions` (`task_id`,`position`,`question_text`,`type`,`options_json`,`correct_answer`,`penalty_per_wrong`) VALUES
(@t3,3,'Care este trecerea interioară subliniată în predică?','multiple_choice',
'[{"key":"A","text":"de la frică la curaj"},{"key":"B","text":"de la „noi speram" la „rămâi cu noi""},{"key":"C","text":"de la singurătate la comunitate"},{"key":"D","text":"de la tăcere la acțiune"}]',
'B',60),
(@t3,4,'Conform predicii, faptul că ucenicii nu îl recunosc pe Isus sugerează că:','multiple_choice',
'[{"key":"A","text":"poți fi aproape de Dumnezeu fără să-ți dai seama"},{"key":"B","text":"Isus nu era prezent"},{"key":"C","text":"credința lor era complet pierdută"},{"key":"D","text":"nu îl cunoșteau suficient"}]',
'A',60),
(@t3,5,'De ce apare dezamăgirea, conform predicii?','multiple_choice',
'[{"key":"A","text":"nu avem credință"},{"key":"B","text":"viața este nedreaptă"},{"key":"C","text":"oamenii sunt egoiști"},{"key":"D","text":"există o speranță în spatele ei"}]',
'D',60),
(@t3,6,'Cum se raportează Isus la ritmul ucenicilor?','multiple_choice',
'[{"key":"A","text":"îi grăbește"},{"key":"B","text":"se adaptează ritmului lor"},{"key":"C","text":"îi corectează dur"},{"key":"D","text":"îi lasă singuri"}]',
'B',60),
(@t3,7,'Când îl recunosc ucenicii pe Isus?','multiple_choice',
'[{"key":"A","text":"la frângerea pâinii"},{"key":"B","text":"când le vorbește"},{"key":"C","text":"când îi întreabă"},{"key":"D","text":"pe drum"}]',
'A',60),
(@t3,8,'Când cineva spune „eu speram…", predica sugerează că:','multiple_choice',
'[{"key":"A","text":"nu mai are credință"},{"key":"B","text":"este confuz"},{"key":"C","text":"este rănit"},{"key":"D","text":"este slab"}]',
'C',60),
(@t3,9,'Cum descrie predica modul în care oamenii cresc?','multiple_choice',
'[{"key":"A","text":"evitând greșelile"},{"key":"B","text":"urmând reguli stricte"},{"key":"C","text":"adaptându-se societății"},{"key":"D","text":"aruncându-și inima înainte și mergând să o prindă"}]',
'D',60),
(@t3,10,'De ce îi spun ucenicii lui Isus „rămâi cu noi"?','multiple_choice',
'[{"key":"A","text":"din obligație"},{"key":"B","text":"pentru că nu se mai simțeau singuri și aveau nevoie de el"},{"key":"C","text":"pentru că se temeau de noapte"},{"key":"D","text":"pentru că știau cine este"}]',
'B',60),
(@t3,11,'Ce NU trebuie să faci în fața dezamăgirii?','multiple_choice',
'[{"key":"A","text":"să reflectezi"},{"key":"B","text":"să vorbești"},{"key":"C","text":"să te rogi"},{"key":"D","text":"să te amăgești cu dependențe"}]',
'D',60);

-- =============================================
-- INTREBARI - TASK 4 (Prima gazda a zilei)
-- =============================================
SET @t4 = (SELECT id FROM tasks WHERE category_id=1 AND position=4 LIMIT 1);

INSERT INTO `questions` (`task_id`,`position`,`question_text`,`type`,`options_json`,`correct_answer`,`penalty_per_wrong`) VALUES
(@t4,1,'În ce secol este atestat documentar satul Iugani?','multiple_choice',
'[{"key":"A","text":"secolul al XV-lea"},{"key":"B","text":"secolul al XVI-lea"},{"key":"C","text":"secolul al XVII-lea"},{"key":"D","text":"secolul al XVIII-lea"}]',
'B',60),
(@t4,2,'Cui a fost donat satul Iugani de către Vasile Lupu?','multiple_choice',
'[{"key":"A","text":"unei familii boierești"},{"key":"B","text":"armatei"},{"key":"C","text":"mănăstirii „Trei Ierarhi""},{"key":"D","text":"unei parohii locale"}]',
'C',60),
(@t4,3,'Prima biserică din Iugani era construită din:','multiple_choice',
'[{"key":"A","text":"piatră"},{"key":"B","text":"cărămidă"},{"key":"C","text":"lemn"},{"key":"D","text":"beton"}]',
'C',60),
(@t4,4,'În ce an a fost sfințită biserica din cărămidă?','multiple_choice',
'[{"key":"A","text":"1863"},{"key":"B","text":"1897"},{"key":"C","text":"1950"},{"key":"D","text":"2004"}]',
'B',60),
(@t4,5,'Care este hramul actual al bisericii din Iugani?','multiple_choice',
'[{"key":"A","text":"Sf. Iosif de Copertino"},{"key":"B","text":"Inima lui Isus"},{"key":"C","text":"Sfânta Fecioară Maria, Regină"},{"key":"D","text":"Sf. Petru"}]',
'C',60),
(@t4,6,'În ce perioadă a fost construită biserica nouă?','multiple_choice',
'[{"key":"A","text":"1950–1960"},{"key":"B","text":"1975–1983"},{"key":"C","text":"2009–2013"},{"key":"D","text":"1995–2003"}]',
'C',60),
(@t4,7,'Ce stil arhitectural are biserica nouă?','multiple_choice',
'[{"key":"A","text":"baroc"},{"key":"B","text":"gotic"},{"key":"C","text":"modern"},{"key":"D","text":"romanic"}]',
'B',60);

-- =============================================
-- ADMIN INITIAL (parola: admin2026)
-- =============================================
-- Hash generat cu password_hash('admin2026', PASSWORD_DEFAULT)
-- Schimbati parola dupa primul login!
INSERT INTO `admins` (`username`,`password_hash`) VALUES
('admin', '$2y$10$B9U7lenGqm7SfgT0nhRcP.drnOWlkkPT5xGcxZFBD9ShRT69n0Hcm');

-- Notă: hash-ul de mai sus este un placeholder. Generați unul nou cu:
--   php -r "echo password_hash('PAROLA_NOUA', PASSWORD_DEFAULT);"
-- și executați:
--   UPDATE admins SET password_hash='HASH_AICI' WHERE username='admin';
