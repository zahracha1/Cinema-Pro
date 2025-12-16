<?php

namespace App\Controller;

use App\Entity\Acteur;
use App\Entity\Film;
use App\Form\ActeurType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

class ActeurController extends AbstractController
{
    // 1. Action pour ajouter un acteur (comme dans ton exemple)
    #[Route('/acteur/ajouter', name: 'acteur_ajouter')]
    public function add(Request $request, EntityManagerInterface $em): Response
    {
        $acteur = new Acteur();
        $fb = $this->createFormBuilder($acteur)
            ->add('nomActeur', TextType::class, [
                'label' => 'Nom de l\'acteur'
            ])
            ->add('nationalite', TextType::class, [
                'label' => 'Nationalité'
            ])
            ->add('age', TextType::class, [
                'label' => 'Âge'
            ])
            ->add('film', EntityType::class, [
                'class' => Film::class,
                'choice_label' => 'nomFilm',
                'label' => 'Film associé'
            ])
            ->add('Valider', SubmitType::class);
        
        $form = $fb->getForm();
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($acteur);
            $em->flush();
            
            $this->addFlash('success', 'Acteur ajouté avec succès!');
            return $this->redirectToRoute('acteur_ajouter');
        }

        return $this->render('acteur/ajouter.html.twig', [
            'f' => $form->createView(),
        ]);
    }

    // 2. Action pour montrer les acteurs d'un film (show)
    #[Route('/acteur/show/{id}', name: 'acteur_show')]
    public function show(EntityManagerInterface $em, $id): Response
    {
        $film = $em->getRepository(Film::class)->find($id);
        
        if (!$film) {
            throw $this->createNotFoundException(
                'No film found for id '.$id
            );
        }

        // Récupérer les acteurs liés à ce film
        $listActeurs = $em->getRepository(Acteur::class)
            ->findBy(['film' => $film]);

        return $this->render('acteur/show.html.twig', [
            'film' => $film,
            'listActeurs' => $listActeurs,
        ]);
    }

    // 3. Action pour supprimer un acteur (comme ton exemple delete)
    #[Route('/acteur/supp/{id}', name: 'acteur_delete')]
    public function delete(Request $request, $id, EntityManagerInterface $em): Response
    {
        $acteur = $em->getRepository(Acteur::class)->find($id);
        
        if (!$acteur) {
            throw $this->createNotFoundException(
                'No acteur found for id '.$id
            );
        }
        
        $em->remove($acteur);
        $em->flush();
        
        $this->addFlash('danger', 'Acteur supprimé avec succès!');
        return $this->redirectToRoute('film_all');
    }

     // 4. Action pour modifier un acteur (EDIT)
    #[Route('/acteur/edit/{id}', name: 'acteur_edit')]
    public function edit(Request $request, $id, EntityManagerInterface $em): Response
    {
        $acteur = $em->getRepository(Acteur::class)->find($id);
        
        if (!$acteur) {
            throw $this->createNotFoundException(
                'No acteur found for id '.$id
            );
        }

        // Création du formulaire avec FormBuilder 
        $fb = $this->createFormBuilder($acteur)
            ->add('nomActeur', TextType::class, [
                'label' => 'Nom de l\'acteur',
                'attr' => ['class' => 'form-control']
            ])
            ->add('nationalite', TextType::class, [
                'label' => 'Nationalité',
                'attr' => ['class' => 'form-control']
            ])
            ->add('age', TextType::class, [
                'label' => 'Âge',
                'attr' => ['class' => 'form-control']
            ])
            ->add('film', EntityType::class, [
                'class' => Film::class,
                'choice_label' => 'nomFilm',
                'label' => 'Film associé',
                'attr' => ['class' => 'form-control']
            ])
            ->add('Valider', SubmitType::class, [
                'label' => 'Mettre à jour',
                'attr' => ['class' => 'btn btn-primary']
            ]);

       
        $form = $fb->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
           
            $em->flush();
            
            $this->addFlash('success', 'Acteur modifié avec succès!');
            return $this->redirectToRoute('acteur_show', ['id' => $acteur->getFilm()->getId()]);
        }

        return $this->render('acteur/edit.html.twig', [
            'form' => $form->createView(),
            'acteur' => $acteur
        ]);
    }
}