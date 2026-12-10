# Cahier des vues du module légal

Brief destiné à la personne chargée de réaliser les maquettes. Le module permet à un exploitant de publier ses documents légaux, de gérer le consentement, de suivre les demandes et les obligations, et de retrouver leurs preuves. Un visiteur doit pouvoir lire un document, choisir ses préférences ou déposer une demande sans compte. L’exploitant dispose d’un back-office distinct.

Proskage est la référence pour la composition des pages et les fonctions de rédaction. Le module doit pouvoir habiller les informations d’un autre site avec le même système visuel. Les pages et formulaires publics sont rendus en HTML par Twig et leurs parcours fonctionnent avec JavaScript désactivé. L’administration utilise React. Le dialogue de consentement s’intègre dans le site hôte.

## Direction visuelle

- **Retrouver le rythme de Proskage.** Pour le public, reprendre le bandeau compact, le lien de retour, la colonne centrée, le titre marqué, l’introduction courte et les métadonnées discrètes. Laisser de l’espace entre les sections. Pour l’administration, reprendre la densité de la liste des documents, les surfaces arrondies, les commandes de version et la disposition de l’éditeur.
- **Utiliser une palette noir et blanc.** Blanc pour les surfaces de lecture, gris clair pour les fonds secondaires, noir ou gris très foncé pour le texte. Les séparateurs sont fins. Les états se distinguent par leur libellé, leur icône et leur traitement de surface. La version claire monochrome sert de référence pour les maquettes.
- **Reprendre la typographie de Proskage.** Nunito pour l’interface et la lecture, monospace pour la source Markdown et les empreintes techniques. Le titre du document et ses rubriques sont faciles à repérer. Garder une largeur de lecture d’environ 65 à 75 caractères sur ordinateur.
- **Montrer l’identité de l’exploitant.** Prévoir son nom et, si fourni, son logo dans l’en-tête public. La même maquette doit fonctionner avec le nom seul et un titre long.
- **Adapter la composition au mobile.** Les formulaires passent en une colonne. La navigation reste facile à ouvrir, le texte se replie et les tableaux larges défilent dans leur propre zone. Préciser le comportement des panneaux et des actions lorsque l’espace se réduit.

## Vues publiques

| Vue | Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- | --- |
| Centre légal `/` | Identifier l’exploitant et trouver les textes publiés ou une démarche. Choisir la langue de l’interface. | Listes « Documents publics » et « Démarches » avec des liens directs. Les démarches de rétractation, de signalement et de réclamation apparaissent selon le profil. Prévoir le cas où aucun texte n’est encore publié. | Même en-tête que les documents. Deux groupes de liens lisibles, avec leur hiérarchie intacte sur mobile. |
| Document `/pages/{key}` | Lire la bonne version dans une langue disponible, retrouver une clause et revenir au centre légal ou au site. | Titre, accroche, date, version, choix de langue du document, rubriques ancrées et liens. La page affiche le texte publié, les sections applicables et les valeurs renseignées par l’exploitant. Le contenu et la navigation de langue restent accessibles en HTML. | Composition de `LegalPageLayout` dans Proskage. Texte légèrement espacé et peu de bordures. La mise en forme Markdown doit rester reconnaissable dans le rendu public et dans l’aperçu. |
| Formulaire `/rights` | Choisir le type de démarche, comprendre quelles données fournir et savoir à quoi elles servent. | Un formulaire adapté à la démarche, avec les champs utiles, leurs libellés, les champs facultatifs et un lien vers la politique de confidentialité si elle est publiée. Prévoir les erreurs par champ et une confirmation en deux étapes. La sélection du motif fonctionne aussi par soumission HTML. | Colonne étroite de formulaire, choix d’objet distinct, courte aide avant les champs et une action principale vers la vérification. |
| Vérification avant dépôt | Relire ce qui sera envoyé et corriger une erreur. | Récapitulatif des champs saisis et action « Modifier » qui permet de retrouver la saisie. « Envoyer la demande » confirme un dépôt général. « Confirmer la rétractation » est associé à la déclaration explicite et à la référence du contrat. Prévoir un état de vérification expirée avec une reprise du parcours. | Présentation libellé et valeur, avec la déclaration séparée du reste lorsque nécessaire. Hiérarchie nette entre modifier et confirmer. |
| Demande reçue `/rights/received/{id}` | Confirmer le dépôt et fournir un justificatif que la personne peut conserver. | Référence de dépôt, référence du contrat ou de la décision si utile et lien « Télécharger l’accusé de réception ». La vue confirme la réception. Le fichier texte d’une rétractation contient la déclaration, les coordonnées fournies, la référence et l’horodatage UTC. | Confirmation sobre, référence facile à lire et à copier, téléchargement accessible comme lien. |
| Erreurs et indisponibilité | Comprendre l’interruption et trouver la prochaine action. | Gabarit pour page ou reçu introuvable, accès refusé, formulaire expiré, limite de demandes et indisponibilité temporaire. Afficher l’action pertinente parmi revenir au centre légal, reprendre le formulaire, se reconnecter ou réessayer. | Garder le bandeau public et la colonne de lecture. Message en langage courant et action immédiatement repérable. |

