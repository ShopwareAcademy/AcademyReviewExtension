<?php declare(strict_types=1);

namespace AcademyReviewExtension\Subscriber;

use AcademyReviewExtension\Service\ReviewMediaService;
use Shopware\Core\Content\Media\File\FileSaver;
use Shopware\Core\Content\Media\File\MediaFile;
use Shopware\Core\Content\Product\ProductEvents;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RequestStack;

class ReviewFormSubscriber implements EventSubscriberInterface
{
    private ReviewMediaService $reviewMediaService;
    private EntityRepository $mediaRepository;
    private FileSaver $fileSaver;
    private RequestStack $requestStack;

    public function __construct(
        ReviewMediaService $reviewMediaService,
        EntityRepository $mediaRepository,
        FileSaver $fileSaver,
        RequestStack $requestStack
    ) {
        $this->reviewMediaService = $reviewMediaService;
        $this->mediaRepository = $mediaRepository;
        $this->fileSaver = $fileSaver;
        $this->requestStack = $requestStack;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ProductEvents::PRODUCT_REVIEW_WRITTEN_EVENT => 'onReviewWritten',
        ];
    }

    public function onReviewWritten(EntityWrittenEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if (!$request) {
            return;
        }

        $reviewIds = $event->getIds();
        if (empty($reviewIds)) {
            return;
        }

        $reviewId = $reviewIds[0];
        $context = $event->getContext();

        $imageIds = [];
        $videoIds = [];

        // Handle image uploads
        $imageFiles = $request->files->get('reviewImages', []);
        if (!empty($imageFiles)) {
            foreach ($imageFiles as $imageFile) {
                if ($imageFile instanceof UploadedFile && $imageFile->isValid()) {
                    $mediaId = $this->uploadFile($imageFile, $context);
                    if ($mediaId) {
                        $imageIds[] = $mediaId;
                    }
                }
            }
        }

        // Handle video uploads
        $videoFiles = $request->files->get('reviewVideos', []);
        if (!empty($videoFiles)) {
            foreach ($videoFiles as $videoFile) {
                if ($videoFile instanceof UploadedFile && $videoFile->isValid()) {
                    $mediaId = $this->uploadFile($videoFile, $context);
                    if ($mediaId) {
                        $videoIds[] = $mediaId;
                    }
                }
            }
        }

        // Save media associations
        if (!empty($imageIds) || !empty($videoIds)) {
            $this->reviewMediaService->saveReviewMedia($reviewId, $imageIds, $videoIds, $context);
        }
    }

    private function uploadFile(UploadedFile $file, Context $context): ?string
    {
        try {
            // Validate file
            if (!$this->validateFile($file)) {
                return null;
            }

            // Create media entity
            $mediaId = Uuid::randomHex();
            $this->mediaRepository->create([
                [
                    'id' => $mediaId,
                    'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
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
                pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                $mediaId,
                $context
            );

            return $mediaId;
        } catch (\Exception $e) {
            // Log error or handle it appropriately
            return null;
        }
    }

    private function validateFile(UploadedFile $file): bool
    {
        // Check file size limits
        $maxImageSize = 5 * 1024 * 1024; // 5MB
        $maxVideoSize = 50 * 1024 * 1024; // 50MB

        $mimeType = $file->getMimeType();
        
        // Image validation
        if (str_starts_with($mimeType, 'image/')) {
            $allowedImageTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($mimeType, $allowedImageTypes)) {
                return false;
            }
            if ($file->getSize() > $maxImageSize) {
                return false;
            }
        }
        
        // Video validation
        if (str_starts_with($mimeType, 'video/')) {
            $allowedVideoTypes = ['video/mp4', 'video/webm', 'video/ogg', 'video/avi', 'video/mov'];
            if (!in_array($mimeType, $allowedVideoTypes)) {
                return false;
            }
            if ($file->getSize() > $maxVideoSize) {
                return false;
            }
        }

        return true;
    }
} 