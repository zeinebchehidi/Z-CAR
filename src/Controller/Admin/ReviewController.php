<?php

namespace App\Controller\Admin;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use App\Service\ReviewModerationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Admin moderation of reviews: list with a filter (waiting / approved), details,
 * and the two actions (approve, delete). The rules live in ReviewModerationService, not here.
 */
#[Route('/admin/reviews')]
#[IsGranted('ROLE_ADMIN')]
final class ReviewController extends AbstractController
{
    #[Route('', name: 'admin_review_index', methods: ['GET'])]
    public function index(
        Request $request,
        ReviewRepository $reviewRepository,
        ReviewModerationService $moderationService,
    ): Response {
        $filter = $request->query->getString('status');

        $reviews = $reviewRepository->findByFilters(match ($filter) {
            'approved' => true,
            'pending' => false,
            default => null,
        });

        $allowed = [];
        foreach ($reviews as $review) {
            $allowed[$review->getId()] = $moderationService->allowedActions($review);
        }

        return $this->render('admin/review/index.html.twig', [
            'reviews' => $reviews,
            'allowed' => $allowed,
            'filters' => ['status' => $filter],
        ]);
    }

    #[Route('/{id}', name: 'admin_review_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Review $review, ReviewModerationService $moderationService): Response
    {
        return $this->render('admin/review/show.html.twig', [
            'review' => $review,
            'allowed' => $moderationService->allowedActions($review),
        ]);
    }

    #[Route('/{id}/approve', name: 'admin_review_approve', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function approve(Request $request, Review $review, ReviewModerationService $moderationService): Response
    {
        if (!$this->isCsrfTokenValid('review_approve'.$review->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token, please try again.');

            return $this->redirectToRoute('admin_review_show', ['id' => $review->getId()], Response::HTTP_SEE_OTHER);
        }

        try {
            $moderationService->approve($review);
            $this->addFlash('success', 'Review #'.$review->getId().' approved.');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('admin_review_show', ['id' => $review->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/delete', name: 'admin_review_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Review $review, ReviewModerationService $moderationService): Response
    {
        if (!$this->isCsrfTokenValid('review_delete'.$review->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token, please try again.');

            return $this->redirectToRoute('admin_review_show', ['id' => $review->getId()], Response::HTTP_SEE_OTHER);
        }

        // Read the id before deleting: after the flush the entity no longer has one.
        $id = $review->getId();
        $moderationService->delete($review);
        $this->addFlash('success', 'Review #'.$id.' deleted.');

        // The review no longer exists, so go back to the list (not to its detail page).
        return $this->redirectToRoute('admin_review_index', [], Response::HTTP_SEE_OTHER);
    }
}