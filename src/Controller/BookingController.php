<?php

namespace App\Controller;

use App\Entity\Car;
use App\Entity\Reservation;
use App\Entity\User;
use App\Form\BookingType;
use App\Repository\ReservationRepository;
use App\Service\BookingService;
use App\Service\PriceCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BookingController extends AbstractController
{
    #[Route('/cars/{id}/book', name: 'app_booking_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(
        Car $car,
        Request $request,
        ReservationRepository $reservationRepository,
        PriceCalculator $priceCalculator,
        BookingService $bookingService,
    ): Response {
        $reservation = new Reservation();
        $this->prefillDates($reservation, $request);

        $form = $this->createForm(BookingType::class, $reservation);
        $form->handleRequest($request);

        $days = null;
        $total = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $start = $reservation->getStartDate();
            $end = $reservation->getEndDate();

            if (!$reservationRepository->isCarAvailable($car, $start, $end)) {
                $form->addError(new FormError('Sorry, this car is not available for these dates. Please pick other dates.'));
            } elseif ($form->get('confirm')->isClicked()) {
                /** @var User $user */
                $user = $this->getUser();
                $bookingService->book($user, $car, $start, $end);
                $this->addFlash('success', 'Your booking is saved. You can now pay for it from your reservations.');

                // Step 6 will redirect to /account/reservations instead.
                return $this->redirectToRoute('app_car_show', ['id' => $car->getId()]);
            } else {
                // "Check price": show the summary with the price computed on the server.
                $days = $priceCalculator->countDays($start, $end);
                $total = $priceCalculator->calculateTotal($car, $start, $end);
            }
        }

        return $this->render('booking/new.html.twig', [
            'car' => $car,
            'form' => $form,
            'days' => $days,
            'total' => $total,
        ]);
    }

    /**
     * Dates chosen on the /cars filters are passed along as ?start=...&end=... (ignored if invalid).
     */
    private function prefillDates(Reservation $reservation, Request $request): void
    {
        foreach (['start' => 'setStartDate', 'end' => 'setEndDate'] as $param => $setter) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $request->query->get($param));
            if ($date) {
                $reservation->$setter($date);
            }
        }
    }
}
