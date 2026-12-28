<?php

namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SujetController extends AbstractController
{
    #[Route('/sujets', name: 'sujet_index')]
    public function index(Request $request, TuteurProvider $tuteurProvider): Response
    {
        $sujets = [];
        $entreprises = [];

        foreach ($tuteurProvider->findAll() as $tuteur) {
            $entreprises[] = $tuteur['entreprise'];

            foreach ($tuteur['etudiants'] as $etudiant) {
                $sujets[] = [
                    'sujet' => $etudiant['sujet'],
                    'etudiant' => $etudiant['prenom'] . ' ' . $etudiant['nom'],
                    'tuteur' => $tuteur['prenom'] . ' ' . $tuteur['nom'],
                    'entreprise' => $tuteur['entreprise'],
                    'tuteur_id' => $tuteur['id'],
                ];
            }
        }

        $entreprises = array_values(array_unique($entreprises));
        $entrepriseSelectionnee = $request->query->get('entreprise', '');
        if (!is_string($entrepriseSelectionnee) || !in_array($entrepriseSelectionnee, $entreprises, true)) {
            $entrepriseSelectionnee = '';
        }

        if ($entrepriseSelectionnee !== '') {
            $sujets = array_values(array_filter(
                $sujets,
                static fn (array $sujet): bool => $sujet['entreprise'] === $entrepriseSelectionnee,
            ));
        }

        return $this->render('sujet/index.html.twig', [
            'sujets' => $sujets,
            'entreprises' => $entreprises,
            'entrepriseSelectionnee' => $entrepriseSelectionnee,
        ]);
    }
}
