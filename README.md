# API Bar – Évaluation API Platform (EEMI M1)

API REST de gestion d'un bar, réalisée avec **Symfony 8.1** et **API Platform**.
Elle gère le patron, les barmans, les serveurs, la carte des boissons (avec photo) et les commandes.

## Membres du groupe

- God-Louange
- *(binôme : à compléter)*

---

## 1. Fonctionnalités

| Rôle | Ce qu'il peut faire |
|---|---|
| **Client** (non connecté) | Se connecter uniquement : toutes les autres routes renvoient `401` |
| **Serveur** (`ROLE_SERVEUR`) | Enregistrer une commande (la date, le statut et le serveur sont remplis automatiquement) · Modifier les boissons d'une commande non payée · Enregistrer le paiement d'une commande non payée · Voir le détail d'une commande · Lister les boissons |
| **Barman** (`ROLE_BARMAN`) | Lister les commandes en cours · Voir le détail d'une commande · S'attribuer une commande · Passer une commande à « prête » · Créer, modifier, supprimer, lister et afficher les boissons · Uploader une photo |
| **Patron** (`ROLE_PATRON`) | Seul à pouvoir créer, lister, afficher, modifier et supprimer les serveurs et barmans |
| **Serveur, barman, patron** | Lister les commandes passées sur une période de leur choix |

Statuts d'une commande : `en_preparation` → `prete` → `payee`.

### Modèle de données

- **Media** : `filePath` (chemin du fichier) + `contentUrl` (URL publique calculée)
- **Boisson** : `nom`, `prix`, `photo` (OneToOne → Media)
- **User** : `username` (identifiant unique), `password` (hashé), `role`
- **Commande** : `dateCreation`, `boissons` (ManyToMany → Boisson), `numeroTable`, `serveur` (ManyToOne → User), `barman` (ManyToOne → User), `statut`, `total` (calculé)

### Choix techniques

- **Authentification JWT** avec `lexik/jwt-authentication-bundle` (route `POST /api/auth`). Le payload contient aussi l'`id` et le `role` (`src/EventListener/JWTCreatedListener.php`).
- **Droits** vérifiés route par route avec l'attribut `security` d'API Platform dans chaque entité. Le firewall bloque tout `/api` sans token, sauf la connexion et la documentation.
- **Processors** (`src/State`) :
  - `UserPasswordHasherProcessor` : hashe le mot de passe.
  - `CommandeCreateProcessor` : attribue automatiquement le serveur connecté.
  - `CommandeStatutProcessor` : gère l'attribution, le passage à « prête » et le paiement.
  - `MediaUploadProcessor` : gère l'upload des photos.
- **Date de création** remplie dans le constructeur de `Commande`.
- **Upload** des photos avec `vich/uploader-bundle`. Les fichiers vont dans `public/uploads/medias`.
- **Extensions Doctrine** (`src/Doctrine`) :
  - Les comptes patron n'apparaissent jamais dans `/api/users`, donc ils ne peuvent pas être modifiés ou supprimés par l'API.
  - `/api/commandes-en-cours` ne renvoie que les commandes `en_preparation`.
- **Filtres** :
  - Période sur `dateCreation` (`DateFilter`).
  - Statut et table (`SearchFilter`).
  - Tri (`OrderFilter`).
  - Recherche de boisson par nom.
  - Filtre des utilisateurs par rôle.
- Le **patron** ne peut pas être créé par l'API (le rôle `ROLE_PATRON` est refusé avec `422`). On le crée avec la commande `app:create-patron`.
- Base de données **MySQL 8** (développée avec MAMP). Les migrations fournies sont écrites pour MySQL.

---

## 2. Prérequis

- PHP **8.4+** avec les extensions `pdo_mysql`, `openssl`, `ctype`, `iconv`
- MySQL 8 (MAMP, WAMP, Docker…)
- Composer
- Symfony CLI (pour le serveur HTTPS local)
- Postman ou Bruno pour les tests

## 3. Installation

```bash
git clone <url-du-depot>
cd ApiPlatform

# 1. Dépendances
composer install

# 2. Base de données : créer un fichier .env.local avec votre accès MySQL, par exemple
#    DATABASE_URL="mysql://root:root@127.0.0.1:8889/apiplateformProject?serverVersion=8.0.42&charset=utf8mb4"
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n

# 3. Clés JWT (créées dans config/jwt/, non versionnées)
php bin/console lexik:jwt:generate-keypair

# 4. Création du patron (identifiant : patron / mot de passe : patron123)
php bin/console app:create-patron patron patron123

# 5. Certificat HTTPS local (une seule fois) puis lancement du serveur
symfony server:ca:install
symfony server:start -d
```

L'API est disponible sur **https://127.0.0.1:8000/api** (documentation Swagger sur cette même URL).

> Les variables `JWT_SECRET_KEY`, `JWT_PUBLIC_KEY` et `JWT_PASSPHRASE` sont déjà dans `.env`.
> Avec un autre port ou d'autres identifiants MySQL, il suffit d'adapter `DATABASE_URL` dans `.env.local`.
> Pour une autre base (PostgreSQL, SQLite), supprimer le fichier de `migrations/`, puis lancer `php bin/console make:migration` et `doctrine:migrations:migrate`.

### Remettre la base à zéro (avant de relancer toute la collection)

