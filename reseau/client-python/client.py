"""
SAÉ Cabinet médical - Client spécifique (Python) : poste d'accueil
Dialogue avec le serveur applicatif Java grâce au protocole CMP (TCP, port 5050).

Lancement : python client.py [--hote 127.0.0.1] [--port 5050] [--id PER009] [--delai 10] [--trace]
  --hote  : adresse IP ou nom DNS du serveur (127.0.0.1 par défaut)
  --port  : port du serveur (5050 par défaut)
  --id    : identifiant de la réceptionniste (id_personne), envoyé avec IDENT
  --delai : temps maximal d'attente d'une réponse du serveur, en secondes (10 par défaut)
  --trace : affiche aussi à l'écran les traces (messages envoyés et reçus)

Les traces sont toujours enregistrées dans le fichier client_cmp.log (débogage).

Scan du QR code : on saisit le texte du QR code (ce que renvoie un lecteur de QR code).
Si OpenCV est installé (pip install opencv-python), on peut aussi donner le chemin
d'une image de QR code : elle est décodée automatiquement.
"""
import argparse
import os
import re
import socket
import sys
from datetime import datetime

FICHIER_TRACES = "client_cmp.log"
AFFICHER_TRACES = False


def trace(message):
    """Enregistre une trace horodatée dans client_cmp.log (et à l'écran avec --trace)."""
    ligne = f"[{datetime.now():%H:%M:%S}] {message}"
    if AFFICHER_TRACES:
        print("  (trace) " + ligne)
    try:
        with open(FICHIER_TRACES, "a", encoding="utf-8") as f:
            f.write(ligne + "\n")
    except OSError:
        pass


class ClientCMP:
    """Gère la connexion TCP et l'échange des messages CMP avec le serveur."""

    def __init__(self, hote, port, delai=10):
        self.delai = delai
        trace(f"connexion à {hote}:{port}")
        # Chaque erreur réseau courante est traduite en un message clair
        try:
            self.sock = socket.create_connection((hote, port), timeout=delai)
        except socket.gaierror:
            raise ConnectionError(f"le nom « {hote} » est introuvable (DNS non résolu).")
        except ConnectionRefusedError:
            raise ConnectionError(f"aucun serveur n'écoute sur le port {port} de {hote} (port non ouvert).")
        except socket.timeout:
            raise ConnectionError(f"l'adresse {hote} ne répond pas (IP injoignable ou machine éteinte).")
        except OSError as e:
            raise ConnectionError(f"{hote}:{port} est injoignable ({e.strerror or e}).")
        self.flux = self.sock.makefile("r", encoding="utf-8", newline="\n")
        trace("connexion TCP établie")
        accueil = self.recevoir()  # 100|CMP/1.0|PRET
        if accueil.startswith("503"):
            raise ConnectionError("le serveur est occupé (trop de postes connectés), réessayez plus tard.")
        if accueil.startswith("500"):
            raise ConnectionError("le serveur ne peut pas accéder à la base de données.")
        if not accueil.startswith("100"):
            raise ConnectionError("réponse inattendue du serveur : " + accueil)

    def recevoir(self):
        """Lit une réponse du serveur en détectant un serveur trop lent ou une coupure."""
        try:
            reponse = self.flux.readline()
        except socket.timeout:
            trace(f"aucune réponse du serveur depuis {self.delai} s")
            raise ConnectionError(f"le serveur ne répond pas (plus de {self.delai} s d'attente).")
        if not reponse:
            trace("le serveur a fermé la connexion")
            raise ConnectionError("le serveur a fermé la connexion (serveur arrêté ou coupure réseau).")
        reponse = reponse.strip()
        trace("<- " + reponse)
        return reponse

    def envoyer(self, *champs):
        """Envoie COMMANDE|p1|p2... et renvoie (code, statut, [données])."""
        requete = "|".join(champs)
        trace("-> " + requete)
        self.sock.sendall((requete + "\n").encode("utf-8"))
        parties = self.recevoir().split("|")
        code = int(parties[0]) if parties[0].isdigit() else 0
        if code == 408:
            raise ConnectionError("le serveur a fermé la session après une trop longue inactivité.")
        return code, parties[1] if len(parties) > 1 else "", parties[2:]

    def fermer(self):
        """Fermeture propre : QUIT puis fermeture de la socket."""
        try:
            code, _, _ = self.envoyer("QUIT")
            if code == 221:
                print("Déconnexion propre du serveur.")
        except (OSError, ConnectionError):
            pass
        finally:
            self.flux.close()
            self.sock.close()
            trace("connexion fermée")


