<?php
// src/Controller/MainController.php
namespace App\Controller;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request; 
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
class MainController extends AbstractController
{
    #[Route('/index')]
    public function index(): Response
    {
    return new Response(
    '<html><body>Votre première page</body></html>'
    );
    }

    #[Route('/bonjour/{nom}', name: 'bonjour', defaults: ['nom' => 'Inconnu'])]
    public function indexbis(string $nom): Response
    {
    return $this->render('main/bonjour.html.twig', [
    'nom' => $nom,
    ]);
    }


    public function indexter(int $nb): Response
    {
        
    $request = Request::createFromGlobals();
    return new Response(
    "<html><body>Calcul : $nb</body></html>"
    );
    }
}