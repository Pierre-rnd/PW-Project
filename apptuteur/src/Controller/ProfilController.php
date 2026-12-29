<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\CoeurRepository;

class ProfilController extends AbstractController
{
    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response
    {
        $ville = $request->query->get('ville', '');
        $ville = is_string($ville) ? trim($ville) : '';
        $pseudo = $request->query->get('pseudo', '');
        $pseudo = is_string($pseudo) ? trim($pseudo) : '';

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'criteres' => [
                'ville' => $ville,
                'pseudo' => $pseudo,
            ],
        ]);
    }

    #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }
        $moi = $this->profilCourant($request, $repo);
        $envoye = false;
        $recu = false;
        if ($moi) {
            $envoye = $coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $profil]) !== null;
            $recu = $coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $moi]) !== null;
        }
        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
            'moi' => $moi,
            'envoye' => $envoye,
            'recu' => $recu,
            'match' => $envoye && $recu,
        ]);
    }
    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET','POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
             if (!$this->isCsrfTokenValid(
                'profil_nouveau',
                $request->request->get('_token')
            )) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }
            $pseudo = $request->request->get('pseudo');
            $dateNaissance = $request->request->get('dateNaissance');
            $ville = $request->request->get('ville');
            $description = $request->request->get('description');

            if ($repo->findOneBy(['pseudo' => $pseudo])) {
                return new Response('Le pseudo existe déjà.', 400);
            }

            $profil = new Profil();
            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($dateNaissance));
            $profil->setVille($ville);
            $profil->setDescription($description);
            $profil->setDateInscription(new \DateTimeImmutable());
            $profil->setActif(true);

            $em->persist($profil);
            $em->flush();

            return new Response('Profil créé avec succès.', 201);
        }
        else {
            return $this->render('profil/formulaire.html.twig', [
                'titre' => 'Nouveau profil',
                'valeurs' => [],
                'erreurs' => [],
                'action' => 'profil_nouveau',
                'parametres' => [],
                'token_id' => 'profil_nouveau',
            ]);
        }
    }
    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET','POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $profil = $repo->find($id);
        if (!($profil instanceof Profil)) {
            throw $this->createNotFoundException();
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid(
                'profil_modifier',
                $request->request->get('_token')
            )) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }
            $pseudo = $request->request->get('pseudo');
            $dateNaissance = $request->request->get('dateNaissance');
            $ville = $request->request->get('ville');
            $description = $request->request->get('description');

            if ($repo->findOneBy(['pseudo' => $pseudo]) && $pseudo !== $profil->getPseudo()) {
                return new Response('Le pseudo existe déjà.', 400);
            }

            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($dateNaissance));
            $profil->setVille($ville);
            $profil->setDescription($description);

            $em->flush();

            return new Response('Profil modifié avec succès.', 200);
        } else {
            return $this->render('profil/formulaire.html.twig', [
                'titre' => 'Modifier profil',
                'valeurs' => [
                    'pseudo' => $profil->getPseudo(),
                    'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'),
                    'ville' => $profil->getVille(),
                    'description' => $profil->getDescription(),
                ],
                'erreurs' => [],
                'action' => 'profil_modifier',
                'parametres' => ['id' => $id],
                'token_id' => 'profil_modifier',
            ]);
        }
    }
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
    $id = $request->getSession()->get('profil_id');
    $profil = $id ? $repo->find($id) : null;
    return ($profil && $profil->isActif()) ? $profil : null;
    }

}