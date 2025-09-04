<?php declare(strict_types=1);

namespace AcademyReviewExtension\Core\Content\Review;

use Shopware\Core\Content\Media\MediaDefinition;
use Shopware\Core\Content\Product\Aggregate\ProductReview\ProductReviewDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\EntityExtension;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class ReviewExtension extends EntityExtension
{
    public function extendFields(FieldCollection $collection): void
    {
        // Separate association for images
        $collection->add(
            new ManyToManyAssociationField(
                'images',
                MediaDefinition::class,
                ReviewImageDefinition::class,
                'review_id',
                'media_id'
            )
        );

        // Separate association for videos
        $collection->add(
            new ManyToManyAssociationField(
                'videos',
                MediaDefinition::class,
                ReviewVideoDefinition::class,
                'review_id',
                'media_id'
            )
        );
    }

    public function getDefinitionClass(): string
    {
        return ProductReviewDefinition::class;
    }

    public function getEntityName(): string
    {
        return 'product_review';
    }
} 