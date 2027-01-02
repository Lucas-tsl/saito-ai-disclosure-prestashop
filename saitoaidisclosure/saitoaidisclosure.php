<?php
/**
 * Saito AI Disclosure pour PrestaShop : signale aux visiteurs les textes et
 * images générés ou modifiés par intelligence artificielle. Portage du
 * plugin WordPress du même nom (https://github.com/Lucas-tsl/saito-ai-disclosure).
 *
 * - Mentions réglables (texte par langue, icônes officielles de l'UE ou
 *   icône personnalisée, type de source IPTC / schema.org).
 * - Mention par produit, page CMS, catégorie et par image produit.
 * - Étiquette sur les images signalées, partout où elles s'affichent.
 * - JSON-LD digitalSourceType, détection IPTC / C2PA à l'ajout d'image.
 * - Registre IA (Personnaliser > Saito > Registre IA) avec export CSV.
 * - Menu Saito du back-office, commun aux modules Saito (saitohub/).
 *
 * @author    Troteseil Lucas
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/SaitoAidCore.php';
require_once __DIR__ . '/classes/SaitoAidAssignment.php';
require_once __DIR__ . '/saitohub/load.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class SaitoAiDisclosure extends Module implements WidgetInterface
{
    const CONFIG_KEY = 'SAITOAID_SETTINGS';
    const REGISTRY_TAB = 'AdminSaitoAiDisclosureRegistry';

    /** @var array|null */
    private $settingsCache;

    /** @var array|null */
    private $imageMapCache;

    /** @var array Mentions déjà affichées dans la page (type:id). */
    private $rendered = [];

    /** @var array Hooks enregistrés à l'installation. */
    private $hooks = [
        'displayHeader',
        'actionFrontControllerSetMedia',
        'displayBeforeBodyClosingTag',
        'displayProductAdditionalInfo',
        'displayReassurance',
        'displayAfterProductThumbs',
        'displayFooterProduct',
        'displayCMSDisputeInformation',
        'displayHeaderCategory',
        'displayAdminProductsExtra',
        'actionProductUpdate',
        'actionProductDelete',
        'actionCmsPageFormBuilderModifier',
        'actionAfterCreateCmsPageFormHandler',
        'actionAfterUpdateCmsPageFormHandler',
        'actionObjectCmsDeleteAfter',
        'actionCategoryFormBuilderModifier',
        'actionAfterCreateCategoryFormHandler',
        'actionAfterUpdateCategoryFormHandler',
        'actionCategoryDelete',
        'actionObjectImageAddAfter',
        'actionWatermark',
        'actionObjectImageDeleteAfter',
    ];

    public function __construct()
    {
        $this->name = 'saitoaidisclosure';
        $this->tab = 'front_office_features';
        $this->version = '0.2.7';
        $this->author = 'Troteseil Lucas';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Saito AI Disclosure');
        $this->description = $this->l('Signalez les textes et images générés ou modifiés par intelligence artificielle : mentions réglables, choix par produit, page CMS, catégorie ou image, icônes officielles de l\'UE, JSON-LD et registre IA.');
        $this->ps_versions_compliancy = ['min' => '1.7.5.0', 'max' => _PS_VERSION_];
        $this->confirmUninstall = $this->l('Les mentions posées sur vos contenus et le registre IA seront supprimés. Continuer ?');
    }

    /* ------------------------------------------------------------------
     * Installation
     * ------------------------------------------------------------------ */

    public function install()
    {
        if (!parent::install() || !SaitoAidAssignment::createTable()) {
            return false;
        }
        foreach ($this->hooks as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }
        if (!Configuration::get(self::CONFIG_KEY)) {
            $this->saveSettings($this->installSettings());
        }

        return $this->installSaitoMenu();
    }

    public function uninstall()
    {
        // Avant parent::uninstall() : le menu Saito passe à un autre module Saito.
        $hub = saito_hub();
        $hub::uninstall($this);
        $this->uninstallTab();
        Configuration::deleteByName(self::CONFIG_KEY);
        SaitoAidAssignment::dropTable();

        return parent::uninstall();
    }

    /**
     * Réglages par défaut avec les textes des mentions par langue installée
     * (anglais pour les langues anglaises, français sinon).
     *
     * @return array
     */
    private function installSettings()
    {
        $settings = SaitoAidCore::defaultSettings();
        foreach (SaitoAidCore::defaultMentions() as $mention) {
            $texts = [];
            foreach (Language::getLanguages(false) as $lang) {
                $iso = strtolower($lang['iso_code']);
                $texts[(int) $lang['id_lang']] = $mention['text'][in_array($iso, ['en', 'gb'], true) ? 'en' : 'fr'];
            }
            $mention['label'] = $this->l($mention['label']);
            $mention['text'] = $texts;
            $settings['mentions'][] = $mention;
        }

        return $settings;
    }

    /**
     * Menu Saito du back-office (Personnaliser > Saito) : réglages du module
     * et Registre IA. Commun aux modules Saito, voir saitohub/.
     *
     * @return bool
     */
    public function installSaitoMenu()
    {
        $hub = saito_hub();

        return $hub::install($this, [
            'AdminSaitoAiDisclosure' => ['fr' => 'Saito AI Disclosure', 'en' => 'Saito AI Disclosure'],
            self::REGISTRY_TAB => ['fr' => 'Registre IA', 'en' => 'AI register'],
        ]);
    }

    public function hookDisplayBackOfficeHeader()
    {
        $hub = saito_hub();

        return $hub::backOfficeHeader();
    }

    public function hookActionAdminMenuTabsModifier($params)
    {
        // Configuration du module : le menu Saito reste ouvert.
        $hub = saito_hub();
        $hub::menuTabs($params['tabs']);
    }

    public function enable($force_all = false)
    {
        if (!parent::enable($force_all)) {
            return false;
        }
        // Le menu Saito, masqué avec un module Saito désactivé, revient.
        $hub = saito_hub();

        return $hub::enable($this);
    }

    public function disable($force_all = false)
    {
        // Avant parent::disable() (qui masque les onglets du module) : le
        // menu Saito passe à un autre module Saito actif, s'il y en a un.
        $hub = saito_hub();
        $hub::disable($this);

        return parent::disable($force_all);
    }

    private function uninstallTab()
    {
        $id = (int) Tab::getIdFromClassName(self::REGISTRY_TAB);
        if ($id) {
            $tab = new Tab($id);
            $tab->delete();
        }
    }

    /* ------------------------------------------------------------------
     * Réglages
     * ------------------------------------------------------------------ */

    /**
     * @return array
     */
    public function getSettings()
    {
        if (null === $this->settingsCache) {
            $saved = json_decode((string) Configuration::get(self::CONFIG_KEY), true);
            $this->settingsCache = array_merge(SaitoAidCore::defaultSettings(), is_array($saved) ? $saved : []);
        }

        return $this->settingsCache;
    }

    /**
     * @param string $key
     *
     * @return mixed
     */
    public function setting($key)
    {
        $settings = $this->getSettings();

        return isset($settings[$key]) ? $settings[$key] : null;
    }

    /**
     * @param array $settings
     *
     * @return bool
     */
    private function saveSettings(array $settings)
    {
        $this->settingsCache = null;
        // JSON_HEX_TAG : rien ne ressemble à une balise, la valeur traverse
        // le nettoyage de Configuration::updateValue() sans altération.
        return Configuration::updateValue(
            self::CONFIG_KEY,
            json_encode($settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE)
        );
    }

    /**
     * @param string $key
     *
     * @return array|null
     */
    public function getMention($key)
    {
        $key = (string) $key;
        if ('' === $key) {
            return null;
        }
        foreach ((array) $this->setting('mentions') as $mention) {
            if (isset($mention['key']) && $mention['key'] === $key) {
                return SaitoAidCore::normalizeMention($mention);
            }
        }

        return null;
    }

    /**
     * Mentions pour les listes déroulantes : key => libellé.
     *
     * @return array
     */
    public function mentionChoices()
    {
        $out = [];
        foreach ((array) $this->setting('mentions') as $mention) {
            $out[$mention['key']] = $mention['label'];
        }

        return $out;
    }

    /**
     * Page Modules > Configurer.
     *
     * @return string
     */
    public function getContent()
    {
        $output = '';
        if (Tools::isSubmit('submitSaitoAid')) {
            $langIds = array_map('intval', array_column(Language::getLanguages(false), 'id_lang'));
            $settings = SaitoAidCore::sanitizeSettings(Tools::getValue('saitoaid', []), $langIds);
            if ($this->saveSettings($settings)) {
                $output .= $this->displayConfirmation($this->l('Réglages enregistrés. Pensez à vider le cache de la boutique pour les pages déjà en cache.'));
            } else {
                $output .= $this->displayError($this->l('Les réglages n\'ont pas pu être enregistrés.'));
            }
        }

        $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
        $this->context->controller->addJS($this->_path . 'views/js/admin.js');

        $settings = $this->getSettings();
        $mentions = $settings['mentions'];
        $mentions[] = SaitoAidCore::normalizeMention([]); // Ligne vide pour ajouter une mention.

        $this->context->smarty->assign([
            'saitoaid' => $settings,
            'saitoaid_mentions' => $mentions,
            'saitoaid_languages' => Language::getLanguages(false),
            'saitoaid_default_lang' => (int) Configuration::get('PS_LANG_DEFAULT'),
            'saitoaid_eu_icons' => $this->translateLabels(SaitoAidCore::euIcons()),
            'saitoaid_variants' => $this->translateLabels(SaitoAidCore::variantChoices()),
            'saitoaid_sources' => $this->translateLabels(SaitoAidCore::sourceTypes()),
            'saitoaid_product_hooks' => $this->translateLabels(SaitoAidCore::productHooks()),
            'saitoaid_action' => $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->name]),
            'saitoaid_registry_url' => $this->context->link->getAdminLink(self::REGISTRY_TAB),
            'saitoaid_icon_base' => $this->_path . 'views/img/eu/',
        ]);

        $hub = saito_hub();

        return $output . $this->display(__FILE__, 'views/templates/admin/configure.tpl') . $hub::supportLink();
    }

    /**
     * Libellés de SaitoAidCore dans la langue du back-office (traductions :
     * translations/, vérifiées par tests/test-translations.php).
     *
     * @param array $items clé => libellé, ou clé => ['label' => libellé, …]
     *
     * @return array
     */
    private function translateLabels(array $items)
    {
        foreach ($items as $key => $item) {
            if (is_array($item)) {
                $items[$key]['label'] = $this->l($item['label']);
            } else {
                $items[$key] = $this->l($item);
            }
        }

        return $items;
    }

    /* ------------------------------------------------------------------
     * Rendu des mentions
     * ------------------------------------------------------------------ */

    /**
     * @param string $value
     *
     * @return string
     */
    private function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param array $mention
     * @param string $context content ou image
     *
     * @return int
     */
    private function iconHeight(array $mention, $context)
    {
        if (!empty($mention['size']) && (int) $mention['size'] > 0) {
            return (int) $mention['size'];
        }

        return (int) $this->setting('image' === $context ? 'image_icon_size' : 'icon_size');
    }

    /**
     * Icône d'une mention. Taille écrite sur l'icône elle-même : correcte
     * même si la feuille de style est retardée par un cache CSS (les SVG de
     * l'UE n'ont pas de dimensions propres).
     *
     * @param array $mention
     * @param string $context
     * @param string $alt Texte alternatif (mode icône seule)
     *
     * @return string
     */
    private function iconHtml(array $mention, $context, $alt)
    {
        $height = $this->iconHeight($mention, $context);
        $style = 'height:' . $height . 'px;width:auto';

        if ('custom' === $mention['icon']) {
            if ('' === $mention['icon_url']) {
                return '';
            }

            return '<img class="saito-ai-disclosure-icon" src="' . $this->e($mention['icon_url']) . '" alt="' . $this->e($alt)
                . '" height="' . $height . '" style="' . $style . '" loading="lazy" decoding="async">';
        }
        $icons = SaitoAidCore::euIcons();
        if (!isset($icons[$mention['icon']])) {
            return '';
        }
        $width = (int) round($height * $icons[$mention['icon']]['ratio']);
        $variant = (string) $this->setting('image' === $context ? 'image_variant' : 'icon_variant');

        if ('custom' === $variant) {
            $svg = $this->recoloredSvg($mention['icon']);
            if (!$svg) {
                return '';
            }
            $a11y = '' === $alt ? 'aria-hidden="true"' : 'role="img" aria-label="' . $this->e($alt) . '"';

            return '<svg class="saito-ai-disclosure-icon" xmlns="http://www.w3.org/2000/svg" viewBox="' . $this->e($svg['viewbox'])
                . '" width="' . $width . '" height="' . $height . '" style="' . $style . '" focusable="false" ' . $a11y . '>' . $svg['paths'] . '</svg>';
        }
        $file = SaitoAidCore::euIconFile($mention['icon'], $variant);
        if ('' === $file) {
            return '';
        }

        return '<img class="saito-ai-disclosure-icon" src="' . $this->e($this->_path . 'views/img/eu/' . $file) . '" alt="' . $this->e($alt)
            . '" width="' . $width . '" height="' . $height . '" style="' . $style . '" decoding="async">';
    }

    /**
     * @param string $icon
     *
     * @return array|null
     */
    private function recoloredSvg($icon)
    {
        static $cache = [];
        if (!array_key_exists($icon, $cache)) {
            $file = SaitoAidCore::euIconFile($icon, 'black');
            $path = __DIR__ . '/views/img/eu/' . $file;
            $cache[$icon] = '' !== $file && is_readable($path) ? SaitoAidCore::recolorEuSvg(
                (string) Tools::file_get_contents($path),
                (string) $this->setting('icon_bg_color'),
                (string) $this->setting('icon_text_color'),
                (int) $this->setting('icon_bg_opacity')
            ) : null;
        }

        return $cache[$icon];
    }

    /**
     * HTML d'une mention : paragraphe sous un contenu ou étiquette sur une image.
     *
     * @param array $mention
     * @param string $context content ou image
     *
     * @return string
     */
    public function mentionHtml(array $mention, $context = 'content')
    {
        $mention = SaitoAidCore::normalizeMention($mention);
        $text = SaitoAidCore::mentionText($mention, (int) $this->context->language->id, (int) Configuration::get('PS_LANG_DEFAULT'));
        if ('' === $text) {
            return '';
        }
        $display = $mention['display'];
        $icon = 'text' === $display ? '' : $this->iconHtml($mention, $context, 'icon' === $display ? $text : '');
        if ('' === $icon) {
            $display = 'text';
        }
        $inner = $icon;
        if ('icon' !== $display) {
            $inner .= '<span class="saito-ai-disclosure-text">' . $this->e($text) . '</span>';
        }
        $tag = 'image' === $context ? 'span' : 'p';
        $base = 'image' === $context ? 'saito-ai-disclosure-image-label' : 'saito-ai-disclosure-mention';

        return '<' . $tag . ' class="' . $base . ' ' . $base . '--' . $this->e($display) . '" data-saito-ai-disclosure="'
            . $this->e($mention['key']) . '">' . $inner . '</' . $tag . '>';
    }

    /**
     * Mention d'un contenu, une seule fois par page.
     *
     * @param string $type
     * @param int $id
     *
     * @return string
     */
    private function entityMentionOnce($type, $id)
    {
        $id = (int) $id;
        if ($id <= 0 || isset($this->rendered[$type . ':' . $id])) {
            return '';
        }
        $mention = $this->getMention(SaitoAidAssignment::get($type, $id));
        if (!$mention) {
            return '';
        }
        $this->rendered[$type . ':' . $id] = true;

        return $this->mentionHtml($mention);
    }

    /**
     * Contenu affiché par la page courante.
     *
     * @return array [type, id] ou [null, 0]
     */
    private function currentEntity()
    {
        $page = isset($this->context->controller->php_self) ? (string) $this->context->controller->php_self : '';
        if ('product' === $page) {
            return ['product', (int) Tools::getValue('id_product')];
        }
        if ('cms' === $page && Tools::getValue('id_cms')) {
            return ['cms', (int) Tools::getValue('id_cms')];
        }
        if ('category' === $page) {
            return ['category', (int) Tools::getValue('id_category')];
        }

        return [null, 0];
    }

    /**
     * Identifiant produit d'un hook de fiche produit (fiche ou aperçu rapide).
     *
     * @param array $params
     *
     * @return int
     */
    private function productIdFromParams(array $params)
    {
        if (isset($params['product'])) {
            $product = $params['product'];
            if (is_object($product) && isset($product->id)) {
                return (int) $product->id;
            }
            if (is_array($product) || $product instanceof ArrayAccess) {
                if (isset($product['id_product'])) {
                    return (int) $product['id_product'];
                }
                if (isset($product['id'])) {
                    return (int) $product['id'];
                }
            }
        }

        return (int) Tools::getValue('id_product');
    }

    /**
     * @param string $hookName
     * @param array $params
     *
     * @return string
     */
    private function productMention($hookName, array $params)
    {
        if ($this->setting('product_hook') !== $hookName) {
            return '';
        }
        $page = isset($this->context->controller->php_self) ? (string) $this->context->controller->php_self : '';
        if ('product' !== $page) {
            return ''; // displayReassurance s'affiche aussi dans le panier.
        }

        return $this->entityMentionOnce('product', $this->productIdFromParams($params));
    }

    /* ------------------------------------------------------------------
     * Hooks front-office
     * ------------------------------------------------------------------ */

    public function hookActionFrontControllerSetMedia()
    {
        $this->context->controller->registerStylesheet(
            'saitoaid-front',
            'modules/' . $this->name . '/views/css/front.css',
            ['media' => 'all', 'priority' => 200]
        );
        if ($this->setting('image_labels') && $this->imageMap()) {
            $this->context->controller->registerJavascript(
                'saitoaid-front',
                'modules/' . $this->name . '/views/js/front.js',
                ['position' => 'bottom', 'priority' => 200]
            );
        }
    }

    /**
     * Variables CSS (taille, couleur, hauteur des icônes).
     *
     * @return string
     */
    public function hookDisplayHeader()
    {
        return '<style id="saito-ai-disclosure-vars">:root{--saito-ai-disclosure-size:' . (int) $this->setting('font_size')
            . 'px;--saito-ai-disclosure-color:' . SaitoAidCore::hexColor($this->setting('color'), '#767676')
            . ';--saito-ai-disclosure-icon-size:' . (int) $this->setting('icon_size')
            . 'px;--saito-ai-disclosure-image-icon-size:' . (int) $this->setting('image_icon_size') . 'px}</style>';
    }

    public function hookDisplayProductAdditionalInfo($params)
    {
        return $this->productMention('displayProductAdditionalInfo', (array) $params);
    }

    public function hookDisplayReassurance($params)
    {
        return $this->productMention('displayReassurance', (array) $params);
    }

    public function hookDisplayAfterProductThumbs($params)
    {
        return $this->productMention('displayAfterProductThumbs', (array) $params);
    }

    public function hookDisplayFooterProduct($params)
    {
        return $this->productMention('displayFooterProduct', (array) $params);
    }

    public function hookDisplayCMSDisputeInformation($params)
    {
        if (!$this->setting('cms_enabled')) {
            return '';
        }
        list($type, $id) = $this->currentEntity();

        return 'cms' === $type ? $this->entityMentionOnce('cms', $id) : '';
    }

    public function hookDisplayHeaderCategory($params)
    {
        if (!$this->setting('category_enabled')) {
            return '';
        }
        list($type, $id) = $this->currentEntity();

        return 'category' === $type ? $this->entityMentionOnce('category', $id) : '';
    }

    /**
     * Étiquettes d'images (posées par views/js/front.js) et JSON-LD.
     *
     * @return string
     */
    public function hookDisplayBeforeBodyClosingTag()
    {
        $html = '';
        if ($this->setting('image_labels') && ($map = $this->imageMap())) {
            $labels = [];
            foreach ($map as $idImage => $key) {
                $mention = $this->getMention($key);
                if ($mention) {
                    $labels[$idImage] = $this->mentionHtml($mention, 'image');
                }
            }
            if ($labels) {
                $html .= '<script type="application/json" id="saito-ai-disclosure-images">'
                    . json_encode(['minWidth' => (int) $this->setting('image_min_width'), 'labels' => $labels], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)
                    . '</script>';
            }
        }

        return $html . $this->jsonLd();
    }

    /**
     * @return array id_image => mention_key
     */
    private function imageMap()
    {
        if (null === $this->imageMapCache) {
            $this->imageMapCache = SaitoAidAssignment::allImages();
        }

        return $this->imageMapCache;
    }

    /**
     * Métadonnées schema.org digitalSourceType de la page courante.
     *
     * @return string
     */
    private function jsonLd()
    {
        if (!$this->setting('jsonld')) {
            return '';
        }
        $types = SaitoAidCore::sourceTypes();
        $link = $this->context->link;
        $idLang = (int) $this->context->language->id;
        $items = [];
        list($type, $id) = $this->currentEntity();
        if (!$type || $id <= 0) {
            return '';
        }

        $mention = $this->getMention(SaitoAidAssignment::get($type, $id));
        if ($mention && isset($types[$mention['source']])) {
            if ('product' === $type) {
                $url = $link->getProductLink($id);
                $name = Product::getProductName($id, null, $idLang);
            } elseif ('cms' === $type) {
                $cms = new CMS($id, $idLang);
                $url = $link->getCMSLink($cms);
                $name = $cms->meta_title;
            } else {
                $category = new Category($id, $idLang);
                $url = $link->getCategoryLink($category);
                $name = $category->name;
            }
            $items[] = [
                '@type' => 'CreativeWork',
                '@id' => $url . '#saito-ai-disclosure',
                'url' => $url,
                'name' => trim(strip_tags((string) $name)),
                'digitalSourceType' => $types[$mention['source']]['schema'],
            ];
        }

        if ('product' === $type) {
            $images = Image::getImages($idLang, $id);
            $keys = SaitoAidAssignment::getMany('image', array_column($images ?: [], 'id_image'));
            if ($keys) {
                $rewrite = (string) Db::getInstance()->getValue(
                    'SELECT `link_rewrite` FROM `' . _DB_PREFIX_ . 'product_lang` WHERE `id_product` = ' . (int) $id
                    . ' AND `id_lang` = ' . $idLang . ' AND `id_shop` = ' . (int) $this->context->shop->id
                );
                $format = method_exists('ImageType', 'getFormattedName') ? ImageType::getFormattedName('large') : 'large_default';
                foreach ($keys as $idImage => $key) {
                    $imageMention = $this->getMention($key);
                    if (!$imageMention || !isset($types[$imageMention['source']])) {
                        continue;
                    }
                    $url = $link->getImageLink($rewrite, (string) $idImage, $format);
                    $items[] = [
                        '@type' => 'ImageObject',
                        '@id' => $url . '#saito-ai-disclosure',
                        'contentUrl' => $url,
                        'digitalSourceType' => $types[$imageMention['source']]['schema'],
                    ];
                }
            }
        }
        if (!$items) {
            return '';
        }

        return '<script type="application/ld+json" id="saito-ai-disclosure-jsonld">'
            . json_encode(['@context' => 'https://schema.org', '@graph' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)
            . '</script>';
    }

    /* ------------------------------------------------------------------
     * Widget : {widget name='saitoaidisclosure'} dans le thème
     * (équivalent du shortcode [saito_ai_disclosure])
     * ------------------------------------------------------------------ */

    /**
     * {widget name='saitoaidisclosure'} : mention du contenu de la page ;
     * {widget name='saitoaidisclosure' entity='product' id=12} : d'un contenu ;
     * {widget name='saitoaidisclosure' mention='ai_generated'} : mention fixe.
     *
     * @param string $hookName
     * @param array $configuration
     *
     * @return string
     */
    public function renderWidget($hookName, array $configuration)
    {
        $vars = $this->getWidgetVariables($hookName, $configuration);

        return $vars['mention'] ? $this->mentionHtml($vars['mention']) : '';
    }

    /**
     * @param string $hookName
     * @param array $configuration
     *
     * @return array
     */
    public function getWidgetVariables($hookName, array $configuration)
    {
        if (!empty($configuration['mention'])) {
            return ['mention' => $this->getMention(SaitoAidCore::cleanKey($configuration['mention']))];
        }
        if (!empty($configuration['entity']) && !empty($configuration['id'])) {
            $type = (string) $configuration['entity'];
            $id = (int) $configuration['id'];
        } else {
            list($type, $id) = $this->currentEntity();
        }
        if (!$type || !in_array($type, SaitoAidCore::ENTITY_TYPES, true)) {
            return ['mention' => null];
        }

        return ['mention' => $this->getMention(SaitoAidAssignment::get($type, $id))];
    }

    /* ------------------------------------------------------------------
     * Back-office : produit (onglet Modules de la fiche produit)
     * ------------------------------------------------------------------ */

    public function hookDisplayAdminProductsExtra($params)
    {
        $idProduct = isset($params['id_product']) ? (int) $params['id_product'] : (int) Tools::getValue('id_product');
        if ($idProduct <= 0) {
            return '<div class="alert alert-info">' . $this->e($this->l('Enregistrez le produit une première fois pour choisir sa mention IA.')) . '</div>';
        }
        $idLang = (int) $this->context->language->id;
        $images = Image::getImages($idLang, $idProduct) ?: [];
        $keys = SaitoAidAssignment::getMany('image', array_column($images, 'id_image'));
        $rewrite = (string) Db::getInstance()->getValue(
            'SELECT `link_rewrite` FROM `' . _DB_PREFIX_ . 'product_lang` WHERE `id_product` = ' . $idProduct
            . ' AND `id_lang` = ' . $idLang . ' AND `id_shop` = ' . (int) SaitoAidAssignment::shopId()
        );
        $format = method_exists('ImageType', 'getFormattedName') ? ImageType::getFormattedName('small') : 'small_default';
        $rows = [];
        foreach ($images as $image) {
            $idImage = (int) $image['id_image'];
            $rows[] = [
                'id' => $idImage,
                'thumb' => $this->context->link->getImageLink($rewrite ?: 'image', (string) $idImage, $format),
                'cover' => !empty($image['cover']),
                'mention' => isset($keys[$idImage]) ? $keys[$idImage] : '',
            ];
        }
        $this->context->smarty->assign([
            'saitoaid_choices' => $this->mentionChoices(),
            'saitoaid_product_mention' => SaitoAidAssignment::get('product', $idProduct),
            'saitoaid_images' => $rows,
            'saitoaid_config_url' => $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->name]),
        ]);

        return $this->display(__FILE__, 'views/templates/admin/product_tab.tpl');
    }

    public function hookActionProductUpdate($params)
    {
        // Seulement depuis la fiche produit : l'accroche sert aussi aux
        // imports, à la mise à jour des stocks, etc.
        if (!Tools::getIsset('saitoaid_present')) {
            return;
        }
        $idProduct = isset($params['id_product']) ? (int) $params['id_product'] : 0;
        if ($idProduct <= 0) {
            return;
        }
        $choices = $this->mentionChoices();
        $key = (string) Tools::getValue('saitoaid_product', '');
        SaitoAidAssignment::set('product', $idProduct, isset($choices[$key]) ? $key : '');

        $posted = Tools::getValue('saitoaid_image', []);
        if (is_array($posted) && $posted) {
            $own = array_map('intval', array_column(Image::getImages((int) $this->context->language->id, $idProduct) ?: [], 'id_image'));
            foreach ($posted as $idImage => $imageKey) {
                if (in_array((int) $idImage, $own, true)) {
                    $imageKey = (string) $imageKey;
                    SaitoAidAssignment::set('image', (int) $idImage, isset($choices[$imageKey]) ? $imageKey : '');
                }
            }
        }
    }

    public function hookActionProductDelete($params)
    {
        $id = isset($params['id_product']) ? (int) $params['id_product'] : 0;
        if ($id > 0) {
            SaitoAidAssignment::deleteEntity('product', $id);
        }
    }

    public function hookActionObjectImageDeleteAfter($params)
    {
        if (isset($params['object']->id)) {
            SaitoAidAssignment::deleteEntity('image', (int) $params['object']->id);
        }
    }

    /* ------------------------------------------------------------------
     * Back-office : pages CMS et catégories (formulaires Symfony, 1.7.6+)
     * ------------------------------------------------------------------ */

    /**
     * Ajoute le champ « Mention IA » à un formulaire Symfony.
     *
     * @param array $params
     * @param string $type cms ou category
     */
    private function addFormField(array $params, $type)
    {
        if (!isset($params['form_builder'])) {
            return;
        }
        $choices = [];
        foreach ($this->mentionChoices() as $key => $label) {
            $choices[$label] = $key;
        }
        $params['form_builder']->add('saitoaid_mention', 'Symfony\Component\Form\Extension\Core\Type\ChoiceType', [
            'label' => $this->l('Mention IA'),
            'required' => false,
            'choices' => $choices,
            'placeholder' => $this->l('Aucune mention'),
            'help' => $this->l('Mention affichée aux visiteurs (réglages : Modules > Saito AI Disclosure).'),
        ]);
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id > 0) {
            $data = isset($params['data']) && is_array($params['data']) ? $params['data'] : [];
            $data['saitoaid_mention'] = SaitoAidAssignment::get($type, $id) ?: null;
            $params['form_builder']->setData($data);
        }
    }

    /**
     * @param array $params
     * @param string $type
     */
    private function saveFormField(array $params, $type)
    {
        $id = isset($params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0 || !isset($params['form_data']) || !array_key_exists('saitoaid_mention', $params['form_data'])) {
            return;
        }
        $key = (string) $params['form_data']['saitoaid_mention'];
        $choices = $this->mentionChoices();
        SaitoAidAssignment::set($type, $id, isset($choices[$key]) ? $key : '');
    }

    public function hookActionCmsPageFormBuilderModifier($params)
    {
        $this->addFormField((array) $params, 'cms');
    }

    public function hookActionAfterCreateCmsPageFormHandler($params)
    {
        $this->saveFormField((array) $params, 'cms');
    }

    public function hookActionAfterUpdateCmsPageFormHandler($params)
    {
        $this->saveFormField((array) $params, 'cms');
    }

    public function hookActionObjectCmsDeleteAfter($params)
    {
        if (isset($params['object']->id)) {
            SaitoAidAssignment::deleteEntity('cms', (int) $params['object']->id);
        }
    }

    public function hookActionCategoryFormBuilderModifier($params)
    {
        $this->addFormField((array) $params, 'category');
    }

    public function hookActionAfterCreateCategoryFormHandler($params)
    {
        $this->saveFormField((array) $params, 'category');
    }

    public function hookActionAfterUpdateCategoryFormHandler($params)
    {
        $this->saveFormField((array) $params, 'category');
    }

    public function hookActionCategoryDelete($params)
    {
        if (isset($params['category']->id)) {
            SaitoAidAssignment::deleteEntity('category', (int) $params['category']->id);
        }
    }

    /* ------------------------------------------------------------------
     * Détection IPTC / C2PA à l'ajout d'une image produit
     * ------------------------------------------------------------------ */

    /**
     * actionObjectImageAddAfter : l'image vient d'être créée, son fichier
     * n'est pas encore traité. PrestaShop ré-encode ensuite l'original et
     * efface ses métadonnées (vérifié sur PrestaShop 8.2) : c'est le seul
     * moment où le fichier envoyé est lisible tel quel.
     * - PrestaShop 8 : fichier d'envoi PHP ($_FILES), encore en place ;
     * - PrestaShop 1.7 : fichier déjà déplacé dans img/tmp/ (PS…).
     *
     * @param array $params
     */
    public function hookActionObjectImageAddAfter($params)
    {
        $idImage = isset($params['object']->id) ? (int) $params['object']->id : 0;
        if ($idImage <= 0 || !$this->setting('detect_import')) {
            return;
        }
        $files = $this->uploadedFiles();
        if (!$files) {
            $files = $this->recentTmpImages();
        }
        if ($files) {
            $this->detectImage($idImage, $files);
        }
    }

    /**
     * actionWatermark : appelé juste après l'enregistrement d'une image
     * produit (id_image, id_product). Filet de sécurité si l'accroche
     * précédente n'a rien trouvé : relit l'original (utile si une
     * configuration ou un module conserve les métadonnées).
     *
     * @param array $params
     */
    public function hookActionWatermark($params)
    {
        $idImage = isset($params['id_image']) ? (int) $params['id_image'] : 0;
        if ($idImage <= 0 || !$this->setting('detect_import') || '' !== SaitoAidAssignment::get('image', $idImage)) {
            return;
        }
        $this->detectImage($idImage, $this->uploadedFiles());
    }

    /**
     * Lit les métadonnées IA d'une image produit et pose la mention réglée.
     * Fichiers lus : ceux de l'envoi en cours (s'il y en a) puis l'original
     * conservé par PrestaShop.
     *
     * @param int $idImage
     * @param string[] $extraFiles
     *
     * @return string Mention posée, vide sinon
     */
    public function detectImage($idImage, array $extraFiles = [])
    {
        $image = new Image((int) $idImage);
        if (!Validate::isLoadedObject($image)) {
            return '';
        }
        // _PS_PROD_IMG_DIR_ n'existe plus sur PrestaShop 9, l'autre pas avant 1.7.8.1.
        $base = (defined('_PS_PRODUCT_IMG_DIR_') ? _PS_PRODUCT_IMG_DIR_ : _PS_PROD_IMG_DIR_) . $image->getImgPath();
        $files = array_merge($extraFiles, [$base . '.' . $image->image_format, $base . '.jpg']);
        $found = ['source' => '', 'c2pa' => false];
        foreach (array_unique($files) as $file) {
            if (!is_file($file) || !is_readable($file)) {
                continue;
            }
            // Métadonnées XMP et manifeste C2PA : placés en tête de fichier.
            $found = SaitoAidCore::detectSource((string) file_get_contents($file, false, null, 0, 4 * 1024 * 1024));
            if ('' !== $found['source']) {
                break;
            }
        }
        if ('' === $found['source']) {
            return '';
        }
        $key = (string) $this->setting('trained' === $found['source'] ? 'detect_generated' : 'detect_modified');
        if ('' === $key || !$this->getMention($key)) {
            return '';
        }
        SaitoAidAssignment::set('image', (int) $idImage, $key, $found['c2pa'] ? 'c2pa' : 'iptc');

        return $key;
    }

    /**
     * Fichiers temporaires de l'envoi en cours (avant ré-encodage par
     * PrestaShop, qui peut retirer les métadonnées de l'original).
     *
     * @return string[]
     */
    private function uploadedFiles()
    {
        // $_FILES['champ']['tmp_name'] est une chaîne, ou un tableau imbriqué
        // pour les formulaires Symfony (product_image[tmp_name][file]).
        $out = [];
        foreach ($_FILES as $entry) {
            if (!is_array($entry) || !isset($entry['tmp_name'])) {
                continue;
            }
            $names = is_array($entry['tmp_name']) ? $entry['tmp_name'] : [$entry['tmp_name']];
            array_walk_recursive($names, function ($value) use (&$out) {
                if (is_string($value) && '' !== $value && is_uploaded_file($value)) {
                    $out[] = $value;
                }
            });
        }

        return $out;
    }

    /**
     * PrestaShop 1.7 : l'outil d'envoi déplace le fichier dans img/tmp/
     * (nom « PS » + suffixe) avant de créer l'image. On ne retient que le
     * fichier le plus récent, déposé il y a moins de deux minutes (un
     * fichier par envoi depuis la fiche produit).
     *
     * @return string[]
     */
    private function recentTmpImages()
    {
        if (!defined('_PS_TMP_IMG_DIR_') || !is_dir(_PS_TMP_IMG_DIR_)) {
            return [];
        }
        $newest = '';
        $newestTime = time() - 120;
        foreach (glob(_PS_TMP_IMG_DIR_ . 'PS*') ?: [] as $file) {
            $time = (int) @filemtime($file);
            if (is_file($file) && $time >= $newestTime) {
                $newest = $file;
                $newestTime = $time;
            }
        }

        return '' === $newest ? [] : [$newest];
    }
}
