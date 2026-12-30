<?php

namespace App\Controller;

use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class StatistiqueController extends AbstractController
{
    /**
     * Affiche les statistiques du site. Les calculs sont faits en SQL dans les repositories.
     */
    #[Route('/statistiques', name: 'stats_index', methods: ['GET'])]
    public function index(ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        return $this->render('statistique/index.html.twig', [
            'nombreProfils' => $profilRepo->count(['actif' => true]),
            'nombreCoeurs' => $coeurRepo->count([]),
            'villes' => $profilRepo->compterParVille(),
            'plusAimes' => $coeurRepo->lesPlusAimes(),
        ]);
    }
}