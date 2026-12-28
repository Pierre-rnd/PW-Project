<?php
// src/Controller/FormController.php
namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FormController extends AbstractController
{
    private const CIVILITES = [
        'M' => 'M.',
        'Mme' => 'Mme',
    ];

    private const SECTEURS = [
        'Banque' => 'Banque',
        'Industrie' => 'Industrie',
        'Santé' => 'Santé',
        'Services Numériques' => 'Services Numériques',
        'Administration' => 'Administration',
    ];

    public const COMPETENCES = [
        'web' => 'Développement web',
        'java' => 'Java',
        'devops' => 'DevOps',
        'cyber' => 'Cybersécurité',
        'data' => 'Data / IA',
    ];

    private const LANGUES = [
        'français' => 'Français',
        'anglais' => 'Anglais',
        'allemand' => 'Allemand',
        'espagnol' => 'Espagnol',
        'breton' => 'Breton',
    ];

    private const LANGUES_RECHERCHE = [
        'fr' => 'Français',
        'en' => 'Anglais',
        'br' => 'Breton',
    ];

    #[Route('/search_tuteur', methods: ['GET'])]
    #[Route('/tuteur/search_tuteur', methods: ['GET'])]
    public function rechercher(): Response
    {
        return new Response($this->formulaireRecherche() . '</body></html>');
    }

    #[Route('/search_tuteur', methods: ['POST'])]
    #[Route('/tuteur/search_tuteur', methods: ['POST'])]
    public function verify(Request $request): Response
    {
        $criteres = $request->request->all();
        $nomRecherche = $criteres['nom'] ?? '';
        $nomRecherche = is_string($nomRecherche) ? trim($nomRecherche) : '';
        $competencesRecherche = $criteres['competences'] ?? [];
        $competencesRecherche = is_array($competencesRecherche)
            ? array_values(array_filter($competencesRecherche, static fn ($code) => is_string($code) && array_key_exists($code, self::COMPETENCES)))
            : [];
        $languesRecherche = $criteres['langues'] ?? [];
        $languesRecherche = is_array($languesRecherche)
            ? array_values(array_filter($languesRecherche, static fn ($code) => is_string($code) && array_key_exists($code, self::LANGUES_RECHERCHE)))
            : [];

        $tuteurs = [
            ['nom' => 'Johnson', 'prenom' => 'Paul', 'competences' => ['java', 'devops'], 'langues' => ['fr', 'en']],
            ['nom' => 'Walberg', 'prenom' => 'Mark', 'competences' => ['web', 'cyber'], 'langues' => ['en']],
            ['nom' => 'Le Gall', 'prenom' => 'Maëlle', 'competences' => ['data', 'java', 'cyber'], 'langues' => ['fr', 'br', 'en']],
        ];

        $correspondances = [];
        foreach ($tuteurs as $tuteur) {
            if ($nomRecherche !== '' && stripos($tuteur['nom'], $nomRecherche) === false) {
                continue;
            }
            if (array_diff($competencesRecherche, $tuteur['competences']) !== []) {
                continue;
            }
            if ($languesRecherche !== [] && array_intersect($languesRecherche, $tuteur['langues']) === []) {
                continue;
            }
            $correspondances[] = $tuteur;
        }

        $resultats = '';
        foreach ($correspondances as $tuteur) {
            $competencesLibelle = [];
            foreach ($tuteur['competences'] as $competence) {
                $competencesLibelle[] = self::COMPETENCES[$competence];
            }
            $languesLibelle = [];
            foreach ($tuteur['langues'] as $langue) {
                $languesLibelle[] = self::LANGUES_RECHERCHE[$langue];
            }
            $resultats .= '<tr><td>' . htmlspecialchars($tuteur['nom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</td><td>' . htmlspecialchars($tuteur['prenom'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</td><td>' . htmlspecialchars(implode(', ', $competencesLibelle), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '</td><td>' . htmlspecialchars(implode(', ', $languesLibelle), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</td></tr>';
        }
        $contenuResultats = $correspondances === []
            ? '<p>Aucun tuteur ne correspond aux critères renseignés.</p>'
            : '<table class="resultats"><thead><tr><th>Nom</th><th>Prénom</th><th>Compétences</th><th>Langues</th></tr></thead><tbody>'
                . $resultats . '</tbody></table>';

        return new Response(
            $this->formulaireRecherche([
                'nom' => $nomRecherche,
                'competences' => $competencesRecherche,
                'langues' => $languesRecherche,
            ]) . '<h2>Résultats</h2>' . $contenuResultats . '</body></html>'
        );
    }

    #[Route('/tuteur/nouveau', name: 'tuteur_nouveau', methods: ['GET'])]
    public function nouveau(): Response
    {
        return $this->renderFormulaire();
    }

    #[Route('/tuteur/enregistrer', name: 'tuteur_enregistrer', methods: ['POST'])]
    public function enregistrer(Request $request): Response
    {
        $valeurs = $request->request->all();
        $nom = is_string($valeurs['nom'] ?? null) ? $valeurs['nom'] : '';
        $prenom = is_string($valeurs['prenom'] ?? null) ? $valeurs['prenom'] : '';
        $email = is_string($valeurs['email'] ?? null) ? $valeurs['email'] : '';
        $civilite = is_string($valeurs['civilite'] ?? null) ? $valeurs['civilite'] : '';
        $secteur = is_string($valeurs['secteur'] ?? null) ? $valeurs['secteur'] : '';
        $nombreMaxStagiaires = is_string($valeurs['nombre_max_stagiaires'] ?? null)
            ? $valeurs['nombre_max_stagiaires']
            : '';
        $competences = $valeurs['competences'] ?? [];
        $erreurs = [];

        if (trim($nom) === '' || trim($prenom) === '') {
            $erreurs[] = 'Le nom et le prénom ne doivent pas être vides.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'L’adresse email n’est pas valide.';
        }
        if (!array_key_exists($civilite, self::CIVILITES)) {
            $erreurs[] = 'La civilité sélectionnée n’est pas autorisée.';
        }
        if (!array_key_exists($secteur, self::SECTEURS)) {
            $erreurs[] = 'Le secteur sélectionné n’est pas autorisé.';
        }
        if (!is_array($competences) || $competences === []) {
            $erreurs[] = 'Sélectionnez au moins une compétence.';
            $competences = is_array($competences) ? $competences : [];
        }
        foreach ($competences as $competence) {
            if (!is_string($competence) || !array_key_exists($competence, self::COMPETENCES)) {
                $erreurs[] = 'Une ou plusieurs compétences reçues ne sont pas autorisées.';
                break;
            }
        }

        $nombreMaxStagiairesEntier = filter_var($nombreMaxStagiaires, FILTER_VALIDATE_INT);
        if (
            $nombreMaxStagiairesEntier === false
            || $nombreMaxStagiairesEntier < 1
            || $nombreMaxStagiairesEntier > 5
        ) {
            $erreurs[] = 'Le nombre maximum de stagiaires doit être un entier compris entre 1 et 5.';
        }

        if ($erreurs !== []) {
            return $this->renderFormulaire($valeurs, $erreurs, Response::HTTP_BAD_REQUEST);
        }

        $this->addFlash('success', "Le tuteur $prenom $nom a bien été enregistré.");

        return $this->redirectToRoute('tuteur_index');
    }

    private function renderFormulaire(array $valeurs = [], array $erreurs = [], int $status = Response::HTTP_OK): Response
    {
        foreach (['nom', 'prenom', 'email', 'nombre_max_stagiaires', 'disponible_a_partir', 'commentaire'] as $champ) {
            if (!is_string($valeurs[$champ] ?? null)) {
                $valeurs[$champ] = '';
            }
        }
        foreach (['civilite', 'secteur'] as $champ) {
            if (!is_string($valeurs[$champ] ?? null)) {
                $valeurs[$champ] = '';
            }
        }
        foreach (['competences', 'langues'] as $champ) {
            if (!is_array($valeurs[$champ] ?? null)) {
                $valeurs[$champ] = [];
            }
        }

        return $this->render('form/nouveau.html.twig', [
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'civilites' => self::CIVILITES,
            'secteurs' => self::SECTEURS,
            'competences' => self::COMPETENCES,
            'langues' => self::LANGUES,
        ], new Response('', $status));
    }

    private function formulaireRecherche(array $criteres = []): string
    {
        $competencesSelectionnees = is_array($criteres['competences'] ?? null) ? $criteres['competences'] : [];
        $casesCompetences = '';
        foreach (self::COMPETENCES as $code => $libelle) {
            $coche = in_array($code, $competencesSelectionnees, true) ? ' checked' : '';
            $casesCompetences .= '<label><input type="checkbox" name="competences[]" value="'
                . htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' . $coche . '> '
                . htmlspecialchars($libelle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</label><br>';
        }

        $languesSelectionnees = is_array($criteres['langues'] ?? null) ? $criteres['langues'] : [];
        $optionsLangues = '';
        foreach (self::LANGUES_RECHERCHE as $code => $libelle) {
            $selectionne = in_array($code, $languesSelectionnees, true) ? ' selected' : '';
            $optionsLangues .= '<option value="' . htmlspecialchars($code, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
                . $selectionne . '>' . htmlspecialchars($libelle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</option>';
        }
        $nom = is_string($criteres['nom'] ?? null) ? $criteres['nom'] : '';

        return '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>Rechercher un tuteur</title>'
            . $this->styles() . '</head><body>'
            . '<h1>Rechercher un tuteur</h1><form class="formulaire" action="/search_tuteur" method="post">'
            . '<label for="nom">Nom :</label> <input type="text" id="nom" name="nom" value="'
            . htmlspecialchars($nom, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"><br>'
            . '<fieldset><legend>Compétences</legend>' . $casesCompetences . '</fieldset>'
            . '<label for="langues-recherche">Langues parlées :</label> '
            . '<select id="langues-recherche" name="langues[]" multiple size="3">' . $optionsLangues . '</select><br>'
            . '<button type="submit">Rechercher</button></form>';
    }

    private function styles(): string
    {
        return '<style>
            body { font-family: Arial, sans-serif; max-width: 850px; margin: 2rem auto; padding: 0 1rem; }
            .formulaire { max-width: 600px; }
            .formulaire > label { display: block; margin: 0.7rem 0; }
            input[type="text"], input[type="email"], input[type="number"], input[type="date"], select, textarea {
                box-sizing: border-box; max-width: 100%; padding: 0.35rem; margin: 0.25rem 0;
            }
            fieldset { margin: 1rem 0; }
            .erreurs { color: #a40000; background: #fff0f0; border: 1px solid #d88; padding: 0.5rem 1rem; }
            table.resultats { border-collapse: collapse; width: 100%; margin-top: 1rem; }
            .resultats th, .resultats td { border: 1px solid #bbb; padding: 0.55rem; text-align: left; }
            .resultats th { background: #eee; }
            .resultats tbody tr:nth-child(even) { background: #f7f7f7; }
        </style>';
    }

}
