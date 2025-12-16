<?php

namespace App\Controller;

use App\Entity\Film;
use App\Entity\Acteur;
use App\Form\FilmType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\String\Slugger\SluggerInterface;

class FilmController extends AbstractController
{
    // 1. Action pour afficher tous les films (editAll)
    #[Route('/film/all', name: 'film_all')]
    public function editAll(EntityManagerInterface $em): Response
    {
        $films = $em->getRepository(Film::class)->findAll();
        
        return $this->render('film/all.html.twig', [
            'films' => $films,
        ]);
    }

    
#[Route('/film/add', name: 'film_add')]
public function addF(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
{
    $film = new Film();
    $form = $this->createForm(FilmType::class, $film);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $imageFile = $form->get('imageFile')->getData();
        
        if ($imageFile) {
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
            
            $uploadDir = $this->getParameter('films_directory');
            
            try {
      
                $imageFile->move($uploadDir, $newFilename);
                
                $fullPath = $uploadDir . '/' . $newFilename;
                $webPath = '/uploads/films/' . $newFilename;
                
                $film->setImageFilename($newFilename);
                $film->setImage($webPath);
                
                $this->addFlash('info', "Fichier uploadé avec succès: $newFilename");
                
            } catch (FileException $e) {
                $this->addFlash('danger', 'Erreur lors du téléchargement: ' . $e->getMessage());
                error_log("Erreur upload: " . $e->getMessage());
                return $this->redirectToRoute('film_add');
            }
        } else {

            $this->addFlash('warning', 'Aucune image uploadée');
        }
        
        $em->persist($film);
        $em->flush();
        
        $this->addFlash('success', 'Film ajouté avec succès! ID: ' . $film->getId());
        return $this->redirectToRoute('film_all');
    }

    return $this->render('film/add.html.twig', [
        'form' => $form->createView(),
    ]);
}

    #[Route('/film/delete/{id}', name: 'film_delete')]
    public function delete($id, EntityManagerInterface $em): Response
{
    $film = $em->getRepository(Film::class)->find($id);
    
    if (!$film) {
        throw $this->createNotFoundException(
            'No film found for id '.$id
        );
    }
    
    if ($film->getImageFilename()) {
        $filePath = $this->getParameter('films_directory') . '/' . $film->getImageFilename();
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
    $em->remove($film);
    $em->flush();
    
    $this->addFlash('danger', 'Film supprimé avec succès!');
    return $this->redirectToRoute('film_all');
}

    #[Route('/film/{id}/add-acteur', name: 'film_add_acteur')]
    public function addActeurToFilm($id, Request $request, EntityManagerInterface $em): Response
    {
        $film = $em->getRepository(Film::class)->find($id);
        
        if (!$film) {
            throw $this->createNotFoundException(
                'No film found for id '.$id
            );
        }

    }

    #[Route('/film/edit/{id}', name: 'film_edit')]
    public function edit(Request $request, $id, EntityManagerInterface $em, SluggerInterface $slugger): Response
{
    $film = $em->getRepository(Film::class)->find($id);
    
    if (!$film) {
        throw $this->createNotFoundException(
            'No film found for id '.$id
        );
    }
    $oldFilename = $film->getImageFilename();
    
    $fb = $this->createFormBuilder($film)
        ->add('nomFilm', TextType::class, [
            'label' => 'Nom du Film',
            'attr' => ['class' => 'form-control']
        ])
        ->add('imageFile', FileType::class, [
            'label' => 'Image du film',
            'required' => false,
            'mapped' => false,
            'attr' => ['class' => 'form-control']
        ])
        ->add('date', DateTimeType::class, [
            'label' => 'Date de sortie',
            'widget' => 'single_text',
            'attr' => ['class' => 'form-control']
        ])
        ->add('genre', TextType::class, [
            'label' => 'Genre',
            'attr' => ['class' => 'form-control']
        ])
        ->add('Valider', SubmitType::class, [
            'label' => 'Mettre à jour',
            'attr' => ['class' => 'btn btn-primary']
        ]);

    $form = $fb->getForm();
    $form->handleRequest($request);
    if ($form->isSubmitted() && $form->isValid()) {
        $imageFile = $form->get('imageFile')->getData();
        if ($imageFile) {
            if ($oldFilename) {
                $oldFilePath = $this->getParameter('films_directory') . '/' . $oldFilename;
                if (file_exists($oldFilePath)) {
                    unlink($oldFilePath);
                }
            }
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
            
            try {
                $imageFile->move(
                    $this->getParameter('films_directory'),
                    $newFilename
                );
                $film->setImageFilename($newFilename);
                $film->setImage('/uploads/films/' . $newFilename); 
            } catch (FileException $e) {
                $this->addFlash('danger', 'Erreur lors du téléchargement de l\'image.');
                return $this->redirectToRoute('film_edit', ['id' => $id]);
            }
        }
        
        $em->flush();
        $this->addFlash('success', 'Film modifié avec succès!');
        return $this->redirectToRoute('film_all');
    }

    return $this->render('film/edit.html.twig', [
        'form' => $form->createView(),
        'film' => $film
    ]);
}

    #[Route('/', name: 'home')]
public function home(EntityManagerInterface $em): Response
{
    $films = $em->getRepository(Film::class)->findAll();
    $acteurs = $em->getRepository(Acteur::class)->findAll();
    
    return $this->render('home.html.twig', [
        'films' => $films,
        'acteurs' => $acteurs,
    ]);
}


}