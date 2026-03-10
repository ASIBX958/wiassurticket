<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/users')]
class UserController extends AbstractController
{
    #[Route('', name: 'app_users')]
    public function index(UserRepository $repo): Response
    {
        return $this->render('users/index.html.twig', [
            'users' => $repo->findAll(),
        ]);
    }

    #[Route('/{id}/toggle', name: 'app_user_toggle', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function toggle(User $user, EntityManagerInterface $em): Response
    {
        $user->setIsActive(!$user->isActive());
        $em->flush();
        $this->addFlash('success', 'Statut mis à jour.');
        return $this->redirectToRoute('app_users');
    }

    #[Route('/{id}/role', name: 'app_user_role', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function changeRole(User $user, Request $request, EntityManagerInterface $em): Response
    {
        $role = $request->request->get('role', 'ROLE_USER');
        $user->setRoles([$role]);
        $em->flush();
        $this->addFlash('success', 'Rôle mis à jour.');
        return $this->redirectToRoute('app_users');
    }
}
