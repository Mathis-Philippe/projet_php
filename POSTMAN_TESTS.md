# Livrable 2 : Documentation des Tests de l'API & Collection Postman

Ce document regroupe les informations nécessaires pour tester l'ensemble des endpoints de la plateforme de marketplace. Il sert de guide d'utilisation pour la collection Postman fournie avec le projet sous le fichier `Marketplace_Collection.json`.

---

## 1. Importation de la Collection Postman

Pour tester l'API facilement par un tiers, suivez ces étapes:
1. Ouvrez l'application **Postman**.
2. Cliquez sur le bouton **Import** en haut à gauche de l'interface.
3. Glissez-déposez le fichier `mathis_philippe_postman.json` inclus dans les livrables.
4. Un dossier nommé **Marketplace API - TP8** apparaît dans votre onglet *Collections*.

---

## 2. Gestion de l'Authentification (Token JWT)

L'API utilise une authentification par jeton de type *Stateless*, ce qui est le mécanisme idéal et cohérent avec une utilisation en API.

### Étape 2.1 : Obtenir le Token JWT
Pour chaque scénario de test (Prestataire ou Client), vous devez d'abord appeler l'endpoint de connexion dédié afin d'obtenir un jeton:
* **Méthode** : POST
* **URL** : `http://127.0.0.1:8000/api/login_check`
* **Corps de la requête (JSON raw)** : Il contient les identifiants de l'utilisateur sous les clés `username` et `password`.
* **Réponse du serveur** : Le serveur valide les droits et renvoie une clé unique nommée `token` contenant la chaîne encryptée JWT.

### Étape 2.2 : Utiliser le Token sur les Routes Protégées
Pour toutes les requêtes nécessitant d'être authentifié au sein de la documentation, procédez ainsi dans Postman:
1. Allez dans l'onglet **Authorization** situé juste sous la barre d'adresse de la requête concernée.
2. Dans le menu déroulant **Type**, sélectionnez impérativement **Bearer Token**.
3. Dans le champ **Token** qui s'affiche à droite, collez l'intégralité de la chaîne textuelle récupérée à l'étape précédente.

---

## 3. Liste des Endpoints et Cas d'Utilisation

La collection Postman est organisée de manière séquentielle pour valider le workflow complet exigé par la logique métier.

### 3.1. Dossier : Authentification & Utilisateurs

#### Requête 1 : Inscription d'un Utilisateur (`POST /api/register`)
* **Description** : Permet la création d'un compte sur la marketplace avec attribution d'un rôle métier spécifique comme `CLIENT` ou `PRESTATAIRE`.
* **En-têtes requis** : `Content-Type` configuré sur `application/json`.
* **Exemple de corps de test** : Vous devez envoyer un objet JSON contenant les champs `email`, `password`, `firstname`, `lastname` et `role`.
* **Statut de réponse attendu** : Code `201 Created` confirmant le succès de l'enregistrement en base de données relationnelle.

#### Requête 2 : Connexion de l'utilisateur (`POST /api/login_check`)
* **Description** : Valide les informations d'authentification et génère le jeton JWT nécessaire pour appeler les autres endpoints protégés.
* **Exemple de corps de test** : Un objet JSON contenant les clés `username` (l'email de l'utilisateur) et `password`.
* **Statut de réponse attendu** : Code `200 OK` embarquant le jeton généré.

---

### 3.2. Dossier : Gestion des Services (Contenus)

#### Requête 3 : Publication d'un Service (`POST /api/services`)
* **Description** : Permet à un utilisateur connecté possédant le rôle de prestataire de créer et publier un contenu de service sur la plateforme.
* **Configuration de sécurité** : Sélectionner **Bearer Token** dans l'onglet *Authorization* et utiliser le jeton valide du Prestataire.
* **Exemple de corps de test** : Un objet JSON contenant les clés `title` (le titre de la prestation), `description` (le détail de l'offre) et `price` (le tarif sous forme décimale).
* **Statut de réponse attendu** : Code `201 Created` indiquant que le service est correctement persisté et lié à l'auteur.

#### Requête 4 : Consultation du catalogue (`GET /api/services`)
* **Description** : Permet de consulter l'ensemble des contenus de services actifs disponibles sur la marketplace.
* **Configuration de sécurité** : Sélectionner **Bearer Token** dans l'onglet *Authorization*.
* **Statut de réponse attendu** : Code `200 OK` renvoyant un tableau de données JSON structuré avec les détails des annonces et de leurs auteurs respectifs.

---

### 3.3. Dossier : Réservations & Interactions

#### Requête 5 : Demande de Réservation (`POST /api/bookings`)
* **Description** : Permet l'interaction entre utilisateurs en donnant la possibilité à un Client de réserver une prestation. Le système initialise automatiquement l'état de la demande sur `PENDING` (en cours).
* **Configuration de sécurité** : Sélectionner **Bearer Token** dans l'onglet *Authorization* et utiliser le jeton du Client.
* **Exemple de corps de test** : Un objet JSON contenant les clés `service_id` (l'ID du service ciblé) et `date` (la date planifiée pour la prestation).
* **Statut de réponse attendu** : Code `201 Created` confirmant la mise en relation.

#### Requête 6 : [Cas d'Erreur] Tentative d'auto-réservation (`POST /api/bookings`)
* **Description** : Valide la robustesse des règles de gestion métier. Un prestataire authentifié tente d'effectuer une réservation sur son propre service.
* **Configuration de sécurité** : Sélectionner **Bearer Token** et utiliser le jeton du Prestataire auteur du service.
* **Statut de réponse attendu** : Code `400 Bad Request` avec un message d'erreur bloquant explicite.

#### Requête 7 : Acceptation de la demande (`PATCH /api/bookings/{id}/status`)
* **Description** : Gère le changement d'états de la logique métier. Le prestataire valide la mise en relation et bascule le statut de la réservation à l'état `ACCEPTED`.
* **Configuration de sécurité** : Sélectionner **Bearer Token** et utiliser obligatoirement le jeton du Prestataire propriétaire du service.
* **Exemple de corps de test** : Un objet JSON contenant la clé `status` valorisée à `ACCEPTED`.
* **Statut de réponse attendu** : Code `200 OK` confirmant la mise à jour de l'état.

#### Requête 8 : [Cas d'Erreur] Refus de droit d'accès au statut (`PATCH /api/bookings/{id}/status`)
* **Description** : Teste la sécurité et la gestion des droits selon les rôles. Un client ou un utilisateur tiers tente de forcer le changement de statut d'un contrat qui ne lui appartient pas.
* **Configuration de sécurité** : Sélectionner **Bearer Token** et utiliser le jeton d'un compte Client.
* **Exemple de corps de test** : Un objet JSON contenant la clé `status` valorisée à `ACCEPTED`.
* **Statut de réponse attendu** : Code `403 Forbidden` car la route est protégée contre les accès non autorisés.