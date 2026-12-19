# Knowledge Learning

Plateforme e-learning / e-commerce de la société **Knowledge** : les clients achètent un cursus complet ou une leçon, suivent les leçons en ligne, les valident et obtiennent une certification **Knowledge Learning** par thème.

Projet réalisé avec **Symfony 7.4 (LTS)**, **PHP 8.3**, **Doctrine ORM / MySQL** et **Stripe Checkout** (mode test / sandbox).

---

## Fonctionnalités

- Inscription avec **activation du compte par e-mail** (lien signé, valable 1 h)
- Connexion / déconnexion, rôles **client** (attribué automatiquement) et **administrateur**
- Catalogue : thèmes → cursus → leçons (fiche + vidéo)
- **Achat d'un cursus ou d'une leçon** avec Stripe Checkout (impossible tant que le compte n'est pas activé)
- Accès aux leçons réservé aux acheteurs (Voter Symfony)
- **Validation des leçons** ; validation **automatique du cursus** quand toutes ses leçons sont validées
- **Certification** par thème quand toutes les leçons du thème sont validées + page « Mes certifications »
- **Back-office** (EasyAdmin) : gestion des contenus, des comptes utilisateurs et des achats
- Sécurité : mots de passe hachés (bcrypt/argon2) et soumis à une politique de complexité, protection **CSRF** sur tous les formulaires, compte de base de données dédié
- Traçabilité : toutes les tables ont `created_at`, `updated_at`, `created_by`, `updated_by` remplis automatiquement

## Prérequis

| Outil | Version |
|---|---|
| PHP | 8.2 ou plus (extensions : `ctype`, `iconv`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `curl`) |
| Composer | 2.x |
| MySQL / MariaDB | MySQL 8 ou MariaDB 10.6+ (moteur InnoDB) |
| Compte Stripe | Gratuit, en mode test (clé `sk_test_...`) |
| Git | 2.x |

## Installation

```bash
# 1. Récupérer le projet
git clone https://github.com/Naicoram/knowledge-learning.git
cd knowledge-learning

# 2. Installer les dépendances
composer install
```

### 3. Base de données (compte dédié)

Dans MySQL (phpMyAdmin → onglet SQL), créer la base et un utilisateur réservé à l'application :

```sql
CREATE DATABASE knowledge_learning CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'knowledge_admin'@'localhost' IDENTIFIED BY 'CHOISIR_UN_MOT_DE_PASSE';
GRANT ALL PRIVILEGES ON knowledge_learning.* TO 'knowledge_admin'@'localhost';
GRANT ALL PRIVILEGES ON knowledge_learning_test.* TO 'knowledge_admin'@'localhost';
FLUSH PRIVILEGES;
```

### 4. Configuration

Créer un fichier **`.env.local`** à la racine (il n'est jamais versionné) :

```dotenv
DATABASE_URL="mysql://knowledge_admin:MOT_DE_PASSE@127.0.0.1:3306/knowledge_learning?serverVersion=8.4.7&charset=utf8mb4"
MAILER_DSN=null://null
MAILER_FROM=no-reply@knowledge-learning.fr
STRIPE_SECRET_KEY=sk_test_xxxxxxxxxxxxxxxxxxxx
```

- `serverVersion` : version de votre serveur MySQL (ou par ex. `10.11.2-MariaDB`).
- `MAILER_DSN` : `null://null` en local (les e-mails sont visibles dans le profiler Symfony), ou un vrai serveur SMTP, par ex. `smtp://utilisateur:motdepasse@smtp.exemple.com:587`.

### 5. Création des tables et du catalogue

```bash
php bin/console doctrine:migrations:migrate
php bin/console doctrine:fixtures:load        # thèmes, cursus et leçons de la version bêta
php bin/console app:create-admin              # compte administrateur (mot de passe saisi en masqué)
```

## Lancement

```bash
php -S 127.0.0.1:8000 -t public
```

Puis ouvrir http://127.0.0.1:8000 — back-office : http://127.0.0.1:8000/admin

### Tester un achat (Stripe sandbox)

Carte de test : **4242 4242 4242 4242**, date d'expiration future (ex. 12/30), CVC **123**. Aucun paiement réel n'est effectué.

## Tests

Créer **`.env.test.local`** avec la même ligne `DATABASE_URL` (Symfony utilise automatiquement la base `knowledge_learning_test`), puis :

```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:schema:create --env=test
php bin/phpunit --testdox
```

| Dossier | Contenu |
|---|---|
| `tests/Unit` | Entité User, politique de mot de passe, inscription, e-mail d'activation, **achat** (passerelle de paiement simulée), validation des leçons/cursus, Voter |
| `tests/Integration/Repository` | Tous les composants d'accès aux données, tests fonctionnels et de **sécurité** (injection SQL, mot de passe haché, isolation des données entre utilisateurs, unicité) |
| `tests/Functional` | Parcours complet inscription → e-mail → activation, connexion, protections d'accès et CSRF |

## Documentation du code

Le code est commenté en anglais (PHPDoc). La documentation HTML est générée avec **phpDocumentor** :

```bash
php phpDocumentor.phar run
```

Elle est produite dans le dossier `docs/` (ouvrir `docs/index.html`).

## Architecture

Architecture **MVC 3-tiers** (présentation / logique métier / accès aux données) :

```
src/
├── Controller/          # Contrôleurs (C) : reçoivent la requête, appellent les services, rendent la vue
│   └── Admin/           # Back-office EasyAdmin
├── Entity/              # Modèle (M) : entités Doctrine
│   ├── Contract/        # Interface TimestampableInterface
│   └── Traits/          # Trait des champs d'audit (created_at, updated_by...)
├── Repository/          # Composants d'accès aux données (DAO)
├── Service/             # Logique métier : inscription, achat, progression
├── Payment/             # Passerelle de paiement (pattern Adapter : interface + implémentation Stripe)
├── Security/            # Envoi/validation de l'e-mail d'activation, politique de mot de passe, Voter
├── EventListener/       # Remplissage automatique des champs d'audit
├── Form/                # Formulaires
├── Command/             # Commande app:create-admin
└── DataFixtures/        # Données du catalogue
templates/               # Vues (V) : Twig
tests/                   # Tests PHPUnit
```

Design patterns utilisés : **MVC**, **Repository** (accès aux données), **Service Layer** (logique métier), **Adapter** (passerelle de paiement), **Dependency Injection**, **Voter** (autorisations).

## Modèle de données

Tables : `user`, `theme`, `cursus`, `lesson`, `purchase`, `lesson_validation`, `cursus_validation`, `certification`. Le modèle physique de données est fourni dans le dossier du projet (`docs/mpd.png`).