### Variantes de document

Utiliser le même gabarit pour les six types ci-dessous. Prévoir dans les maquettes un document long, une version disponible dans plusieurs langues et un tableau Markdown sur mobile.

| Document | Contenu à faire apparaître dans la maquette |
| --- | --- |
| Mentions légales | Identité de l’éditeur, direction de publication et hébergeur avant les sections rédigées. Sur ordinateur, les couples libellé et valeur s’alignent comme dans Proskage. Sur mobile, ils s’empilent. |
| Politique de confidentialité | Sections de lecture, coordonnées de contact RGPD si renseignées et accès à l’exercice des droits. |
| Conditions générales d’utilisation | Texte contractuel long, version facilement repérable, titres de clauses, ancres et liens. |
| Conditions générales de vente | Même gabarit de lecture avec sections conditionnelles, références et liens renseignés dans le texte. |
| Déclaration d’accessibilité | Bloc d’état de conformité et date d’audit si connue, suivi des sections rédigées et de la démarche de contact prévue dans le document. Prendre le bloc structuré de Proskage comme référence. |
| Règles de modération | Conditions et rubriques de modération, avec accès au signalement ou à la contestation selon les démarches ouvertes pour le site. |

Le choix de la langue d’un document est distinct de la langue de l’interface. Prévoir les libellés de langue en toutes lettres quand l’espace le permet. L’interface de référence doit être montrée en français et un parcours public en anglais doit permettre de vérifier la place des libellés longs.

### Variantes de démarche

| Démarche | Champs et étapes à montrer |
| --- | --- |
| Droits sur les données | Sélecteur pour l’accès, la rectification, l’effacement, la limitation, la portabilité, l’opposition, le retrait du consentement au traitement et la contestation d’une décision automatisée. Contact, description, vérification, dépôt et reçu. |
| Rétractation | Accès « Renoncer au contrat ici », nom, e-mail, référence du contrat et précisions facultatives. Vérification avec la déclaration, confirmation explicite, puis accusé horodaté. |
| Signalement de contenu | Adresse exacte du contenu, description, confirmation de bonne foi et coordonnées selon le cas. Illustrer l’option de signalement protégé et la façon dont les champs de contact s’adaptent. |
| Réclamation de modération | Coordonnées, référence de la décision, motif de la contestation, vérification et confirmation. |

## Consentement sur le site hôte

