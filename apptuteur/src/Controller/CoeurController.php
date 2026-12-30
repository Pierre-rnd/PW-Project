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
    /**
     * Envoie un coeur du profil courant vers le profil {id}.
     * En POST car l'action modifie la base de données.
     */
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

        // On ne peut pas s'envoyer un coeur à soi-même
        if ($cible->getId() === $moi->getId()) {
            $this->addFlash('error', 'Vous ne pouvez pas vous envoyer un coeur.');

            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        // Un seul coeur possible vers le même profil
        if ($coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $cible])) {
            $this->addFlash('error', 'Vous avez déjà envoyé un coeur à ' . $cible->getPseudo() . '.');

            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        // La date d'envoi est remplie par le constructeur de Coeur
        $coeur = new Coeur();
        $coeur->setEmetteur($moi);
        $coeur->setDestinataire($cible);
        $em->persist($coeur);
        $em->flush();

        // Si l'autre profil nous a déjà envoyé un coeur, c'est un match
        if ($coeurRepo->findOneBy(['emetteur' => $cible, 'destinataire' => $moi])) {
            $this->addFlash('success', 'C\'est un match avec ' . $cible->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Coeur envoyé à ' . $cible->getPseudo() . '.');
        }

        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    /**
     * Affiche les matchs, les coeurs envoyés et les coeurs reçus du profil courant.
     */
    #[Route('/mes-coeurs', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        $p = $this->profilCourant($request, $profilRepo);
        if (!$p) {
            $this->addFlash('error', 'Choisissez d\'abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }
        return $this->render('coeur/mes_coeurs.html.twig', [
            'matchs' => $coeurRepo->findMatchs($p),
            'envoyes' => $coeurRepo->findBy(['emetteur' => $p], ['dateEnvoi' => 'DESC']),
            'recus' => $coeurRepo->findBy(['destinataire' => $p], ['dateEnvoi' => 'DESC']),
        ]);
    }

    /**
     * Retire un coeur envoyé. Ici {id} est l'id du coeur, pas celui du profil.
     */
    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(
        int $id,
        Request $request,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('coeur_retirer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }
        $coeur = $coeurRepo->find($id);
        if (!$coeur) {
            throw $this->createNotFoundException('Coeur introuvable');
        }
        $p = $this->profilCourant($request, $profilRepo);
        // Seul l'émetteur peut retirer son coeur : cacher le bouton ne suffit pas,
        // car on peut envoyer la requête avec un autre id
        if (!$p || $coeur->getEmetteur()->getId() !== $p->getId()) {
            throw $this->createAccessDeniedException('Ce coeur ne vous appartient pas');
        }
        $em->remove($coeur);
        $em->flush();
        $this->addFlash('success', 'Coeur retiré.');
        return $this->redirectToRoute('coeur_mes_coeurs');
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