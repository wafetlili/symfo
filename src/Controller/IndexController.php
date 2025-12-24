<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\TestimonialRepository;
use App\Entity\Testimonial;
use Doctrine\ORM\EntityManagerInterface;

final class IndexController extends AbstractController
{
    #[Route('/', name: 'app_index')]
    public function index(Request $request, EntityManagerInterface $em, TestimonialRepository $repo): Response
    {
        // Traitement du formulaire simple
        if ($request->isMethod('POST')) {
            $rating = (int) $request->request->get('rating');
            $message = trim($request->request->get('message'));

            if ($rating >= 1 && $rating <= 5 && !empty($message)) {
                $testimonial = new Testimonial();
                $testimonial->setRating($rating);
                $testimonial->setMessage($message);
                $em->persist($testimonial);
                $em->flush();

                $this->addFlash('success', 'Thank you! Your testimonial has been submitted.');
                return $this->redirectToRoute('app_index');
            } else {
                $this->addFlash('error', 'Please provide a valid rating (1-5) and message.');
            }
        }

        // Récupération des témoignages depuis la base de données
        $testimonials = $repo->findBy([], ['createdAt' => 'DESC']);

        // Envoi à la vue Twig
        return $this->render('index/index.html.twig', [
            'testimonials' => $testimonials,
        ]);
    }

    #[Route('/about', name: 'app_about')]
    public function about(): Response
    {
        return $this->render('index/about.html.twig');
    }
}
