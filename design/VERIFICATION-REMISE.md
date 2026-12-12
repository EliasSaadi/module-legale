# Vérification avant remise du module légal

Audit du 9 décembre 2026, mis à jour le 13 décembre 2026. Le relevé porte sur 222 cadres des neuf pages de maquettes et 80 cadres de prototype. Les dimensions, les libellés et les destinations des interactions ont été relevés dans Figma. Le parcours HTML a fait l’objet d’une lecture du code Twig et du contrôleur public. Le [résultat du parcours sans JavaScript](#essai-du-parcours-public-sans-javascript) est consigné ci-dessous. [Cahier des vues, critères de remise](CAHIER-DES-VUES.md#criteres-de-remise) · [Fichier Module Légal][figma] · [Captures des onze cadres ajoutés](captures-finales/)

## Maquettes à remettre

| Point du cahier | Verdict | Cadres Figma | Constat ou manque |
| --- | --- | --- | --- |
| Une vue ordinateur et une vue mobile par gabarit, avec les variantes décrites | **Oui** | [Public – Documents · 10 · 1440][public-cgu] et [390][public-cgu-m], [Admin – Éditeur · 03 · 1440][ed-bloque] et [390][ed-bloque-m], [Admin – Obligations et demandes · 06 · 1440][dem-liste] et [390][dem-liste-m] | Les variantes CGU et les neuf états de l’éditeur ajoutés complètent le relevé. Les exceptions prévues en 390 px se trouvent dans le relevé des cadres. |
| Relier la publication, la rédaction bilingue, la rétractation, la demande RGPD, le consentement, le signalement, la réclamation, la vérification vendeur et la recherche d’une preuve | **Oui** | [Parcours · index 01–09][parcours-index]. Les départs et les arrivées sont détaillés plus bas. | — |
| Documenter les composants, leurs états, les mesures et les comportements | **Oui** | [Composants et mesures · planche][planche], [Comportements][comportements] et [Colonnes et cartes][colonnes] | Les 19 familles couvrent les styles et variables, les mesures, les zones collantes, l’ordre mobile, les cartes et le défilement horizontal. |
| Utiliser des données fictives cohérentes d’une vue à l’autre | **Oui** | [Admin – Structure et documents · 08][doc-historique], [Public – Démarches · 06][recu-dem], [Admin – Obligations et demandes · 08][dem-dossier], [Consentement · 03][cons-reouverture] et [Admin – Vendeurs, preuves et journal · 11][preuve-cons] | — |

## Vérifications avant remise

| Point du cahier | Verdict | Cadres Figma | Constat ou manque |
| --- | --- | --- | --- |
| Retrouver un document, changer sa langue et terminer une démarche avec les seules actions HTML | **Oui** | [Public – Documents · 01][public-centre] → [04 · Français][public-fr] → [05 · English][public-en]. [Public – Démarches · 01][droits-choix] → [02][droits-formulaire] → [04][droits-verif] → [06][recu-dem]. [Public – Démarches · 10a–10c · départ EN][withdraw-en] | « Modifier » reprend désormais les champs en session par POST. Le [scénario Chromium](../tests/specs/parcours-public.browser.spec.mjs) couvre la lecture des CGV et le dépôt dans une même session visiteur. Exécuté sans JavaScript, il confirme la conservation des champs et le téléchargement du reçu. [Choix et dépôt](../templates/public/rights.html.twig#L13) · [Modifier et confirmer](../templates/public/review.html.twig#L17) · [Contrôleur](../src/Controller/PublicController.php#L75) |
| Représenter les commandes de l’éditeur Proskage et associer la source Markdown à son aperçu public | **Oui** | [Admin – Éditeur · base 1440][ed-bureau], [Onglet Source · 390][ed-source] et [Onglet Aperçu · 390][ed-apercu], [Composants et mesures · barre Markdown][markdown], [Public – Documents · 04][public-fr] | Les maquettes montrent les commandes, la coloration et les niveaux de titre de l’éditeur Proskage. Dans le module autonome, l’onglet « Aperçu » réutilise le [fragment Twig de la page publique](../templates/public/_document.html.twig). Le [scénario Chromium](../tests/specs/legal.browser.spec.mjs#L7) compare le HTML Markdown du brouillon à celui de la version publiée et vérifie la résolution de `{{legalName}}`, la traduction incomplète et l’exclusion des notes internes. [RichTextEditor](../../Proskage/frontend/src/components/shared/RichTextEditor/RichTextEditor.tsx#L67) |
| Distinguer brouillon, publication et archive, et reconnaître la lecture seule et la publication bloquée | **Oui** | [Admin – Structure et documents · 08 · 1440][doc-historique] et [390][doc-historique-m], [Admin – Éditeur · 03 · 1440][ed-bloque] et [390][ed-bloque-m], [05 · 390][ed-publie-m] et [06 · 390][ed-archive-m] | Les versions sont libellées, les écrans en lecture seule ont leur bannière et le blocage désigne les champs à corriger. |
| Rendre visibles le refus, l’accord et la modification des préférences aux deux largeurs | **Oui** | [Consentement · 01 · 1440][cons-premier] et [390][cons-premier-m], [03 · 1440][cons-reouverture] et [390][cons-reouverture-m], [04 · 1440][cons-retrait] et [390][cons-retrait-m] | Les trois actions de première visite gardent le même style. Les actions mobiles sont visibles au pied du dialogue et les finalités affichent « Activée » ou « Désactivée ». |
| Lire la date d’une obligation, l’état d’une demande, la décision vendeur et la référence d’une preuve sans la couleur | **Oui** | [Admin – Obligations et demandes · 01][obl-catalogue], [03][obl-suivi] et [06][dem-liste], [Admin – Vendeurs, preuves et journal · 06b][vendeur-suspendu], [11][preuve-cons] et [13][preuve-acc] | La date et le suivi figurent dans des libellés distincts. Les demandes, décisions vendeur et preuves affichent leur état ou leur identifiant en texte. |
| Documenter les états et les mesures pour Twig, React et le composant embarqué | **Oui** | [Composants et mesures · planche][planche], [Comportements][comportements] et [Intégration][integration] | La matrice indique l’existant et les écarts. L’écart sur les tableaux Markdown dans Twig est corrigé et testé. Les listes React en cartes sur mobile et le pied fixe du dialogue dans le Shadow DOM restent à intégrer. |

## Essai du parcours public sans JavaScript

**10 décembre 2026 — Parcours validé dans Chromium, JavaScript désactivé.** La suite Docker locale a réussi ses 10 tests en 30,8 s. Le parcours du centre légal au reçu a réussi en 1,8 s. Les tests de publication des tableaux Markdown et de modification d’une rétractation ont également réussi. Exécution locale `module-legal-ci-parcours-20261210154944/run.oLQJIn` (rapport Playwright et journal Compose dans `tests/results-ci/`).

Le [test Playwright](../tests/specs/parcours-public.browser.spec.mjs) prépare des CGV bilingues via l’API de test. Le visiteur ouvre le centre légal en français, consulte les CGV, passe en anglais, puis revient au centre par le lien « Legal information » pour rejoindre les démarches. Le scénario sélectionne la rectification, vérifie la saisie après « Edit », modifie la description, confirme l’envoi et compare l’identifiant du reçu téléchargé avec celui du dossier. JavaScript est désactivé pour toute la visite.

## Gabarits à 1440 et 390 px

| Gabarit et variantes | Verdict | Cadres Figma | Constat ou manque |
| --- | --- | --- | --- |
| Centre légal, en-tête et lecture publique | **Oui** | [Public – Documents · 01 · 1440][public-centre] et [390][public-centre-m], [03b · 390][public-nom-long], [04 · 1440][public-fr] et [390][public-fr-m] | Les cadres 01 à 10 ont les deux largeurs. |
| Variante publique des CGU | **Oui** | [Public – Documents · 10 · 1440][public-cgu] et [390][public-cgu-m], [Admin – Structure et documents · 07][doc-liste] | Les CGU publiées en version 1.0 utilisent le composant de document public et un sommaire de six clauses ancrées. Le cadre admin montre le scénario des CGU vides. |
| Démarches HTML, rétractation, vérification et reçu | **Oui** | [Public – Démarches · 01 · 1440][droits-choix] et [390][droits-choix-m], [08 · 1440][ret-verif] et [390][ret-verif-m], [09 · 1440][recu-ret] et [390][recu-ret-m] | Le test des libellés anglais 10a–10c était demandé en 390 px. |
| Signalement, réclamation et gabarit d’erreur | **Oui** | [Public – Signalement et erreurs · 01 · 1440][sign-form] et [390][sign-form-m], [05 · 1440][rec-form] et [390][rec-form-m], [08 · 1440][err-introuvable] et [390][err-introuvable-m] | Le gabarit d’erreur existe aux deux largeurs. Les variantes 09 à 13 étaient demandées en 390 px. |
| Dialogue et intégration du consentement | **Oui** | [Consentement · 01 · 1440][cons-premier] et [390][cons-premier-m], [06b · 1440][cons-expire] et [390][cons-expire-m], [09 · 1440][cons-script] et [390][cons-script-m] | Les variantes 01 à 10 et 06b sont appariées. |
| Connexion, administration, documents et versions | **Oui** | [Admin – Structure et documents · 01 · 1440][connexion] et [390][connexion-m], [04 · 1440][structure] et [390, menu ouvert][structure-m], [08 · 1440][doc-historique] et [390][doc-historique-m] | Le menu fermé et le menu ouvert sont des variantes mobiles du même gabarit. |
| Configuration, obligations, demandes, vendeurs, preuves et journal | **Oui** | [Admin – Configuration · 04 · 1440][profil] et [390][profil-m], [Admin – Obligations et demandes · 08 · 1440][dem-dossier] et [390][dem-dossier-m], [Admin – Vendeurs, preuves et journal · 16 · 1440][journal] et [390][journal-m] | Les états et dossiers numérotés de ces pages ont les deux largeurs. |
| Éditeur, lecture seule et traduction assistée | **Oui** | [Admin – Éditeur · base 1440][ed-bureau], [Onglet Source · 390][ed-source], [Onglet Aperçu · 390][ed-apercu], [04 · 390][ed-confirme-m], [05 · 390][ed-publie-m], [06 · 390][ed-archive-m] et [08e · 390][ed-echec-m] | En 390 px, les statuts précèdent les boutons dans la barre collante. La version archivée affiche son statut. Les retours de traduction sont visibles dans Source. Les équivalents mobiles de 07 et 08d figurent dans [Parcours · 02.2][p02-en-m] et [02.4][p02-succes-m]. |

## Les neuf parcours

Les 18 départs de l’index pointent vers des cadres existants. Pour chaque largeur, les actions principales ont une destination à la même largeur jusqu’au cadre final. Le contrôle porte sur les interactions enregistrées dans Figma. [Parcours · points de départ][parcours-index]

| Parcours | Verdict | Départ et arrivée à 1440 px | Départ et arrivée à 390 px |
| --- | --- | --- | --- |
| 01 · Publication | **Oui** | [Parcours · 01.1][p01] → [01.4 · CGV 1.3 publiques][p01-fin] | [Parcours · 01.1][p01-m] → [01.4][p01-fin-m] |
| 02 · Rédaction FR/EN | **Oui** | [Parcours · 02.1][p02] → [02.4 · 2/3 segments][p02-fin] | [Parcours · 02.1][p02-m] → [02.4][p02-succes-m] |
| 03 · Rétractation | **Oui** | [Parcours · 03.1][p03] → [03.4 · RET-1043][p03-fin] | [Parcours · 03.1][p03-m] → [03.4][p03-fin-m] |
| 04 · Demande RGPD | **Oui** | [Parcours · 04.1][p04] → [04.8 · DEM-1042 traité][p04-fin] | [Parcours · 04.1][p04-m] → [04.8][p04-fin-m] |
| 05 · Consentement et retrait | **Oui** | [Parcours · 05.1][p05] → [05.4 · Retrait confirmé][p05-fin] | [Parcours · 05.1][p05-m] → [05.4][p05-fin-m] |
| 06 · Signalement | **Oui** | [Parcours · 06.1][p06] → [06.5 · SIG-1044][p06-fin] | [Parcours · 06.1][p06-m] → [06.5][p06-fin-m] |
| 07 · Réclamation | **Oui** | [Parcours · 07.1][p07] → [07.4 · REC-1045][p07-fin] | [Parcours · 07.1][p07-m] → [07.4][p07-fin-m] |
| 08 · Vérification vendeur | **Oui** | [Parcours · 08.1][p08] → [08.4 · VND-2045 vérifié][p08-fin] | [Parcours · 08.1][p08-m] → [08.4][p08-fin-m] |
| 09 · Recherche de preuve | **Oui** | [Parcours · 09.1][p09] → [09.3 · Instantané des CGV 1.2][p09-fin] | [Parcours · 09.1][p09-m] → [09.3][p09-fin-m] |

## Cohérence des données fictives

| Donnée | Verdict et rapprochement | Cadres Figma |
| --- | --- | --- |
| Atelier Démo | **Oui.** Le nom relie le public, l’administration et le site hôte. Le nom long teste l’en-tête. Le centre qui affiche les règles de modération porte le nom de variante « avec modération publiée ». La liste de référence garde la version masquée. | [Public – Documents · 01][public-centre], [03b][public-nom-long] et [09][public-mod], [Consentement · 01][cons-premier], [Admin – Structure et documents · 07][doc-liste] |
| CGV 1.2, 1.3, 1.1 | **Oui.** La 1.2 publique date du 18 novembre 2026. L’historique identifie la 1.3 comme brouillon et la 1.1 comme archivée. Le brouillon a une version FR complète et une EN incomplète. Le passage de la 1.3 en ligne est le dénouement du scénario de publication. | [Admin – Structure et documents · 08][doc-historique], [Admin – Éditeur · base][ed-bureau] et [04][ed-confirme], [Public – Documents · 04][public-fr] et [05][public-en], [Parcours · 01.4][p01-fin] |
| DEM-1042 et DEM-1039 | **Oui.** DEM-1042 est la demande d’accès de Camille Martin, reçue le 2 décembre 2026 avec échéance au 2 janvier 2027. Le délai « Dans 3 jours » est réservé à DEM-1039, échéance au 11 décembre 2026 dans le scénario. L’exemple de colonnes et carte a été corrigé. | [Public – Démarches · 06][recu-dem], [Admin – Obligations et demandes · 06][dem-liste] et [08][dem-dossier], [Composants et mesures · Colonnes et cartes][colonnes] |
| RET-1043 et CMD-2026-0458 | **Oui.** La rétractation reprend le même contrat et le même reçu en FR et EN, avec dépôt à 14:14 UTC le 2 décembre. La liste admin reprend les deux références. La preuve ACC-3310 identifie la même commande. | [Public – Démarches · 09][recu-ret] et [10c][withdraw-en-fin], [Admin – Obligations et demandes · 06][dem-liste], [Admin – Vendeurs, preuves et journal · 13][preuve-acc] |
| SIG-1044 | **Oui.** La réception publique, la liste et le dossier reprennent le signalement sans échéance. | [Public – Signalement et erreurs · 04][recu-sig], [Admin – Obligations et demandes · 06][dem-liste] et [08b][dossier-sig] |
| REC-1045 | **Oui.** La réclamation et son dossier reprennent la décision MOD-2026-0112. Le dossier admin matérialise le traitement après la réception. | [Public – Signalement et erreurs · 07][recu-rec], [Admin – Obligations et demandes · 06][dem-liste] et [08c][dossier-rec] |
| VND-2045 | **Oui.** L’identifiant désigne Céramiques du Sud. Le contrôle d’identité est encore à vérifier avant la suspension. Le parcours de vérification ne passe à « Vérifié » que lorsque tous les contrôles sont « Vérifié » ou « Sans objet ». | [Admin – Vendeurs, preuves et journal · 02][vendeur-trouve], [06][vendeur-confirm] et [06b][vendeur-suspendu], [Parcours · 08.4][p08-fin] |
| CNS-7781 | **Oui.** Le reçu indique atelier-demo.example, le 2 décembre 2026, la révision 3 et l’échéance du 31 mai 2027. L’audience est acceptée et les deux autres finalités sont refusées. La preuve plus récente est identifiée séparément. | [Consentement · 03][cons-reouverture], [Admin – Vendeurs, preuves et journal · 11][preuve-cons] et [12][preuve-cons-remplacee] |
| ACC-3310 | **Oui.** La preuve date du 1er décembre 2026 et renvoie à CMD-2026-0458 et aux CGV 1.2 en français. L’instantané reprend la version et la date de publication publiques. | [Admin – Vendeurs, preuves et journal · 13][preuve-acc] et [14][preuve-instantane], [Public – Documents · 04][public-fr] |

Les métadonnées publiques des Mentions légales, de la Déclaration d’accessibilité et de la Politique de confidentialité affichent maintenant la version 1.0, comme dans la liste admin. [Public – Documents · 06][public-mentions], [07][public-a11y] et [08][public-rgpd] · [Admin – Structure et documents · 07][doc-liste]

## Indications indépendantes de la couleur

| Vérification | Verdict | Cadres Figma | Constat ou manque |
| --- | --- | --- | --- |
| États métier, dates, références, erreurs et focus | **Oui** | [Fondations · Badge d’état][badge], [Admin – Éditeur · 03][ed-bloque] et [04 · 390][ed-confirme-m], [Public – Démarches · 03 · 390][droits-erreurs-m], [Admin – Configuration · 04 · 390][profil-m], [Consentement · 03 · 390][cons-reouverture-m] | Les libellés, coches, icônes ou contours portent l’information. L’erreur de champ et le focus utilisent des traitements distincts. |
| Sélection active | **Oui** | [Public – Documents · 04 · 390][public-fr-m] et [05 · 390][public-en-m], [Admin – Obligations et demandes · 02 · 390][obl-filtre-m], [Admin – Configuration · 04 · 390][profil-m], [Admin – Éditeur · Onglet Source][ed-source] et [Onglet Aperçu][ed-apercu] | Une coche complète le fond du contrôle actif dans le choix de langue du document, les filtres d’applicabilité, les onglets contrôlés et la portée de traduction. |
| Survol | **Accepté** | [Composants et mesures · contrôles et retours][controles] | Le survol est un retour visuel en plus du curseur et du focus. Il ne porte aucune information. Les critères WCAG 1.4.1 et 1.4.11 ne s’appliquent donc pas à cette variation de teinte. [Utilisation de la couleur](https://www.w3.org/WAI/WCAG22/Understanding/use-of-color.html) · [Contraste non textuel et survol](https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html#hover-states) |

## Relevé des cadres par largeur

Les liens ci-dessous pointent vers les cadres dont la largeur a été mesurée dans Figma.

<details>
<summary>Admin – Éditeur</summary>

| Variante | 1440 px | 390 px |
| --- | --- | --- |
| Écran de base | [Ordinateur](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=16-115) | [Source](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=16-382) · [Aperçu](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-1729) |
| 01 · Enregistrement réussi | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-2031) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-31492) |
| 02 · Conflit de numéro de version | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-2577) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-31698) |
| 03 · Publication bloquée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-3124) | [390][ed-bloque-m] |
| 04 · Confirmation de publication | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-3681) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-8853) |
| 05 · Version 1.2 publiée en lecture seule | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-4237) | [390][ed-publie-m] |
| 06 · Version 1.1 archivée en lecture seule | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-4896) | [390][ed-archive-m] |
| 07 · Édition en anglais | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-5552) | [Parcours · 02.2](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-12209) |
| 08a · Traduction · Chargement des langues | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-6109) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-32692) |
| 08b · Traduction · Moteur non configuré | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-6651) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-32900) |
| 08c · Traduction · Traduction en cours | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-7194) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-33109) |
| 08d · Traduction · Succès partiel, 2 sur 3 | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-7739) | [Parcours · 02.4](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-13251) |
| 08e · Traduction · Échec | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-8308) | [390][ed-echec-m] |