```bash
php bin/console doctrine:database:drop --force
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console app:create-patron patron patron123
```

---

## 4. Routes

Toutes les routes sont préfixées par `/api`. Il faut envoyer le token dans l'en-tête `Authorization: Bearer <token>`.
Les relations s'envoient sous forme d'IRI, par exemple `"/api/boissons/1"`. Les `PATCH` utilisent `Content-Type: application/merge-patch+json`.

| Méthode | Route | Rôle | Body |
|---|---|---|---|
| POST | `/auth` | public | `{"username":"patron","password":"patron123"}` |
| GET | `/users` (`?role=ROLE_BARMAN`) | patron | – |
| POST | `/users` | patron | `{"username":"serveur1","plainPassword":"serveur123","role":"ROLE_SERVEUR"}` |
| GET | `/users/{id}` | patron | – |
| PATCH | `/users/{id}` | patron | `{"role":"ROLE_BARMAN","plainPassword":"nouveau123"}` |
| DELETE | `/users/{id}` | patron | – |
| POST | `/medias` | barman | **form-data** : clé `file` (type File) |
| GET | `/medias`, `/medias/{id}` | personnel | – |
| DELETE | `/medias/{id}` | barman | – |
| GET | `/boissons` (`?nom=moji&order[prix]=asc`) | personnel | – |
| GET | `/boissons/{id}` | personnel | – |
| POST | `/boissons` | barman | `{"nom":"Mojito","prix":9.5,"photo":"/api/medias/1"}` |
| PATCH | `/boissons/{id}` | barman | `{"prix":10}` |
| DELETE | `/boissons/{id}` | barman | – |
| POST | `/commandes` | serveur | `{"numeroTable":4,"boissons":["/api/boissons/1","/api/boissons/2"]}` |
| GET | `/commandes/{id}` | serveur, barman | – |
| PATCH | `/commandes/{id}` | serveur (commande non payée) | `{"boissons":["/api/boissons/1"]}` |
| PATCH | `/commandes/{id}/payer` | serveur (commande non payée) | `{}` |
| GET | `/commandes-en-cours` | barman | – |
| PATCH | `/commandes/{id}/attribuer` | barman | `{}` |
| PATCH | `/commandes/{id}/prete` | barman | `{}` |
| GET | `/commandes?dateCreation[after]=2026-12-01&dateCreation[strictly_before]=2027-01-01` | serveur, barman, patron | – |
| GET | `/commandes?statut=payee` | serveur, barman, patron | – |

Codes de retour attendus : `401` sans token, `403` avec un mauvais rôle, `422` si les données sont invalides.

---

## 5. Tests (Postman / Bruno)

La collection est dans **`postman/API_Bar.postman_collection.json`**. Elle contient 47 requêtes nommées, chacune avec ses assertions.

1. Importer le fichier :
   - dans Postman : *Import*
   - dans Bruno : *Import Collection → Postman Collection*
2. Dans les réglages de Postman, désactiver *SSL certificate verification* (le certificat local est autosigné).
3. Partir d'une base neuve avec le patron créé (voir « Remettre la base à zéro »).
4. Lancer la collection **dans l'ordre** avec *Run collection*. Les tokens et les identifiants sont enregistrés automatiquement dans les variables de la collection.
5. Pour l'upload (`03 - Barman - Uploader une photo`), si l'outil ne retrouve pas le fichier, sélectionner `postman/biere.png` dans l'onglet *Body → form-data*.

Ordre des dossiers :

1. **Patron** : connexion, création d'un serveur et d'un barman, liste, détail, modification, suppression, refus de création d'un patron.
2. **Connexion** du serveur et du barman, plus un cas de mauvais mot de passe.
3. **Barman** : upload d'une photo et gestion complète des boissons.
4. **Serveur** : création d'une commande (on vérifie la date, le statut et le serveur automatiques), détail, modification des boissons.
5. **Barman** : commandes en cours, détail, attribution, passage à « prête ».
6. **Serveur** : paiement, puis refus de modifier ou de payer à nouveau une commande payée.
7. **Commandes sur une période** pour les 3 rôles, plus un filtre par statut.
8. **Sécurité** : chaque rôle est bloqué sur les routes des autres (`401` et `403`).

---

## 6. Étapes de réalisation du projet

1. Création du squelette Symfony 8.1 et configuration de Doctrine.
2. Installation d'API Platform, du SecurityBundle, de LexikJWT et de VichUploader.
3. Entité **User** :
   - identifiant unique et rôle unique ;
   - processor qui hashe le mot de passe ;
   - commande `app:create-patron`.
4. Connexion par **JWT** (`/api/auth`), avec le rôle et l'id ajoutés dans le token.
5. Entité **Media** et upload des photos avec Vich (processor dédié, multipart).
6. Entité **Boisson** avec sa photo (OneToOne) et ses filtres de recherche et de tri.
7. Entité **Commande** :
   - relations ManyToMany vers les boissons et ManyToOne vers le serveur et le barman ;
   - date et statut par défaut ;
   - serveur attribué automatiquement.
8. Actions métier sur les commandes : payer, s'attribuer, passer à « prête ». Plus la liste des commandes en cours et le filtre par période.
9. Protection de toutes les routes par rôle, avec des messages d'erreur explicites.
10. Collection Postman complète (parcours normal et cas d'accès refusé) et rédaction de ce README.
