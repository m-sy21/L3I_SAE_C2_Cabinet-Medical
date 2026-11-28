/*
 * SAÉ Cabinet médical - Serveur applicatif (Java)
 * Protocole CMP (Cabinet Médical Protocol) sur TCP, port 5050.
 * Connexion à PostgreSQL via JDBC.
 *
 * Compilation : javac -cp postgresql-42.7.4.jar ServeurCMP.java
 * Lancement   : java -cp .:postgresql-42.7.4.jar ServeurCMP          (Linux / Mac)
 *               java -cp .;postgresql-42.7.4.jar ServeurCMP          (Windows)
 *
 * Paramètres modifiables (options -D, facultatives) :
 *   -Dcmp.port=5050
 *   -Dcmp.max=50           (nombre maximal de postes connectés en même temps)
 *   -Dcmp.delai=300        (délai d'inactivité en secondes avant déconnexion d'un poste)
 *   -Dbd.url=jdbc:postgresql://localhost:5432/cabinet
 *   -Dbd.user=postgres  -Dbd.password=postgres
 *   -Dcmp.date=2026-10-22   (simule la date du jour pour tester le jeu de données)
 */
import java.io.*;
import java.net.*;
import java.nio.charset.StandardCharsets;
import java.security.SecureRandom;
import java.sql.*;
import java.time.*;
import java.time.format.DateTimeFormatter;
import java.util.*;
import java.util.concurrent.Semaphore;

public class ServeurCMP {

    static final int PORT = parametre("cmp.port", 5050, 1, 65535);
    static final String BD_URL = System.getProperty("bd.url",
        "jdbc:postgresql://postgresql-healoo.alwaysdata.net:5432/healoo_cabinet");
    static final String BD_USER = System.getProperty("bd.user", "healoo");
    static final String BD_PASSWORD = System.getProperty("bd.password");
    static final int MAX_CLIENTS = parametre("cmp.max", 50, 1, 1000);
    static final int DELAI_INACTIVITE = parametre("cmp.delai", 300, 1, 86400) * 1000;
    static final int TAILLE_MAX_LIGNE = 1024;          // taille maximale d'une requête (caractères)
    static final Semaphore PLACES = new Semaphore(MAX_CLIENTS);

    /** Lit un paramètre entier -Dnom=valeur ; arrête le serveur avec un message clair s'il est invalide. */
    static int parametre(String nom, int defaut, int min, int max) {
        String valeur = System.getProperty(nom);
        if (valeur == null) return defaut;
        try {
            int n = Integer.parseInt(valeur.trim());
            if (n >= min && n <= max) return n;
        } catch (NumberFormatException ignored) { }
        System.err.println("Erreur : paramètre -D" + nom + "=" + valeur + " invalide (entier attendu entre " + min + " et " + max + ").");
        System.exit(1);
        return defaut;
    }

    /** Date du jour (peut être simulée avec -Dcmp.date pour utiliser le jeu de données). */
    static LocalDate aujourdhui() {
        String d = System.getProperty("cmp.date");
        return d == null ? LocalDate.now() : LocalDate.parse(d);
    }

    public static void main(String[] args) throws IOException {
        if (System.getProperty("cmp.date") != null) {
            try {
                aujourdhui();
            } catch (java.time.format.DateTimeParseException e) {
                System.err.println("Erreur : -Dcmp.date=" + System.getProperty("cmp.date") + " invalide (format attendu AAAA-MM-JJ).");
                System.exit(1);
            }
        }
        try (ServerSocket serveur = new ServerSocket(PORT)) {
            System.out.println("Serveur CMP en écoute sur le port " + PORT + " (base : " + BD_URL + ")");
            while (true) {
                Socket client = serveur.accept();                 // attend un poste d'accueil
                if (!PLACES.tryAcquire()) {                       // trop de postes connectés : on refuse proprement
                    GestionClient.log(client.getInetAddress().getHostAddress() + ":" + client.getPort(),
                                      "refusé : nombre maximal de postes atteint (" + MAX_CLIENTS + ")");
                    try (client; PrintWriter out = new PrintWriter(new OutputStreamWriter(client.getOutputStream(), StandardCharsets.UTF_8), true)) {
                        out.println("503|ERREUR|SERVEUR_OCCUPE");
                    } catch (IOException ignored) { }
                    continue;
                }
                new Thread(new GestionClient(client)).start();    // un thread par poste
            }
        } catch (BindException e) {                               // port déjà utilisé (ou interdit) : message explicite, pas de pile d'erreurs
            System.err.println("Erreur : impossible d'ouvrir le port " + PORT + " (" + e.getMessage() + ").");
            System.err.println("Un autre programme utilise peut-être ce port : arrêtez-le ou choisissez un autre port avec -Dcmp.port=...");
            System.exit(1);
        }
    }
}

