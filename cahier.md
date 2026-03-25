# 📘 **CAHIER DES CHARGES FONCTIONNEL & TECHNIQUE**

# **CELPA-J Digital Hub**

---

## 🎯 Présentation générale

Le **CELPA-J Digital Hub** est une application web modulaire destinée à la digitalisation complète du département de la jeunesse. Le système remplace les outils manuels (cahiers, livrets COSE-J, fiches papier, reçus écrits à la main, états de besoin verbaux) par une plateforme centralisée permettant la gestion des membres, des finances, de la solidarité, de la logistique, de la communication, ainsi que du suivi des présences aux cultes et événements. Chaque opération est sécurisée, horodatée, attribuée à un responsable identifié et conservée dans un historique afin de garantir la transparence, la traçabilité et la bonne gouvernance.

L’application sépare clairement **l’espace interne sécurisé (back-office par rôles RBAC)** et **l’espace public (front-office)**. Les documents officiels (cartes de membre, reçus, rapports) sont générés automatiquement en PDF avec QR code pour vérification. Le système prend en charge les paiements en **CDF (FC) et USD**, avec gestion dynamique des taux de change historiques. Le portail public permet la consultation libre des informations non sensibles, l’inscription à distance, les interactions sociales (likes/commentaires après Google Login), la newsletter et la diffusion des programmes comme un site d’actualités professionnel.

---

# 🧩 Architecture modulaire du système

L’application est organisée en modules indépendants afin de garantir la maintenabilité, l’évolutivité et la clarté métier :

- **core** : fondation technique, services communs, sécurité, templates
- **auth_app** : authentification, rôles, sessions, Google OAuth, sécurité
- **identity_app** : gestion des membres et identité numérique
- **cosej_app** : solidarité et livret numérique COSE-J
- **finance_app** : caisse, paiements, reçus, dépenses, devises
- **logistics_app** : matériel, services, états de besoin
- **comms_app** : communication, actualités, médias, interactions
- **attendance_app** : protocoles et présence aux cultes/événements
- **public_app** : portail visiteurs et interactions publiques

---

# ⚙️ Modules et responsabilités détaillées

## core (Noyau technique)

Fournit les services transversaux nécessaires à tous les modules : connexion sécurisée PDO/MySQL, gestion des sessions, helpers globaux, génération de QR codes, gestion des uploads, logs système, middleware de protection des routes, gestion des erreurs, templates communs (header, sidebar, footer), configuration globale et paramètres dynamiques du système.

---

## auth_app (Authentification & Sécurité)

Gère tous les accès sécurisés.
Authentification email/mot de passe (password_hash), gestion des rôles RBAC, redirection automatique vers dashboards spécifiques, réinitialisation via PHPMailer, connexion Google OAuth pour visiteurs, protection contre accès non autorisés, désactivation de comptes agents, gestion des sessions multiples et journal d’activité.

---

## identity_app (Secrétariat / Membres)

Gère l’identité numérique complète des membres.
Inscription interne et publique, validation des demandes, génération automatique de matricule, gestion des photos, stockage des informations familiales (père, mère, tuteur, contacts d’urgence), attribution du poste, édition de profil, génération de cartes avec photo + QR, impression individuelle ou par lot, vérification publique via matricule/QR.

---

## cosej_app (Solidarité – Livret numérique)

Digitalise le carnet COSE-J.
Choix de catégorie de contribution, enregistrement des paiements libres, conversion automatique en unités hebdomadaires, gestion multi-devise, calcul des soldes cumulés, historique détaillé, gestion des prêts sans intérêt, validation, upload de preuves, espace personnel “Mon carnet” pour consultation en temps réel.

---

## finance_app (Caisse & Trésorerie)

Gère tous les flux financiers hors COSE-J.
Enregistrement des paiements (cotisations, loyers, projets), gestion des devises CDF/USD, taux de change historiques, génération de reçus PDF avec photo, identité, encaisseur, horodatage, QR code, impression groupée, gestion des dépenses validées, rapports financiers, statistiques multi-devise.

