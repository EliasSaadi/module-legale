# Vérification du module dans Docker

Depuis la racine du dépôt, lance le projet Compose réservé aux tests.

```powershell
docker compose --env-file tests/docker.env.testing -p module-legal-test -f compose.yaml -f compose.test.yaml up --build --abort-on-container-exit --exit-code-from qa
```

Le service de test appelle Symfony sur `http://legal-module.test`. Le site HTML fictif du test navigateur répond sur `http://site-legal.test:4173` pendant la suite. Les alias `.test` sont réservés au réseau Compose. Compose monte les données PostgreSQL du projet de test en mémoire, et aucun port de ce projet n’est publié sur la machine. Les valeurs d’environnement fournies sont réservées à ces conteneurs. Les rapports se trouvent dans `tests/results/html/index.html`. Les échecs conservent les traces dans `tests/results/test-results`. La variable `LEGAL_TEST_REPORT_DIR` permet de choisir un autre dossier pour un lancement direct avec Compose.

La suite backend vérifie par HTTP la session, le CSRF, la diffusion des documents, les preuves, les choix de consentement, le connecteur, les demandes RGPD, la marketplace et le catalogue des obligations. Chromium vérifie la publication depuis l’administration React, le parcours Twig avec JavaScript désactivé et l’effet des choix de consentement sur les scripts d’un site indépendant.

Pour exécuter une seule partie, démarre le même projet isolé puis lance le conteneur Playwright avec `npm run test:back` ou `npm run test:front`.

```powershell
docker compose --env-file tests/docker.env.testing -p module-legal-test -f compose.yaml -f compose.test.yaml run --build --rm qa npm run test:front
```

Le fichier [proskage-legal-v1.json](fixtures/proskage-legal-v1.json) contient un export fictif pour vérifier la commande de reprise sur une seconde instance vierge. Le résultat attendu est un document avec la version 1.1 publiée, la version 1.0 archivée et la version 1.2 conservée en brouillon.

```powershell
docker compose --env-file tests/docker.env.testing -p module-legal-import-test -f compose.yaml -f compose.test.yaml run --build --rm --volume ./tests/fixtures:/fixtures:ro app php bin/console app:legal:import /fixtures/proskage-legal-v1.json
docker compose --env-file tests/docker.env.testing -p module-legal-import-test -f compose.yaml -f compose.test.yaml down
```

Après vérification, retire les conteneurs et le réseau du projet de test avec la commande suivante. Les rapports locaux restent consultables.

```powershell
docker compose --env-file tests/docker.env.testing -p module-legal-test -f compose.yaml -f compose.test.yaml down
```

## GitHub Actions et GitLab CI

Les deux pipelines utilisent `bash tests/ci.sh` avec un projet Compose propre au job. Chaque exécution crée un dossier `tests/results-ci/<projet>/run.*` pour le journal `compose.log`, le rapport `html/index.html` et les traces `test-results/`. Le script affiche ce chemin, conserve le statut de la suite et retire le projet Compose à la fin. Les pipelines collectent les rapports et les traces du job même en cas d’échec, avec une durée de conservation configurée à 14 jours.

Le script exécute Playwright avec l’UID et le GID de l’appelant sur Linux. Depuis Git Bash sur Windows avec Docker Desktop, il utilise `0:0`. La variable `LEGAL_TEST_USER` permet de fournir explicitement un autre couple UID/GID si les permissions du dossier monté l’exigent.

GitHub Actions utilise l’environnement hébergé `ubuntu-24.04`, qui inclut Docker et Compose. GitLab CI attend un runner **Linux dédié** étiqueté `docker-compose` avec l’exécuteur **Shell**, Bash et Docker Compose 2.24.4 ou supérieur. Le compte du runner doit pouvoir utiliser le moteur Docker. Sur GitLab, réserve ce runner aux projets de confiance, car les scripts Shell s’exécutent directement sur son hôte. [Environnement GitHub](https://github.com/actions/runner-images/blob/main/images/ubuntu/Ubuntu2404-Readme.md) · [Exécuteur Shell GitLab](https://docs.gitlab.com/runner/executors/shell/)