/** Gère la conversation avec UN poste d'accueil. */
class GestionClient implements Runnable {

    static final DateTimeFormatter DH = DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm");
    static final DateTimeFormatter H = DateTimeFormatter.ofPattern("HH:mm");
    static final Object VERROU_RDV = new Object();   // évite deux RDV créés en même temps sur le même créneau

    private final Socket socket;
    private Connection bd;
    private String receptionniste = null;   // id_personne de la réceptionniste identifiée (null tant que non identifiée)

    GestionClient(Socket socket) { this.socket = socket; }

    @Override
    public void run() {
        String poste = socket.getInetAddress().getHostAddress() + ":" + socket.getPort();
        log(poste, "connexion TCP ouverte");
        try (socket;
             BufferedReader in = new BufferedReader(new InputStreamReader(socket.getInputStream(), StandardCharsets.UTF_8));
             PrintWriter out = new PrintWriter(new OutputStreamWriter(socket.getOutputStream(), StandardCharsets.UTF_8), true)) {

            socket.setSoTimeout(ServeurCMP.DELAI_INACTIVITE);   // un poste inactif trop longtemps est déconnecté
            try {
                bd = DriverManager.getConnection(ServeurCMP.BD_URL, ServeurCMP.BD_USER, ServeurCMP.BD_PASSWORD);
            } catch (SQLException e) {
                log(poste, "base de données indisponible : " + e.getMessage());
                out.println("500|ERREUR|BD_INDISPONIBLE");
                return;
            }
            out.println("100|CMP/1.0|PRET");

            String ligne;
            while (true) {
                try {
                    ligne = lireLigne(in);
                } catch (SocketTimeoutException e) {
                    log(poste, "poste inactif : déconnexion");
                    out.println("408|ERREUR|DELAI_DEPASSE");
                    break;
                }
                if (ligne == null) break;                        // le client a fermé la connexion
                String reponse;
                if (ligne.equals(TROP_LONGUE)) {
                    log(poste, "<- requête trop longue (plus de " + ServeurCMP.TAILLE_MAX_LIGNE + " caractères)");
                    reponse = "400|ERREUR|REQUETE_TROP_LONGUE";
                } else {
                    ligne = ligne.trim();
                    if (ligne.isEmpty()) continue;
                    log(poste, "<- " + ligne);
                    reponse = traiter(ligne);
                }
                out.println(reponse);
                log(poste, "-> " + reponse);
                if (reponse.startsWith("400")) log(poste, "requête rejetée : non conforme au protocole CMP");
                if (reponse.startsWith("221")) break;           // QUIT : fermeture propre
            }
        } catch (IOException e) {
            log(poste, "connexion interrompue : " + e.getMessage());
        } finally {
            try { if (bd != null) bd.close(); } catch (SQLException ignored) { }
            ServeurCMP.PLACES.release();
            log(poste, "connexion fermée");
        }
    }

    static final String TROP_LONGUE = "\u0000TROP_LONGUE";

