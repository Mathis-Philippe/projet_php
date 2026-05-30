# Livrable 1 : Documentation Technique - API Marketplace de Services

Ce document constitue la documentation technique officielle de l'API REST de la plateforme de mise en relation (Marketplace de services). Il présente les objectifs, les choix de conception, l'architecture globale ainsi que l'implémentation de la sécurité.

---

## 1. Présentation du Projet

### 1.1. Objectif de l'application
Le projet consiste à concevoir et développer une API backend sécurisée pour une plateforme de marketplace permettant de mettre en relation deux types d'utilisateurs distincts :
* **Les Prestataires** : Qui proposent et publient des offres de services.
* **Les Clients (Utilisateurs)** : Qui ont des besoins et viennent consulter ou réserver ces services.

Cette API est pensée de manière totalement découplée (Stateless) afin d'être consommée ultérieurement par une application web (Single Page Application) ou une application mobile.

### 1.2. Description des fonctionnalités
L'API implémente trois grands piliers fonctionnels indispensables :
* **Gestion des Utilisateurs** : Inscription avec hachage sécurisé du mot de passe et gestion des rôles applicatifs.
* **Gestion du Catalogue (Contenus)** : Publication d'offres de services par les prestataires et consultation publique ou authentifiée du catalogue.
* **Interactions (Logique Métier)** : Processus de réservation d'un service par un client, avec un cycle de vie contrôlé par des changements d'états applicatifs.

---

## 2. Conception et Modélisation

Le modèle de données repose sur une base de données relationnelle MySQL articulée autour de trois entités clés.

### 2.1. Description des Entités

#### Entité `User`
L'entité `User` gère les comptes et centralise la sécurité de la plateforme. Elle implémente les interfaces natives de Symfony `UserInterface` et `PasswordAuthenticatedUserInterface`.
* `id` (Integer, PK) : Identifiant unique.
* `email` (String 180, Unique) : Identifiant de connexion de l'utilisateur.
* `roles` (JSON) : Tableau des rôles de l'utilisateur (`ROLE_PRESTATAIRE`, `ROLE_CLIENT`).
* `password` (String 255) : Mot de passe de l'utilisateur haché de manière sécurisée.
* `firstname` (String 255) : Prénom de l'utilisateur.
* `lastname` (String 255) : Nom de l'utilisateur.

#### Entité `Service`
L'entité `Service` représente l'offre de prestation de services mise en ligne par un prestataire.
* `id` (Integer, PK) : Identifiant unique.
* `title` (String 255) : Titre de la prestation.
* `description` (Text) : Contenu descriptif du service proposé.
* `price` (Decimal 10,2) : Tarif associé au service.
* `status` (String 50) : État de l'annonce (`active`, `inactive`).
* `author_id` (Integer, FK) : Référence vers l'utilisateur (Prestataire) créateur de l'offre.

#### Entité `Booking`
L'entité `Booking` matérialise l'interaction et la mise en relation contractuelle entre un client et un service.
* `id` (Integer, PK) : Identifiant unique.
* `status` (String 50) : État de la réservation (`PENDING`, `ACCEPTED`, `REFUSED`).
* `createdAt` (DateTimeImmutable) : Date et heure d'enregistrement de la demande en base de données.
* `bookingDate` (DateTime) : Date programmée pour la réalisation de la prestation.
* `service_id` (Integer, FK) : Référence vers le service réservé.
* `client_id` (Integer, FK) : Référence vers l'utilisateur (Client) ayant effectué la demande.

### 2.2. Relations entre les données
* **User ↔ Service (One-to-Many)** : Un utilisateur (Prestataire) peut publier plusieurs services. Un service est obligatoirement rattaché à un seul et unique auteur.
* **User ↔ Booking (One-to-Many)** : Un utilisateur (Client) peut effectuer plusieurs réservations. Une réservation appartient à un seul client.
* **Service ↔ Booking (One-to-Many)** : Un service peut faire l'objet de plusieurs demandes de réservations au fil du temps. Une réservation cible un unique service.