| Vue ou composant | Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- | --- |
| Dialogue de première visite | Comprendre ce qui peut être activé et choisir dès le premier affichage. | Nom du site, explication courte, finalités facultatives et prestataires le cas échéant, lien vers la politique si disponible. Les choix facultatifs partent désactivés. « Tout refuser », « Tout accepter » et « Enregistrer mes choix » restent immédiatement visibles et utilisables au clavier. | Dialogue monochrome. Accepter et refuser ont le même poids visuel et des cibles de même taille. Sur mobile, le contenu peut défiler dans le dialogue et les actions restent faciles à atteindre. |
| Réouverture et retrait | Retrouver les préférences et changer d’avis. | Le bouton « Préférences cookies » ou le lien du site ouvre les choix précédents. Montrer un choix partiel, le retrait et l’erreur d’enregistrement avec une action pour réessayer. Prévoir une nouvelle demande de choix si le reçu est arrivé à expiration ou si la politique a changé. | Réutiliser le dialogue de première visite et les mêmes libellés. Prévoir un focus visible sur le bouton d’ouverture et à son retour après fermeture. |
| Bloc de liens légaux du site | Accéder aux textes, aux démarches disponibles et aux préférences depuis un emplacement stable. | Montrer l’intégration dans un pied de page avec des liens vers les pages publiques. Prévoir un lien HTML vers le centre légal lorsque le script est indisponible. Lorsque le site ne déclare aucune finalité facultative, les liens restent utiles. | Liens sobres qui s’intègrent à la navigation de l’hôte. Vérifier le bouton de préférences sur une page qui possède déjà une barre fixe en bas. |

## Administration

### Connexion et navigation

| Vue | Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- | --- |
| Connexion `/admin/login` | Accéder à l’administration de l’instance. | Un champ « Mot de passe administrateur », l’action « Se connecter » et un message intelligible après un échec. La session expirée renvoie vers cette vue. | Panneau de connexion compact avec le même en-tête que le module. Le message d’erreur reste proche du formulaire. |
| Structure de l’administration `/admin` | Passer entre les six espaces et savoir où l’on se trouve. | Menu « Configuration », « Documents », « Obligations », « Demandes », « Vendeurs » et « Preuves et journal ». Configuration est l’entrée par défaut. Accès aux pages publiques et à la déconnexion. Prévoir le chargement initial et l’échec avec « Réessayer ». | Navigation latérale sur ordinateur, navigation repliable ou compacte sur mobile. Intitulé de vue, état actif textuel et zone de retour sur les opérations au même endroit. |

### Configuration

| Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- |
| Identifier le site et renseigner les données reprises dans les documents. | Langue de référence, type d’éditeur, identité et coordonnées, direction de publication, hébergeur, contact RGPD, accessibilité et audit, commerce, médiation et lien de résiliation. Illustrer un premier paramétrage, une modification et les champs à compléter. | Formulaires groupés par sujet, avec de courtes aides près des libellés. S’inspirer de l’organisation des mentions dans Proskage. |
| Déclarer le profil qui pilote les obligations et démarches applicables. | Questions regroupées par activité avec états « Oui », « Non » et « À qualifier ». Montrer un profil général et un profil marketplace ou sectoriel. | Groupes faciles à parcourir. L’état à qualifier reste visible et distinct d’une réponse négative. |
| Déclarer la politique de consentement. | Durée de mémorisation, finalités avec identifiant, libellé et explication, prestataires avec nom et lien de confidentialité. Montrer l’ajout et le retrait d’une ligne, ainsi qu’une configuration qui déclare des traceurs sans finalité renseignée. | Cartes répétables espacées. L’action d’enregistrement de la configuration et son retour restent faciles à retrouver. |

### Documents et versions

#### Besoins

Repérer le texte en ligne, ses traductions et les brouillons, puis ouvrir la bonne version ou en créer une.

#### Résultat attendu

Une liste des documents avec état public ou masqué, numéro de la version en ligne et historique des brouillons, publications et archives. Prévoir le cas d’un document encore vide, la visibilité verrouillée quand le profil l’exige, le lien vers la page publiée, l’ouverture d’une version et la création d’un brouillon à partir du texte en ligne. Sur un brouillon existant, l’action de suppression demande une confirmation qui identifie le document et sa version.

#### Direction visuelle

Reprendre les lignes compactes, les titres et les groupes de versions de l’administration Proskage. Mettre la version en ligne et le prochain geste au premier niveau, avec l’historique lisible à la demande. Les variantes d’état utilisent un texte et une icône ou un contour.