</details>

<details>
<summary>Public – Documents</summary>

| Variante | 1440 px | 390 px |
| --- | --- | --- |
| 01 · Centre légal · Variante avec modération publiée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-37660) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-37714) |
| 02 · Centre légal · aucun document publié | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-37768) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-37811) |
| 03a · En-tête · avec logo | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-37854) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-37933) |
| 03b · En-tête · nom d’exploitant long sans logo | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38012) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38091) |
| 04 · CGV 1.2 · Français | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38170) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38333) |
| 05 · CGV 1.2 · English | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38496) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38659) |
| 06 · Mentions légales | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38822) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38942) |
| 07 · Déclaration d’accessibilité | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-39062) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-39146) |
| 08 · Politique de confidentialité | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-39467) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-39566) |
| 09 · Règles de modération · Variante publiée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-39665) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-39764) |
| 10 · CGU 1.0 publiées | [1440][public-cgu] | [390][public-cgu-m] |

</details>

<details>
<summary>Public – Démarches</summary>

| Variante | 1440 px | 390 px |
| --- | --- | --- |
| 01 · Choix de la démarche | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-42949) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43079) |
| 02 · Droits sur les données · Formulaire | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43209) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43317) |
| 03 · Droits sur les données · Erreurs par champ | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43425) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43535) |
| 04 · Vérification de la demande | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43645) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43758) |
| 05 · Vérification expirée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43871) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43971) |
| 06 · Demande reçue | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44071) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44169) |
| 07 · Rétractation · Formulaire | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44267) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44377) |
| 08 · Rétractation · Vérification | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44487) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44599) |
| 09 · Rétractation reçue | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44711) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44818) |
| 10a · Withdraw from a contract | 390 seul prévu | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44925) |
| 10b · Review your withdrawal request | 390 seul prévu | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-45079) |
| 10c · Withdrawal request received | 390 seul prévu | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-45235) |

