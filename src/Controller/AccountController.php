<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\User;
use App\Enum\PaymentMethod;
use App\Form\ProfileType;
use App\Repository\ReservationRepository;
use App\Service\ClientReservationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Client area (rule 8): every page only shows or changes the logged-in user's own data.
 */
#[Route('/account')]
#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    #[Route('/reservations', name: 'app_account_reservations', methods: ['GET'])]
    public function reservations(ReservationRepository $reservationRepository, ClientReservationService $clientService): Response
    {
        return $this->render('account/reservations.html.twig', [
            'reservations' => $reservationRepository->findByUser($this->getUser()),
            'client' => $clientService,
        ]);
    }

    #[Route('/reservations/{id}/cancel', name: 'app_account_reservation_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(Reservation $reservation, Request $request, ClientReservationService $clientService): Response
    {
        if ($this->checkAction($reservation, $request, 'cancel')) {
            try {
                $clientService->cancel($reservation);
                $this->addFlash('success', 'Reservation #'.$reservation->getId().' is cancelled.');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_account_reservations', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/reservations/{id}/pay/{method}', name: 'app_account_reservation_pay', requirements: ['id' => '\d+', 'method' => 'card|cash'], methods: ['POST'])]
    public function pay(Reservation $reservation, PaymentMethod $method, Request $request, ClientReservationService $clientService): Response
    {
        if ($this->checkAction($reservation, $request, 'pay')) {
            try {
                $clientService->pay($reservation, $method);
                $this->addFlash('success', $method === PaymentMethod::Card
                    ? 'Payment accepted, your reservation is confirmed.'
                    : 'You chose to pay cash at pickup. Your reservation is confirmed once we receive the payment.');
            } catch (\DomainException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('app_account_reservations', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/payments', name: 'app_account_payments', methods: ['GET'])]
    public function payments(ReservationRepository $reservationRepository): Response
    {
        // Every reservation has exactly one payment, so the payment history is read through the reservations.
        return $this->render('account/payments.html.twig', [
            'reservations' => $reservationRepository->findByUser($this->getUser()),
        ]);
    }

    #[Route('/profile', name: 'app_account_profile', methods: ['GET', 'POST'])]
    public function profile(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Your profile is saved.');

            return $this->redirectToRoute('app_account_profile', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('account/profile.html.twig', ['form' => $form]);
    }

    /**
     * Rule 8: the reservation must belong to the logged-in user (404 otherwise, so ids of others are not revealed),
     * and the button's CSRF token must be valid.
     */
    private function checkAction(Reservation $reservation, Request $request, string $action): bool
    {
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }
        if (!$this->isCsrfTokenValid($action.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Invalid form token, please try again.');

            return false;
        }

        return true;
    }
}