MESSAGES = {
    "RDV_INTROUVABLE": "Aucun rendez-vous ne correspond à ce QR code.",
    "RDV_ANNULE": "Ce rendez-vous a été annulé.",
    "DEJA_ARRIVE": "Le patient est déjà enregistré comme arrivé.",
    "RDV_DEJA_HONORE": "Ce rendez-vous a déjà eu lieu.",
    "RDV_PAS_AUJOURDHUI": "Ce rendez-vous n'est pas prévu aujourd'hui.",
    "PRATICIEN_INCONNU": "Praticien inconnu.",
    "PATIENT_INCONNU": "Patient inconnu.",
    "AUCUN_PATIENT": "Aucun patient trouvé.",
    "AUCUN_CRENEAU": "Aucun créneau libre ce jour-là.",
    "CRENEAU_PRIS": "Ce créneau est déjà pris.",
    "RDV_NON_MODIFIABLE": "Ce rendez-vous ne peut plus être modifié.",
    "RDV_NON_ANNULABLE": "Ce rendez-vous ne peut plus être annulé.",
    "HORAIRE_INVALIDE": "Horaire invalide (créneaux de 30 min, 9h-12h et 14h-17h).",
    "DATE_INVALIDE": "Date invalide (format AAAA-MM-JJ ou AAAA-MM-JJ HH:MM).",
    "PARAMETRES_INVALIDES": "Paramètres invalides.",
    "NON_IDENTIFIE": "Le poste n'est pas identifié.",
    "RECEPTIONNISTE_INCONNUE": "Réceptionniste inconnue.",
    "BD_INDISPONIBLE": "La base de données est indisponible.",
    "COMMANDE_INCONNUE": "Commande inconnue du serveur.",
    "REQUETE_TROP_LONGUE": "Requête trop longue.",
}


def afficher_erreur(code, donnees):
    motif = donnees[0] if donnees else "ERREUR"
    print(f"  Erreur {code} : {MESSAGES.get(motif, motif)}")


def lire_qr(saisie):
    """Si la saisie est une image et qu'OpenCV est disponible, décode le QR code."""
    if os.path.isfile(saisie):
        try:
            import cv2
        except ImportError:
            print("  OpenCV n'est pas installé : saisissez le texte du QR code.")
            return None
        texte, _, _ = cv2.QRCodeDetector().detectAndDecode(cv2.imread(saisie))
        return texte or None
    return saisie


# Vérification des données saisies, AVANT leur envoi au serveur.
# Chaque fonction v_xxx renvoie None si la valeur est correcte, sinon le message d'erreur à afficher.
# Les caractères spéciaux (« | » séparateur du protocole, « ; », « ' »...) sont refusés par ces formats.

CRENEAUX = [f"{h:02d}:{m:02d}" for h in (9, 10, 11, 14, 15, 16) for m in (0, 30)]


class Annule(Exception):
    """L'utilisateur a laissé la saisie vide : on revient au menu."""


def v_id(prefixe, exemple):
    # chiffres ou lettres majuscules : PER006 (jeu de données) ou PER4F2A9C1 (compte créé sur le site)
    return lambda v: None if re.fullmatch(prefixe + r"[A-Z0-9]{3,9}", v) else f"identifiant attendu de la forme {exemple}."


def v_date(v):
    try:
        datetime.strptime(v, "%Y-%m-%d")
        return None if re.fullmatch(r"\d{4}-\d{2}-\d{2}", v) else "date attendue au format AAAA-MM-JJ."
    except ValueError:
        return "date invalide (format AAAA-MM-JJ, ex. 2026-10-22)."


def v_heure(v):
    return None if v in CRENEAUX else "heure invalide (créneaux de 30 min : 09:00 à 11:30 et 14:00 à 16:30)."