</details>

<details>
<summary>Public – Signalement et erreurs</summary>

| Variante | 1440 px | 390 px |
| --- | --- | --- |
| 01 · Signalement de contenu | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2009) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2094) |
| 02 · Signalement protégé | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2179) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2257) |
| 03 · Vérification du signalement | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2335) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2410) |
| 04 · Signalement reçu | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2485) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2541) |
| 05 · Réclamation de modération | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2597) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2667) |
| 06 · Vérification de la réclamation | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2737) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2808) |
| 07 · Réclamation reçue | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2879) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2940) |
| 08 · Page introuvable | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-3001) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-3053) |
| 09 · Reçu introuvable | 390 seul prévu | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-3105) |
| 10 · Accès refusé | 390 seul prévu | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-3157) |
| 11 · Formulaire expiré | 390 seul prévu | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-3209) |
| 12 · Limite de demandes atteinte | 390 seul prévu | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-3261) |
| 13 · Indisponibilité temporaire | 390 seul prévu | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-3313) |

</details>

<details>
<summary>Consentement</summary>

| Variante | 1440 px | 390 px |
| --- | --- | --- |
| 01 · Première visite | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4290) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4392) |
| 02 · Finalité dépliée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4492) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4596) |
| 03 · Réouverture · choix partiel | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4698) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4800) |
| 04 · Retrait confirmé | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4900) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5007) |
| 05 · Erreur d’enregistrement | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5112) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5226) |
| 06 · Politique modifiée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5338) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5442) |
| 06b · Reçu expiré | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-11694) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-11868) |
| 07 · Préférences fermées · focus | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5544) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5590) |
| 08 · Liens légaux de l’hôte | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5634) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5690) |
| 09 · Liens · script indisponible | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5745) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5798) |
| 10 · Site sans finalité facultative | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5850) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5901) |

