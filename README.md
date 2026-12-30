# Affinités

Petit site de rencontres fait avec Symfony 6.4, Doctrine et Twig, à la suite des TP de programmation web.

## Lancer le projet

Depuis le dossier qui contient `docker-compose.yml` :

```bash
docker compose up -d --build
docker exec -it symfony_app bash
cd apptuteur
composer install
php bin/console doctrine:migrations:migrate
php bin/console app:charger-profils
```

- Le site : http://localhost:8000/profils
- phpMyAdmin : http://localhost:8081

Pour voir un match : choisir Lune29, envoyer un coeur à Pixel35, changer de profil pour Pixel35, puis envoyer un coeur à Lune29.

## Choix

- **Connexion** : elle est simulée, sans mot de passe. Seuls l'identifiant et le pseudo sont gardés en session, et le profil est relu en base à chaque requête.
- **Coeurs en double** : ils sont refusés dans le contrôleur, pour afficher un message clair, et par une contrainte unique en base.
- **Suppression d'un profil** : ses coeurs sont supprimés avec lui (`onDelete: CASCADE`).
- **Découvrir** : les âges doivent être compris entre 18 et 99 ans. Un âge qui n'est pas un nombre est ignoré.
- **Formulaire de profil** : la date de naissance est vérifiée et les mineurs sont refusés.
- **Menu** : « Découvrir » et « Mes coeurs » apparaissent seulement quand un profil est choisi.

## Routes

```
 ----------------------- ---------- -------- ------ --------------------------
  Name                    Method     Scheme   Host   Path
 ----------------------- ---------- -------- ------ --------------------------
  _preview_error          ANY        ANY      ANY    /_error/{code}.{_format}
  coeur_envoyer           POST       ANY      ANY    /profils/{id}/coeur
  coeur_mes_coeurs        GET        ANY      ANY    /mes-coeurs
  coeur_retirer           POST       ANY      ANY    /coeurs/{id}/retirer
  app_form_rechercher     GET        ANY      ANY    /search_tuteur
  app_form_rechercher_1   GET        ANY      ANY    /tuteur/search_tuteur
  app_form_verify         POST       ANY      ANY    /search_tuteur
  app_form_verify_1       POST       ANY      ANY    /tuteur/search_tuteur
  tuteur_nouveau          GET        ANY      ANY    /tuteur/nouveau
  tuteur_enregistrer      POST       ANY      ANY    /tuteur/enregistrer
  app_main_index          ANY        ANY      ANY    /index
  bonjour                 ANY        ANY      ANY    /bonjour/{nom}
  profil_index            GET        ANY      ANY    /profils
  profil_show             GET        ANY      ANY    /profils/{id}
  profil_decouvrir        GET        ANY      ANY    /decouvrir
  profil_nouveau          GET|POST   ANY      ANY    /profils/nouveau
  profil_modifier         GET|POST   ANY      ANY    /profils/{id}/modifier
  demo_connexion          GET        ANY      ANY    /demo/connexion
  demo_choisir            POST       ANY      ANY    /demo/connexion/{id}
  demo_deconnexion        POST       ANY      ANY    /demo/deconnexion
  stats_index             GET        ANY      ANY    /statistiques
  sujet_index             ANY        ANY      ANY    /sujets
  tuteur_show             ANY        ANY      ANY    /tuteurs/{id}
  tuteur_index            ANY        ANY      ANY    /tuteurs
  calcul                  ANY        ANY      ANY    /calcul/{nb}
 ----------------------- ---------- -------- ------ --------------------------
```
