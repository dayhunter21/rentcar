<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20241210000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create initial tables for car rental application';
    }

    public function up(Schema $schema): void
    {
        // Create user table
        $this->addSql('CREATE TABLE `user` (
            id INT AUTO_INCREMENT NOT NULL, 
            email VARCHAR(180) NOT NULL, 
            roles JSON NOT NULL, 
            password VARCHAR(255) NOT NULL, 
            first_name VARCHAR(100) NOT NULL, 
            last_name VARCHAR(100) NOT NULL, 
            phone VARCHAR(20) DEFAULT NULL, 
            created_at DATETIME IMMUTABLE NOT NULL, 
            updated_at DATETIME IMMUTABLE DEFAULT NULL, 
            is_banned TINYINT(1) NOT NULL, 
            PRIMARY KEY(id), 
            UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Create vehicle table
        $this->addSql('CREATE TABLE vehicle (
            id INT AUTO_INCREMENT NOT NULL, 
            brand VARCHAR(100) NOT NULL, 
            model VARCHAR(100) NOT NULL, 
            year INT NOT NULL, 
            fuel VARCHAR(50) NOT NULL, 
            mileage INT NOT NULL, 
            price_per_day NUMERIC(10, 2) NOT NULL, 
            is_available TINYINT(1) NOT NULL, 
            description LONGTEXT DEFAULT NULL, 
            created_at DATETIME IMMUTABLE NOT NULL, 
            updated_at DATETIME IMMUTABLE DEFAULT NULL, 
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Create vehicle_image table
        $this->addSql('CREATE TABLE vehicle_image (
            id INT AUTO_INCREMENT NOT NULL, 
            vehicle_id INT NOT NULL, 
            filename VARCHAR(255) NOT NULL, 
            uploaded_at DATETIME IMMUTABLE NOT NULL, 
            PRIMARY KEY(id), 
            INDEX IDX_7DB2B88C545317D1 (vehicle_id), 
            FOREIGN KEY (vehicle_id) REFERENCES vehicle (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Create reservation table
        $this->addSql('CREATE TABLE reservation (
            id INT AUTO_INCREMENT NOT NULL, 
            user_id INT NOT NULL, 
            vehicle_id INT NOT NULL, 
            start_date DATETIME IMMUTABLE NOT NULL, 
            end_date DATETIME IMMUTABLE NOT NULL, 
            total_price NUMERIC(10, 2) NOT NULL, 
            status VARCHAR(50) NOT NULL, 
            created_at DATETIME IMMUTABLE NOT NULL, 
            updated_at DATETIME IMMUTABLE DEFAULT NULL, 
            notes LONGTEXT DEFAULT NULL, 
            PRIMARY KEY(id), 
            INDEX IDX_42C84955A76ED395 (user_id), 
            INDEX IDX_42C84955545317D1 (vehicle_id), 
            FOREIGN KEY (user_id) REFERENCES `user` (id) ON DELETE CASCADE, 
            FOREIGN KEY (vehicle_id) REFERENCES vehicle (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        // Create payment table
        $this->addSql('CREATE TABLE payment (
            id INT AUTO_INCREMENT NOT NULL, 
            reservation_id INT NOT NULL, 
            amount NUMERIC(10, 2) NOT NULL, 
            payment_date DATETIME IMMUTABLE NOT NULL, 
            method VARCHAR(50) NOT NULL, 
            transaction_id VARCHAR(100) DEFAULT NULL, 
            status VARCHAR(50) NOT NULL, 
            created_at DATETIME IMMUTABLE NOT NULL, 
            updated_at DATETIME IMMUTABLE DEFAULT NULL, 
            PRIMARY KEY(id), 
            UNIQUE INDEX UNIQ_6D28840DB17F50A2 (reservation_id), 
            FOREIGN KEY (reservation_id) REFERENCES reservation (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE payment');
        $this->addSql('DROP TABLE reservation');
        $this->addSql('DROP TABLE vehicle_image');
        $this->addSql('DROP TABLE vehicle');
        $this->addSql('DROP TABLE `user`');
    }
}
