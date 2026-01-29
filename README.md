# Academy Review Extension Plugin

A Shopware 6 plugin that extends product reviews with **image and video uploads** in the Storefront. Uploaded files are stored as Shopware media entities and linked to the review via DAL mapping entities.

## Features

- Extends `product_review` with two associations: `images` and `videos`
- Upload images and videos in the Storefront review form
- Persist uploads to the Shopware media system (`media`) using `FileSaver`
- Two mapping entities / tables:
  - `academy_review_image` (review ↔ media)
  - `academy_review_video` (review ↔ media)
- Storefront rendering for review media (images with modal, videos with `<video>` player)
- German and English snippets (`de_DE`, `en_GB`)

## Entity Structure

The plugin adds two mapping entities with the following fields:

### `academy_review_image`

- `review_id` - Foreign key to `product_review` (part of composite primary key)
- `media_id` - Foreign key to `media` (part of composite primary key)
- `created_at` - Creation timestamp
- `updated_at` - Last update timestamp

### `academy_review_video`

- `review_id` - Foreign key to `product_review` (part of composite primary key)
- `media_id` - Foreign key to `media` (part of composite primary key)
- `created_at` - Creation timestamp
- `updated_at` - Last update timestamp

## Database Schema

```sql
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
```

## Architecture Overview

### Core Components

1. **Entity Extension**
   - `ReviewExtension` extends `product_review` with `images` and `videos` ManyToMany associations.

2. **Mapping Definitions**
   - `ReviewImageDefinition` (`academy_review_image`)
   - `ReviewVideoDefinition` (`academy_review_video`)

3. **Service**
   - `ReviewMediaService` uploads files to `media` and creates mapping records for the review.

4. **Event Subscriber**
   - `ReviewFormSubscriber` listens to `ProductEvents::PRODUCT_REVIEW_WRITTEN_EVENT` and reads uploads from the current request (`reviewImages[]`, `reviewVideos[]`).

5. **Storefront Templates**
   - Extends Storefront Twig templates to render upload inputs and display media for each review.

6. **Migration**
   - Creates both mapping tables with proper foreign keys and composite primary keys.

### File Structure

```
src/
├── AcademyReviewExtension.php                              # Main plugin class
├── Core/
│   └── Content/
│       └── Review/
│           ├── ReviewExtension.php                         # ProductReview entity extension
│           ├── ReviewImageDefinition.php                   # Mapping entity definition (images)
│           └── ReviewVideoDefinition.php                   # Mapping entity definition (videos)
├── Migration/
│   └── Migration1747312800CreateReviewMediaTable.php       # Database migration
├── Service/
│   └── ReviewMediaService.php                              # Upload + association logic
├── Subscriber/
│   └── ReviewFormSubscriber.php                            # Handles uploaded files after review creation
└── Resources/
    ├── config/
    │   └── services.xml                                    # Service definitions
    ├── snippet/
    │   ├── de_DE/storefront.de-DE.json
    │   └── en_GB/storefront.en-GB.json
    └── views/
        └── storefront/
            └── component/
                └── review/
                    ├── review-form.html.twig               # Upload inputs (images/videos)
                    └── review.html.twig                    # Rendering images/videos for a review
```

## Installation

1. Place the plugin in `custom/plugins/AcademyReviewExtension/`
2. Run `bin/console plugin:refresh`
3. Run `bin/console plugin:install --activate AcademyReviewExtension`
4. Run `bin/console cache:clear`
5. Rebuild Storefront if required by your setup:
   - `bin/build-storefront.sh`
   - `bin/console theme:compile`

## Usage

1. Open a product in the Storefront and navigate to the review form
2. Upload optional images and/or videos in the extended form fields
3. Submit the review
4. The uploaded media is stored in the media library and displayed for that review

## Technical Details

### DAL Integration

- **Entity Extension**: Adds `images` and `videos` associations to `product_review`
- **Mapping Entities**: Composite primary keys (`review_id`, `media_id`) ensure uniqueness
- **Migrations**: Creates schema with proper foreign keys and cascade deletes

### Upload Handling

- Reads uploaded files from the request:
  - `reviewImages[]` (accepts `image/*`)
  - `reviewVideos[]` (accepts `video/*`)
- Validates by MIME type and max size (see `ReviewMediaService::validateFile`)
- Persists files to media via `FileSaver::persistFileToMedia`

### Service Registration

All services are registered in `Resources/config/services.xml`:

- Entity extension with `shopware.entity.extension` tag
- Mapping definitions with `shopware.entity.definition` tag
- Subscriber with `kernel.event_subscriber` tag

## Development Notes

This plugin is a reference implementation for:

- Extending core entities via `EntityExtension`
- Modeling review-media relations via mapping entities
- Handling Storefront uploads and persisting them as Shopware media
- Rendering custom data in Storefront Twig templates

## Educational Value

This plugin demonstrates:

1. **Cart Validation Patterns**: How to implement custom cart validators
2. **Error Handling**: Proper error classes and translation integration
3. **Service Registration**: Dependency injection configuration
4. **Testing Strategies**: Both integration and unit testing approaches
5. **Shopware 6.7 Compatibility**: Latest interfaces and best practices

> Note: This plugin is focused on review/media extensions (not cart). The list above is included for consistency across Academy examples.

## Requirements

- Shopware 6.7+
- PHP 8.3
- Composer

## License

MIT License – Educational use only (intended as an educational example; the MIT license in `composer.json` applies).

## Contributing

This plugin is part of the Shopware Academy curriculum. For educational purposes only.

