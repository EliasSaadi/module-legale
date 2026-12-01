# Contrat d’intégration

Le service juridique est un projet autonome. L’instance Docker utilise Symfony 7.4 LTS avec PHP 8.5 et PostgreSQL. Twig sert les documents et formulaires publics. Le back-office utilise React et TypeScript. Le bandeau est un script autonome. Les applications clientes se raccordent par HTTP.

## Conventions de réalisation

- Le conteneur HTTP s’appelle `app` et écoute sur le port interne `80`. Le port local de développement est `18807`. Les instances de tests utilisent leur propre projet Compose et leur propre volume.
- Le service fonctionne avec les paramètres `APP_ENV`, `APP_SECRET`, `DATABASE_URL`, `LEGAL_PUBLIC_ORIGIN`, `LEGAL_SITE_ORIGIN`, `LEGAL_ALLOWED_ORIGINS`, `LEGAL_ADMIN_PASSWORD` et `LEGAL_CONNECTOR_TOKEN`. `LEGAL_TRUSTED_PROXIES` contient les adresses des reverse proxies de confiance si nécessaire. Le réseau de test fournit les alias `http://legal-module.test` pour le service et `http://site-legal.test:4173` pour le site fictif.
- Le code utilise le module Node du dépôt parent comme référence fonctionnelle et le module Laravel historique comme source de reprise documentaire. Le format d’export existant est `proskage-legal-v1`.
- Les noms de sélecteurs de formulaires et les réponses HTTP s’appuient sur les parcours ci-dessous. Les applications clientes et le test navigateur utilisent ces points d’entrée.

## Pages et intégration publiques

| Route | Contrat |
| --- | --- |
| `GET /health` | JSON `{"status":"ok"}` lorsque le service répond. |
| `GET /` | Index Twig, liens directs vers les documents et demandes actives. |
| `GET /pages/{key}?lang=fr` | Document publié en HTML, avec langue et version. Une version en brouillon ou masquée renvoie 404. |
| `GET /rights?type=withdraw` | Formulaire HTML utilisable avec JavaScript désactivé. Les autres types incluent `access`, `erase`, `report` et `appeal` selon le profil. |
| `POST /rights` | Vérification puis confirmation du dépôt avec protection CSRF. Les champs sont `type`, `name`, `email`, `details` et `reference` lorsque pertinent. La confirmation donne accès à un accusé téléchargeable avec la même session, sans dépendance JavaScript. Pour une rétractation, l’accusé reprend la déclaration et son horodatage UTC. |
| `GET /embed.js` | Script interopérable avec les sites HTML. Choix par finalité, refus, accord et retrait. |
| `GET /v1/site` | JSON `name`, `documents`, `requestTypes` et `consent`, compatible avec le script existant. |
| `GET /v1/legal/settings` | Mentions structurées compatibles avec le frontend Proskage. |
| `GET /v1/legal/documents` et `GET /v1/legal/documents/{key}` | Versions publiques uniquement. Les éditions internes et leurs auteurs sont réservés au back-office. |
| `POST /v1/consents` et `POST /v1/consents/restore` | Choix valides pour la révision et l’origine prévues. Réponses de l’API du module Node. |
| `POST /v1/requests` | Entrée JSON optionnelle pour les sites autorisés, compatible avec le contrat existant. |

Une page HTML distante associe les scripts facultatifs avec `type="text/plain"`, `data-legal-category` et `data-legal-src`. Le test doit démontrer qu’un script reste inerte avant le choix et après un refus, et qu’il s’active après un accord valide.

## Administration React

Connexion à `/admin/login` avec une page de formulaire Symfony, un champ Mot de passe administrateur nommé `_password` et un bouton Se connecter. Une session ouverte donne accès à `/admin` et à `/v1/admin/*`. Le point `GET /v1/admin/session` expose le jeton pour les écritures avec l’en-tête `X-Legal-CSRF`.

Les groupes affichés dans le back-office sont Configuration, Documents, Obligations, Demandes, Vendeurs et Preuves et journal. La connexion, la configuration, la création et la publication d’un texte, puis la consultation des demandes sont les parcours navigateur prioritaires.

Les endpoints `/v1/admin/state`, `/v1/admin/config`, `/v1/admin/documents/{key}/versions`, `/v1/admin/documents/{key}/versions/{id}/publish`, `/v1/admin/requests/{id}`, `/v1/admin/sellers/{ref}` et `/v1/admin/proofs?kind=consent&id={id}` gardent les formes du module précédent. Tester la création d’un brouillon, son invisibilité publique, sa publication et sa restitution en HTML. Les écritures sont réservées à une session authentifiée et à son jeton CSRF.

## Connecteurs

Le site récupère les actions métier au moyen d’un jeton Bearer et de `POST /v1/connector/claim`. Il rend le résultat à `POST /v1/connector/tasks/{id}/result`. La vérification documentée et l’identifiant interne du site précèdent l’envoi d’une action d’effacement ou de portabilité. `POST /v1/connector/acceptances` conserve la version effectivement acceptée. `GET /v1/connector/sellers/{ref}` restitue l’état du contrôle vendeur. Les requêtes en doublon et l’attribution concurrente des tâches font partie des régressions à surveiller.

## Habillage

Le fichier `public/assets/legal.css` fournit le style commun en noir, blanc et niveaux de gris. Les pages Twig utilisent une enveloppe `legal-page`. Le back-office utilise `legal-shell`, `legal-sidebar`, `legal-nav`, `legal-content` et `legal-panel`. Les composants partagés utilisent les éléments sémantiques et les classes `legal-button`, `legal-button--primary`, `legal-field`, `legal-actions`, `legal-status` et `legal-table`.
