// Nuit de l'Info — script du site
// 1. Barre de progression et frise de la nuit (16h30 -> 8h00)
// 2. Formulaire de contact :
//    - en local : envoyé à ph.php (PHP) ou à ContactServer.java
//    - sur le lien en ligne (claude.ai) : enregistré dans la base de l'artifact

(function () {
    "use strict";

    // ---------- 1. La nuit ----------

    var DEBUT = 16 * 60 + 30;           // 16h30 en minutes
    var FIN = 8 * 60;                   // 8h00
    var DUREE = (24 * 60 - DEBUT) + FIN; // 930 minutes

    // Minutes écoulées depuis 16h30, ou null s'il fait jour.
    function minutesDeNuit(heures, minutes) {
        var m = heures * 60 + minutes;
        if (m >= DEBUT) return m - DEBUT;
        if (m <= FIN) return m + (24 * 60 - DEBUT);
        return null;
    }

    function majNuit() {
        var maintenant = new Date();
        var ecoule = minutesDeNuit(maintenant.getHours(), maintenant.getMinutes());
        var etat = document.getElementById("etat-nuit");
        var rempli = document.getElementById("rempli-nuit");

        if (ecoule === null) {
            var avant = DEBUT - (maintenant.getHours() * 60 + maintenant.getMinutes());
            var h = Math.floor(avant / 60);
            var min = avant % 60;
            etat.textContent = "Il fait jour. La nuit commence dans " +
                (h > 0 ? h + " h " : "") + min + " min, à 16h30.";
            rempli.style.width = "0%";
        } else {
            var pourcent = Math.round((ecoule / DUREE) * 100);
            var reste = DUREE - ecoule;
            etat.textContent = "La nuit est en cours : " + pourcent + " % écoulés, encore " +
                Math.floor(reste / 60) + " h " + (reste % 60) + " min avant le lever du soleil.";
            rempli.style.width = pourcent + "%";
        }

        // Frise : étapes passées et étape en cours
        var etapes = document.querySelectorAll("#frise li");
        var derniere = null;
        etapes.forEach(function (li) {
            var p = li.getAttribute("data-heure").split(":");
            var t = minutesDeNuit(Number(p[0]), Number(p[1]));
            li.classList.remove("passe", "maintenant");
            if (ecoule !== null && t !== null && t <= ecoule) {
                li.classList.add("passe");
                derniere = li;
            }
        });
        if (derniere) derniere.classList.add("maintenant");
    }

    majNuit();
    setInterval(majNuit, 60 * 1000);

    // ---------- 2. Formulaire ----------

    var form = document.getElementById("form-contact");
    var zone = document.getElementById("message-confirmation");
    var bouton = form.querySelector("button");
    var EMAIL = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;

    function enLigne() {
        return !!(window.claude && typeof window.claude.use === "function");
    }

    function afficher(texte, ok) {
        zone.textContent = texte;
        zone.className = ok ? "ok" : "erreur";
    }

    function avecDelai(promesse, ms) {
        return Promise.race([
            promesse,
            new Promise(function (_, rejeter) {
                setTimeout(function () { rejeter(new Error("delai")); }, ms);
            })
        ]);
    }

    // Version locale : PHP (ph.php) ou Java (ContactServer.java)
    async function envoyerAuServeur(donnees) {
        var reponse;
        try {
            reponse = await fetch(form.getAttribute("action"), {
                method: "POST",
                body: new URLSearchParams(donnees)
            });
        } catch (e) {
            throw new Error("Le serveur ne répond pas. Lancez « php -S localhost:8000 » dans le dossier du site, puis ouvrez http://localhost:8000");
        }
        var data;
        try {
            data = await reponse.json();
        } catch (e) {
            throw new Error("Réponse inattendue du serveur. Ouvrez le site avec http://localhost:8000 et non en double-cliquant sur le fichier.");
        }
        if (!data.ok) throw new Error(data.message);
        return data.message;
    }

    // Version en ligne : base de données de l'artifact
    async function envoyerEnLigne(donnees) {
        var db = await window.claude.use("db");
        var user = await window.claude.use("user");
        var id = user ? await user.id() : null;
        if (!db || !id) {
            throw new Error("Pour envoyer un message, connectez-vous à claude.ai avec un compte qui a accès à ce site.");
        }
        var ref = db.doc("messages/" + id);
        var snap = await avecDelai(ref.get(), 10000);
        var ancien = snap.exists ? snap.data() : null;
        var envois = ancien && Array.isArray(ancien.envois) ? ancien.envois.slice(-49) : [];
        var date = new Date().toISOString();
        envois.push({ message: donnees.message, date: date });
        await avecDelai(ref.set({
            nom: donnees.nom,
            email: donnees.email,
            envois: envois,
            dernier: date
        }), 10000);
        return "Merci " + donnees.nom + ", votre message a bien été envoyé !";
    }

    form.addEventListener("submit", async function (e) {
        e.preventDefault();
        var donnees = {
            nom: form.nom.value.trim(),
            email: form.email.value.trim(),
            message: form.message.value.trim()
        };
        if (!donnees.nom || !donnees.email || !donnees.message) {
            afficher("Tous les champs sont obligatoires.", false);
            return;
        }
        if (!EMAIL.test(donnees.email)) {
            afficher("Adresse email invalide.", false);
            return;
        }

        bouton.disabled = true;
        zone.className = "";
        zone.textContent = "Envoi en cours...";
        try {
            var texte = enLigne() ? await envoyerEnLigne(donnees) : await envoyerAuServeur(donnees);
            afficher(texte, true);
            form.reset();
        } catch (err) {
            var msg = err && err.message;
            if (enLigne() && (!msg || msg === "delai" || err.code)) {
                msg = "L'envoi n'a pas abouti. Vérifiez que vous êtes connecté et que vous avez le droit d'écrire sur ce site, puis réessayez.";
            }
            afficher(msg || "L'envoi n'a pas abouti. Réessayez.", false);
        } finally {
            bouton.disabled = false;
        }
    });

    // ---------- 3. Messages reçus (propriétaire, en ligne seulement) ----------

    async function afficherBoite() {
        if (!enLigne()) return;
        var user = await window.claude.use("user");
        if (!user || !(await user.isOwner())) return;
        var db = await window.claude.use("db");
        if (!db) return;

        var boite = document.getElementById("boite");
        var liste = document.getElementById("liste-messages");
        var vide = document.getElementById("boite-vide");
        boite.hidden = false;
        vide.textContent = "Chargement des messages...";
        var minuteur = setTimeout(function () {
            vide.textContent = "Les messages ne se chargent pas pour le moment.";
        }, 10000);

        db.collection("messages").orderBy("dernier", "desc").onSnapshot(function (snap) {
            clearTimeout(minuteur);
            liste.textContent = "";
            vide.hidden = !snap.empty;
            vide.textContent = "Aucun message pour l'instant.";
            snap.docs.forEach(function (doc) {
                var d = doc.data() || {};
                (d.envois || []).slice().reverse().forEach(function (envoi) {
                    var li = document.createElement("li");
                    var qui = document.createElement("span");
                    qui.className = "qui";
                    qui.textContent = String(d.nom || "?") + " · " + String(d.email || "");
                    var quand = document.createElement("span");
                    quand.className = "quand";
                    quand.textContent = new Date(envoi.date).toLocaleString("fr-FR");
                    var texte = document.createElement("p");
                    texte.className = "texte";
                    texte.textContent = String(envoi.message || "");
                    li.append(qui, quand, texte);
                    liste.append(li);
                });
            });
        }, function () {
            clearTimeout(minuteur);
            vide.hidden = false;
            vide.textContent = "Les messages ne se chargent pas pour le moment.";
        });
    }

    afficherBoite();
})();
