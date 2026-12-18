<?php

namespace App\Service;

use App\Entity\Review;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Business rules for the admin moderation of reviews.
 * - Approve: an unapproved review becomes visible on the site. An approved review cannot be approved again.
 * - Delete: an admin may delete any review, approved or not.
 */
class ReviewModerationService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function canApprove(Review $review): bool
    {
        return !$review->isApproved();
    }

    /**
     * What the admin may do right now, used to show or hide the buttons.
     *
     * @return array{approve: bool, delete: bool}
     */
    public function allowedActions(Review $review): array
    {
        return [
            'approve' => $this->canApprove($review),
            'delete' => true,
        ];
    }

    public function approve(Review $review): void
    {
        if (!$this->canApprove($review)) {
            throw new \DomainException('This review is already approved.');
        }

        $review->setIsApproved(true);
        $this->entityManager->flush();
    }

    public function delete(Review $review): void
    {
        $this->entityManager->remove($review);
        $this->entityManager->flush();
    }
}