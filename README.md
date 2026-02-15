# Vote Enterprise (PHP + MySQL + AdminLTE)

Application de vote electronique orientee entreprise, en mode enterprise uniquement.

Developpeur: **Michael** - **LM-Code**  
Site: https://lm-code.be

## Objectif

Permettre a une organisation de gerer des campagnes de vote avec:

- connexion obligatoire pour tous,
- administration des comptes et roles,
- campagnes multiples (interne, hybride, externe),
- resultats visibles cote votant apres cloture.

## Fonctionnalites principales

- Types de scrutin: `SINGLE`, `MULTI`, `YESNO`, `RANKED`
- Audience par campagne: `INTERNAL`, `HYBRID`, `EXTERNAL`
- Vote modifiable jusqu'a `end_at` (si active et non anonyme)
- Emargement (snapshot), participation, audit, notifications
- Export CSV (utilisateurs, emargement, participation, resultats)

## Roles et onglets

### SUPERADMIN

- Portail votant: `Scrutins`, `Resultats`, `Profil`
- Admin:
  - `Dashboard`: vue globale
  - `Elections`: creation/publication/cloture/archivage
  - `Emargement`: gel et ajustement de l'eligibilite
  - `Resultats`: consolidation admin
  - `Participation`: suivi votants/non-votants
  - `Audit`: traces de securite
  - `Utilisateurs`: comptes, roles, groupes, type interne/externe
  - `Groupes`: structures d'eligibilite
  - `Candidats`: candidats par campagne
  - `Notifications`: messages portail
  - `Sauvegardes`: operations backup
  - `Roles`: supervision des roles

### ADMIN

- Portail votant: `Scrutins`, `Resultats`, `Profil`
- Admin:
  - Tous les onglets de gestion metier (`Dashboard`, `Elections`, `Emargement`, `Resultats`, `Participation`, `Audit`, `Utilisateurs`, `Groupes`, `Candidats`, `Notifications`, `Sauvegardes`)
  - Pas de page `Roles`

### SCRUTATEUR

- Portail votant: `Scrutins`, `Resultats`, `Profil`
- Admin supervision:
  - `Dashboard`, `Elections` (lecture/suivi selon droits API), `Emargement` (lecture), `Resultats`, `Participation`, `Audit`
  - Pas de gestion des utilisateurs/groupes/candidats

### VOTER

- Portail votant uniquement:
  - `Scrutins`: en cours, a venir, passes
  - `Resultats`: visibles apres cloture selon eligibilite
  - `Profil`: informations personnelles + securite

## Installation rapide

1. Copier `.env.example` vers `.env`
2. Configurer la base dans `.env`
3. Appliquer les migrations:

```bash
php scripts/migrate.php up
php scripts/migrate.php status
```

4. Creer le premier compte:

```bash
php scripts/user_create.php --username=superadmin --password=ChangeMe123 --roles=SUPERADMIN,ADMIN,SCRUTATEUR,VOTER --user_type=INTERNAL
```

5. Ouvrir:

- Login: `/enterprise/login.php`
- Portail: `/enterprise/elections.php`
- Admin: `/enterprise/admin/dashboard.php`

## Arborescence utile

- `index.php`: redirection enterprise
- `enterprise/`: pages portail + admin
- `api/ent-*.php`: API enterprise
- `app/`: bootstrap, auth, services
- `src/` + `views/`: MVC
- `assets/`: CSS/JS
- `migrations/`: schema versionne
- `scripts/`: outils CLI

## Scripts utiles

- `php scripts/migrate.php up`
- `php scripts/migrate.php status`
- `php scripts/user_create.php ...`
- `php scripts/backup.php`
- `php scripts/close_elections.php`

## Documentation

- Tutoriel complet: `TUTORIEL.md`
- Scenarios de test: `SCENARIOS.md`

