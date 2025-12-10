# CarRental - Plateforme de Location de Voitures

Une plateforme web MVC moderne construite avec **Symfony 7** pour la gestion de locations de voitures.

## 🚀 Fonctionnalités

### Pour les Clients
- ✅ Inscription et authentification
- ✅ Consultation des véhicules disponibles
- ✅ Recherche et filtrage (marque, carburant, prix)
- ✅ Visualisation détaillée des véhicules
- ✅ Système de réservation avec calcul automatique du prix
- ✅ Gestion de l'historique des réservations
- ✅ Annulation de réservations

### Pour les Administrateurs
- ✅ Dashboard avec statistiques en temps réel
- ✅ Gestion complète des véhicules (CRUD)
- ✅ Gestion des photos de véhicules
- ✅ Gestion des réservations (confirmation/rejet)
- ✅ Gestion des clients (bannissement/réactivation)
- ✅ Alertes pour les véhicules indisponibles
- ✅ Suivi des revenus mensuels

## 📋 Architecture

### Entités
- **User** : Gestion des utilisateurs avec rôles (USER/ADMIN)
- **Vehicle** : Informations détaillées des véhicules
- **VehicleImage** : Images des véhicules
- **Reservation** : Gestion des réservations
- **Payment** : Suivi des paiements

### Services
- **VehicleService** : Logique métier des véhicules
- **ReservationService** : Gestion des réservations et disponibilité
- **StatisticsService** : Statistiques et alertes

### Sécurité
- Authentification formulaire avec email/mot de passe
- Système de rôles (ROLE_USER, ROLE_ADMIN)
- Protection CSRF
- Hash sécurisé des mots de passe
- Bannissement/débannissement de clients

## 🛠 Installation

### Prérequis
- PHP 8.3+
- MySQL 8.0+ ou MariaDB 10.11+
- Composer
- Symfony CLI

### Étapes d'installation

1. **Cloner le projet**
```bash
git clone <votre-repository>
cd CarRentalApp
```

2. **Installer les dépendances**
```bash
composer install
```

3. **Configurer la base de données**

Créez le fichier `.env.local` à la racine du projet :
```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/car_rental?serverVersion=8.0&charset=utf8mb4"
APP_SECRET=YourRandomSecretKey
```

4. **Créer la base de données**
```bash
symfony console doctrine:database:create
symfony console doctrine:migrations:migrate
```

5. **Charger les données de test (optionnel)**
```bash
symfony console doctrine:fixtures:load
```

6. **Démarrer le serveur**
```bash
symfony server:start
```

Accédez à `http://localhost:8000`

## 📁 Structure du Projet

```
CarRentalApp/
├── src/
│   ├── Controller/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── Admin/
│   │   │   ├── AdminDashboardController.php
│   │   │   ├── VehicleController.php
│   │   │   ├── ReservationController.php
│   │   │   └── ClientController.php
│   │   └── Client/
│   │       ├── VehicleController.php
│   │       └── ReservationController.php
│   ├── Entity/
│   │   ├── User.php
│   │   ├── Vehicle.php
│   │   ├── VehicleImage.php
│   │   ├── Reservation.php
│   │   └── Payment.php
│   ├── Repository/
│   │   ├── UserRepository.php
│   │   ├── VehicleRepository.php
│   │   ├── ReservationRepository.php
│   │   └── PaymentRepository.php
│   ├── Service/
│   │   ├── VehicleService.php
│   │   ├── ReservationService.php
│   │   └── StatisticsService.php
│   └── Form/
│       ├── VehicleType.php
│       └── RegistrationFormType.php
├── templates/
│   ├── base.html.twig
│   ├── auth/
│   ├── admin/
│   └── client/
├── migrations/
└── config/
```

## 🔒 Authentification

### Créer un compte administrateur
```bash
symfony console make:user
# Répondez aux questions pour créer un utilisateur
# Puis modifiez manuellement le rôle dans la base de données:
# UPDATE `user` SET roles = '["ROLE_ADMIN"]' WHERE email = 'admin@example.com';
```

## 🗄️ Base de Données

### Migrations
```bash
# Générer une nouvelle migration
symfony console make:migration

# Exécuter les migrations
symfony console doctrine:migrations:migrate

# Afficher le statut
symfony console doctrine:migrations:status
```

## 📝 Utilisation

### Pour les clients
1. S'inscrire via `/register`
2. Se connecter avec ses identifiants
3. Parcourir les véhicules disponibles via `/vehicles`
4. Créer une réservation
5. Suivre ses réservations depuis le dashboard

### Pour les administrateurs
1. Se connecter avec un compte admin
2. Accéder au dashboard admin via `/admin`
3. Gérer les ressources (véhicules, réservations, clients)

## 🚀 Déploiement

### Production
```bash
composer install --no-dev --optimize-autoloader
symfony console cache:clear --env=prod
```

## 📚 Technologies utilisées
- **Symfony 7** - Framework PHP moderne
- **Doctrine ORM** - Gestion de la base de données
- **Twig** - Moteur de templates
- **Bootstrap 5** - Framework CSS
- **MySQL** - Base de données relationnelle

## 📞 Support

Pour toute question ou signalement de bug, créez une issue sur GitHub.

## 📄 Licence

MIT License

## ✅ Checklist de fonctionnalités

- [x] Authentification avec rôles
- [x] Gestion des véhicules (admin)
- [x] Système de réservation
- [x] Dashboard admin
- [x] Gestion des clients
- [x] Recherche et filtrage
- [x] Interface responsive
- [ ] Génération de factures PDF
- [ ] Intégration Stripe (optionnel)
- [ ] Système de notation

---

**Développé avec ❤️ en Symfony 7**
