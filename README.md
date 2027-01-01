![Saito AI Disclosure](.github/banner.png)

# Saito AI Disclosure pour PrestaShop

Module PrestaShop de la famille Saito : signale aux visiteurs les textes et images générés ou modifiés par intelligence artificielle. Portage du plugin WordPress [saito-ai-disclosure](https://github.com/Lucas-tsl/saito-ai-disclosure).

Compatible PrestaShop 1.7.5 à 9.x, PHP 7.1 à 8.5. Sur 1.7.5, le champ « Mention IA » des pages CMS et des catégories n'existe pas (formulaires absents avant 1.7.6) ; produits et images fonctionnent.

📖 **Documentation, captures et téléchargement : [lucas-troteseil.fr/saito/saito-ai-disclosure](https://lucas-troteseil.fr/saito/saito-ai-disclosure)**  
📝 Article : [Signaler les contenus générés par IA : ce que dit l'article 50 de l'AI Act](https://lucas-troteseil.fr/blog/mention-ia-article-50-ai-act-saito-ai-disclosure)

## Fonctionnalités

- **Mentions réglables** (Modules > Saito AI Disclosure > Configurer) : « Contenu généré par IA », « Rédigé avec l'aide de l'IA », « Image générée par IA », « Visuel modifié par IA »… Texte par langue de la boutique, affichage texte, icône ou les deux.
- **Icônes officielles de l'UE** « AI », « AI GENERATED », « AI MODIFIED » (4 variantes embarquées) ou couleurs personnalisées (SVG redessiné à partir des formes officielles), ou icône personnalisée (URL). En mode icône seule, le texte de la mention sert de texte alternatif.
- **Par contenu** :
  - produit et chacune de ses images : onglet *Modules* de la fiche produit ;
  - page CMS et catégorie : champ « Mention IA » de leur formulaire.
- **Affichage** : sur la fiche produit à l'emplacement choisi (sous le bouton « Ajouter au panier », bloc réassurance, sous les photos, bas de fiche), sous le contenu des pages CMS, en tête des catégories.
- **Étiquette sur les images signalées**, partout où elles s'affichent (fiche, listes, recherche, carrousels), sans modifier le thème : les images produit sont repérées par leur URL. Position absolue : aucun décalage de mise en page. Pas d'étiquette sur les petites vignettes (largeur minimale réglable).
- **Widget** pour le thème (équivalent du shortcode WordPress) :
  - `{widget name='saitoaidisclosure'}` : mention du contenu de la page ;
  - `{widget name='saitoaidisclosure' entity='product' id=12}` : d'un contenu donné (`product`, `image`, `cms`, `category`) ;
  - `{widget name='saitoaidisclosure' mention='ai_generated'}` : mention fixe.
- **Registre IA** (Personnaliser > Saito > Registre IA) : tous les contenus et images signalés, avec la mention, la date et l'origine (manuelle ou détectée), filtres, compteurs et export CSV (séparateur `;`, ouvrable dans Excel).
- **Métadonnées pour les machines** : chaque mention déclare un type de source IPTC / schema.org (`digitalSourceType` : généré par IA, modifié ou complété par IA, amélioré par un algorithme), publié en JSON-LD (`<script id="saito-ai-disclosure-jsonld">`).
- **Détection à l'envoi d'image** : une image produit qui porte des métadonnées IA (IPTC Digital Source Type en XMP, manifeste C2PA / Content Credentials) reçoit automatiquement la mention réglée. Le fichier est lu au moment de l'envoi, car PrestaShop ré-encode ensuite l'original et efface ses métadonnées.

Icônes de l'UE : libres d'utilisation sans attribution (voir `saitoaidisclosure/views/img/eu/LICENSE.txt`). Leur usage est facultatif et ne vaut pas conformité à l'article 50 du règlement européen sur l'IA à lui seul.

## Installation

1. Télécharger `saitoaidisclosure-x.y.z.zip` (artefact de la CI GitHub, ou `./scripts/build-zip.sh`).
2. Back-office : Modules > Gestionnaire de modules > Installer un module.
3. Configurer les mentions, puis les choisir sur les produits, images, pages CMS et catégories.

Si la boutique utilise un cache de pages, le vider après un changement de réglages.

## Menu Saito du back-office

Le module ajoute le menu **Personnaliser > Saito**, commun aux modules Saito pour PrestaShop
(Saito Navi, Saito AI Disclosure, Saito Cache, Saito Top Bar) :

- **Tableau de bord** : les modules Saito, installés ou non, avec leur version et un lien vers leurs réglages ;
- **Saito AI Disclosure** (réglages) et **Registre IA** ;
- **Documentation** : chaque module, sa description et un lien vers sa page sur lucas-troteseil.fr/saito.

Le menu est embarqué dans chaque module (dossier `saitohub/`, copie du dépôt
[saito-hub](https://github.com/Lucas-tsl/saito-hub)). Il reste en place tant qu'un module Saito
est installé : si le module qui le porte est désinstallé ou désactivé, un autre module Saito le reprend.

## Différences avec la version WordPress

| WordPress | PrestaShop |
| --- | --- |
| Boîte « Mention IA » des articles, pages, produits WooCommerce | Onglet *Modules* de la fiche produit, champ des formulaires CMS et catégorie |
| Champ « Mention IA » de la médiathèque | Liste des images dans l'onglet *Modules* de la fiche produit |
| Image de la médiathèque comme icône | URL d'une image (ex. `/img/cms/icone.svg`) |
| Shortcode `[saito_ai_disclosure]` | Widget `{widget name='saitoaidisclosure'}` |
| WPML String Translation | Texte de chaque mention saisi par langue dans la configuration |
| Étiquettes posées par filtres PHP (blocs, galerie WooCommerce) | Étiquettes posées côté navigateur à partir de l'URL des images produit |
| Menu « Saito » commun, panneau Navi | Sans objet (pas d'équivalent PrestaShop) |

## Données

- Configuration : `SAITOAID_SETTINGS` (JSON, table `configuration`).
- Mentions posées : table `PREFIX_saitoaid_mention` (`entity_type`, `id_entity`, `id_shop`, `mention_key`, `origin`, `date_upd`), une ligne par contenu et par boutique.
- La désinstallation supprime la table, la configuration et l'onglet du registre.

## Développement

```
php tests/test-module.php          # tests sans PrestaShop (fausses classes)
./scripts/check-version-sync.sh    # version identique dans le .php et config.xml
./scripts/build-zip.sh             # zip installable dans build/
```

La CI (`.github/workflows/ci.yml`) vérifie la syntaxe PHP de 7.1 à 8.3, lance les tests, vérifie le JavaScript et la version, puis publie le zip en artefact.

## Pistes pour les versions suivantes

- Colonne « Mention IA » et modification groupée dans la liste des produits.
- Champ dans le formulaire Symfony de la nouvelle page produit (PrestaShop 8.1+ et 9) plutôt que l'onglet *Modules*.
- Mention sur les fabricants, marques et articles de blog des modules courants.

## Licence

GPLv2 ou ultérieure.
