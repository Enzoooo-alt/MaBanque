#  Ma Banque - Application Bancaire Professionnelle

Bienvenue dans **Ma Banque**, votre plateforme bancaire en ligne complète et sécurisée ! 

![Version](https://img.shields.io/badge/version-2.0-blue.svg)
![PHP](https://img.shields.io/badge/PHP-8.0+-purple.svg)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange.svg)
![License](https://img.shields.io/badge/license-MIT-green.svg)

##  Description

Ma Banque est une application bancaire web moderne et professionnelle qui reproduit fidèlement toutes les fonctionnalités d'une vraie banque en ligne :

-  Gestion complète des comptes bancaires
-  Virements instantanés entre comptes
-  Historique détaillé des transactions
-  Gestion des bénéficiaires
-  Système de cartes bancaires
-  Gestion des prêts et crédits
-  Interface moderne et professionnelle
-  Sécurité maximale avec cryptage
-  Design responsive (mobile-friendly)

##  Captures d'écran

L'application dispose d'un design professionnel avec :
- **Page d'accueil** : Design moderne avec illustrations de familles
- **Tableau de bord** : Vue d'ensemble des comptes et transactions
- **Gestion des comptes** : Interface intuitive pour gérer vos comptes
- **Virements** : Système sécurisé de transferts d'argent
- **Historique** : Suivi complet de toutes les opérations

##  Installation rapide

### Prérequis

- XAMPP (ou WAMP/MAMP) avec :
  - PHP 8.0 ou supérieur
  - MySQL 5.7 ou supérieur
  - Apache

### Étapes d'installation

1. **Démarrer XAMPP**
   - Lancez XAMPP Control Panel
   - Démarrez Apache et MySQL

2. **Importer la base de données**
   ```
   - Ouvrez phpMyAdmin : http://localhost/phpmyadmin
   - Cliquez sur "Nouveau" pour créer une base
   - Cliquez sur "Importer"
   - Sélectionnez le fichier : mabanque_complete.sql
   - Cliquez sur "Exécuter"
   ```

3. **Configuration**
   Le fichier `config.php` est déjà configuré pour XAMPP par défaut :
   - Host: localhost
   - Database: mabanque
   - User: root
   - Password: (vide)

4. **Accéder à l'application**
   Ouvrez votre navigateur et allez sur :
   ```
   http://localhost/mabanque-master/mabanque-master/index.php
   ```

##  Comptes de test

La base de données inclut des comptes de démonstration :

### Compte Client 1
- **Email**: jean.martin@email.com
- **Mot de passe**: password
- **Comptes**: Compte Courant (2 500,50 €) + Compte Épargne (15 000,00 €)

### Compte Client 2
- **Email**: sophie.dubois@email.com
- **Mot de passe**: password
- **Comptes**: Compte Courant (1 800,75 €)

### Compte Client 3
- **Email**: pierre.bernard@email.com
- **Mot de passe**: password
- **Comptes**: Compte Pro (25 000,00 €)

### Compte Administrateur
- **Email**: admin@mabanque.fr
- **Mot de passe**: password
- **Privilèges**: Accès complet à la gestion

>  **Note**: Le mot de passe par défaut pour tous les comptes de test est `password`

##  Fonctionnalités principales

### Pour les clients

####  Tableau de bord
- Vue d'ensemble de tous vos comptes
- Solde total consolidé
- Dernières transactions
- Notifications en temps réel

####  Gestion des comptes
- Création de nouveaux comptes (Courant, Épargne, Jeune, Pro)
- Consultation des détails de compte
- Historique complet des transactions
- Téléchargement de relevés

####  Virements
- Virements instantanés entre vos comptes
- Virements vers des bénéficiaires
- Virements externes (IBAN)
- Confirmation par SMS/Email

####  Bénéficiaires
- Ajout de bénéficiaires
- Gestion de la liste des bénéficiaires
- Suppression de bénéficiaires

####  Transactions
- Historique détaillé
- Filtres avancés (date, type, montant)
- Export en PDF/CSV
- Recherche intelligente

### Pour les administrateurs

####  Gestion des utilisateurs
- Liste complète des clients
- Création/modification/suppression d'utilisateurs
- Activation/désactivation de comptes

####  Gestion des comptes
- Vue d'ensemble de tous les comptes
- Création de comptes pour les clients
- Modification des soldes
- Blocage/déblocage de comptes

####  Statistiques
- Nombre total de clients
- Volume des transactions
- Montants totaux
- Graphiques et analyses

##  Sécurité

L'application intègre de nombreuses mesures de sécurité :

- **Cryptage des mots de passe** : Utilisation de bcrypt
- **Protection CSRF** : Tokens anti-CSRF sur tous les formulaires
- **Sessions sécurisées** : Configuration stricte des sessions PHP
- **Validation des données** : Validation côté serveur de toutes les entrées
- **Protection XSS** : Échappement de toutes les sorties HTML
- **Protection SQL Injection** : Utilisation de requêtes préparées PDO
- **Logs d'activité** : Journalisation de toutes les actions importantes

##  Technologies utilisées

- **Backend** : PHP 8.0+
- **Base de données** : MySQL 5.7+
- **Frontend** : HTML5, CSS3, JavaScript
- **Icons** : Font Awesome 6.4
- **Architecture** : MVC (Model-View-Controller)

##  Structure du projet

```
mabanque-master/
 assets/
    css/           # Feuilles de style
    images/        # Images et illustrations
 config.php         # Configuration de la base de données
 session_check.php  # Gestion des sessions
 index.php          # Page d'accueil
 page de connexion.php
 page inscription.php
 page acces client.php
 page acces admin.php
 mes_comptes.php
 compte_detail.php
 virements.php
 transactions.php
 benificiaires.php
 creer_compte.php
 gerer_comptes.php
 gerer_utilisateurs.php
 mabanque_complete.sql  # Base de données complète
 README.md          # Ce fichier
```

##  Configuration avancée

### Modifier la configuration de la base de données

Éditez le fichier `config.php` :

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'mabanque');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Activer HTTPS (Production)

Dans `config.php`, modifiez :
```php
'cookie_secure' => true,  // Activer pour HTTPS
```

### Personnaliser le nom de la banque

Éditez la constante dans `config.php` :
```php
define('SITE_NAME', 'Ma Banque');
```

##  Base de données

La base de données comprend les tables suivantes :

- **utilisateurs** : Informations des clients et administrateurs
- **comptes** : Comptes bancaires (Courant, Épargne, Jeune, Pro)
- **user_comptes** : Liaison utilisateurs  comptes
- **transactions** : Historique de toutes les transactions
- **beneficiaires** : Bénéficiaires enregistrés
- **cartes_bancaires** : Cartes associées aux comptes
- **prets** : Prêts et crédits
- **notifications** : Système de notifications
- **logs** : Journal d'audit et sécurité

##  Dépannage

### Problème : "Erreur de connexion à la base de données"

**Solution** :
1. Vérifiez que MySQL est démarré dans XAMPP
2. Vérifiez les identifiants dans `config.php`
3. Assurez-vous que la base `mabanque` existe

### Problème : "Page blanche ou erreur 500"

**Solution** :
1. Activez l'affichage des erreurs dans `config.php` :
   ```php
   ini_set('display_errors', 1);
   error_reporting(E_ALL);
   ```
2. Vérifiez les logs Apache : `xampp/apache/logs/error.log`

### Problème : "Les sessions ne fonctionnent pas"

**Solution** :
1. Vérifiez que `session.save_path` est accessible
2. Vérifiez les permissions du dossier `tmp` de PHP

##  Contribution

Les contributions sont les bienvenues ! Pour contribuer :

1. Forkez le projet
2. Créez une branche (`git checkout -b feature/AmazingFeature`)
3. Committez vos changements (`git commit -m 'Add AmazingFeature'`)
4. Poussez vers la branche (`git push origin feature/AmazingFeature`)
5. Ouvrez une Pull Request

##  Changelog

### Version 2.0 (Janvier 2026)
-  Refonte complète du design (style professionnel)
-  Ajout d'illustrations de familles SVG
-  Nouvelle page d'accueil moderne
-  Base de données complète et optimisée
-  Système de cartes bancaires
-  Gestion des prêts et crédits
-  Système de notifications
-  Amélioration de la sécurité
-  Design responsive mobile
-  Logs d'activité et audit

### Version 1.0 (Avril 2025)
-  Version initiale
- Gestion basique des comptes
- Transactions simples
- Interface basique

##  Licence

Ce projet est sous licence MIT. Voir le fichier LICENSE pour plus de détails.

##  Auteur

Créé avec  par l'équipe Ma Banque

##  Support

Pour toute question ou problème :
-  Email : support@mabanque.fr
-  Site web : https://mabanque.fr
-  Téléphone : 01 23 45 67 89

---

** Avertissement** : Cette application est destinée à des fins éducatives et de démonstration. Ne l'utilisez pas pour gérer de vraies transactions bancaires sans implémenter des mesures de sécurité supplémentaires et une conformité bancaire complète.

** Si vous aimez ce projet, n'hésitez pas à lui donner une étoile !**
