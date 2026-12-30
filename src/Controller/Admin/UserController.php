<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\UserType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Admin pages for users (generated with make:crud, then adjusted).
 * No "new" page: users create their account themselves on /register.
 */
#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
final class UserController extends AbstractController
{
    #[Route('', name: 'admin_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('admin/user/index.html.twig', [
            'users' => $userRepository->findBy([], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}', name: 'admin_user_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(User $user): Response
    {
        return $this->render('admin/user/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_user_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        $isCurrentUser = $user === $this->getUser();

        $form = $this->createForm(UserType::class, $user, [
            'is_admin' => in_array('ROLE_ADMIN', $user->getRoles(), true),
            'is_current_user' => $isCurrentUser,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // The admin cannot remove their own admin role (the checkbox is disabled for them).
            if (!$isCurrentUser) {
                $user->setRoles($form->get('isAdmin')->getData() ? ['ROLE_ADMIN'] : []);
            }

            $entityManager->flush();

            $this->addFlash('success', 'User "'.$user->getFullName().'" updated.');

            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        // Own account: drop the refused values, or an invalid email would reach the session and log the admin out.
        if ($form->isSubmitted() && $isCurrentUser) {
            $entityManager->refresh($user);
        }

        return $this->render('admin/user/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$user->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('error', 'Invalid security token, please try again.');

            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        if ($user === $this->getUser()) {
            $this->addFlash('error', 'You cannot delete your own account.');

            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        // Keep the history: reservations, payments and reviews belong to this user.
        if (!$user->getReservations()->isEmpty() || !$user->getReviews()->isEmpty()) {
            $this->addFlash('error', 'Cannot delete "'.$user->getFullName().'": this user has reservations or reviews.');

            return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
        }

        $entityManager->remove($user);
        $entityManager->flush();

        $this->addFlash('success', 'User "'.$user->getFullName().'" deleted.');

        return $this->redirectToRoute('admin_user_index', [], Response::HTTP_SEE_OTHER);
    }
}