---

## 3. Architecture et Choix Techniques

### 3.1. Organisation du code et séparation des responsabilités
Le projet utilise le framework PHP **Symfony 7**. Le code est structuré selon les standards stricts du pattern MVC et de la séparation des responsabilités (SOC) :
* **`src/Entity/`** : Contient les classes de données PHP représentant nos tables. Elles portent les attributs de mapping ORM (Doctrine) pour piloter la base de données.
* **`src/Repository/`** : Regroupe les classes responsables de l'accès aux données et de l'exécution des requêtes SQL personnalisées (encapsulation des requêtes).
* **`src/Controller/`** : Les contrôleurs agissent comme des orchestrateurs. Ils interceptent la requête HTTP, traitent le flux via la logique métier, persistent les données à l'aide de l'EntityManager, et retournent une réponse JSON normalisée (`JsonResponse`).

### 3.2. Choix techniques réalisés
* **Base de données relationnelle** : MySQL (via WampServer). Ce choix est justifié par le besoin de garantir l'intégrité référentielle des données via des contraintes de clés étrangères (un booking ne peut pas exister sans un client et un service valide).
* **Gestionnaire de base de données** : Doctrine ORM. Il permet d'abstraire totalement l'écriture des requêtes SQL brutes en manipulant des objets PHP, réduisant ainsi les risques d'injections SQL de manière native.
* **Format d'échange** : JSON. Toutes les routes de notre API échangent des payloads au format standardisé `application/json` pour assurer l'interopérabilité complète avec n'importe quelle plateforme front-end.

---

## 4. Sécurité de l'API

La sécurité est un élément central de l'architecture de cette API pour garantir la protection des données des utilisateurs et le respect des règles métier.

### 4.1. Mécanisme d'authentification (JWT)
Pour sécuriser notre API de manière stateless (sans session serveur stockée côté backend), nous avons mis en œuvre un système de **JSON Web Token (JWT)** à l'aide du bundle `LexikJWTAuthenticationBundle`.
* **Fonctionnement** : Lors d'une requête de connexion valide sur l'endpoint `/api/login_check`, le serveur génère et signe numériquement un jeton cryptographique contenant l'identité et les rôles de l'utilisateur, puis le renvoie au client.
* **Persistance** : Le client stocke ce jeton et le transmet dans l'en-tête HTTP de chaque requête suivante : `Authorization: Bearer <votre_token>`.

### 4.2. Protection des routes et gestion des rôles
Le fichier global `config/packages/security.yaml` configure les firewalls applicatifs. Les politiques d'accès sont définies ainsi :
* **Routes publiques** : `/api/register` (Création de compte) et `/api/login_check` (Authentification) sont accessibles sans jeton.
* **Routes protégées** : Toutes les autres routes requièrent la présence d'un jeton JWT valide sous peine de renvoyer un code statut `401 Unauthorized`.

### 4.3. Règles métier avancées implémentées
Au-delà de la simple protection des routes, la logique métier au sein des contrôleurs applique des contrôles de sécurité fins et dynamiques :
* **Interdiction d'auto-réservation** : Lors d'une tentative de création de réservation (`POST /api/bookings`), l'API compare dynamiquement l'ID de l'utilisateur connecté extrait du jeton avec l'ID du prestataire propriétaire du service. Si les deux sont identiques, l'API bloque l'insertion et renvoie une erreur `400 Bad Request`.
* **Cloisonnement des droits d'approbation** : Lors de la modification du statut d'une réservation (`PATCH /api/bookings/{id}/status`), le code vérifie explicitement si l'utilisateur authentifié est bien le prestataire à l'origine du service lié. Si un client ou un autre prestataire tente de modifier le statut d'un contrat qui ne le concerne pas, l'API lève une exception et retourne un statut `403 Forbidden`.