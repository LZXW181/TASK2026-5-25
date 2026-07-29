<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260101000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create initial schema with all ThermoSentry tables and seed data';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE roles (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(50) NOT NULL,
            UNIQUE INDEX UNIQ_B63E2DC75E237E06 (name),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE users (
            id INT AUTO_INCREMENT NOT NULL,
            role_id INT NOT NULL,
            username VARCHAR(50) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            email VARCHAR(180) NOT NULL,
            api_token VARCHAR(255) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            failed_login_attempts INT NOT NULL DEFAULT 0,
            locked_until DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME DEFAULT NULL,
            UNIQUE INDEX UNIQ_1483A5E9F85E0677 (username),
            UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email),
            UNIQUE INDEX UNIQ_1483A5E9C05F2064 (api_token),
            INDEX IDX_1483A5E9D60322AC (role_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE zones (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(100) NOT NULL,
            facility_id VARCHAR(50) NOT NULL,
            position_x DOUBLE PRECISION NOT NULL,
            position_y DOUBLE PRECISION NOT NULL,
            width DOUBLE PRECISION NOT NULL,
            height DOUBLE PRECISION NOT NULL,
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE racks (
            id INT AUTO_INCREMENT NOT NULL,
            zone_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            position_in_zone INT DEFAULT NULL,
            `row` INT DEFAULT NULL,
            col INT DEFAULT NULL,
            INDEX IDX_4FD5141C9F2C3F12 (zone_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE sensors (
            id INT AUTO_INCREMENT NOT NULL,
            rack_id INT NOT NULL,
            position VARCHAR(20) NOT NULL,
            calibration_secret_encrypted VARCHAR(255) DEFAULT NULL,
            INDEX IDX_805BE36F28A6BCA4 (rack_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE readings (
            id INT AUTO_INCREMENT NOT NULL,
            sensor_id INT NOT NULL,
            temperature NUMERIC(5, 2) NOT NULL,
            humidity NUMERIC(5, 2) DEFAULT NULL,
            airflow_velocity NUMERIC(7, 2) DEFAULT NULL,
            recorded_at DATETIME NOT NULL,
            INDEX IDX_1BDE4614A24B5DAF (sensor_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE alerts (
            id INT AUTO_INCREMENT NOT NULL,
            rack_id INT DEFAULT NULL,
            zone_id INT DEFAULT NULL,
            severity VARCHAR(20) NOT NULL,
            type VARCHAR(100) NOT NULL,
            message LONGTEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT \'open\',
            acknowledged_by INT DEFAULT NULL,
            acknowledged_at DATETIME DEFAULT NULL,
            resolved_at DATETIME DEFAULT NULL,
            created_at DATETIME NOT NULL,
            INDEX IDX_7A00CE6A28A6BCA4 (rack_id),
            INDEX IDX_7A00CE6A9F2C3F12 (zone_id),
            INDEX IDX_7A00CE6A7B7B4580 (status),
            INDEX IDX_7A00CE6A60D59238 (severity),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE zone_aggregations (
            id INT AUTO_INCREMENT NOT NULL,
            zone_id INT NOT NULL,
            avg_temperature NUMERIC(5, 2) DEFAULT NULL,
            cold_aisle_avg NUMERIC(5, 2) DEFAULT NULL,
            hot_aisle_avg NUMERIC(5, 2) DEFAULT NULL,
            cooling_efficiency_index NUMERIC(5, 3) DEFAULT NULL,
            version INT NOT NULL DEFAULT 1,
            updated_at DATETIME DEFAULT NULL,
            UNIQUE INDEX UNIQ_7C13F17B9F2C3F12 (zone_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE config_parameters (
            id INT AUTO_INCREMENT NOT NULL,
            param_key VARCHAR(100) NOT NULL,
            param_value LONGTEXT NOT NULL,
            param_type VARCHAR(20) NOT NULL DEFAULT \'string\',
            description LONGTEXT DEFAULT NULL,
            updated_at DATETIME DEFAULT NULL,
            updated_by INT DEFAULT NULL,
            UNIQUE INDEX UNIQ_CONFIG_PARAM_KEY (param_key),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE audit_logs (
            id BIGINT AUTO_INCREMENT NOT NULL,
            user_id INT DEFAULT NULL,
            action VARCHAR(100) NOT NULL,
            entity_type VARCHAR(50) DEFAULT NULL,
            entity_id INT DEFAULT NULL,
            details JSON DEFAULT NULL,
            ip_address VARCHAR(45) DEFAULT NULL,
            created_at DATETIME NOT NULL,
            INDEX IDX_383D5677A76ED395 (user_id),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE import_batches (
            id INT AUTO_INCREMENT NOT NULL,
            file_hash VARCHAR(64) NOT NULL,
            record_count INT NOT NULL DEFAULT 0,
            imported_by INT DEFAULT NULL,
            imported_at DATETIME NOT NULL,
            UNIQUE INDEX UNIQ_IMPORT_FILE_HASH (file_hash),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE messenger_messages (
            id BIGINT AUTO_INCREMENT NOT NULL,
            body LONGTEXT NOT NULL,
            headers LONGTEXT NOT NULL,
            queue_name VARCHAR(190) NOT NULL,
            created_at DATETIME NOT NULL,
            available_at DATETIME NOT NULL,
            delivered_at DATETIME DEFAULT NULL,
            INDEX IDX_75EA56E0FB7336F0 (queue_name),
            INDEX IDX_75EA56E0E3BD61CE (available_at),
            INDEX IDX_75EA56E016BA31DB (delivered_at),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E9D60322AC FOREIGN KEY (role_id) REFERENCES roles (id)');
        $this->addSql('ALTER TABLE racks ADD CONSTRAINT FK_4FD5141C9F2C3F12 FOREIGN KEY (zone_id) REFERENCES zones (id)');
        $this->addSql('ALTER TABLE sensors ADD CONSTRAINT FK_805BE36F28A6BCA4 FOREIGN KEY (rack_id) REFERENCES racks (id)');
        $this->addSql('ALTER TABLE readings ADD CONSTRAINT FK_1BDE4614A24B5DAF FOREIGN KEY (sensor_id) REFERENCES sensors (id)');
        $this->addSql('ALTER TABLE alerts ADD CONSTRAINT FK_7A00CE6A28A6BCA4 FOREIGN KEY (rack_id) REFERENCES racks (id)');
        $this->addSql('ALTER TABLE alerts ADD CONSTRAINT FK_7A00CE6A9F2C3F12 FOREIGN KEY (zone_id) REFERENCES zones (id)');
        $this->addSql('ALTER TABLE zone_aggregations ADD CONSTRAINT FK_7C13F17B9F2C3F12 FOREIGN KEY (zone_id) REFERENCES zones (id)');
        $this->addSql('ALTER TABLE audit_logs ADD CONSTRAINT FK_383D5677A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');

        $this->addSql('INSERT INTO roles (name) VALUES (\'ROLE_VIEWER\'), (\'ROLE_FACILITY_ENGINEER\'), (\'ROLE_ADMIN\')');

        $this->addSql('INSERT INTO users (username, password_hash, email, role_id, is_active, failed_login_attempts, created_at) VALUES
            (\'admin\', \'$2y$10\$YourBcryptHashHere\', \'admin@thermosentry.local\', 3, 1, 0, NOW()),
            (\'engineer1\', \'$2y$10\$YourBcryptHashHere\', \'engineer1@thermosentry.local\', 2, 1, 0, NOW()),
            (\'viewer1\', \'$2y$10\$YourBcryptHashHere\', \'viewer1@thermosentry.local\', 1, 1, 0, NOW())');

        $this->addSql('INSERT INTO config_parameters (param_key, param_value, param_type, description) VALUES
            (\'DEFAULT_TEMP_MIN\', \'5\', \'integer\', \'Default minimum temperature threshold\'),
            (\'DEFAULT_TEMP_MAX\', \'35\', \'integer\', \'Default maximum temperature threshold\'),
            (\'ALERT_COOLDOWN_MINUTES\', \'15\', \'integer\', \'Minutes between duplicate alerts\'),
            (\'DATA_RETENTION_DAYS\', \'365\', \'integer\', \'Days to retain reading data\'),
            (\'PREDICTION_LOOKAHEAD_MINUTES\', \'30\', \'integer\', \'Minutes to look ahead for predictions\'),
            (\'BACKUP_RETENTION_DAYS\', \'30\', \'integer\', \'Days to retain backup files\'),
            (\'BACKUP_PATH\', \'/var/backups/thermosentry\', \'string\', \'Path to store backup files\'),
            (\'PUE_THRESHOLD\', \'1.6\', \'float\', \'PUE value threshold for inefficient flag\'),
            (\'CEI_WARNING_THRESHOLD\', \'0.65\', \'float\', \'CEI value threshold for warning alerts\'),
            (\'MAX_USERS\', \'50\', \'integer\', \'Maximum number of user accounts\')');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users DROP FOREIGN KEY FK_1483A5E9D60322AC');
        $this->addSql('ALTER TABLE racks DROP FOREIGN KEY FK_4FD5141C9F2C3F12');
        $this->addSql('ALTER TABLE sensors DROP FOREIGN KEY FK_805BE36F28A6BCA4');
        $this->addSql('ALTER TABLE readings DROP FOREIGN KEY FK_1BDE4614A24B5DAF');
        $this->addSql('ALTER TABLE alerts DROP FOREIGN KEY FK_7A00CE6A28A6BCA4');
        $this->addSql('ALTER TABLE alerts DROP FOREIGN KEY FK_7A00CE6A9F2C3F12');
        $this->addSql('ALTER TABLE audit_logs DROP FOREIGN KEY FK_383D5677A76ED395');
        $this->addSql('DROP TABLE messenger_messages');
        $this->addSql('DROP TABLE import_batches');
        $this->addSql('DROP TABLE audit_logs');
        $this->addSql('DROP TABLE config_parameters');
        $this->addSql('DROP TABLE zone_aggregations');
        $this->addSql('DROP TABLE alerts');
        $this->addSql('DROP TABLE readings');
        $this->addSql('DROP TABLE sensors');
        $this->addSql('DROP TABLE racks');
        $this->addSql('DROP TABLE zones');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE roles');
    }
}