def v_date_heure(v):
    morceaux = v.split(" ")
    if len(morceaux) != 2:
        return "format attendu : AAAA-MM-JJ HH:MM (ex. 2026-10-22 09:30)."
    return v_date(morceaux[0]) or v_heure(morceaux[1])


def v_nom(v):
    return None if re.fullmatch(r"[A-Za-zÀ-ÖØ-öø-ÿ' -]{1,50}", v) else "nom invalide (lettres, espaces, tirets et apostrophes, 50 caractères maximum)."


def v_jeton(v):
    return None if re.fullmatch(r"[A-Za-z0-9_-]{1,64}", v) else "QR code invalide (lettres, chiffres, _ et - uniquement, 64 caractères maximum)."


def demander(invite, verifier):
    """Pose la question jusqu'à obtenir une valeur correcte. Une saisie vide annule l'opération."""
    while True:
        valeur = input(invite).strip()
        if not valeur:
            raise Annule()
        erreur = verifier(valeur)
        if erreur is None:
            return valeur
        print(f"  Saisie refusée : {erreur} (ligne vide pour annuler)")


#actions du menu

def scanner(client):
    saisie = demander("QR code (texte ou chemin d'image) : ", lambda v: None)
    jeton = lire_qr(saisie)
    if not jeton:
        print("  QR code illisible.")
        return
    erreur = v_jeton(jeton)
    if erreur:
        print(f"  Saisie refusée : {erreur}")
        return
    code, _, d = client.envoyer("SCAN", jeton)
    if code == 200:
        nom, prenom, heure, medecin, salle = d
        print(f"  Présence confirmée : {prenom} {nom}, RDV à {heure} avec Dr {medecin}, salle {salle}.")
    else:
        afficher_erreur(code, d)
        # Selon la réponse du serveur, on enchaîne sur un autre échange
        if code in (404, 410, 412) and input("  Prendre un nouveau rendez-vous ? (o/n) ").lower() == "o":
            prendre_rdv(client)


def planning(client):
    praticien = demander("Identifiant du praticien (ex. PER006) : ", v_id("PER", "PER006"))
    jour = demander("Date (AAAA-MM-JJ) : ", v_date)
    code, _, d = client.envoyer("PLANNING", praticien, jour)
    if code != 200:
        return afficher_erreur(code, d)
    lignes = [x for x in (d[0].split(";") if d and d[0] else []) if x]
    print("  Aucun rendez-vous ce jour-là." if not lignes else "  Planning :")
    for l in lignes:
        heure, nom = l.split(",")
        print(f"    {heure}  {nom}")


def rechercher_patient(client):
    nom = demander("Nom du patient : ", v_nom)
    code, _, d = client.envoyer("PATIENT", nom)
    if code != 200:
        return afficher_erreur(code, d)
    for p in d[0].split(";"):
        ident, nom, prenom, naissance = p.split(",")
        print(f"    {ident}  {prenom} {nom}, né(e) le {naissance}")


def creneaux_libres(client, praticien=None, jour=None):
    praticien = praticien or demander("Identifiant du praticien (ex. PER008) : ", v_id("PER", "PER008"))
    jour = jour or demander("Date (AAAA-MM-JJ) : ", v_date)
    code, _, d = client.envoyer("CRENEAUX", praticien, jour)
    if code != 200:
        afficher_erreur(code, d)
        return []
    libres = d[0].split(";")
    print("  Créneaux libres : " + ", ".join(libres))
    return libres


def prendre_rdv(client):
    patient = demander("Identifiant du patient (ex. PER004) : ", v_id("PER", "PER004"))
    praticien = demander("Identifiant du praticien (ex. PER008) : ", v_id("PER", "PER008"))
    jour = demander("Date (AAAA-MM-JJ) : ", v_date)
    if not creneaux_libres(client, praticien, jour):
        return
    heure = demander("Heure choisie (HH:MM) : ", v_heure)
    code, _, d = client.envoyer("RDV", patient, praticien, f"{jour} {heure}")
    if code == 201:
        print(f"  Rendez-vous {d[0]} créé. QR code à remettre au patient : {d[1]}")
    else:
        afficher_erreur(code, d)