    /** Lit une ligne sans jamais garder plus de TAILLE_MAX_LIGNE caractères en mémoire (protection contre le débordement). */
    static String lireLigne(BufferedReader in) throws IOException {
        StringBuilder sb = new StringBuilder();
        boolean tropLongue = false;
        int c;
        while ((c = in.read()) != -1) {
            if (c == '\n') return tropLongue ? TROP_LONGUE : sb.toString();
            if (c == '\r') continue;
            if (sb.length() < ServeurCMP.TAILLE_MAX_LIGNE) sb.append((char) c);
            else tropLongue = true;                          // on continue de lire jusqu'à la fin de ligne sans stocker
        }
        return sb.length() == 0 && !tropLongue ? null : (tropLongue ? TROP_LONGUE : sb.toString());
    }
    /** Découpe la requête « COMMANDE|p1|p2 » et appelle le bon traitement. */
    String traiter(String ligne) {
        String[] c = ligne.split("\\|", -1);
        String cmd = c[0].toUpperCase();
        // Vérification des données reçues AVANT toute requête SQL
        for (int i = 1; i < c.length; i++) {
            if (!CHAMP_VALIDE.matcher(c[i]).matches()) return erreurParams();
        }
        try {
            if (cmd.equals("QUIT")) return "221|OK|AU_REVOIR";
            if (cmd.equals("IDENT")) return nbParams(c, 1) ? ident(c[1]) : erreurParams();
            if (receptionniste == null) return "401|ERREUR|NON_IDENTIFIE";
            switch (cmd) {
                case "SCAN":     return nbParams(c, 1) ? scan(c[1]) : erreurParams();
                case "PLANNING": return nbParams(c, 2) ? planning(c[1], LocalDate.parse(c[2])) : erreurParams();
                case "PATIENT":  return nbParams(c, 1) ? patient(c[1]) : erreurParams();
                case "CRENEAUX": return nbParams(c, 2) ? creneaux(c[1], LocalDate.parse(c[2])) : erreurParams();
                case "RDV":      return nbParams(c, 3) ? rdv(c[1], c[2], LocalDateTime.parse(c[3], DH)) : erreurParams();
                case "MODIFIER": return nbParams(c, 2) ? modifier(c[1], LocalDateTime.parse(c[2], DH)) : erreurParams();
                case "ANNULER":  return nbParams(c, 1) ? annuler(c[1]) : erreurParams();
                default:         return "400|ERREUR|COMMANDE_INCONNUE";
            }
        } catch (java.time.format.DateTimeParseException e) {
            return "400|ERREUR|DATE_INVALIDE";
        } catch (SQLException e) {
            return "500|ERREUR|BD_INDISPONIBLE";
        }
    }

    // commandes

    /** IDENT|id_receptionniste : identifie la réceptionniste du poste dans la table RECEPTIONNISTE
     *  (identification sans mot de passe : identifier != authentifier). */
    String ident(String idPersonne) throws SQLException {
        String sql = "SELECT p.nom, p.prenom FROM RECEPTIONNISTE r "
                   + "JOIN PERSONNE p ON p.id_personne = r.id_receptionniste WHERE r.id_receptionniste = ?";
        try (PreparedStatement ps = bd.prepareStatement(sql)) {
            ps.setString(1, idPersonne);
            ResultSet rs = ps.executeQuery();
            if (!rs.next()) return "404|ERREUR|RECEPTIONNISTE_INCONNUE";
            receptionniste = idPersonne;
            return "200|OK|" + rs.getString("nom") + "|" + rs.getString("prenom");
        }
    }