</details>

<details>
<summary>Admin – Structure et documents</summary>

| Variante | 1440 px | 390 px |
| --- | --- | --- |
| 01 · Connexion | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12322) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12338) |
| 02 · Connexion · mot de passe incorrect | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12354) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12371) |
| 03 · Connexion · session expirée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12388) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12413) |
| 04 · Configuration | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12439) | [Menu fermé](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12491) · [Menu ouvert](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12525) |
| 05 · Chargement initial | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12580) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12616) |
| 06 · Échec du chargement | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12634) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12675) |
| 07 · Liste des documents | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12699) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12814) |
| 08 · Historique des CGV | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12888) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-13073) |
| 09 · Visibilité verrouillée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-13199) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-13324) |
| 10 · Création d’un brouillon | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-13408) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-13531) |
| 11 · Suppression du brouillon 1.3 des CGV | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-13613) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-13815) |

</details>

<details>
<summary>Admin – Configuration</summary>

| Variante | 1440 px | 390 px |
| --- | --- | --- |
| 01 · Premier paramétrage | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-5475) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-5809) |
| 02 · Modification enregistrée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-6142) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-6466) |
| 03 · Erreurs de validation | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-6789) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-7137) |
| 04 · Profil général | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-7485) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-7606) |
| 05 · Profil marketplace | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-7710) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-7850) |
| 06 · Finalités enregistrées | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-7974) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-8195) |
| 07 · Ajout d’une finalité | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-8411) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-8690) |
| 08 · Traceurs sans finalité | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-8968) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-9094) |
| 09 · Confirmation de retrait | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-9207) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-9451) |

