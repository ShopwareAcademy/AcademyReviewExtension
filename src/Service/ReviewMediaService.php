<?php declare(strict_types=1);

namespace AcademyReviewExtension\Service;

use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Throwable;

class ReviewMediaService
{
    public function __construct(
        private readonly EntityRepository $reviewImageRepository,
        private readonly EntityRepository $reviewVideoRepository,
        private readonly EntityRepository $mediaRepository,
        private readonly FileSaver        $fileSaver,
    ) {
    }

    public function saveReviewMedia(string $reviewId, array $imageIds, array $videoIds, Context $context): void
    {
        // Save image associations
        if (false === empty($imageIds)) {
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
        if (false === empty($videoIds)) {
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
    public function collectUploadedMediaIds(array $files, Context $context): array
    {
        $mediaIds = [];
        /** @var UploadedFile $file */
        foreach ($files as $file) {
            if (false === $file->isValid()) {
                continue;
            }

            $mediaId = $this->uploadFile($file, $context);
            if (null === $mediaId) {
                continue;
            }

            $mediaIds[] = $mediaId;
        }

        return $mediaIds;
    }

    public function uploadFile(UploadedFile $file, Context $context): ?string
    {
        try {
            // Validate file
            if (false === $this->validateFile($file)) {
                return null;
            }

            $mediaId = Uuid::randomHex();
            $baseFileName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

            // Create Media Entity
            $this->mediaRepository->create([
                [
                    'id' => $mediaId,
                    'name' => $baseFileName,
                ]
            ], $context);

            // Create MediaFile object
            $mediaFile = new MediaFile(
                $file->getPathname(),
                $file->getMimeType(),
                $file->getClientOriginalExtension(),
                $file->getSize()
            );

            // Save the file
            $this->fileSaver->persistFileToMedia(
                $mediaFile,
                $baseFileName,
                $mediaId,
                $context
            );

            return $mediaId;
        } catch (Throwable $t) {
            // Log error or handle it appropriately
            return null;
        }
    }

    public function validateFile(UploadedFile $file): bool
    {
        $mimeType = $file->getMimeType();
        if (null === $mimeType) {
            return false;
        }

        $isImage = str_starts_with($mimeType, 'image/');
        $isVideo = str_starts_with($mimeType, 'video/');
        if (false === $isImage && false === $isVideo) {
            return false;
        }

        // Image validation
        if ($isImage) {
            $allowedImageTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            if (false === in_array($mimeType, $allowedImageTypes, true)) {
                return false;
            }

            $maxImageSizeLimit = 5 * 1024 * 1024; // 5MB
            if ($file->getSize() > $maxImageSizeLimit) {
                return false;
            }
        }

        // Video validation
        if ($isVideo) {
            $allowedVideoTypes = ['video/mp4', 'video/webm', 'video/ogg', 'video/avi', 'video/mov'];
            if (false === in_array($mimeType, $allowedVideoTypes, true)) {
                return false;
            }

            $maxVideoSizeLimit = 50 * 1024 * 1024; // 50MB
            if ($file->getSize() > $maxVideoSizeLimit) {
                return false;
            }
        }

        return true;
    }
} 