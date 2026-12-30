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

    /**
     * Affiche un profil et les coeurs échangés avec le profil courant.
     */
    #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }
        $moi = $this->profilCourant($request, $repo);
        // Sans profil choisi, il n'y a ni coeur envoyé ni coeur reçu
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
            // Il y a match quand le coeur existe dans les deux sens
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

    /**
     * Propose les profils auxquels le profil courant n'a pas encore envoyé de coeur,
     * avec des filtres facultatifs sur la ville et l'âge.
     */
    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(Request $request, ProfilRepository $repo, CoeurRepository $coeurRepo): Response
    {
        $p = $this->profilCourant($request, $repo);
        if (!$p) {
            $this->addFlash('error', 'Choisissez d\'abord un profil.');

            return $this->redirectToRoute('demo_connexion');
        }
        $ville = trim($request->query->get('ville', ''));
        $ageMin = trim($request->query->get('ageMin', ''));
        $ageMax = trim($request->query->get('ageMax', ''));
        // Un âge vide ou qui n'est pas un nombre entier est ignoré (null = pas de filtre)
        $min = ctype_digit($ageMin) ? (int) $ageMin : null;
        $max = ctype_digit($ageMax) ? (int) $ageMax : null;
        $profils = [];
        $erreur = null;
        if (($min !== null && ($min < 18 || $min > 99)) || ($max !== null && ($max < 18 || $max > 99))) {
            $erreur = 'Les âges doivent être compris entre 18 et 99 ans.';
        } elseif ($min !== null && $max !== null && $min > $max) {
            $erreur = 'L\'âge minimum ne peut pas dépasser l\'âge maximum.';
        } else {
            // On exclut son propre profil et ceux qui ont déjà reçu un coeur de sa part
            $exclus = [$p->getId()];
            foreach ($coeurRepo->findBy(['emetteur' => $p]) as $coeur) {
                $exclus[] = $coeur->getDestinataire()->getId();
            }
            $profils = $repo->decouvrir($exclus, $ville, $min, $max);
        }
        return $this->render('profil/decouvrir.html.twig', [
            'profils' => $profils,
            'erreur' => $erreur,
            // On renvoie les critères pour garder le formulaire rempli
            'criteres' => [
                'ville' => $ville,
                'ageMin' => $ageMin,
                'ageMax' => $ageMax,
            ],
        ]);
    }

    /**
     * Renvoie le profil choisi dans la session, ou null si aucun profil n'est choisi
     * ou si le profil a été supprimé ou désactivé entre-temps.
     */
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
    $id = $request->getSession()->get('profil_id');
    $profil = $id ? $repo->find($id) : null;
    return ($profil && $profil->isActif()) ? $profil : null;
    }

}