    /** SCAN|jeton : confirme la présence du patient (UPDATE du statut). */
    String scan(String jeton) throws SQLException {
        String sql = "SELECT r.id_rdv, r.date_heure, r.statut, pat.nom, pat.prenom, med.nom AS medecin, s.numero "
                   + "FROM RENDEZ_VOUS r JOIN PERSONNE pat ON pat.id_personne = r.id_patient "
                   + "JOIN PERSONNE med ON med.id_personne = r.id_praticien "
                   + "LEFT JOIN SALLE s ON s.id_salle = r.id_salle WHERE r.jeton_qrcode = ?";
        try (PreparedStatement ps = bd.prepareStatement(sql)) {
            ps.setString(1, jeton);
            ResultSet rs = ps.executeQuery();
            if (!rs.next()) return "404|ERREUR|RDV_INTROUVABLE";
            String statut = rs.getString("statut");
            LocalDateTime dh = rs.getTimestamp("date_heure").toLocalDateTime();
            if (statut.equals("annule")) return "410|ERREUR|RDV_ANNULE";
            if (statut.equals("arrive")) return "409|ERREUR|DEJA_ARRIVE";
            if (statut.equals("honore")) return "409|ERREUR|RDV_DEJA_HONORE";
            if (!dh.toLocalDate().equals(ServeurCMP.aujourdhui())) return "412|ERREUR|RDV_PAS_AUJOURDHUI";

            try (PreparedStatement up = bd.prepareStatement("UPDATE RENDEZ_VOUS SET statut = 'arrive' WHERE id_rdv = ?")) {
                up.setString(1, rs.getString("id_rdv"));
                up.executeUpdate();
            }
            String salle = rs.getObject("numero") == null ? "-" : rs.getString("numero");
            return "200|OK|" + rs.getString("nom") + "|" + rs.getString("prenom") + "|" + dh.format(H)
                    + "|" + rs.getString("medecin") + "|" + salle;
        }
    }

    /** PLANNING|id_praticien|date : liste des rendez-vous du praticien ce jour-là. */
    String planning(String idPraticien, LocalDate jour) throws SQLException {
        if (!praticienExiste(idPraticien)) return "404|ERREUR|PRATICIEN_INCONNU";
        String sql = "SELECT r.date_heure, p.nom FROM RENDEZ_VOUS r JOIN PERSONNE p ON p.id_personne = r.id_patient "
                   + "WHERE r.id_praticien = ? AND CAST(r.date_heure AS DATE) = ? AND r.statut <> 'annule' "
                   + "ORDER BY r.date_heure";
        try (PreparedStatement ps = bd.prepareStatement(sql)) {
            ps.setString(1, idPraticien);
            ps.setDate(2, java.sql.Date.valueOf(jour));
            ResultSet rs = ps.executeQuery();
            StringJoiner liste = new StringJoiner(";");
            while (rs.next())
                liste.add(rs.getTimestamp("date_heure").toLocalDateTime().format(H) + "," + rs.getString("nom"));
            return "200|OK|" + liste;
        }
    }

    /** PATIENT|nom : recherche des patients par nom. */
    String patient(String nom) throws SQLException {
        String sql = "SELECT p.id_personne, p.nom, p.prenom, p.date_naissance FROM PATIENT pa "
                   + "JOIN PERSONNE p ON p.id_personne = pa.id_patient WHERE p.nom ILIKE ? ESCAPE '\\' ORDER BY p.nom, p.prenom";
        try (PreparedStatement ps = bd.prepareStatement(sql)) {
            // les caractères % et _ saisis par le client sont traités comme du texte, pas comme des jokers
            ps.setString(1, nom.replace("\\", "\\\\").replace("%", "\\%").replace("_", "\\_") + "%");
            ResultSet rs = ps.executeQuery();
            StringJoiner liste = new StringJoiner(";");
            while (rs.next())
                liste.add(rs.getString(1) + "," + rs.getString(2) + "," + rs.getString(3) + "," + rs.getDate(4));
            return liste.length() == 0 ? "404|ERREUR|AUCUN_PATIENT" : "200|OK|" + liste;
        }
    }

    /** CRENEAUX|id_praticien|date : créneaux libres de 30 min (9h-12h et 14h-17h). */
    String creneaux(String idPraticien, LocalDate jour) throws SQLException {
        if (!praticienExiste(idPraticien)) return "404|ERREUR|PRATICIEN_INCONNU";
        Set<LocalTime> occupes = new HashSet<>();
        String sql = "SELECT date_heure FROM RENDEZ_VOUS WHERE id_praticien = ? "
                   + "AND CAST(date_heure AS DATE) = ? AND statut <> 'annule'";
        try (PreparedStatement ps = bd.prepareStatement(sql)) {
            ps.setString(1, idPraticien);
            ps.setDate(2, java.sql.Date.valueOf(jour));
            ResultSet rs = ps.executeQuery();
            while (rs.next()) occupes.add(rs.getTimestamp(1).toLocalDateTime().toLocalTime());
        }
        StringJoiner libres = new StringJoiner(";");
        for (LocalTime t : grille()) if (!occupes.contains(t)) libres.add(t.format(H));
        return libres.length() == 0 ? "404|ERREUR|AUCUN_CRENEAU" : "200|OK|" + libres;
    }