### Éditeur de document

L’éditeur est l’écran prioritaire. Maquetter l’éditeur Proskage complet, avec un document réaliste de plusieurs sections et au moins deux blocs dans la même section.

| Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- |
| Identifier la version, sa langue et son état avant d’écrire. | Retour vers les documents, titre ou nom du document, numéro et statut de version. Sélecteur de langue rédigée, ajout d’une langue et progression par langue. Montrer une langue complète et une langue à compléter. Les autres langues conservent leur texte lors d’une modification. | En-tête d’édition dense comme dans Proskage. Les actions « Enregistrer le brouillon » et « Publier la version » restent repérables sur un document long. |
| Organiser les sections du document. | Titre et accroche, identifiant stable de chaque section, titre de section et condition d’affichage. Ajouter, monter, descendre et retirer une section ou un bloc. Montrer le bloc de texte public et le bloc interne « À rédiger ». | Hiérarchie claire entre le document, la section et le bloc. Les commandes de déplacement et de retrait s’identifient par leur libellé ou une icône accompagnée d’un nom accessible. |
| Mettre en forme et vérifier le résultat pendant la rédaction. | Saisie Markdown de type CodeMirror avec coloration et barre d’outils complète de Proskage. Prévoir titres, gras, italique, barré, code, citations, listes à puces, listes numérotées, listes à cocher, liens, tableaux et séparateurs. Montrer les marques actives, les contrôles au focus et la bascule de l’aperçu. | Source et aperçu côte à côte sur ordinateur. Montrer un empilement ou une bascule explicite sur mobile avec retour à la saisie. L’aperçu reprend la typographie, les styles de lien, de liste et de tableau du document public. |
| Comprendre les valeurs insérées et les sections visibles. | Illustrer une variable telle que `{{legalName}}`, une section conditionnelle et un bloc interne. L’aperçu de ce qui sera publié affiche les valeurs résolues et le contenu public applicable. | La source reste éditable dans son panneau. L’aperçu a sa propre légende et reprend la colonne de lecture publique sans brouiller le statut de la version. |
| Enregistrer et publier avec confiance. | Montrer une modification en cours, l’enregistrement réussi, un conflit de numéro de version, un contenu incomplet dans la langue de référence qui bloque la publication, la confirmation de publication et une version publiée ou archivée en lecture seule. La confirmation indique que la publication précédente sera archivée. Une traduction incomplète reste repérable dans l’éditeur. | Les retours d’erreur se placent près de l’action ou du champ concerné. Sur une version en lecture seule, bannière discrète, texte consultable et accès à la création d’un brouillon. |

### Traduction assistée

| Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- |
| Retrouver l’assistance de Proskage tout en gardant la main sur les traductions. | Panneau de l’éditeur avec langue source, langue cible, portée « textes manquants » ou « tous les textes », estimation des segments et confirmation avant lancement. Une traduction remplit le brouillon pour relecture. L’enregistrement et la publication restent des actions explicites. | Reprendre le panneau « Traduction assistée » de Proskage et l’intégrer entre l’en-tête de l’éditeur et les champs de rédaction. |
| Savoir quoi relire ou corriger. | Maquetter le chargement des langues, le moteur indisponible ou non configuré, la traduction en cours, le succès partiel et l’échec. Indiquer les passages restant à traduire, avec le texte source en aide près du champ vide. Montrer aussi l’édition manuelle de la langue. | Messages lisibles dans le panneau, état de complétude mis à jour à proximité du sélecteur. La présence d’un moteur est une configuration de l’instance. |

### Obligations et suivi

| Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- |
| Comprendre ce qui relève du profil déclaré et repérer les échéances. | Catalogue France et UE, filtre « Applicable », « À qualifier », « Hors périmètre », titre, responsable, action, lien vers la source officielle et date quand elle existe. Illustrer une échéance 2027 et un filtre sans résultat. | Présenter d’abord l’applicabilité, la date et l’action. Garder la lecture possible avec un titre long et une liste dense. |
| Consigner l’avancement d’une obligation. | Détail ou panneau d’édition avec les états « À planifier », « En cours », « Documentée » et la référence de preuve, demandée pour l’état documenté. Afficher la sauvegarde réussie et la validation incomplète. | Rendre visuellement indépendants le statut d’applicabilité et l’état de suivi. Placer la source à proximité de l’action décrite. |

### Demandes et dossiers

| Vue | Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- | --- |
| Liste de demandes | Identifier les demandes ouvertes, leur type, leur état et l’échéance éventuelle. | Tableau ou liste avec objet, état, date de réception, échéance et accès au dossier. États « Reçue », « Examinée », « Traitée » et « Refusée ». Montrer une demande à échéance proche, une sans échéance et une liste vide. | Lecture en lignes sur ordinateur et reprise des libellés par dossier sur mobile. L’échéance repose sur une date et un libellé, avec un traitement visuel secondaire. |
| Détail de demande | Comprendre le dépôt, retrouver les informations soumises et consigner le traitement. | Type, référence, dates utiles et coordonnées disponibles. Récapitulatif de la demande, vérification et référence interne, notes de suivi, échéance et état des tâches. Prévoir prolongation avec motif et confirmation de communication, transfert si le connecteur est disponible et le dossier vérifié, décision motivée, refus, accusé manuel ou relance et purge d’un dossier clôturé lorsque l’action est disponible. | Séparer le dépôt, le suivi et les actions dans la composition. Les états du connecteur « En attente », « Attribué », « Terminé » et « En échec » restent visibles dans le dossier. Afficher uniquement les actions disponibles et expliciter une action bloquée quand la raison aide l’opérateur. |

### Vendeurs marketplace

| Vue | Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- | --- |
| Accès au dossier | Retrouver un vendeur à partir de son identifiant sur le site. | Champ d’identifiant, ouverture d’un dossier existant ou démarrage d’un dossier à vérifier. Prévoir le profil marketplace inactif avec un accès à la configuration. | Recherche compacte, avec un état avant ouverture et un résultat clairement rattaché à l’identifiant saisi. |
| Vérification vendeur | Consigner les vérifications et leur preuve. | Identifiant du vendeur, identité et coordonnées, vérification d’identité, paiement et immatriculation selon le cas, autocertification. États « À vérifier », « Vérifié » et « Sans objet » pour les critères concernés. Référence du dossier conservé côté marketplace, suspension, enregistrement et confirmation de purge. | Liste de contrôles groupés. L’état global « À vérifier », « Vérifié » ou « Suspendu » se lit avant le détail. |

### Preuves et journal

| Vue | Besoins | Résultat attendu | Direction visuelle |
| --- | --- | --- | --- |
| Recherche de preuve | Retrouver une preuve par type et identifiant. | Formulaire avec « Consentement » ou « Acceptation de conditions », identifiant, recherche en cours et preuve introuvable. | Reprendre les contrôles de recherche de l’administration. Le résultat apparaît sous la recherche. |
| Preuve de consentement | Comprendre le choix enregistré et la politique à laquelle il se rapporte. | Identifiant, origine, date, révision, durée ou échéance disponible et choix par finalité. Prévoir une preuve remplacée par une préférence plus récente et la confirmation de purge. | Résumé lisible, puis détail de la politique et des finalités. Les données techniques longues peuvent se replier. |
| Preuve d’acceptation | Identifier les conditions présentées à une personne à une date donnée. | Identifiant, référence du sujet, date, langue, version, empreinte et instantané du document accepté. Prévoir la lecture de l’instantané et la confirmation de purge. | Faire ressortir la version et la date. L’instantané reprend le gabarit de lecture et les données de preuve gardent une présentation structurée. |
| Journal d’activité | Retrouver la trace d’une opération administrative. | Liste avec action, référence, acteur et horodatage, action d’actualisation, attente, état vide et erreur. | Tableau sobre, ordre chronologique explicite, dates lisibles et références qui se replient dans leur cellule. |

