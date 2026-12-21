<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Enum\ReservationStatus;
use App\Repository\ReservationRepository;
use App\Service\ReservationStatusService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Admin management of reservations: list with filters, details, and status actions.
 * The status rules live in ReservationStatusService, not here.
 */
#[Route('/admin/reservations')]
#[IsGranted('ROLE_ADMIN')]
final class ReservationController extends AbstractController
{
    #[Route('', name: 'admin_reservation_index', methods: ['GET'])]
    public function index(
        Request $request,
        ReservationRepository $reservationRepository,
        ReservationStatusService $statusService,
    ): Response {
        $statusValue = $request->query->getString('status');
        $dateFrom = $request->query->getString('date_from');
        $dateTo = $request->query->getString('date_to');

        $reservations = $reservationRepository->findByFilters(
            '' !== $statusValue ? ReservationStatus::tryFrom($statusValue) : null,
            $this->parseDate($dateFrom),
            $this->parseDate($dateTo),
        );

        $allowed = [];
        foreach ($reservations as $reservation) {
            $allowed[$reservation->getId()] = $statusService->allowedActions($reservation);
        }

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $reservations,
            'allowed' => $allowed,
            'statuses' => ReservationStatus::cases(),
            'filters' => [
                'status' => $statusValue,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }

    #[Route('/{id}', name: 'admin_reservation_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Reservation $reservation, ReservationStatusService $statusService): Response
    {
        return $this->render('admin/reservation/show.html.twig', [
            'reservation' => $reservation,
            'allowed' => $statusService->allowedActions($reservation),
        ]);
    }

    #[Route('/{id}/confirm', name: 'admin_reservation_confirm', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function confirm(Request $request, Reservation $reservation, ReservationStatusService $statusService): Response
    {
        return $this->transition(
            $request,
            $reservation,
            'confirm',
            static fn () => $statusService->confirm($reservation),
            'Reservation #'.$reservation->getId().' confirmed.',
        );
    }

    #[Route('/{id}/cancel', name: 'admin_reservation_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(Request $request, Reservation $reservation, ReservationStatusService $statusService): Response
    {
        return $this->transition(
            $request,
            $reservation,
            'cancel',
            static fn () => $statusService->cancel($reservation),
            'Reservation #'.$reservation->getId().' cancelled.',
        );
    }

    #[Route('/{id}/complete', name: 'admin_reservation_complete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function complete(Request $request, Reservation $reservation, ReservationStatusService $statusService): Response
    {
        return $this->transition(
            $request,
            $reservation,
            'complete',
            static fn () => $statusService->complete($reservation),
            'Reservation #'.$reservation->getId().' marked as completed.',
        );
    }

    /**
     * Shared by confirm/cancel/complete: check the CSRF token, run the transition,
     * turn a refused transition into a flash error.
     */
    private function transition(Request $request, Reservation $reservation, string $action, callable $transition, string $successMessage): Response
    {
        if (!$this->isCsrfTokenValid('reservation_'.$action.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token, please try again.');

            return $this->redirectToRoute('admin_reservation_show', ['id' => $reservation->getId()], Response::HTTP_SEE_OTHER);
        }

        try {
            $transition();
            $this->addFlash('success', $successMessage);
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('admin_reservation_show', ['id' => $reservation->getId()], Response::HTTP_SEE_OTHER);
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        if ('' === $value) {
            return null;
        }

        return \DateTimeImmutable::createFromFormat('!Y-m-d', $value) ?: null;
    }
}