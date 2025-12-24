<?php

namespace App\Entity;

use App\Repository\CoursRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Annotation as Vich;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CoursRepository::class)]
#[Vich\Uploadable]
class Cours
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Le nom de la matière est obligatoire")]
    private ?string $nomMatiere = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Le nom de la ressource est obligatoire")]
    private ?string $nomRessource = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: "Le niveau est obligatoire")]
    #[Assert\Choice(['débutant', 'intermédiaire', 'avancé'])]
    private ?string $niveau = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichierPdf = null;

    // NOTE: This is not a mapped field of entity metadata, just a simple property.
    #[Vich\UploadableField(mapping: 'cours_pdf', fileNameProperty: 'fichierPdf')]
    #[Assert\File(
        maxSize: '10M',
        mimeTypes: ['application/pdf'],
        mimeTypesMessage: 'Veuillez uploader un fichier PDF valide'
    )]
    private ?File $pdfFile = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $quiz = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $iconeMatiere = 'fas fa-book';

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $dureeEstimee = '2-3 heures';

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    // CORRECTION : Relation ManyToMany avec User
    #[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'cours')]
    private Collection $users;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->users = new ArrayCollection(); // Initialisation de la collection
    }

    // --- Getters/Setters existants ---
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomMatiere(): ?string
    {
        return $this->nomMatiere;
    }

    public function setNomMatiere(string $nomMatiere): static
    {
        $this->nomMatiere = $nomMatiere;
        return $this;
    }

    public function getNomRessource(): ?string
    {
        return $this->nomRessource;
    }

    public function setNomRessource(string $nomRessource): static
    {
        $this->nomRessource = $nomRessource;
        return $this;
    }

    public function getNiveau(): ?string
    {
        return $this->niveau;
    }

    public function setNiveau(string $niveau): static
    {
        $this->niveau = $niveau;
        return $this;
    }

    public function getFichierPdf(): ?string
    {
        return $this->fichierPdf;
    }

    public function setFichierPdf(?string $fichierPdf): static
    {
        $this->fichierPdf = $fichierPdf;
        return $this;
    }

    public function setPdfFile(?File $pdfFile = null): void
    {
        $this->pdfFile = $pdfFile;

        if (null !== $pdfFile) {
            $this->updatedAt = new \DateTimeImmutable();
        }
    }

    public function getPdfFile(): ?File
    {
        return $this->pdfFile;
    }

    public function getQuiz(): ?string
    {
        return $this->quiz;
    }

    public function setQuiz(?string $quiz): static
    {
        $this->quiz = $quiz;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getIconeMatiere(): ?string
    {
        return $this->iconeMatiere;
    }

    public function setIconeMatiere(?string $iconeMatiere): static
    {
        $this->iconeMatiere = $iconeMatiere;
        return $this;
    }

    public function getDureeEstimee(): ?string
    {
        return $this->dureeEstimee;
    }

    public function setDureeEstimee(?string $dureeEstimee): static
    {
        $this->dureeEstimee = $dureeEstimee;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;
        return $this;
    }

    public function getNiveauDisplay(): string
    {
        return match($this->niveau) {
            'débutant' => 'Débutant',
            'intermédiaire' => 'Intermédiaire',
            'avancé' => 'Avancé',
            default => $this->niveau
        };
    }

    public function getIconeMatiereAuto(): string
    {
        $matieres = [
            'anglais' => 'fas fa-flag-usa',
            'français' => 'fas fa-flag',
            'espagnol' => 'fas fa-sun',
            'allemand' => 'fas fa-landmark',
            'italien' => 'fas fa-pizza-slice',
            'portugais' => 'fas fa-futbol',
            'chinois' => 'fas fa-dragon',
            'japonais' => 'fas fa-torii-gate',
            'arabe' => 'fas fa-mosque',
            'russe' => 'fas fa-monument'
        ];

        $nomLower = strtolower($this->nomMatiere);
        foreach ($matieres as $key => $icone) {
            if (str_contains($nomLower, $key)) {
                return $icone;
            }
        }

        return 'fas fa-language';
    }

    // --- CORRECTION : Méthodes pour la relation ManyToMany ---

    /**
     * @return Collection<int, User>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(User $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->addCour($this); // Cette méthode doit exister dans User
        }

        return $this;
    }

    public function removeUser(User $user): static
    {
        if ($this->users->removeElement($user)) {
            $user->removeCour($this); // Cette méthode doit exister dans User
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->nomMatiere . ' - ' . $this->niveau;
    }
}