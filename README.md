# Healoo – Cabinet médical

Gestion des rendez-vous, des consultations et de l'accueil des patients par QR code.

🌐 **Site en ligne : [https://healoo.alwaysdata.net](https://healoo.alwaysdata.net/index.php)**

## Informations

- **Projet** : SAÉ BD & Réseau
- **Formation** : L3 Informatique, groupe C2
- **Établissement** : CY Cergy Paris Université
- **Année universitaire** : 2026-2027

## Équipe

- **Membres du groupe** : Ines LAIFAOUI, Tianantenaina RAHARIMANANA, Meriem SIMYA
- **Encadrant** : Marc LEMAIRE

## Sommaire

1. [Présentation](#présentation)
2. [Organisation du dépôt](#organisation-du-dépôt)
3. [Prérequis](#prérequis)
4. [Base de données](#base-de-données)
5. [Serveur applicatif (Java)](#serveur-applicatif-java)
6. [Client du poste d'accueil (Python)](#client-du-poste-daccueil-python)
7. [Protocole CMP](#protocole-cmp)
8. [Site web (PHP)](#site-web-php)
9. [Comptes de démonstration](#comptes-de-démonstration)
10. [Tests rapides avec Netcat](#tests-rapides-avec-netcat)

## Présentation

Le projet comporte trois parties qui partagent la même base de données PostgreSQL :

| Partie | Rôle | Technologie |
|---|---|---|
| Base de données | Patients, praticiens, rendez-vous, consultations, factures, ordonnances | PostgreSQL |
| Réseau | Poste d'accueil : scan du QR code, planning, prise et modification de rendez-vous | Serveur Java (JDBC) + client Python, protocole CMP sur TCP |
| Site web | Espace patient, espace praticien, espace personnel et administration | PHP (PDO) + HTML/CSS |

![Architecture du projet](docs/architecture.png)

- **Partie réseau** : le poste d'accueil (client Python) dialogue avec le serveur applicatif Java grâce à notre protocole **CMP**, sur **TCP, port 5050**. Le serveur Java interroge la base avec **JDBC**.
- **Partie web** : le navigateur dialogue en **HTTPS** avec le site PHP, qui interroge la base avec **PDO**.
- Le serveur Java et le site PHP sont **deux clients de la même base PostgreSQL** (port 5432).

## Organisation du dépôt

```
bd/
  creation_bd.sql          création des tables (CREATE) puis jeu de données (INSERT)
  requetes_select.sql      les 10 requêtes SELECT du rapport
reseau/
  serveur-java/
    ServeurCMP.java        serveur applicatif (un thread par poste d'accueil)
    postgresql-42.7.4.jar  pilote JDBC PostgreSQL
  client-python/
    client.py              client du poste d'accueil (menu en console)
web/
  config.php.sample        modèle de configuration de la connexion à la base
  includes/                en-tête, pied de page et fonctions communes
  assets/                  feuille de style et favicon
  *.php                    pages du site
docs/                      rapport final (PDF), schéma d'architecture, sujet et documents
```

## Prérequis

- PostgreSQL (testé avec la version 18)
- Java 17 ou plus récent (testé avec Java 25)
- Python 3.10 ou plus récent
- PHP 8 avec l'extension `pdo_pgsql`
- Netcat (`ncat`) pour les tests réseau

## Base de données

Sous Windows, ajouter d'abord PostgreSQL au PATH et forcer l'encodage UTF-8 (sinon les accents sont mal enregistrés) :

```powershell
$env:Path += ";C:\Program Files\PostgreSQL\18\bin"
$env:PGCLIENTENCODING = "UTF8"
```

Créer la base et la remplir :

```powershell
psql -U postgres -c "CREATE DATABASE cabinet"
psql -U postgres -d cabinet -f bd\creation_bd.sql
```

Lancer les requêtes du rapport :

```powershell
psql -U postgres -d cabinet -f bd\requetes_select.sql
```

Pour repartir d'une base propre :

```powershell
psql -U postgres -c "DROP DATABASE cabinet WITH (FORCE)" -c "CREATE DATABASE cabinet"
psql -U postgres -d cabinet -f bd\creation_bd.sql
```

## Serveur applicatif (Java)

```powershell
cd reseau\serveur-java
javac -encoding UTF-8 -cp "postgresql-42.7.4.jar" ServeurCMP.java
java "-Dbd.password=MOT_DE_PASSE" "-Dcmp.date=2026-10-22" -cp ".;postgresql-42.7.4.jar" ServeurCMP
```

Sous Linux ou macOS, remplacer `".;postgresql-42.7.4.jar"` par `".:postgresql-42.7.4.jar"`.

Options (facultatives) :

| Option | Rôle | Valeur par défaut |
|---|---|---|
| `-Dcmp.port` | port d'écoute du serveur | `5050` |
| `-Dcmp.max` | nombre maximal de postes connectés en même temps | `50` |
| `-Dcmp.delai` | délai d'inactivité avant déconnexion d'un poste (secondes) | `300` |
| `-Dbd.url` | adresse de la base | `jdbc:postgresql://localhost:5432/cabinet` |
| `-Dbd.user` / `-Dbd.password` | identifiants PostgreSQL | `postgres` / `postgres` |
| `-Dcmp.date` | simule la date du jour (AAAA-MM-JJ) pour utiliser le jeu de données | date du jour |

Le serveur affiche une trace horodatée de chaque connexion, requête reçue (`<-`), réponse envoyée (`->`) et requête rejetée.

## Client du poste d'accueil (Python)

```powershell
cd reseau\client-python
python client.py --id PER009
```

| Option | Rôle | Valeur par défaut |
|---|---|---|
| `--hote` | adresse IP ou nom DNS du serveur | `127.0.0.1` |
| `--port` | port du serveur | `5050` |
| `--id` | identifiant de la réceptionniste (envoyé avec `IDENT`) | demandé au lancement |
| `--delai` | attente maximale d'une réponse du serveur (secondes) | `10` |
| `--trace` | affiche à l'écran les messages envoyés et reçus | désactivé |

Les traces du client sont toujours enregistrées dans le fichier `client_cmp.log`.

Menu du poste d'accueil : scanner le QR code d'un patient, consulter le planning d'un médecin, rechercher un patient, voir les créneaux libres, prendre, modifier ou annuler un rendez-vous.

## Protocole CMP

CMP (Cabinet Médical Protocol) est le protocole que nous avons conçu pour le dialogue entre le poste d'accueil et le serveur applicatif.

- Transport : TCP, port 5050 par défaut, messages texte terminés par un retour à la ligne.
- Requête : `COMMANDE|param1|param2`
- Réponse : `CODE|OK|données` ou `CODE|ERREUR|motif`

| Commande | Rôle |
|---|---|
| `IDENT\|id` | identifie la réceptionniste du poste (obligatoire avant les autres commandes) |
| `SCAN\|jeton` | enregistre l'arrivée du patient à partir du QR code |
| `PLANNING\|praticien\|AAAA-MM-JJ` | rendez-vous d'un médecin pour un jour |
| `PATIENT\|nom` | recherche d'un patient |
| `CRENEAUX\|praticien\|AAAA-MM-JJ` | créneaux libres d'un médecin |
| `RDV\|patient\|praticien\|AAAA-MM-JJ HH:MM` | prise de rendez-vous |
| `MODIFIER\|rdv\|AAAA-MM-JJ HH:MM` | déplacement d'un rendez-vous |
| `ANNULER\|rdv` | annulation d'un rendez-vous |
| `QUIT` | fermeture de la session |

Codes de réponse : `100` serveur prêt, `200` succès, `201` création réussie, `221` fin de session, `400` requête invalide (commande inconnue, paramètres ou date invalides, requête trop longue), `401` poste non identifié, `404` introuvable, `408` délai d'inactivité dépassé, `409` conflit, `410` rendez-vous annulé, `412` condition non remplie, `500` base indisponible, `503` serveur occupé.

Le détail du protocole se trouve dans le rapport (partie 6), et les diagrammes applicatifs dans la partie 8.

## Site web (PHP)

Créer le fichier de configuration à partir du modèle, puis y mettre le mot de passe PostgreSQL (`$dbpass`) :

```powershell
cd web
Copy-Item config.php.sample config.php
```

`config.php` est ignoré par Git : le mot de passe n'est jamais envoyé sur GitHub.

Lancer le site en local :

```powershell
php -S localhost:8080
```

puis ouvrir http://localhost:8080 dans le navigateur.

**Site hébergé : [https://healoo.alwaysdata.net](https://healoo.alwaysdata.net/index.php)**

Pages du site (dossier `web/`), selon le rôle de la personne connectée :

| Page | Accès | Rôle de la page | Base de données |
|---|---|---|---|
| `index.php` | tout le monde | accueil du cabinet | – |
| `doctors.php` | tout le monde | liste des médecins, recherche par nom ou spécialité (accents ignorés, mots de la même famille : « dermatologue », « généraliste »…) | SELECT |
| `register.php` | visiteur | création d'un compte patient (l'adresse e-mail sert de login) | INSERT PERSONNE, PATIENT |
| `login.php` / `logout.php` | tout le monde | connexion (mot de passe vérifié avec bcrypt) et déconnexion | SELECT |
| `book.php` | patient | prise de rendez-vous : médecin libre vérifié, salle libre attribuée automatiquement, QR code généré | INSERT RENDEZ_VOUS |
| `appointments.php` | patient | mes rendez-vous avec leur statut, leur salle et leur QR code à présenter à l'accueil, et l'historique de mes consultations | SELECT |
| `modifier_rdv.php` | patient | déplacement d'un rendez-vous confirmé, à l'aide de l'agenda du médecin (même QR code, nouvelle salle si besoin) | SELECT, UPDATE RENDEZ_VOUS |
| `cancel.php` | patient | annulation d'un rendez-vous | UPDATE RENDEZ_VOUS |
| `prescriptions.php` | patient | mes ordonnances et les médicaments prescrits | SELECT |
| `payments.php` | patient | mes factures, moyen de paiement et total payé | SELECT |
| `doctor_appointments.php` | praticien | liste de ses rendez-vous, avec accès à l'ordonnance de chacun | SELECT |
| `ordonnance.php` | praticien | rédaction de l'ordonnance : quantité de chaque médicament | INSERT CONSULTATION, ORDONNANCE, PRESCRIRE |
| `planning.php` | praticien, réceptionniste, administrateur | calendrier de la semaine (9h-12h, 14h-17h) ; le praticien voit le sien, la réceptionniste et l'administrateur choisissent un médecin ou tout le cabinet | SELECT |
| `admin_staff.php` | administrateur | enregistrement d'un membre du personnel (praticien, réceptionniste ou administrateur) | INSERT PERSONNE, PRATICIEN ou RECEPTIONNISTE |
| `salles.php` | administrateur | salles libres pour un créneau choisi (question 4 du rapport) | SELECT |
| `admin_stats.php` | administrateur | statistiques du cabinet : rendez-vous et annulations par médecin, actes les plus réalisés et leur total (questions 9 et 10 du rapport) | SELECT |
| `profil.php` | toute personne connectée | mes informations, modification du téléphone et du mot de passe, raccourcis vers mes pages | SELECT, UPDATE PERSONNE |

Fichiers communs : `includes/header.php` (menu selon le rôle, thème clair ou sombre), `includes/footer.php`, `includes/functions.php` (sessions, contrôle des rôles, messages), `assets/style.css` et `assets/favicon.png`.

Sécurité : mots de passe hachés avec bcrypt (`password_hash` / `password_verify`), requêtes préparées (PDO) contre l'injection SQL, sessions PHP, contrôle du rôle sur chaque page, textes affichés échappés (`htmlspecialchars`).

## Comptes de démonstration

Tous ces comptes fonctionnent sur le site hébergé ([https://healoo.alwaysdata.net](https://healoo.alwaysdata.net/index.php)). Ceux du jeu de données fonctionnent aussi en local, après `bd/creation_bd.sql`.

| Rôle | Login | Mot de passe |
|---|---|---|
| Patient | `marie.dupont@mail.fr` | `motdepasse123` |
| Patient | `lucas.martin@mail.fr` | `motdepasse123` |
| Patient (créé sur le site) | `piso@gmail.com` | `ParisLassie2025.` (avec le point final) |
| Praticien | `jean.moreau@mail.fr` | `motdepasse123` |
| Praticien (créé sur le site) | `felix@gmail.com` | `ParisLassie2025.` (avec le point final) |
| Réceptionniste | `nathalie.girard@mail.fr` (identifiant `PER009` pour le client Python) | `motdepasse123` |
| Administrateur | `pierre.lemoine@mail.fr` | `motdepasse123` |
| Administrateur | `admin@cabinet.fr` | `MotDePasse8` |

## Tests rapides avec Netcat

Netcat en client, face au serveur Java :

```powershell
ncat 127.0.0.1 5050
IDENT|PER009
SCAN|QR_TOKEN_ABC007
QUIT
```

Netcat en serveur, face au client Python :

```powershell
ncat -l 5050
python client.py --id PER009
```

Les 15 tests de robustesse (respect du protocole, ligne trop longue, déconnexion brutale, modularité, base indisponible, injection SQL, port déjà utilisé, vérification des données, commande inconnue, port non ouvert, DNS non résolu, paramètres invalides, coupure du serveur, serveur lent, traces du client) sont décrits avec leurs captures dans le rapport, partie 9.7. Le site web est présenté dans la partie 10.
