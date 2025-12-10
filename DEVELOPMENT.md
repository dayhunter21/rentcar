# Guide de Développement - CarRental

## Prochaines Étapes

### 1️⃣ Configuration initiale (COMPLÉTÉE ✅)
- [x] Initialisation Symfony 7
- [x] Configuration de la base de données MySQL
- [x] Création des entités avec relations
- [x] Migrations Doctrine
- [x] Configuration de la sécurité

### 2️⃣ Authentification (COMPLÉTÉE ✅)
- [x] Login/Register avec formulaires
- [x] Système de rôles (USER/ADMIN)
- [x] Protection CSRF
- [x] Hashage sécurisé des mots de passe

### 3️⃣ Module Véhicules (COMPLÉTÉE ✅)
- [x] CRUD complet (Admin)
- [x] Recherche et filtrage (Client)
- [x] Gestion des photos
- [x] Filtrage par marque, carburant, prix

### 4️⃣ Module Réservations (COMPLÉTÉE ✅)
- [x] Création de réservations (Client)
- [x] Vérification de disponibilité
- [x] Calcul automatique du prix
- [x] Gestion des statuts (Admin)
- [x] Historique client

### 5️⃣ Module Clients (COMPLÉTÉE ✅)
- [x] Liste des clients (Admin)
- [x] Détails du client (Admin)
- [x] Bannissement/Réactivation (Admin)
- [x] Historique des réservations

### 6️⃣ Dashboard Admin (COMPLÉTÉE ✅)
- [x] Statistiques globales
- [x] Alertes véhicules indisponibles
- [x] Réservations urgentes
- [x] Menu de navigation rapide

### 7️⃣ Interface Utilisateur (COMPLÉTÉE ✅)
- [x] Templates Bootstrap 5 responsives
- [x] Navigation intuitive
- [x] Formulaires de validation
- [x] Gestion des erreurs/succès

## 🎯 Améliorations Futures (À faire)

### Phase 2
- [ ] Génération de factures PDF
  ```php
  // Utiliser dompdf ou tcpdf
  composer require dompdf/dompdf
  ```

- [ ] Intégration des paiements Stripe
  ```php
  // Ajouter un PaymentController
  composer require stripe/stripe-php
  ```

- [ ] Système de notation/avis clients
  ```php
  // Ajouter entité Review avec stars
  ```

- [ ] Notifications par email
  ```php
  // Utiliser Symfony Mailer pour confirmer réservations
  composer require symfony/mailer
  ```

### Phase 3
- [ ] Tests unitaires et fonctionnels
- [ ] API REST avec API Platform
- [ ] Panel client avancé (pièces justificatives)
- [ ] Système de messages client-admin
- [ ] Historique des paiements
- [ ] Rapports statistiques avancés

## 📋 Guide d'utilisation

### Créer un admin
```bash
cd CarRentalApp

# 1. Créer un utilisateur via le formulaire d'inscription
# 2. Accéder à la BD MySQL et modifier:
mysql -u root car_rental

UPDATE `user` SET roles = '["ROLE_ADMIN"]' WHERE email = 'votre@email.com';
```

### Ajouter des véhicules
1. Login en tant qu'admin
2. Aller à `/admin`
3. Cliquer sur "Gérer les véhicules"
4. "Ajouter un véhicule"
5. Remplir le formulaire et valider

### Tester les réservations
1. Login en tant que client
2. Aller à `/vehicles`
3. Choisir un véhicule et cliquer "Détails"
4. Cliquer "Réserver maintenant"
5. Sélectionner les dates et confirmer

### Gérer les réservations (Admin)
1. Login en tant qu'admin
2. Aller à `/admin`
3. Cliquer sur "Gérer les réservations"
4. Confirmer ou rejeter les réservations en attente

## 🔧 Commandes utiles

```bash
# Démarrer le serveur
symfony server:start

# Vérifier les routes
symfony console debug:router

# Vérifier les services
symfony console debug:container

# Réinitialiser la base de données
symfony console doctrine:database:drop --force
symfony console doctrine:database:create
symfony console doctrine:migrations:migrate

# Générer une nouvelle migration
symfony console make:migration

# Créer un utilisateur
symfony console make:user

# Vider le cache
symfony console cache:clear

# Voir les logs
symfony console server:log
```

## 📁 Structure des répertoires

```
src/
├── Controller/          # Contrôleurs (MVC)
├── Entity/              # Modèles Doctrine
├── Form/                # FormTypes Symfony
├── Repository/          # Requêtes personnalisées
└── Service/             # Logique métier

templates/
├── base.html.twig       # Template de base
├── admin/               # Templates admin
├── auth/                # Login/Register
├── client/              # Templates client
└── home.html.twig       # Accueil

config/
├── packages/            # Configuration bundles
│   └── security.yaml    # Authentification
├── routes/              # Routage
└── services.yaml        # Services

migrations/              # Migrations Doctrine
tests/                   # Tests (à ajouter)
public/
├── uploads/             # Photos véhicules
└── index.php            # Point d'entrée
```

## 🚀 Déploiement

### Sur Laragon avec MySQL
1. Copier le projet dans `C:\laragon\www\`
2. Créer la base de données MySQL
3. Configurer `.env.local`
4. Exécuter les migrations
5. Lancer le serveur Laragon

### Fichiers importants
- `.env.local` - Configuration locale (ne pas commiter)
- `composer.lock` - Versions exactes des dépendances
- `.gitignore` - Fichiers à ignorer

## 📚 Ressources

- [Documentation Symfony](https://symfony.com/doc)
- [Doctrine ORM](https://www.doctrine-project.org/)
- [Twig Templates](https://twig.symfony.com/)
- [Bootstrap Documentation](https://getbootstrap.com/)

## ✅ Checklist avant production

- [ ] Tester toutes les fonctionnalités
- [ ] Vérifier la sécurité (CSRF, SQL injection)
- [ ] Tester avec différents navigateurs
- [ ] Vérifier la performance
- [ ] Mettre à jour les secrets
- [ ] Configurer les logs
- [ ] Tester la sauvegarde de BD
- [ ] Prévoir la scalabilité

---

**Dernière mise à jour:** 10 Décembre 2024