def modifier_rdv(client):
    rdv = demander("Identifiant du rendez-vous (ex. RDV007) : ", v_id("RDV", "RDV007"))
    date_heure = demander("Nouvelle date et heure (AAAA-MM-JJ HH:MM) : ", v_date_heure)
    code, _, d = client.envoyer("MODIFIER", rdv, date_heure)
    if code == 200:
        print(f"  Rendez-vous déplacé au {d[1]}.")
    else:
        afficher_erreur(code, d)


def annuler_rdv(client):
    rdv = demander("Identifiant du rendez-vous (ex. RDV007) : ", v_id("RDV", "RDV007"))
    code, _, d = client.envoyer("ANNULER", rdv)
    print("  Rendez-vous annulé." if code == 200 else "", end="")
    if code != 200:
        afficher_erreur(code, d)
    else:
        print()


MENU = [
    ("Scanner le QR code d'un patient", scanner),
    ("Consulter le planning d'un médecin", planning),
    ("Rechercher un patient", rechercher_patient),
    ("Voir les créneaux libres", creneaux_libres),
    ("Prendre un rendez-vous", prendre_rdv),
    ("Modifier un rendez-vous", modifier_rdv),
    ("Annuler un rendez-vous", annuler_rdv),
]


def entier_entre(mini, maxi, nom):
    """Vérifie un paramètre de la ligne de commande (entier entre mini et maxi)."""
    def verifier(texte):
        if not texte.isdigit() or not mini <= int(texte) <= maxi:
            raise argparse.ArgumentTypeError(f"{nom} invalide « {texte} » (entier entre {mini} et {maxi} attendu)")
        return int(texte)
    return verifier


def main():
    global AFFICHER_TRACES
    parser = argparse.ArgumentParser(description="Poste d'accueil du cabinet médical")
    parser.add_argument("--hote", default="127.0.0.1", help="adresse IP ou nom DNS du serveur")
    parser.add_argument("--port", type=entier_entre(1, 65535, "port"), default=5050, help="port du serveur (5050 par défaut)")
    parser.add_argument("--id", default=None, help="id_personne de la réceptionniste (ex. PER009)")
    parser.add_argument("--delai", type=entier_entre(1, 3600, "délai"), default=10, help="attente maximale d'une réponse, en secondes")
    parser.add_argument("--trace", action="store_true", help="affiche les messages échangés avec le serveur")
    args = parser.parse_args()
    AFFICHER_TRACES = args.trace

    try:
        client = ClientCMP(args.hote, args.port, args.delai)
    except OSError as e:
        trace(f"échec de connexion : {e}")
        sys.exit(f"Impossible de joindre le serveur : {e}")

    try:
        # 1. Identification du poste (identifier ≠ authentifier : pas de mot de passe)
        verif_id = v_id("PER", "PER009")
        if args.id and verif_id(args.id):
            print(f"Option --id refusée : {verif_id(args.id)}")
            return
        try:
            ident = args.id or demander("Identifiant de la réceptionniste (ex. PER009) : ", verif_id)
        except Annule:
            return
        code, _, d = client.envoyer("IDENT", ident)
        if code != 200:
            afficher_erreur(code, d)
            return
        print(f"Poste identifié : réceptionniste {d[1]} {d[0]}.")

        # 2. Échanges
        while True:
            print("\n=== Poste d'accueil ===")
            for i, (titre, _) in enumerate(MENU, 1):
                print(f" {i}. {titre}")
            print(" 0. Quitter")
            choix = input("Choix : ").strip()
            if choix == "0":
                break
            if choix.isdigit() and 1 <= int(choix) <= len(MENU):
                try:
                    MENU[int(choix) - 1][1](client)
                except Annule:
                    print("  Opération annulée.")
            else:
                print("  Choix invalide.")
    except (OSError, ConnectionError) as e:
        trace(f"connexion perdue : {e}")
        print(f"Connexion perdue avec le serveur : {e}")
    except KeyboardInterrupt:
        print()
    finally:
        # 3. Fermeture propre de l'échange
        client.fermer()


if __name__ == "__main__":
    main()
