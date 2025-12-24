<?php

namespace App\Controller;

use App\Entity\Testimonial;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class FeedbackController extends AbstractController
{
    #[Route('/detailed-feedback', name: 'app_detailed_feedback', methods: ['GET'])]
    public function detailedFeedback(): Response
    {
        // Affiche le formulaire de feedback
        return $this->render('index/detailed_feedback.html.twig');
    }

    #[Route('/detailed-feedback', name: 'app_detailed_feedback_submit', methods: ['POST'])]
    public function submitDetailedFeedback(Request $request, EntityManagerInterface $em): Response
    {
        // Création d'un nouvel avis
        $testimonial = new Testimonial();
        $testimonial->setGeneralContentRating((int) $request->request->get('general_content_rating', 0));
        $testimonial->setPedagogyRating((int) $request->request->get('pedagogy_rating', 0));
        $testimonial->setUxRating((int) $request->request->get('ux_rating', 0));
        $testimonial->setSupportRating((int) $request->request->get('support_rating', 0));
        $testimonial->setMessage(strip_tags($request->request->get('detailed_message', '')));

        // Persistance en base de données
        $em->persist($testimonial);
        $em->flush();

        // Message flash de succès
        $this->addFlash('success', 'Votre feedback a été enregistré avec succès !');

        // Redirection vers la page de statistiques
        return $this->redirectToRoute('app_index');
    }

    #[Route('/feedback-stats', name: 'app_stats', methods: ['GET'])]
    public function showStats(EntityManagerInterface $em): Response
    {
        $repo = $em->getRepository(Testimonial::class);
        $allTestimonials = $repo->findAll();
        $totalReviews = count($allTestimonials);

        $stats = [
            'general_content_rating' => 0,
            'pedagogy_rating' => 0,
            'ux_rating' => 0,
            'support_rating' => 0,
            'total_reviews' => $totalReviews,
        ];

        if ($totalReviews > 0) {
            $sumGeneral = 0;
            $sumPedagogy = 0;
            $sumUx = 0;
            $sumSupport = 0;

            foreach ($allTestimonials as $t) {
                $sumGeneral += $t->getGeneralContentRating();
                $sumPedagogy += $t->getPedagogyRating();
                $sumUx += $t->getUxRating();
                $sumSupport += $t->getSupportRating();
            }

            $stats['general_content_rating'] = $sumGeneral / $totalReviews;
            $stats['pedagogy_rating'] = $sumPedagogy / $totalReviews;
            $stats['ux_rating'] = $sumUx / $totalReviews;
            $stats['support_rating'] = $sumSupport / $totalReviews;
        }

        // Affiche le template des stats
        return $this->render('index/feedback_stats.html.twig', [
            'stats' => $stats,
        ]);
    }
}