</details>

<details>
<summary>Admin – Obligations et demandes</summary>

| Variante | 1440 px | 390 px |
| --- | --- | --- |
| 01 · Catalogue des obligations | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-3752) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-3854) |
| 02 · Filtre sans résultat | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-3938) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-3986) |
| 03 · Suivi d’une obligation | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4014) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4092) |
| 04 · Preuve manquante | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4150) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4235) |
| 05 · Suivi enregistré | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4300) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4385) |
| 06 · Liste des demandes | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4451) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4574) |
| 07 · Liste vide | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4682) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4717) |
| 08 · Dossier DEM-1042 | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4732) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4832) |
| 08b · Dossier SIG-1044 | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-6274) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-6388) |
| 08c · Dossier REC-1045 | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-6475) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-6586) |
| 09 · Confirmation de prolongation | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4903) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-5034) |
| 10 · Transfert en échec | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-5136) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-5258) |
| 11 · Transfert bloqué | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-5351) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-5456) |
| 12 · Confirmation de la décision | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-5532) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-5655) |
| 13 · Confirmation de purge | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-5749) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-5874) |

</details>

<details>
<summary>Admin – Vendeurs, preuves et journal</summary>

| Variante | 1440 px | 390 px |
| --- | --- | --- |
| 01 · Accès au dossier vendeur | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-7265) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-7307) |
| 02 · Dossier vendeur trouvé | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-7329) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-7378) |
| 03 · Identifiant vendeur inconnu | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-7407) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-7454) |
| 04 · Profil marketplace inactif | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-7481) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8103) |
| 05 · Vérification de VND-2045 | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8127) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8227) |
| 06 · Confirmation de suspension | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8307) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8427) |
| 06b · Vendeur suspendu | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-1320) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-1427) |
| 07 · Vérification enregistrée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8527) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8635) |
| 08 · Confirmation de purge du vendeur | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8723) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8847) |
| 09 · Recherche de preuve en cours | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8952) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9018) |
| 10 · Preuve introuvable | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9064) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9126) |
| 11 · Preuve de consentement CNS-7781 | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9168) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9293) |
| 12 · Preuve de consentement remplacée | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9398) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9535) |
| 13 · Preuve d’acceptation ACC-3310 | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9652) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9740) |
| 14 · Instantané des CGV 1.2 | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9808) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9959) |
| 15 · Confirmation de purge de la preuve | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10090) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10202) |
| 16 · Journal d’activité | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10295) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10399) |
| 17 · Actualisation en cours | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10489) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10600) |
| 18 · Journal vide | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10697) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10744) |
| 19 · Erreur du journal | [1440](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10771) | [390](https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10827) |

