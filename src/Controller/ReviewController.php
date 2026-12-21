<?php

namespace App\Controller;

use App\Entity\Car;
use App\Entity\Review;
use App\Entity\User;
use App\Form\ReviewType;
use App\Service\ReviewService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ReviewController extends AbstractController
{
    #[Route('/cars/{id}/review', name: 'app_review_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Car $car, Request $request, ReviewService $reviewService): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        // Rule 7 is checked here too, not only by hiding the button on the car page.
        if (!$reviewService->canReview($user, $car)) {
            $this->addFlash('warning', 'You can review a car once, after you have rented it.');

            return $this->redirectToRoute('app_car_show', ['id' => $car->getId()]);
        }

        $review = new Review();
        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $reviewService->create($user, $car, $review);
            $this->addFlash('success', 'Thank you! Your review will appear once an admin approves it.');

            return $this->redirectToRoute('app_car_show', ['id' => $car->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('review/new.html.twig', ['car' => $car, 'form' => $form]);
    }
}