    /** RDV|id_patient|id_praticien|date_heure : crée un rendez-vous (INSERT). */
    String rdv(String idPatient, String idPraticien, LocalDateTime dh) throws SQLException {
        if (!existe("SELECT 1 FROM PATIENT WHERE id_patient = ?", idPatient)) return "404|ERREUR|PATIENT_INCONNU";
        if (!praticienExiste(idPraticien)) return "404|ERREUR|PRATICIEN_INCONNU";
        if (!grille().contains(dh.toLocalTime())) return "400|ERREUR|HORAIRE_INVALIDE";
        synchronized (VERROU_RDV) {
            if (creneauPris(idPraticien, dh, null)) return "409|ERREUR|CRENEAU_PRIS";
            String idRdv = nouvelId();
            String jeton = "QR_TOKEN_" + aleatoire(8);
            String salle = salleLibre(dh);
            String sql = "INSERT INTO RENDEZ_VOUS (id_rdv, date_heure, statut, jeton_qrcode, id_patient, id_praticien, id_salle) "
                       + "VALUES (?, ?, 'confirme', ?, ?, ?, ?)";
            try (PreparedStatement ps = bd.prepareStatement(sql)) {
                ps.setString(1, idRdv);
                ps.setTimestamp(2, Timestamp.valueOf(dh));
                ps.setString(3, jeton);
                ps.setString(4, idPatient);
                ps.setString(5, idPraticien);
                ps.setString(6, salle);
                ps.executeUpdate();
            }
            return "201|OK|" + idRdv + "|" + jeton;
        }
    }

    /** MODIFIER|id_rdv|date_heure : déplace un rendez-vous (UPDATE). */
    String modifier(String idRdv, LocalDateTime dh) throws SQLException {
        String[] r = infosRdv(idRdv);
        if (r == null) return "404|ERREUR|RDV_INTROUVABLE";
        if (r[0].equals("annule")) return "410|ERREUR|RDV_ANNULE";
        if (!r[0].equals("confirme")) return "412|ERREUR|RDV_NON_MODIFIABLE";
        if (!grille().contains(dh.toLocalTime())) return "400|ERREUR|HORAIRE_INVALIDE";
        synchronized (VERROU_RDV) {
            if (creneauPris(r[1], dh, idRdv)) return "409|ERREUR|CRENEAU_PRIS";
            try (PreparedStatement ps = bd.prepareStatement("UPDATE RENDEZ_VOUS SET date_heure = ? WHERE id_rdv = ?")) {
                ps.setTimestamp(1, Timestamp.valueOf(dh));
                ps.setString(2, idRdv);
                ps.executeUpdate();
            }
        }
        return "200|OK|RDV_MODIFIE|" + dh.format(DH);
    }

    /** ANNULER|id_rdv : annule un rendez-vous (UPDATE du statut). */
    String annuler(String idRdv) throws SQLException {
        String[] r = infosRdv(idRdv);
        if (r == null) return "404|ERREUR|RDV_INTROUVABLE";
        if (r[0].equals("annule")) return "410|ERREUR|RDV_ANNULE";
        if (!r[0].equals("confirme")) return "412|ERREUR|RDV_NON_ANNULABLE";
        try (PreparedStatement ps = bd.prepareStatement("UPDATE RENDEZ_VOUS SET statut = 'annule' WHERE id_rdv = ?")) {
            ps.setString(1, idRdv);
            ps.executeUpdate();
        }
        return "200|OK|RDV_ANNULE";
    }

    // outils

