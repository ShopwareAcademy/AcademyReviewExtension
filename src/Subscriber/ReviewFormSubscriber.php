<?php declare(strict_types=1);

namespace AcademyReviewExtension\Subscriber;

use AcademyReviewExtension\Service\ReviewMediaService;
use Shopware\Core\Content\Product\ProductEvents;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class ReviewFormSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ReviewMediaService $reviewMediaService,
        private readonly RequestStack       $requestStack
    ) { }

    public static function getSubscribedEvents(): array
    {
        return [
            ProductEvents::PRODUCT_REVIEW_WRITTEN_EVENT => 'onReviewWritten',
        ];
    }

    public function onReviewWritten(EntityWrittenEvent $event): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request) {
            return;
        }

        $reviewIds = $event->getIds();
        if (empty($reviewIds)) {
            return;
        }

        $context = $event->getContext();

        // Handle image uploads
        $imageIds = [];
        // The dedicated form uses reviewImages[] with "multiple", so Symfony provides an array of UploadedFile objects
        $imageFiles = $request->files->get('reviewImages', []);
        if (!empty($imageFiles)) {
            $imageIds = $this->reviewMediaService->collectUploadedMediaIds($imageFiles, $context);
        }

        // Handle video uploads
        $videoIds = [];
        // The dedicated form uses reviewVideos[] with "multiple", so Symfony provides an array of UploadedFile objects
        $videoFiles = $request->files->get('reviewVideos', []);
        if (!empty($videoFiles)) {
            $videoIds = $this->reviewMediaService->collectUploadedMediaIds($videoFiles, $context);
        }

        $reviewId = $reviewIds[0];

        // Save media associations
        if (!empty($imageIds) || !empty($videoIds)) {
            $this->reviewMediaService->saveReviewMedia($reviewId, $imageIds, $videoIds, $context);
        }
    }
}
