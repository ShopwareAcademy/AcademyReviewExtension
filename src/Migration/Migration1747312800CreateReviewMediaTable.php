<?php declare(strict_types=1);

namespace AcademyReviewExtension\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1747312800CreateReviewMediaTable extends MigrationStep
{
    public function getCreationTimestamp(): int
    {
        return 1747312800;
    }

    public function update(Connection $connection): void
    {
        // Create review images table
        $sql = <<<SQL
CREATE TABLE IF NOT EXISTS `academy_review_image` (
    `review_id` BINARY(16) NOT NULL,
    `media_id` BINARY(16) NOT NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NULL ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`review_id`, `media_id`),
    CONSTRAINT `fk.academy_review_image.review_id` FOREIGN KEY (`review_id`)
        REFERENCES `product_review` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk.academy_review_image.media_id` FOREIGN KEY (`media_id`)
        REFERENCES `media` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
        $connection->executeStatement($sql);

        // Create review videos table
        $sql = <<<SQL
CREATE TABLE IF NOT EXISTS `academy_review_video` (
    `review_id` BINARY(16) NOT NULL,
    `media_id` BINARY(16) NOT NULL,
    `created_at` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
    `updated_at` DATETIME(3) NULL ON UPDATE CURRENT_TIMESTAMP(3),
    PRIMARY KEY (`review_id`, `media_id`),
    CONSTRAINT `fk.academy_review_video.review_id` FOREIGN KEY (`review_id`)
        REFERENCES `product_review` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk.academy_review_video.media_id` FOREIGN KEY (`media_id`)
        REFERENCES `media` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;
        $connection->executeStatement($sql);
    }

    public function updateDestructive(Connection $connection): void
    {
        // Drop tables if needed during uninstall
        $connection->executeStatement('DROP TABLE IF EXISTS `academy_review_video`');
        $connection->executeStatement('DROP TABLE IF EXISTS `academy_review_image`');
    }
} 