## États communs et accessibilité

- Maquetter le chargement, l’état vide, le succès, l’échec, la lecture seule, le blocage expliqué et la confirmation des actions irréversibles. Les confirmations nomment l’objet et distinguent clairement « Annuler » de l’action de suppression ou de purge.
- Les champs ont des libellés visibles. Les erreurs indiquent le champ à corriger et restent lisibles avec la saisie affichée. Les messages d’état et de validation doivent pouvoir être annoncés par un lecteur d’écran.
- Montrer un focus clavier visible, un contraste suffisant et une indication textuelle des états. Prévoir des cibles confortables sur mobile, notamment pour la barre Markdown, les contrôles de langue et le dialogue de consentement.
- Noter l’ordre de tabulation des dialogues, la cible du focus à l’ouverture et au retour, et le comportement de la touche Échap. Les menus, sélecteurs et actions au survol ont un équivalent au clavier et au toucher.
- Les références, adresses, traductions et titres longs gardent leurs retours à la ligne. Les informations nécessaires à une décision restent lisibles lorsque le texte est agrandi.

<a name="criteres-de-remise"></a>

## Maquettes à remettre

- Une vue ordinateur et une vue mobile pour chaque gabarit, avec les variantes décrites dans les tableaux. Utiliser par exemple des cadres de 1440 px et 390 px, en précisant quand la disposition change.
- Des parcours reliés pour la publication d’un texte, la rétractation, le dépôt et le traitement d’une demande RGPD, et l’accord puis le retrait de consentement sur le site hôte. Relier le signalement, la réclamation, la vérification d’un vendeur et la recherche d’une preuve à leurs écrans de suivi. Montrer aussi la rédaction dans deux langues et un retour de traduction partielle.
- Les composants et leurs états avec les mesures nécessaires pour intégrer le rendu. Indiquer les styles typographiques, couleurs, espaces, rayons, icônes et tailles de contrôle. Préciser les comportements au défilement, l’ordre sur mobile et les lignes ou colonnes qui peuvent se replier.
- Des données fictives cohérentes d’une vue à l’autre. Par exemple, un exploitant « Atelier Démo », des CGV `1.2` publiées et `1.3` en brouillon, une version française complète, une traduction incomplète, une demande et son accusé portant la même référence.

### Vérifications avant remise

- [ ] Une personne retrouve un document, change sa langue et termine une démarche avec les seules actions HTML.
- [ ] Les maquettes rendent compte de toutes les commandes de l’éditeur Proskage et associent la source Markdown à son aperçu public.
- [ ] Un brouillon, une version publiée et une archive restent distincts partout. La lecture seule et le blocage de publication sont reconnaissables.
- [ ] Refuser, accepter et modifier ses préférences sont visibles, avec des états montrés dans les maquettes sur ordinateur et sur mobile.
- [ ] La date d’une obligation, l’état d’une demande, la décision vendeur et la référence d’une preuve se lisent sans dépendre de la couleur.
- [ ] Les maquettes documentent les états et les mesures nécessaires pour reproduire le rendu dans Twig, React et le composant embarqué.

## Références de travail

Dans le dépôt Proskage, les écrans `frontend/src/pages/legal/LegalPageLayout.tsx`, `frontend/src/pages/admin/AdminLegalPage.tsx`, `frontend/src/pages/admin/AdminLegalDocumentsPage.tsx` et `frontend/src/pages/admin/AdminLegalDocumentEditorPage.tsx` donnent la composition de référence. Les composants `RichTextEditor`, `RichTextRenderer`, `LegalSectionEditor`, `LegalBlockEditor`, `LegalLocaleProgress` et `LegalTranslationPanel` détaillent le comportement éditorial.

Dans le module autonome, le contrat d’intégration décrit les routes et le catalogue indique le contenu des fiches d’obligation. [Contrat d’intégration](../CONTRAT.md) · [Catalogue](../config/legal-rules.json)
