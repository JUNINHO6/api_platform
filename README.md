KOFFI ATOHOUN JUNIOR

# API Bar

Projet Symfony + API Platform pour gérer un bar (boissons, commandes, personnel).


## Lancer le projet

Il faut PHP 8.4+ (extensions openssl, pdo_sqlite et sodium) et Composer.

```bash
composer install
php bin/console lexik:jwt:generate-keypair
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php -S localhost:8000 -t public
```

La base SQLite est créée dans `var/data.db`. Les clés JWT vont dans `config/jwt/` (elles ne sont pas sur git, il faut les générer). La passphrase est déjà dans le `.env`.

Sous Windows, si la commande des clés plante, il faut parfois indiquer le fichier openssl de PHP :

```bash
set OPENSSL_CONF=C:\tools\php85\extras\ssl\openssl.cnf
```

Ensuite l'API est sur http://localhost:8000 et la doc sur http://localhost:8000/api.

## Comptes

Créés par les fixtures :

- patron : patron@bar.test / Patron1234
- barman : barman@bar.test / Barman1234
- serveur : serveur@bar.test / Serveur1234

Quelqu'un qui n'est pas connecté est considéré comme un client.

Pour se connecter : POST /api/login

```json
{
  "email": "serveur@bar.test",
  "password": "Serveur1234"
}
```

On récupère un token, et on le met dans le header `Authorization: Bearer ...` pour le reste. Pour les PATCH, le Content-Type est `application/merge-patch+json`.

Un patron ne se crée pas par l'API (seulement serveur ou barman). En console :

```bash
php bin/console app:creer-patron autre.patron@bar.test MotDePasse8
```

## Qui a le droit de faire quoi

Les rôles ne s'héritent pas. Le barman n'a pas les routes du serveur, du client ou du patron.

Le client (pas connecté) peut seulement voir la carte : GET /api/carte et GET /api/carte/{id}.

Le serveur peut :
- créer une commande (POST /api/commandes). Il envoie juste le numéro de table et les boissons. La date et le serveur connecté sont mis tout seuls, le statut démarre à `en_cours_de_preparation`
- changer les boissons tant que ce n'est pas payé (PATCH /api/commandes/{id}/boissons)
- encaisser (POST /api/commandes/{id}/payer), le statut passe à `payee`
- voir une commande (GET /api/commandes/{id})

Le barman peut :
- voir les commandes en préparation (GET /api/commandes/en-cours)
- voir le détail d'une commande
- se l'attribuer (POST /api/commandes/{id}/attribuer)
- la passer en `prete` (POST /api/commandes/{id}/prete), mais seulement si c'est lui qui se l'est attribuée
- créer, modifier, supprimer, lister et voir le détail des boissons (/api/boissons)
- créer un média si besoin (/api/media), le champ demandé c'est juste le chemin de la photo

Le patron est le seul à gérer les serveurs et les barmans : GET/POST/PATCH/DELETE /api/users. Le rôle envoyé doit être ROLE_SERVEUR ou ROLE_BARMAN. L'identifiant c'est l'email.

Le serveur, le barman et le patron peuvent lister les commandes sur une période :

GET /api/commandes/periode?debut=2026-12-01&fin=2026-12-31

Si on met juste une date, ça prend toute la journée. La date de fin doit être après la date de début.

## Exemples de body

Créer une boisson (la photo peut aussi être un média déjà créé, genre "/api/media/1") :

```json
{
  "nom": "Limonade",
  "prix": "3.50",
  "photo": {
    "chemin": "images/limonade.svg"
  }
}
```

Créer une commande :

```json
{
  "numeroTable": 4,
  "boissons": ["/api/boissons/1", "/api/boissons/2"]
}
```

Créer un serveur :

```json
{
  "email": "nouveau.serveur@bar.test",
  "plainPassword": "Serveur999",
  "role": "ROLE_SERVEUR"
}
```

Changer les boissons d'une commande :

```json
{
  "boissons": ["/api/boissons/3"]
}
```

Payer, s'attribuer une commande ou la passer prête : pas de body.

Une commande payée ne se modifie plus. On ne peut pas supprimer une boisson déjà utilisée dans une commande, ni un serveur/barman qui a déjà des commandes.

## Postman

Les fichiers sont dans le dossier postman :

- postman/API-Bar.postman_collection.json
- postman/API-Bar.postman_environment.json

On importe les deux, on prend l'environnement "API Bar - local", et on lance la collection dans l'ordre. Les requêtes sont nommées (Connexion patron, Serveur - Enregistrer une commande, etc.).

Si on la relance une deuxième fois, mieux vaut recharger les fixtures avant, parce que la collection recrée des comptes et une boisson avec les mêmes noms.

## Données de départ

Les fixtures mettent le patron, le barman, le serveur, trois boissons (Bière pression, Café, Vin rouge), une commande en cours à la table 7, et une commande déjà payée d'il y a 10 jours.
