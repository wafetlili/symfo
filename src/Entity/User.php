<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: "integer")]
    private ?int $id = null;

    #[ORM\Column(type: "string", length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column(type: "string", length: 180, unique: true)]
    private ?string $username = null;

    #[ORM\Column(type: "json")]
    private array $roles = [];

    #[ORM\Column(type: "string")]
    private ?string $password = null;

    #[ORM\OneToOne(mappedBy: 'user', cascade: ['persist', 'remove'])]
    private ?Profile $profile = null;

    #[ORM\Column(type: "boolean")]
    private bool $isActive = true;

    // Champ utilisé seulement pour le formulaire, pas en base
    private ?string $confirmPassword = null;

    // Relation ManyToMany avec Cours
    #[ORM\ManyToMany(targetEntity: Cours::class, inversedBy: 'users')]
    #[ORM\JoinTable(name: 'user_cours')]
    private Collection $cours;

    // Relation OneToMany avec Testimonial
    #[ORM\OneToMany(targetEntity: Testimonial::class, mappedBy: 'user', cascade: ['persist', 'remove'])]
    private Collection $testimonials;

    // Relation OneToMany avec InterviewSession (AJOUT)


    public function __construct()
    {
        $this->roles = ['ROLE_USER'];
        $this->isActive = true;
        $this->cours = new ArrayCollection();
        $this->testimonials = new ArrayCollection();
        $this->interviewSessions = new ArrayCollection(); // AJOUT
    }

    // ----- GETTERS & SETTERS -----

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;
        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;
        return $this;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';
        return array_unique($roles);
    }

    public function setRoles(array $roles): static
    {
        $this->roles = $roles;
        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }

    public function eraseCredentials(): void
    {
        $this->confirmPassword = null;
    }

    public function getConfirmPassword(): ?string
    {
        return $this->confirmPassword;
    }

    public function setConfirmPassword(?string $confirmPassword): static
    {
        $this->confirmPassword = $confirmPassword;
        return $this;
    }

    public function getProfile(): ?Profile
    {
        return $this->profile;
    }

    public function setProfile(Profile $profile): static
    {
        // set the owning side of the relation if necessary
        if ($profile->getUser() !== $this) {
            $profile->setUser($this);
        }

        $this->profile = $profile;
        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;
        return $this;
    }

    // Alias pour compatibilité avec Twig
    public function getIsActive(): bool
    {
        return $this->isActive;
    }

    // ----- RELATION AVEC COURS -----

    /**
     * @return Collection<int, Cours>
     */
    public function getCours(): Collection
    {
        return $this->cours;
    }

    public function addCour(Cours $cour): static
    {
        if (!$this->cours->contains($cour)) {
            $this->cours->add($cour);
            $cour->addUser($this);
        }

        return $this;
    }

    public function removeCour(Cours $cour): static
    {
        if ($this->cours->removeElement($cour)) {
            $cour->removeUser($this);
        }

        return $this;
    }

    // ----- RELATION AVEC TESTIMONIAL -----

    /**
     * @return Collection<int, Testimonial>
     */
    public function getTestimonials(): Collection
    {
        return $this->testimonials;
    }

    public function addTestimonial(Testimonial $testimonial): static
    {
        if (!$this->testimonials->contains($testimonial)) {
            $this->testimonials->add($testimonial);
            $testimonial->setUser($this);
        }

        return $this;
    }

    public function removeTestimonial(Testimonial $testimonial): static
    {
        if ($this->testimonials->removeElement($testimonial)) {
            if ($testimonial->getUser() === $this) {
                $testimonial->setUser(null);
            }
        }

        return $this;
    }

    // ----- RELATION AVEC INTERVIEWSESSION (AJOUT) -----





    // ----- MÉTHODES UTILITAIRES -----

    /**
     * Vérifie si l'utilisateur a accès à un cours spécifique
     */
    public function hasAccessToCours(Cours $cours): bool
    {
        return $this->cours->contains($cours);
    }

    /**
     * Récupère le dernier témoignage de l'utilisateur
     */
    public function getLatestTestimonial(): ?Testimonial
    {
        if ($this->testimonials->isEmpty()) {
            return null;
        }

        $latest = null;
        foreach ($this->testimonials as $testimonial) {
            if ($latest === null || $testimonial->getCreatedAt() > $latest->getCreatedAt()) {
                $latest = $testimonial;
            }
        }

        return $latest;
    }

    /**
     * Récupère la dernière session d'interview de l'utilisateur
     */
    public function getLatestInterviewSession(): ?InterviewSession
    {
        if ($this->interviewSessions->isEmpty()) {
            return null;
        }

        $latest = null;
        foreach ($this->interviewSessions as $session) {
            if ($latest === null || $session->getCreatedAt() > $latest->getCreatedAt()) {
                $latest = $session;
            }
        }

        return $latest;
    }

    /**
     * Calcule le score moyen des interviews de l'utilisateur
     */
    public function getAverageInterviewScore(): ?float
    {
        if ($this->interviewSessions->isEmpty()) {
            return null;
        }

        $totalScore = 0;
        $sessionsWithScore = 0;

        foreach ($this->interviewSessions as $session) {
            $score = $session->getFinalScore();
            if ($score !== null) {
                $totalScore += $score;
                $sessionsWithScore++;
            }
        }

        return $sessionsWithScore > 0 ? $totalScore / $sessionsWithScore : null;
    }

    /**
     * Vérifie si l'utilisateur a un rôle spécifique
     */
    public function hasRole(string $role): bool
    {
        return in_array($role, $this->getRoles(), true);
    }

    /**
     * Récupère le nombre de cours auxquels l'utilisateur est inscrit
     */
    public function getCoursesCount(): int
    {
        return $this->cours->count();
    }

    /**
     * Récupère le nombre de témoignages de l'utilisateur
     */
    public function getTestimonialsCount(): int
    {
        return $this->testimonials->count();
    }

    /**
     * Récupère le nombre de sessions d'interview de l'utilisateur
     */
    public function getInterviewSessionsCount(): int
    {
        return $this->interviewSessions->count();
    }
}