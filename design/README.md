# Interface du module légal

L’espace public place les textes et démarches au premier plan. Le back-office met en évidence l’état des documents et des demandes, puis les actions disponibles. La maquette couvre les documents, l’édition, la configuration, les obligations, les demandes, les vendeurs, les preuves et les préférences de confidentialité.

Ouvrir `maquette.html` dans un navigateur. Les parcours utilisent des données fictives. Les deux feuilles de style de l’application sont intégrées dans la maquette pour qu’elle soit consultable en tant que fichier autonome.

## Mise en page

| Écran | Structure et action principale |
| --- | --- |
| Index public | Deux groupes de liens vers les documents publiés et les démarches disponibles. |
| Document | Colonne de lecture de 72 caractères environ, version et date visibles, liens de langue en tête. |
| Demande publique | Type de demande et champs associés, écran de vérification, confirmation et téléchargement de l’accusé. La demande peut être modifiée depuis la vérification. |
| Documents | Navigation latérale, recherche et filtre, état et version sur une même ligne. Créer un brouillon ouvre l’éditeur. |
| Éditeur | Langue et numéro de version visibles. Les actions suivent la version courante. L’aperçu se place sous le formulaire sur petit écran. |
| Demandes | Référence, type, état et échéance dans la liste. Le détail regroupe la demande et les actions correspondant à son état. |
| Consentement | Choix par finalité et trois boutons de même hauteur, bordure et poids visuel. Le lien vers la politique est dans le dialogue. |

## Styles pour l’intégration

- Relier `/assets/legal.css` aux pages publiques et au back-office. Le script de consentement charge `/assets/embed.css` dans son Shadow DOM.
- Le texte principal est en `#171717` et le texte secondaire en `#595959`. Les surfaces `#fff` et `#f7f7f7` délimitent les pages et panneaux. Les champs utilisent une bordure `#737373` et les séparations une bordure `#d6d6d6`.
- L’interface utilise la police système et les gros titres des documents publics utilisent Georgia. L’espacement principal suit des multiples de 8 px. Les éléments commandables visent 44 px de haut.
- Les classes `legal-shell`, `legal-sidebar`, `legal-nav`, `legal-content` et `legal-panel` structurent le back-office. Appliquer `aria-current="page"` sur l’entrée active d’une navigation.
- Sur les pages Twig, utiliser `legal-page`, `legal-public-inner`, `legal-public-main`, `legal-document` et `legal-form` selon le contenu. Les ancres d’un sommaire correspondent aux identifiants des sections du document.
- Envelopper un tableau dans `legal-table-wrap`, donner un libellé à la région de défilement et appliquer `legal-table` au tableau. La navigation passe au-dessus du contenu jusqu’à 768 px. Le tableau défile dans son panneau.

## États et clavier

Le niveau actif, le focus et l’état des versions se distinguent par des contours, des fonds et des libellés lisibles. Un état publié, archivé ou en brouillon garde son texte visible. Pour une erreur de formulaire, associer le champ à son message avec `aria-describedby` et indiquer `aria-invalid="true"` sur le champ. Pour une opération en cours, le bouton désactivé doit conserver un libellé descriptif. Une confirmation met à jour une zone `role="status"`. Les boutons d’accord et de refus de consentement suivent les mêmes règles de focus et de disposition.
