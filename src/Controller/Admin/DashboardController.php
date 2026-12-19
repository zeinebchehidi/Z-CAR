<?php

namespace App\Controller\Admin;

use App\Service\DashboardStatsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Admin dashboard: the stat cards, most rented cars and latest reservations.
 * The figures come from DashboardStatsService, not from this controller.
 */
#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'admin_dashboard', methods: ['GET'])]
    public function index(DashboardStatsService $statsService): Response
    {
        return $this->render('admin/dashboard/index.html.twig', [
            'stats' => $statsService->getStats(),
        ]);
    }
}