    static List<LocalTime> grille() {
        List<LocalTime> g = new ArrayList<>();
        for (LocalTime t = LocalTime.of(9, 0); t.isBefore(LocalTime.of(12, 0)); t = t.plusMinutes(30)) g.add(t);
        for (LocalTime t = LocalTime.of(14, 0); t.isBefore(LocalTime.of(17, 0)); t = t.plusMinutes(30)) g.add(t);
        return g;
    }

    boolean existe(String sql, String valeur) throws SQLException {
        try (PreparedStatement ps = bd.prepareStatement(sql)) {
            ps.setString(1, valeur);
            return ps.executeQuery().next();
        }
    }

    boolean praticienExiste(String id) throws SQLException {
        return existe("SELECT 1 FROM PRATICIEN WHERE id_praticien = ?", id);
    }

    /** Renvoie {statut, id_praticien} du rendez-vous, ou null s'il n'existe pas. */
    String[] infosRdv(String idRdv) throws SQLException {
        try (PreparedStatement ps = bd.prepareStatement("SELECT statut, id_praticien FROM RENDEZ_VOUS WHERE id_rdv = ?")) {
            ps.setString(1, idRdv);
            ResultSet rs = ps.executeQuery();
            return rs.next() ? new String[]{rs.getString(1), rs.getString(2)} : null;
        }
    }

    boolean creneauPris(String idPraticien, LocalDateTime dh, String saufRdv) throws SQLException {
        String sql = "SELECT 1 FROM RENDEZ_VOUS WHERE id_praticien = ? AND date_heure = ? AND statut <> 'annule'"
                   + (saufRdv != null ? " AND id_rdv <> ?" : "");
        try (PreparedStatement ps = bd.prepareStatement(sql)) {
            ps.setString(1, idPraticien);
            ps.setTimestamp(2, Timestamp.valueOf(dh));
            if (saufRdv != null) ps.setString(3, saufRdv);
            return ps.executeQuery().next();
        }
    }

    /** Première salle libre à cette heure (requête imbriquée NOT EXISTS), ou null. */
    String salleLibre(LocalDateTime dh) throws SQLException {
        String sql = "SELECT s.id_salle FROM SALLE s WHERE NOT EXISTS (SELECT 1 FROM RENDEZ_VOUS r "
                   + "WHERE r.id_salle = s.id_salle AND r.date_heure = ? AND r.statut <> 'annule') ORDER BY s.numero LIMIT 1";
        try (PreparedStatement ps = bd.prepareStatement(sql)) {
            ps.setTimestamp(1, Timestamp.valueOf(dh));
            ResultSet rs = ps.executeQuery();
            return rs.next() ? rs.getString(1) : null;
        }
    }

    /** Identifiant suivant : RDV001, RDV002, ... */
    String nouvelId() throws SQLException {
        try (Statement st = bd.createStatement();
             ResultSet rs = st.executeQuery("SELECT COALESCE(MAX(CAST(SUBSTRING(id_rdv FROM 4) AS INTEGER)), 0) + 1 FROM RENDEZ_VOUS")) {
            rs.next();
            return String.format("RDV%03d", rs.getInt(1));
        }
    }

    static String aleatoire(int n) {
        String alphabet = "ABCDEF0123456789";
        SecureRandom r = new SecureRandom();
        StringBuilder sb = new StringBuilder();
        for (int i = 0; i < n; i++) sb.append(alphabet.charAt(r.nextInt(alphabet.length())));
        return sb.toString();
    }

    /** Un paramètre ne contient que des lettres, chiffres, espaces et - _ ' : . (64 caractères maximum). */
    static final java.util.regex.Pattern CHAMP_VALIDE = java.util.regex.Pattern.compile("[\\p{L}0-9 _'.:-]{1,64}");

    static boolean nbParams(String[] c, int n) { return c.length == n + 1 && Arrays.stream(c).noneMatch(String::isBlank); }
    static String erreurParams() { return "400|ERREUR|PARAMETRES_INVALIDES"; }

    static void log(String poste, String msg) {
        System.out.println("[" + LocalTime.now().format(DateTimeFormatter.ofPattern("HH:mm:ss")) + "] [" + poste + "] " + msg);
    }
}
