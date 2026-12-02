// Back-end Java du formulaire de contact (Java 11+, aucune dépendance).
// Lancer : java ContactServer.java   puis ouvrir http://localhost:8080/
// Il sert les fichiers du dossier et traite le formulaire sur /ph.php,
// comme la version PHP, donc index.html fonctionne sans modification.

import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpServer;

import java.io.IOException;
import java.io.OutputStream;
import java.net.InetSocketAddress;
import java.net.URLDecoder;
import java.nio.charset.StandardCharsets;
import java.nio.file.*;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.HashMap;
import java.util.Map;
import java.util.regex.Pattern;

public class ContactServer {

    private static final int PORT = 8080;
    private static final Path DOSSIER = Paths.get(".").toAbsolutePath().normalize();
    private static final Path FICHIER_CSV = DOSSIER.resolve("messages.csv");
    private static final Pattern EMAIL = Pattern.compile("^[^@\\s]+@[^@\\s]+\\.[^@\\s]+$");

    public static void main(String[] args) throws IOException {
        HttpServer serveur = HttpServer.create(new InetSocketAddress(PORT), 0);
        serveur.createContext("/ph.php", ContactServer::traiterContact);
        serveur.createContext("/", ContactServer::servirFichier);
        serveur.start();
        System.out.println("Serveur démarré : http://localhost:" + PORT + "/index.html");
    }

    // ---------- Formulaire ----------

    private static void traiterContact(HttpExchange ex) throws IOException {
        if (!"POST".equals(ex.getRequestMethod())) {
            repondreJson(ex, 405, false, "Méthode non autorisée.");
            return;
        }

        String corps = new String(ex.getRequestBody().readAllBytes(), StandardCharsets.UTF_8);
        Map<String, String> champs = lireFormulaire(corps);

        String nom = champs.getOrDefault("nom", "").trim();
        String email = champs.getOrDefault("email", "").trim();
        String message = champs.getOrDefault("message", "").trim();

        if (nom.isEmpty() || email.isEmpty() || message.isEmpty()) {
            repondreJson(ex, 400, false, "Tous les champs sont obligatoires.");
            return;
        }
        if (!EMAIL.matcher(email).matches()) {
            repondreJson(ex, 400, false, "Adresse email invalide.");
            return;
        }
        if (nom.length() > 100 || message.length() > 2000) {
            repondreJson(ex, 400, false, "Nom ou message trop long.");
            return;
        }

        try {
            enregistrer(nom, email, message);
        } catch (IOException e) {
            repondreJson(ex, 500, false, "Impossible d'enregistrer le message.");
            return;
        }
        repondreJson(ex, 200, true, "Merci " + nom + ", votre message a bien été envoyé !");
    }

    private static synchronized void enregistrer(String nom, String email, String message) throws IOException {
        StringBuilder ligne = new StringBuilder();
        if (!Files.exists(FICHIER_CSV)) {
            ligne.append("date,nom,email,message\n");
        }
        String date = LocalDateTime.now().format(DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm:ss"));
        ligne.append(csv(date)).append(',')
             .append(csv(nom)).append(',')
             .append(csv(email)).append(',')
             .append(csv(message)).append('\n');
        Files.writeString(FICHIER_CSV, ligne, StandardCharsets.UTF_8,
                StandardOpenOption.CREATE, StandardOpenOption.APPEND);
    }

    private static String csv(String valeur) {
        return "\"" + valeur.replace("\"", "\"\"") + "\"";
    }

    private static Map<String, String> lireFormulaire(String corps) {
        Map<String, String> champs = new HashMap<>();
        for (String paire : corps.split("&")) {
            if (paire.isEmpty()) continue;
            int i = paire.indexOf('=');
            String cle = i >= 0 ? paire.substring(0, i) : paire;
            String val = i >= 0 ? paire.substring(i + 1) : "";
            champs.put(URLDecoder.decode(cle, StandardCharsets.UTF_8),
                       URLDecoder.decode(val, StandardCharsets.UTF_8));
        }
        return champs;
    }

    private static void repondreJson(HttpExchange ex, int code, boolean ok, String message) throws IOException {
        String json = "{\"ok\":" + ok + ",\"message\":\"" + echapperJson(message) + "\"}";
        envoyer(ex, code, "application/json; charset=utf-8", json.getBytes(StandardCharsets.UTF_8));
    }

    private static String echapperJson(String s) {
        StringBuilder sb = new StringBuilder();
        for (char c : s.toCharArray()) {
            switch (c) {
                case '"':  sb.append("\\\""); break;
                case '\\': sb.append("\\\\"); break;
                case '\n': sb.append("\\n"); break;
                case '\r': sb.append("\\r"); break;
                case '\t': sb.append("\\t"); break;
                default:
                    if (c < 0x20) sb.append(String.format("\\u%04x", (int) c));
                    else sb.append(c);
            }
        }
        return sb.toString();
    }

    // ---------- Fichiers statiques ----------

    private static void servirFichier(HttpExchange ex) throws IOException {
        String chemin = ex.getRequestURI().getPath();
        if (chemin.equals("/")) chemin = "/index.html";

        Path fichier = DOSSIER.resolve(chemin.substring(1)).normalize();
        String nomFichier = fichier.getFileName() == null ? "" : fichier.getFileName().toString();

        // Interdit de sortir du dossier et de lire les messages ou le code source.
        if (!fichier.startsWith(DOSSIER) || !Files.isRegularFile(fichier)
                || nomFichier.endsWith(".csv") || nomFichier.endsWith(".java") || nomFichier.endsWith(".php")) {
            envoyer(ex, 404, "text/plain; charset=utf-8", "404 - Introuvable".getBytes(StandardCharsets.UTF_8));
            return;
        }
        envoyer(ex, 200, typeMime(nomFichier), Files.readAllBytes(fichier));
    }

    private static String typeMime(String nom) {
        if (nom.endsWith(".html")) return "text/html; charset=utf-8";
        if (nom.endsWith(".css")) return "text/css; charset=utf-8";
        if (nom.endsWith(".js")) return "text/javascript; charset=utf-8";
        if (nom.endsWith(".png")) return "image/png";
        if (nom.endsWith(".jpg") || nom.endsWith(".jpeg")) return "image/jpeg";
        if (nom.endsWith(".svg")) return "image/svg+xml";
        return "application/octet-stream";
    }

    private static void envoyer(HttpExchange ex, int code, String type, byte[] donnees) throws IOException {
        ex.getResponseHeaders().set("Content-Type", type);
        ex.sendResponseHeaders(code, donnees.length);
        try (OutputStream out = ex.getResponseBody()) {
            out.write(donnees);
        }
    }
}
