# Livrable 3 : Données et Procédure de Test (API Marketplace)

Ce document décrit la procédure étape par étape pour installer, configurer et tester l'API. Il fournit également les jeux de données nécessaires pour valider l'intégralité des flux fonctionnels.

---

## 1. Prérequis Système

Avant de commencer, assurez-vous que les outils suivants sont installés sur votre machine :
* PHP 8.2
* Composer
* Symfony CLI
* WampServer
* Postman

---

## 2. Procédure d'Installation et d'Initialisation

Suivez ces étapes dans votre terminal pour déployer l'application localement :

### Étape 2.1 : Récupération du projet et dépendances
1. Clonez le dépôt Git du projet :
   git clone <URL_DE_VOTRE_DEPOT_GIT>
   cd projet_php
2. Installez les dépendances PHP requises via Composer :
   composer install

### Étape 2.2 : Configuration de la Base de Données
1. Lancez vos services WampServer (assurez-vous que MySQL écoute sur le port par défaut 3306).
2. Ouvrez le fichier .env ou créez un fichier .env.local à la racine du projet pour configurer votre chaîne de connexion. Ajustez vos identifiants si nécessaire :
   DATABASE_URL="mysql://root:@127.0.0.1:3306/marketplace_db?serverVersion=8.0&charset=utf8mb4"

### Étape 2.3 : Initialisation des clés de sécurité JWT
Le système d'authentification utilise des clés de chiffrement asymétriques. Sous Windows, pour contourner les conflits OpenSSL, générez la paire de clés nativement via PowerShell :
1. Créez le dossier requis :
   New-Item -ItemType Directory -Force config/jwt
2. Générez la clé privée de manière interactive (Appuyez deux fois sur Entrée sans rien taper lorsqu'une Passphrase vous est demandée pour la laisser vide) :
   ssh-keygen -t rsa -b 4096 -m PEM -f config/jwt/private.pem
3. Extrayez la clé publique au format PKCS#8 compatible avec Symfony :
   ssh-keygen -f config/jwt/private.pem -pubout -out config/jwt/public.pem
4. Configurez les variables d'environnement JWT à la fin de votre fichier .env :
   JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
   JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
   JWT_PASSPHRASE=""

### Étape 2.4 : Déploiement de la Base de Données (Migrations)
Créez la base de données et appliquez le schéma des tables (User, Service, Booking) grâce aux fichiers de migrations inclus :
symfony console doctrine:database:create --if-not-exists
symfony console doctrine:migrations:migrate --no-interaction

---

## 3. Données de Test (Comptes Pré-configurés)

Pour tester immédiatement l'API sans configurer de nouvelles données à la main, la collection Postman intègre et utilise les deux profils de test suivants :

* Profil PRESTATAIRE :
  - Email : mathis@marketplace.com
  - Mot de passe : MonMotDePasseSecurise123
  - Nom complet : Mathis Philippe
* Profil CLIENT :
  - Email : client@marketplace.com
  - Mot de passe : ClientPassword123
  - Nom complet : Julien Dupont

---

## 4. Scénario de Test Pas-à-Pas (Flux Fonctionnel Global)

Démarrez le serveur d'application local :
symfony server:start

L'API est désormais accessible à l'adresse : http://127.0.0.1:8000. Importez le fichier de collection Postman fourni (Marketplace_Collection.json) et exécutez les requêtes dans l'ordre suivant pour valider le comportement :

### Étape 4.1 : Inscription des utilisateurs
* Action : Envoyer une requête POST sur /api/register.
* Valeurs : Envoyer successivement le bloc du Prestataire puis du Client détaillés dans la section 3.
* Résultat attendu : Statut 201 Created avec la confirmation {"status": "User created successfully!"}. Les mots de passe sont hashés en base via l'algorithme auto-sélectionné par Symfony.

### Étape 4.2 : Authentification et Obtention du Jeton JWT
* Action : Envoyer une requête POST sur /api/login_check avec les identifiants du Prestataire.
* Valeurs : {"username": "mathis@marketplace.com", "password": "MonMotDePasseSecurise123"}
* Résultat attendu : Statut 200 OK contenant une clé "token" (chaîne encryptée JWT). Copiez cette valeur.

### Étape 4.3 : Création d'une annonce de Service (Route Protégée)
* Action : Envoyer une requête POST sur /api/services.
* Configuration : Dans l'onglet Authorization de Postman, sélectionnez Bearer Token et collez le jeton JWT du Prestataire obtenu à l'étape précédente.
* Valeurs (JSON) :
  {
      "title": "Développement d'API Rest avec Symfony 7",
      "description": "Création d'une architecture backend sécurisée avec LexikJWT.",
      "price": 450.00
  }
* Résultat attendu : Statut 201 Created. Le service est persistant et automatiquement lié à l'id de l'utilisateur connecté via son jeton.

### Étape 4.4 : Consultation du catalogue
* Action : Envoyer une requête GET sur /api/services (En incluant le Bearer Token).
* Résultat attendu : Statut 200 OK renvoyant la liste complète des services sous forme de tableau JSON, embarquant de manière transparente les informations de l'auteur (ID, prénom, nom).

### Étape 4.5 : Demande de réservation et Contrôle Métier
1. Connectez-vous en tant que Client via /api/login_check pour obtenir le jeton JWT spécifique au compte client. Copiez ce nouveau jeton.
2. Créez une demande d'interaction en envoyant une requête POST sur /api/bookings avec le jeton du Client :
  {
      "service_id": 1,
      "date": "2026-06-15 14:00:00"
  }
* Résultat attendu : Statut 201 Created avec le statut initialisé par défaut sur "PENDING".
* Règle métier de sécurité : Si vous tentez d'exécuter cette même requête avec le jeton du Prestataire (auteur du service), l'API bloque l'action et renvoie un statut 400 Bad Request contenant le message "You cannot book your own service".

### Étape 4.6 : Changement de statut de la mise en relation
* Action : Le prestataire décide d'accepter le contrat. Envoyez une requête PATCH sur /api/bookings/1/status en utilisant à nouveau le jeton du Prestataire.
* Valeurs (JSON) : {"status": "ACCEPTED"}
* Résultat attendu : Statut 200 OK renvoyant "new_status": "ACCEPTED".
* Sécurité des rôles : Si le client (ou un tiers) tente de modifier ce statut, la route renvoie un code 403 Forbidden car seul le créateur de l'offre originale possède les droits d'approbation.