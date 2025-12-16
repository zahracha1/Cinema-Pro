<?php

namespace App\Entity;

use App\Repository\FilmRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[ORM\Entity(repositoryClass: FilmRepository::class)]
class Film
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $nomFilm = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $date = null;

    #[ORM\Column(length: 100)]
    private ?string $genre = null;

    #[ORM\OneToMany(mappedBy: 'film', targetEntity: Acteur::class, cascade: ['remove'])]
    private Collection $acteurs;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imageFilename = null;

    // Propriété non persistée pour l'upload
    private ?UploadedFile $imageFile = null;

    public function __construct()
    {
        $this->acteurs = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomFilm(): ?string
    {
        return $this->nomFilm;
    }

    public function setNomFilm(string $nomFilm): static
    {
        $this->nomFilm = $nomFilm;

        return $this;
    }

    public function getImage(): ?string
{
    if (property_exists($this, 'imageFilename') && $this->imageFilename) {
        return '/uploads/films/' . $this->imageFilename;
    }
    return $this->image;
}

    public function setImage(?string $image): static
    {
        $this->image = $image;
        return $this;
    }

    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): static
    {
        $this->date = $date;

        return $this;
    }

    public function getGenre(): ?string
    {
        return $this->genre;
    }

    public function setGenre(string $genre): static
    {
        $this->genre = $genre;

        return $this;
    }

    /**
     * @return Collection<int, Acteur>
     */
    public function getActeurs(): Collection
    {
        return $this->acteurs;
    }

    public function addActeur(Acteur $acteur): static
    {
        if (!$this->acteurs->contains($acteur)) {
            $this->acteurs->add($acteur);
            $acteur->setFilm($this);
        }

        return $this;
    }

    public function removeActeur(Acteur $acteur): static
    {
        if ($this->acteurs->removeElement($acteur)) {
            // set the owning side to null (unless already changed)
            if ($acteur->getFilm() === $this) {
                $acteur->setFilm(null);
            }
        }

        return $this;
    }

    // Getters et setters pour l'upload

    public function getImageFile(): ?UploadedFile
    {
        return $this->imageFile;
    }

    public function setImageFile(?UploadedFile $imageFile): static
    {
        $this->imageFile = $imageFile;
        return $this;
    }

    public function getImageFilename(): ?string
    {
      
        if (property_exists($this, 'imageFilename')) {
            return $this->imageFilename;
        }
        return null;
    }

    public function setImageFilename(?string $imageFilename): static
    {
        $this->imageFilename = $imageFilename;
        return $this;
    }

    public function getImageProperty(): ?string
    {
        return $this->image;
    }
}