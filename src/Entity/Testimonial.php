<?php

namespace App\Entity;

use App\Repository\TestimonialRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TestimonialRepository::class)]
class Testimonial
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'integer')]
    private int $generalContentRating;

    #[ORM\Column(type: 'integer')]
    private int $pedagogyRating;

    #[ORM\Column(type: 'integer')]
    private int $uxRating;

    #[ORM\Column(type: 'integer')]
    private int $supportRating;

    #[ORM\Column(type: 'text')]
    private string $message;

    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt;

    // RELATION : ManyToOne avec User
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'testimonials')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    // Ajout de la relation avec Cours (optionnel, si tu veux lier un témoignage à un cours spécifique)
    #[ORM\ManyToOne(targetEntity: Cours::class, inversedBy: 'testimonials')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Cours $cours = null;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $isApproved = false;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGeneralContentRating(): int
    {
        return $this->generalContentRating;
    }

    public function setGeneralContentRating(int $rating): self
    {
        $this->generalContentRating = $rating;
        return $this;
    }

    public function getPedagogyRating(): int
    {
        return $this->pedagogyRating;
    }

    public function setPedagogyRating(int $rating): self
    {
        $this->pedagogyRating = $rating;
        return $this;
    }

    public function getUxRating(): int
    {
        return $this->uxRating;
    }

    public function setUxRating(int $rating): self
    {
        $this->uxRating = $rating;
        return $this;
    }

    public function getSupportRating(): int
    {
        return $this->supportRating;
    }

    public function setSupportRating(int $rating): self
    {
        $this->supportRating = $rating;
        return $this;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;
        return $this;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getCours(): ?Cours
    {
        return $this->cours;
    }

    public function setCours(?Cours $cours): self
    {
        $this->cours = $cours;
        return $this;
    }

    public function isApproved(): bool
    {
        return $this->isApproved;
    }

    public function setIsApproved(bool $isApproved): self
    {
        $this->isApproved = $isApproved;
        return $this;
    }

    // Calcul de la note moyenne
    public function getAverageRating(): float
    {
        return ($this->generalContentRating + $this->pedagogyRating + $this->uxRating + $this->supportRating) / 4;
    }

    // Format de la note moyenne pour l'affichage
    public function getAverageRatingFormatted(): string
    {
        return number_format($this->getAverageRating(), 1);
    }

    // Obtenir la note globale sur 5 étoiles
    public function getStarRating(): float
    {
        // Convertit la note sur 10 en note sur 5
        return ($this->getAverageRating() / 2);
    }

    // Obtenir le nom d'affichage de l'utilisateur
    public function getAuthorName(): string
    {
        if ($this->user) {
            return $this->user->getUsername() ?? $this->user->getEmail();
        }
        return 'Utilisateur anonyme';
    }

    // Obtenir l'email de l'auteur (pour l'administration)
    public function getAuthorEmail(): ?string
    {
        return $this->user?->getEmail();
    }

    // Vérifier si le témoignage est récent (moins de 30 jours)
    public function isRecent(): bool
    {
        $now = new \DateTimeImmutable();
        $interval = $now->diff($this->createdAt);
        return $interval->days < 30;
    }

    // Obtenir la date formatée
    public function getCreatedAtFormatted(string $format = 'd/m/Y'): string
    {
        return $this->createdAt->format($format);
    }

    // Méthode pour obtenir le niveau de satisfaction
    public function getSatisfactionLevel(): string
    {
        $average = $this->getAverageRating();

        if ($average >= 9) {
            return 'Excellent';
        } elseif ($average >= 7) {
            return 'Très bon';
        } elseif ($average >= 5) {
            return 'Bon';
        } else {
            return 'Moyen';
        }
    }

    // Obtenir les étoiles HTML pour l'affichage
    public function getStarsHtml(): string
    {
        $stars = round($this->getStarRating() * 2) / 2; // Arrondi à 0.5 près
        $html = '';

        $fullStars = floor($stars);
        $halfStar = ($stars - $fullStars) >= 0.5;
        $emptyStars = 5 - $fullStars - ($halfStar ? 1 : 0);

        // Étoiles pleines
        for ($i = 0; $i < $fullStars; $i++) {
            $html .= '<i class="fas fa-star text-warning"></i> ';
        }

        // Demi-étoile
        if ($halfStar) {
            $html .= '<i class="fas fa-star-half-alt text-warning"></i> ';
        }

        // Étoiles vides
        for ($i = 0; $i < $emptyStars; $i++) {
            $html .= '<i class="far fa-star text-warning"></i> ';
        }

        return $html;
    }

    // Méthode __toString pour l'affichage
    public function __toString(): string
    {
        return sprintf(
            'Témoignage de %s - Note: %.1f/10',
            $this->getAuthorName(),
            $this->getAverageRating()
        );
    }
}