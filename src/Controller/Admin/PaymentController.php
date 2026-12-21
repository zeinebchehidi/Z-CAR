<?php

namespace App\Controller\Admin;

use App\Entity\Payment;
use App\Enum\PaymentStatus;
use App\Repository\PaymentRepository;
use App\Service\PaymentService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Admin management of payments: list with a status filter, details, and the two actions
 * (validate a cash payment, refund). The rules live in PaymentService, not here.
 */
#[Route('/admin/payments')]
#[IsGranted('ROLE_ADMIN')]
final class PaymentController extends AbstractController
{
    #[Route('', name: 'admin_payment_index', methods: ['GET'])]
    public function index(
        Request $request,
        PaymentRepository $paymentRepository,
        PaymentService $paymentService,
    ): Response {
        $statusValue = $request->query->getString('status');

        $payments = $paymentRepository->findByFilters(
            '' !== $statusValue ? PaymentStatus::tryFrom($statusValue) : null,
        );

        $allowed = [];
        foreach ($payments as $payment) {
            $allowed[$payment->getId()] = $paymentService->allowedActions($payment);
        }

        return $this->render('admin/payment/index.html.twig', [
            'payments' => $payments,
            'allowed' => $allowed,
            'statuses' => PaymentStatus::cases(),
            'filters' => ['status' => $statusValue],
        ]);
    }

    #[Route('/{id}', name: 'admin_payment_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Payment $payment, PaymentService $paymentService): Response
    {
        return $this->render('admin/payment/show.html.twig', [
            'payment' => $payment,
            'allowed' => $paymentService->allowedActions($payment),
        ]);
    }

    #[Route('/{id}/validate-cash', name: 'admin_payment_validate_cash', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function validateCash(Request $request, Payment $payment, PaymentService $paymentService): Response
    {
        return $this->action(
            $request,
            $payment,
            'validate_cash',
            static fn () => $paymentService->validateCash($payment),
            'Cash payment of reservation #'.$payment->getReservation()->getId().' validated.',
        );
    }

    #[Route('/{id}/refund', name: 'admin_payment_refund', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function refund(Request $request, Payment $payment, PaymentService $paymentService): Response
    {
        return $this->action(
            $request,
            $payment,
            'refund',
            static fn () => $paymentService->refund($payment),
            'Payment of reservation #'.$payment->getReservation()->getId().' refunded.',
        );
    }

    /**
     * Shared by validate-cash and refund: check the CSRF token, run the action,
     * turn a refused action into a flash error.
     */
    private function action(Request $request, Payment $payment, string $action, callable $run, string $successMessage): Response
    {
        if (!$this->isCsrfTokenValid('payment_'.$action.$payment->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token, please try again.');

            return $this->redirectToRoute('admin_payment_show', ['id' => $payment->getId()], Response::HTTP_SEE_OTHER);
        }

        try {
            $run();
            $this->addFlash('success', $successMessage);
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('admin_payment_show', ['id' => $payment->getId()], Response::HTTP_SEE_OTHER);
    }
}