<?php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request; 
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\TuteurProvider;

class TuteurController extends AbstractController
{   
#[Route('/tuteurs/{id}', name: 'tuteur_show')]
public function show(int $id, TuteurProvider $tuteurProvider): Response
{
    $tuteur = $tuteurProvider->find($id);
    if ($tuteur === null) {
        throw $this->createNotFoundException('Tuteur introuvable');
    }

    return $this->render('tuteur/show.html.twig', [
        'tuteur' => $tuteur,
    ]);
}

#[Route('/tuteurs', name: 'tuteur_index')]
public function index(Request $request, TuteurProvider $tuteurProvider): Response
{
    $tuteurs = $tuteurProvider->findAll();
    $vue = $request->query->get('vue', 'table');
    if (!in_array($vue, ['table', 'cartes'], true)) {
        $vue = 'table';
    }

    $colonnesAutorisees = ['nom', 'entreprise', 'etudiants'];
    $sort = $request->query->get('sort', 'nom');
    if (!in_array($sort, $colonnesAutorisees, true)) {
        $sort = 'nom';
    }
    $dir = $request->query->get('dir', 'asc');
    if (!in_array($dir, ['asc', 'desc'], true)) {
        $dir = 'asc';
    }
    usort($tuteurs, function ($a, $b) use ($sort, $dir) {
        if ($sort === 'etudiants') {
            $valeurA = count($a['etudiants']);
            $valeurB = count($b['etudiants']);
        } else {
            $valeurA = $a[$sort];
            $valeurB = $b[$sort];

            $valeurA = strtolower($valeurA);
            $valeurB = strtolower($valeurB);
        }

        $comparaison = $valeurA <=> $valeurB;

        return $dir === 'asc' ? $comparaison : -$comparaison;
    });
    return $this->render('tuteur/index.html.twig', [
        'tuteurs' => $tuteurs,
        'sort' => $sort,
        'dir' => $dir,
        'vue' => $vue,
    ]);
}

}