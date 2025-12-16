<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\UserType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class RegistrationController extends AbstractController
{
    #[Route('/registration', name: 'app_registration')]
public function register(
    Request $request,
    UserPasswordHasherInterface $passwordHasher,
    EntityManagerInterface $entityManager
): Response
{
    $user = new User();
    $form = $this->createForm(UserType::class, $user);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        // Récupère le mot de passe depuis le formulaire
        $plainPassword = $form->get('plainPassword')->getData();
        
        if (empty($plainPassword)) {
            $this->addFlash('danger', 'Le mot de passe est requis');
            return $this->redirectToRoute('app_registration');
        }
        
        // Hash le mot de passe
        $hashedPassword = $passwordHasher->hashPassword($user, $plainPassword);
        $user->setPassword($hashedPassword);
        
        // Gestion des rôles
        $roles = $user->getRoles();
        if (empty($roles)) {
            $user->setRoles(['ROLE_USER']);
        }

        $entityManager->persist($user);
        $entityManager->flush();

        $this->addFlash('success', 'Inscription réussie ! Vous pouvez maintenant vous connecter.');
        return $this->redirectToRoute('show_user', ['id' => $user->getId()]);
    }

    return $this->render('registration/form.html.twig', [
        'form' => $form->createView(),
    ]);
}

    #[Route('/show/{id}', name: 'show_user')]
    public function show($id, EntityManagerInterface $entityManager): Response
    {
        $user = $entityManager->getRepository(User::class)->find($id);
        if (!$user) {
            throw $this->createNotFoundException('User not found');
        }

        return $this->render('registration/show.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('registration/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout()
    {
        // Symfony gère tout seul
    }
}