# Changelog

## [0.2.7]

### Ajouté
- Lien « Offrir un café » en bas de l'écran de configuration, pour soutenir le développement. Saito Hub 1.0.7.

## [0.2.6]

### Ajouté
- Module disponible en anglais (`en` et `gb`), menu Saito compris. Rien ne change en français. Saito Hub 1.0.6. Les mentions déjà enregistrées gardent leur langue.

## [0.2.5]

### Modifié
- Nouvelle identité Saito : logo, icône du module et icône du menu. Saito Hub 1.0.5.

## [0.2.4]

### Corrigé
- Tableau de bord Saito : sur PrestaShop 8, l'icône des boutons Réglages et Télécharger ne colle plus au texte. Saito Hub 1.0.4.

## [0.2.3]

### Modifié
- Icône et logo Saito en vert. Saito Hub 1.0.3.
- Installation possible dès PrestaShop 1.7.5 (sans le champ des pages CMS et des catégories).

### Corrigé
- **Registre IA** : erreur 500 sur PrestaShop 9, où les contrôleurs d'administration n'ont plus de méthode `l()`. Les textes passent par celle du module.
- **Détection des images IA** : erreur 500 sur PrestaShop 9 (« Analyser les images » du registre, ajout d'une image produit), la constante `_PS_PROD_IMG_DIR_` n'y existe plus.
- **Registre IA** : sur PrestaShop 1.7 et 8, le bouton « Mentions » recouvrait « Exporter en CSV ».

## [0.2.2]

### Corrigé
- Le menu **Saito** reste ouvert sur la configuration d'un module Saito, avec l'onglet du module actif (avant, le back-office ouvrait le menu Modules).
- Logo du menu aligné sur les icônes natives (même boîte, même hauteur de ligne). Saito Hub 1.0.2.

### Licence
- Le menu Saito embarqué (`saitohub/`, contrôleurs `AdminSaito*`) est sous licence MIT (`saitohub/LICENSE`), le reste du module reste sous GPL-2.0.

### Mise à jour
- Script `upgrade/upgrade-0.2.2.php` (hook `actionAdminMenuTabsModifier`).

## [0.2.1]

### Modifié
- Logo Saito du menu en blanc : il prend la couleur du menu comme les autres icônes du back-office (gris, blanc au survol ou menu ouvert). Saito Hub 1.0.1.

## [0.2.0]

### Ajouté
- Menu **Personnaliser > Saito** du back-office, commun aux modules Saito pour PrestaShop (comme le menu Saito des plugins WordPress) : tableau de bord des modules Saito, onglet **Saito AI Disclosure** vers la configuration, **Registre IA**, documentation. Embarqué dans `saitohub/` (Saito Hub 1.0.0).

### Modifié
- Le Registre IA passe de Catalogue > Registre IA à **Personnaliser > Saito > Registre IA**.
- Si Saito AI Disclosure porte le menu et qu'on le désinstalle ou le désactive, un autre module Saito installé le reprend.

### Mise à jour
- Depuis 0.1.x : script `upgrade/upgrade-0.2.0.php` (déplace le Registre IA), réglages et mentions inchangés.

## [0.1.3]

### Corrigé
- L'icône de l'étiquette d'image grossissait avec le zoom au survol du thème (règle du type `.product-img:hover img { transform: scale(1.8); }`) : elle ignore maintenant les transformations.

### Vérifié
- PrestaShop 8.2.7 : au survol, la photo zoome et l'étiquette reste à sa taille.

## [0.1.2]

### Corrigé
- Étiquettes d'images déformées par les règles du thème sur le conteneur de l'image (par exemple `.rc > * { width: 100%; height: 100%; }`) : l'étiquette s'étirait sur toute l'image et l'assombrissait. Sa taille et sa position sont maintenant rétablies par un sélecteur plus fort.
- Étiquette placée hors de l'image quand le thème force `position: static` sur le conteneur (carrousel mobile) : le conteneur passe alors en `position: relative`.

### Vérifié
- PrestaShop 8.2.7, fiche produit à deux images (carrousel slick) : étiquettes à 8 px du coin bas-gauche de chaque image en desktop et en mobile, taille des images inchangée, sans erreur JavaScript.

## [0.1.1]

### Corrigé
- Les étiquettes sur les images produit ne s'affichaient jamais quand le thème charge le JavaScript en bas de page (cas de PrestaShop 8 par défaut). `front.js` cherchait les données d'étiquettes dès son exécution, alors qu'elles sont imprimées plus loin par `displayBeforeBodyClosingTag`. Elles sont maintenant lues une fois la page analysée.

### Vérifié
- PrestaShop 8.2.7 (PHP 8.1), thème personnalisé avec cache CCC : étiquette posée sur l'image signalée en desktop et en mobile, sans erreur JavaScript ; mention texte et JSON-LD inchangés.

## [0.1.0]

Première version : portage du plugin WordPress Saito AI Disclosure 0.2.0.

### Ajouté
- Mentions réglables, texte par langue, icônes de l'UE (variantes officielles ou couleurs personnalisées) ou icône personnalisée, type de source IPTC / schema.org.
- Mention par produit et par image produit (onglet *Modules* de la fiche produit), par page CMS et par catégorie (champ des formulaires Symfony).
- Affichage sur la fiche produit (emplacement au choix), sous les pages CMS, en tête des catégories ; widget `{widget name='saitoaidisclosure'}`.
- Étiquettes sur les images produit signalées, posées côté navigateur (fiche, listes, carrousels), sans décalage de mise en page.
- JSON-LD `digitalSourceType` sur les pages et images signalées.
- Détection IPTC / C2PA à l'envoi d'une image produit, lue avant le ré-encodage de PrestaShop.
- Registre IA (Catalogue > Registre IA) : filtres, compteurs, export CSV, analyse des images existantes.

### Vérifié
- Tests sans PrestaShop : 82 vérifications (`tests/test-module.php`).
- Installation réelle sur PrestaShop 8.2.3 (PHP 8.3) : installation et désinstallation, page de configuration et enregistrement, onglet de la fiche produit et enregistrement (nouvelle page produit), champs CMS et catégorie et enregistrement, affichage sur la fiche produit, la page CMS et la catégorie, JSON-LD, registre et export CSV, détection d'une image IA envoyée depuis la fiche produit.
