# Ziua Tineretului 2026 — Platformă

Platformă web pentru evenimentul **Ziua Tineretului — Decanatul Valea Siretului — 2 mai 2026**, tema *„Cu Isus, speranța devine mărturie"*.

## Ce conține

- Pagină principală cu logo, temă și butoane Înscriere / Login
- Înregistrare echipe (nume unic, parolă, telefon, până la 3 membri cu nume/prenume/vârstă/parohie)
- Login echipă + dashboard cu progres, lista membrilor, 4 categorii și meniu (Despre, Top echipe, Logout)
- Categoria 1 *complet funcțională* cu 4 task-uri active (+ 1 placeholder „Diverse"):
  - **Task 1** — Termenii și condițiile (răspuns text, 3 încercări, penalizare 5 min, indiciu)
  - **Task 2** — Selfie (upload imagine, validare admin)
  - **Task 3** — Atenția la Sf. Liturghie (quiz cu o întrebare pe pagină, penalizare 1 min/răspuns greșit)
  - **Task 4** — Prima gazdă a zilei (quiz cu o întrebare pe pagină, penalizare 1 min/răspuns greșit)
- Categoriile 2-4 apar în dashboard ca „În pregătire" — schema bazei de date e gata să primească task-uri
- Pagina **Top echipe** sortată după nr. categorii finalizate, apoi după ora finalizării
- Pagină **Despre eveniment**
- **Panou admin** complet: dashboard cu statistici, listă echipe cu căutare, detalii echipă (parolă vizibilă, override, marchează manual task-uri/întrebări/categorii ca finalizate), participanți (sortabili alfabetic / după parohie / după echipă), validări imagini, autentificare separată

Toate datele de timp sunt în **fusul orar al României** (Europe/Bucharest).
Designul este **mobile-first** (optimizat pentru telefon, dar funcționează și pe desktop).

---

## Deploy pe DirectAdmin (mgherca.daw.ssmr.ro)

### 1. Creează baza de date

În DirectAdmin → **MySQL Management** → **Create new Database**:
- Database name: `zt` (va deveni `mghercas_zt`)
- Username: `zt` (va deveni `mghercas_zt`)
- Parolă: aleasă de tine, notează-o

### 2. Importă schema

În DirectAdmin → **phpMyAdmin** → selectează `mghercas_zt` → **Import** → urcă fișierul `sql/schema.sql` → Go.

Asta va crea toate tabelele și va popula:
- 4 categorii (Cat. 1 activă, restul în pregătire)
- 5 task-uri pentru Cat. 1 (4 funcționale + „Diverse" placeholder)
- 11 întrebări la quiz-ul Sf. Liturghie + 7 întrebări la Prima gazdă
- 1 cont admin (`admin` / `admin2026`) — **schimbă parola după primul login!**

### 3. Configurează aplicația

Deschide `includes/config.php` și actualizează:

```php
define('DB_NAME', 'mghercas_zt');
define('DB_USER', 'mghercas_zt');
define('DB_PASS', 'PAROLA_TA_DE_MYSQL');
define('BASE_URL', '/ZT');   // calea spre subfolderul aplicatiei
```

### 4. Urcă fișierele

Urcă **întreg folderul `ZT/`** în `public_html/` pe server, prin DirectAdmin File Manager sau FTP.

Structura finală pe server:
```
public_html/
└── ZT/
    ├── index.php
    ├── inscriere.php
    ├── login.php
    ├── dashboard.php
    ├── despre.php
    ├── top.php
    ├── categorie.php
    ├── task.php
    ├── logout.php
    ├── .htaccess
    ├── admin/...
    ├── parts/...
    ├── includes/...
    ├── assets/...
    ├── uploads/submissions/   (chmod 755, scriere)
    └── sql/schema.sql
```

### 5. Permisiuni folder upload

Asigură-te că folderul `uploads/submissions/` are permisiuni de scriere (755 sau 775, depinde de configurația hostului).

### 6. (Recomandat) Schimbă parola admin

După primul login pe `/ZT/admin/index.php` cu `admin / admin2026`, generează un hash nou:

```bash
php -r "echo password_hash('PAROLA_NOUA', PASSWORD_DEFAULT) . PHP_EOL;"
```

Apoi în phpMyAdmin rulează:
```sql
UPDATE admins SET password_hash='HASH_AICI' WHERE username='admin';
```

Sau adaugă un alt admin:
```sql
INSERT INTO admins (username, password_hash) VALUES ('numele_tau', 'hash_aici');
```

### 7. Înlocuiește logo-ul

Logo-ul este în `assets/images/logo.png`. Înlocuiește-l cu varianta ta finală — păstrează numele `logo.png` (recomandat 256x256 sau mai mare, format pătrat, fundal transparent dacă vrei).

---

## Acces

- **Site echipe:** `https://mgherca.daw.ssmr.ro/ZT/`
- **Admin:** `https://mgherca.daw.ssmr.ro/ZT/admin/`

Conturile admin se creează manual în baza de date (tabelul `admins`).

---

## Cum se adaugă task-uri pentru categoriile 2-4

Schema bazei de date e deja pregătită. Există 4 înregistrări în `categories` (toate gata) — categoria 2/3/4 au `is_active=0`. Când vrei să le activezi:

```sql
UPDATE categories SET is_active=1 WHERE position=2;
```

Apoi inserezi task-uri în tabelul `tasks` (cu `category_id` corect) și, dacă tipul e `quiz`, adaugi întrebări în `questions`. Tipuri suportate: `text`, `image`, `quiz`, `placeholder`.

Format `options_json` pentru întrebări multiple-choice:
```json
[{"key":"A","text":"text varianta A"}, {"key":"B","text":"text varianta B"}]
```
Cu `correct_answer` setat la cheia corectă (ex: `B`).

Pentru întrebări text, `correct_answer` e răspunsul de bază iar `accepted_answers` poate conține alternative separate prin `|` (ex: `pace|Pace|PACE`).

---

## Întrebări/probleme

Dacă ceva nu funcționează la deploy:
1. Verifică că PHP e activat și e versiunea ≥ 7.4 (preferabil 8.0+)
2. Verifică că extensiile `pdo_mysql` și `gd` sunt active
3. Verifică log-urile de erori PHP din DirectAdmin
4. Verifică că `BASE_URL` din `includes/config.php` corespunde cu calea reală
