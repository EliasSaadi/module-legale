# Module légal

Service autonome pour publier les documents légaux d’un site, enregistrer les choix de consentement et traiter les demandes liées aux données personnelles, aux contrats et à la modération. Chaque site dispose de son instance et de sa propre base.

Le service utilise Symfony 7.4 LTS, PHP 8.5 et PostgreSQL 16. Twig sert les documents et formulaires publics en HTML. React et TypeScript servent le back-office. Le script de consentement s’intègre par une balise HTML.

## Installation locale avec Docker

Depuis le dossier du module, copie `.env.example` vers `.env.local` et renseigne les valeurs du tableau. Pour générer une valeur aléatoire sur 64 caractères depuis Docker, exécute `docker run --rm php:8.5-apache php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`.

| Variable | Rôle |
| --- | --- |
| `APP_SECRET` | Secret Symfony unique |
| `POSTGRES_PASSWORD` | Mot de passe PostgreSQL, à générer sous forme hexadécimale pour la DSN Compose |
| `LEGAL_ADMIN_PASSWORD` | Mot de passe du compte administrateur local |
| `LEGAL_CONNECTOR_TOKEN` | Jeton distinct pour les connexions serveur à serveur, à renseigner lorsque le connecteur est utilisé |
| `LEGAL_PUBLIC_ORIGIN` | Origine du module vue par le navigateur |
| `LEGAL_SITE_ORIGIN` | Origine du site qui intègre le script |
| `LEGAL_ALLOWED_ORIGINS` | Autres origines autorisées, séparées par une virgule |
| `LEGAL_PORT` | Port local publié, `18807` par défaut |
| `LEGAL_TRUSTED_PROXIES` | Adresses IP ou réseaux CIDR des reverse proxies de confiance. Laisse vide pour une connexion directe. |

```sh
docker compose --env-file .env.local up --build -d --wait
```

Ouvre [le back-office](http://localhost:18807/admin) pour configurer ton site et publier ses documents. Le service d’application applique les migrations à son démarrage. La base utilise le volume Docker `legal-db`.

Sur un hôte qui héberge plusieurs sites, donne à chaque installation son fichier d’environnement, son port et son nom de projet Compose via `-p`.

Pour une installation publique, configure un nom de domaine dédié et place le service derrière un reverse proxy HTTPS. Règle `LEGAL_PUBLIC_ORIGIN` sur cette origine et renseigne `LEGAL_TRUSTED_PROXIES` avec les adresses du proxy telles qu’elles sont vues par le conteneur. Le proxy doit fixer les en-têtes `X-Forwarded-For`, `X-Forwarded-Proto` et `X-Forwarded-Port` à partir de la connexion entrante. [Configuration Symfony des reverse proxies](https://symfony.com/doc/7.4/deployment/proxies.html)

## Intégration dans un site

Remplace le domaine dans cet exemple par `LEGAL_PUBLIC_ORIGIN`. Le site doit être déclaré parmi les origines de l’instance.

```html
<script src="https://legal.example.com/embed.js" defer></script>
<nav data-legal-links aria-label="Informations légales">
  <a href="https://legal.example.com/">Informations légales</a>
</nav>
<script type="text/plain"
        data-legal-category="mesure"
        data-legal-src="/assets/mesure-audience.js"></script>
```

Déclare la finalité `mesure` dans l’administration. Applique le même mécanisme aux traceurs conditionnés au consentement. Les liens directs vers les documents et formulaires Twig restent utilisables avec JavaScript désactivé.

Les sites qui gèrent leur propre bouton de préférences peuvent appeler `window.LegalModule.openPreferences()`. Les applications peuvent écouter `legal:consent-change` et lire `event.detail.choices`. Autorise l’origine du module dans `script-src`, `connect-src` et `style-src` si le site utilise une Content Security Policy.

## Intégration à Proskage

La [commande d’export fournie](integrations/proskage/ExportLegalModule.php) produit le format JSON `proskage-legal-v1`. L’import reprend les réglages, brouillons, versions publiées et versions archivées sur une instance vierge.

```sh
docker compose --env-file .env.local cp ./proskage-legal.json app:/tmp/proskage-legal.json
docker compose --env-file .env.local exec -T app php bin/console app:legal:import /tmp/proskage-legal.json
```

Le frontend Proskage raccordé au module utilise `VITE_LEGAL_MODULE_URL` avec son origine publique. Relance la compilation de Proskage avec cette valeur et déclare l’origine de Proskage dans l’instance. Les [routes et formats attendus](CONTRAT.md) sont communs au script d’intégration et aux tests.

## Catalogue et responsabilités

Le [catalogue](config/legal-rules.json) propose une première couverture des règles françaises et communes à l’Union européenne selon le profil déclaré. Chaque fiche précise le champ d’application, l’action, son responsable et la source officielle. Le calendrier 2027 comprend notamment l’AI Act, le Data Act, le Cyber Resilience Act, la facturation électronique et des obligations propres à certains produits. De nouvelles règles nationales ou sectorielles peuvent être ajoutées au catalogue avec leurs critères et leurs sources. L’exploitant qualifie son activité, prépare les textes et traite les décisions.

Le module recueille les demandes et conserve leurs preuves. Un connecteur authentifié relie les demandes au système qui réalise l’action, par exemple l’export des données personnelles. Le module prépare les accusés de rétractation et place leur envoi sur support durable dans la file du connecteur. La marketplace consulte l’état de vérification des vendeurs et applique ses décisions dans son parcours. La facturation et les déclarations sectorielles s’effectuent dans les systèmes métier de l’exploitant.

## Développement et tests

La [maquette](design/maquette.html) présente l’interface monochrome. Le dépôt comprend des [tests HTTP et des tests navigateur](tests/README.md) lancés avec Docker Compose dans une instance dédiée.