---

## logistics_app (Logistique)

Gère le matériel et les services.
Inventaire (chaises, sono, projecteurs…), gestion des consommables, planification logistique, création d’états de besoin, workflow de validation (logistique → trésorier → caissier), suivi du statut (attente, validé, payé, livré), historique.

---

## comms_app (Communication & médias)

Gère la diffusion officielle.
Publication d’actualités/programmes, éditeur riche, galeries d’images, pages individuelles, likes/commentaires, modération, SEO, partage réseaux sociaux, gestion newsletter et campagnes mail.

---

## attendance_app (Protocoles & Présence)

Suit la fréquentation des cultes et événements.
Scan QR ou matricule pour membres, enregistrement visiteurs anonymes, liaison présence ↔ événement, comptage automatique, calcul des taux de fréquentation, rapports statistiques internes, historique par date, activité et type de participant.

---

## public_app (Portail visiteurs)

Interface accessible sans authentification interne.
Consultation liste des membres (infos limitées), vérification de carte, lecture actualités, likes/commentaires après Google Login, inscription à distance, abonnement newsletter, partage réseaux sociaux.
⚠️ Aucune statistique interne sensible n’est visible publiquement.

---

# 👥 Rôles utilisateurs et responsabilités

## Super Admin (Contrôle total du système)

Possède tous les privilèges sans restriction.
Peut gérer les utilisateurs, créer/modifier/supprimer/désactiver tout agent, modifier rôles, configurer devises et taux, voir toutes les statistiques et rapports, gérer newsletters, sauvegardes, paramètres globaux.
Dispose également d’un **contrôle complet du design (UI/UX)** : modifier textes, images, logos, couleurs, menus, pages statiques, contenus, paramètres visuels, thèmes, mise en page et configuration générale du site.

---

## Admin

Assiste le Super Admin dans l’administration générale.
Gère utilisateurs, valide inscriptions, modère commentaires, consulte rapports, supervise modules sans accès aux paramètres critiques du système.

---

## Secrétaire

Gère membres et identités.
Enregistre membres, met à jour profils, valide demandes, génère cartes, imprime documents, vérifie informations familiales.

---

## Trésorier

Responsable solidarité et validation financière.
Supervise COSE-J, valide prêts, contrôle états de besoin, consulte rapports financiers détaillés.

---

## Caissier

Responsable des encaissements.
Enregistre paiements, génère reçus, gère dépenses approuvées, tient la caisse quotidienne.

---

## Logistique

Gère matériel et services.
Maintient inventaire, prépare activités, crée états de besoin, suit livraisons.

---

## Communication

Gère contenus publics.
Publie actualités/programmes, modère interactions, diffuse newsletters, gère médias.

---

## Protocole (Accueil & Présence)

Gère la fréquentation.
Enregistre présences, scanne QR, saisit visiteurs anonymes, produit statistiques de participation.

---

## Visiteur

Accès public uniquement.
Consulte contenus, interagit après Google Login, s’inscrit, s’abonne newsletter, vérifie cartes.

---

# 🔐 Exigences transversales

- Sécurité RBAC stricte
- Historique complet des actions
- Multi-devise avec taux historiques
- Documents PDF officiels
- QR codes vérifiables
- Sauvegardes régulières
- Responsive design
- Optimisé connexion lente
- Architecture modulaire évolutive

---

# 🧠 MASTER PROMPT DE DÉVELOPPEMENT

**Rôle :** Architecte logiciel senior expert PHP natif + MySQL + Tailwind + PHPMailer.
**Méthode :** développement progressif, phase par phase, validation obligatoire avant suite.
**Objectif :** construire le CELPA-J Digital Hub selon ce cahier des charges complet, en respectant la modularité, la sécurité RBAC, la génération de documents PDF, la gestion multi-devise, le portail public interactif, le suivi des présences et le contrôle total du Super Admin sur l’apparence et la configuration du système.
