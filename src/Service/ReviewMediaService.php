<?php declare(strict_types=1);

namespace AcademyReviewExtension\Service;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;

class ReviewMediaService
{
    private EntityRepository $reviewImageRepository;
    private EntityRepository $reviewVideoRepository;

    public function __construct(
        EntityRepository $reviewImageRepository,
        EntityRepository $reviewVideoRepository
    ) {
        $this->reviewImageRepository = $reviewImageRepository;
        $this->reviewVideoRepository = $reviewVideoRepository;
    }

    public function saveReviewMedia(string $reviewId, array $imageIds, array $videoIds, Context $context): void
    {
        // Save image associations
        if (!empty($imageIds)) {
            $imageData = [];
            foreach ($imageIds as $imageId) {
                $imageData[] = [
                    'reviewId' => $reviewId,
                    'mediaId' => $imageId
                ];
            }
            $this->reviewImageRepository->create($imageData, $context);
        }

        // Save video associations
        if (!empty($videoIds)) {
            $videoData = [];
            foreach ($videoIds as $videoId) {
                $videoData[] = [
                    'reviewId' => $reviewId,
                    'mediaId' => $videoId
                ];
            }
            $this->reviewVideoRepository->create($videoData, $context);
        }
    }

    public function updateReviewMedia(string $reviewId, array $imageIds, array $videoIds, Context $context): void
    {
        // Remove existing associations
        $this->removeReviewMedia($reviewId, $context);
        
        // Add new associations
        $this->saveReviewMedia($reviewId, $imageIds, $videoIds, $context);
    }

    public function removeReviewMedia(string $reviewId, Context $context): void
    {
        // Remove all image associations for this review
        $this->reviewImageRepository->delete([
            ['reviewId' => $reviewId]
        ], $context);

        // Remove all video associations for this review
        $this->reviewVideoRepository->delete([
            ['reviewId' => $reviewId]
        ], $context);
    }
} 