</details>

[figma]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal
[planche]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=45-20498
[comportements]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=45-23318
[colonnes]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=45-23404
[integration]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=45-23488
[markdown]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=45-21423
[controles]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=45-20541
[badge]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=6-31
[ed-bureau]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=16-115
[ed-source]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=16-382
[ed-apercu]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-1729
[ed-bloque]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-3124
[ed-confirme]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-3681
[ed-confirme-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-8853
[ed-publie]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-4237
[ed-archive]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=20-4896
[public-centre]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-37660
[public-centre-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-37714
[public-nom-long]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38091
[public-fr]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38170
[public-fr-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38333
[public-en]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38496
[public-en-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38659
[public-mentions]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-38822
[public-a11y]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-39062
[public-rgpd]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-39467
[public-mod]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=21-39665
[public-cgu]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-31286
[public-cgu-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-31389
[ed-bloque-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-31916
[ed-publie-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-32444
[ed-archive-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-32580
[ed-echec-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=49-33322
[droits-choix]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-42949
[droits-choix-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43079
[droits-formulaire]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43209
[droits-verif]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43645
[droits-erreurs-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-43535
[recu-dem]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44071
[ret-verif]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44487
[ret-verif-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44599
[recu-ret]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44711
[recu-ret-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44818
[withdraw-en]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-44925
[withdraw-en-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=22-45235
[sign-form]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2009
[sign-form-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2094
[rec-form]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2597
[rec-form-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2667
[recu-sig]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2485
[recu-rec]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-2879
[err-introuvable]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-3001
[err-introuvable-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-3053
[cons-premier]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4290
[cons-premier-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4392
[cons-reouverture]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4698
[cons-reouverture-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4800
[cons-retrait]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-4900
[cons-retrait-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5007
[cons-expire]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-11694
[cons-expire-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-11868
[cons-script]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5745
[cons-script-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=23-5798
[connexion]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12322
[connexion-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12338
[structure]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12439
[structure-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12525
[doc-liste]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12699
[doc-historique]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-12888
[doc-historique-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=26-13073
[profil]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-7485
[profil-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=32-7606
[obl-catalogue]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-3752
[obl-filtre-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-3986
[obl-suivi]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4014
[dem-liste]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4451
[dem-liste-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4574
[dem-dossier]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4732
[dem-dossier-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=38-4832
[dossier-sig]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-6274
[dossier-rec]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-6475
[vendeur-trouve]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-7329
[vendeur-confirm]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-8307
[vendeur-suspendu]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-1320
[preuve-cons]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9168
[preuve-cons-remplacee]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9398
[preuve-acc]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9652
[preuve-instantane]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-9808
[journal]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10295
[journal-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=39-10399
[parcours-index]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-18425
[p01]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-6672
[p01-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-8310
[p01-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-8176
[p01-fin-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-9440
[p02]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-9575
[p02-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-11701
[p02-en-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-12209
[p02-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-11183
[p02-succes-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-13251
[p03]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-13769
[p03-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-13964
[p03-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-13917
[p03-fin-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-14112
[p04]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-14160
[p04-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-14825
[p04-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-14698
[p04-fin-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-15296
[p05]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-15396
[p05-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-15719
[p05-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-15622
[p05-fin-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-15945
[p06]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-16079
[p06-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-16473
[p06-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-16354
[p06-fin-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-16735
[p07]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-16828
[p07-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-17083
[p07-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-16968
[p07-fin-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-17223
[p08]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-17312
[p08-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-17607
[p08-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-17497
[p08-fin-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-17738
[p09]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-17831
[p09-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-18155
[p09-fin]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-18003
[p09-fin-m]: https://www.figma.com/design/KwbpqnbaQFWwt6oMkQpquS/Module-L%C3%A9gal?node-id=42-18291
