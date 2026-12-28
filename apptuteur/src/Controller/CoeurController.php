<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CoeurController extends AbstractController
{
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(
        int $id,
        Request $request,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $this->profilCourant($request, $profilRepo);
        if (!$moi) {
            $this->addFlash('error', 'Choisissez d\'abord un profil.');

            return $this->redirectToRoute('demo_connexion');
        }

        $cible = $profilRepo->find($id);
        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        if ($cible->getId() === $moi->getId()) {
            $this->addFlash('error', 'Vous ne pouvez pas vous envoyer un coeur.');

            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        if ($coeurRepo->findOneBy(['emmetteur' => $moi, 'destinataire' => $cible])) {
            $this->addFlash('error', 'Vous avez déjà envoyé un coeur à ' . $cible->getPseudo() . '.');

            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        $coeur = new Coeur();
        $coeur->setEmmetteur($moi);
        $coeur->setDestinataire($cible);
        $em->persist($coeur);
        $em->flush();

        if ($coeurRepo->findOneBy(['emmetteur' => $cible, 'destinataire' => $moi])) {
            $this->addFlash('success', 'C\'est un match avec ' . $cible->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Coeur envoyé à ' . $cible->getPseudo() . '.');
        }

        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }
}