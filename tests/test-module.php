<?php
/**
 * Tests sans PrestaShop : fausses classes minimales (Configuration, Db en
 * mémoire, Context, Link, Image…), puis vérification du comportement du
 * module (réglages, rendu des mentions, hooks, widget, JSON-LD, détection).
 *
 * Usage : php tests/test-module.php (code de sortie 1 en cas d'échec)
 */

namespace PrestaShop\PrestaShop\Core\Module {
    interface WidgetInterface
    {
        public function renderWidget($hookName, array $configuration);

        public function getWidgetVariables($hookName, array $configuration);
    }
}

namespace {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    set_error_handler(function ($no, $str, $file, $line) {
        throw new ErrorException($str, 0, $no, $file, $line);
    });

    define('_PS_VERSION_', '1.7.7.5');
    define('_DB_PREFIX_', 'ps_');
    define('_MYSQL_ENGINE_', 'InnoDB');
    define('_PS_MODULE_DIR_', dirname(__DIR__) . '/');
    $imgDir = sys_get_temp_dir() . '/saitoaid-img-' . getmypid() . '/';
    define('_PS_PRODUCT_IMG_DIR_', $imgDir);

    /* ---------------- Fausses classes PrestaShop ---------------- */

    function pSQL($string, $htmlOK = false)
    {
        // Comme Db::escape() : balises retirées si $htmlOK est faux.
        if (!$htmlOK) {
            $string = strip_tags(nl2br((string) $string));
        }

        return addslashes((string) $string);
    }

    class Configuration
    {
        public static $values = ['PS_LANG_DEFAULT' => 1, 'PS_SHOP_DEFAULT' => 1];

        public static function get($key)
        {
            return isset(self::$values[$key]) ? self::$values[$key] : false;
        }

        public static function updateValue($key, $value, $html = false)
        {
            // Même traitement que PrestaShop : pSQL() puis stripslashes à la relecture.
            self::$values[$key] = stripslashes(pSQL($value, $html));

            return true;
        }

        public static function deleteByName($key)
        {
            unset(self::$values[$key]);

            return true;
        }
    }

    class Language
    {
        public static function getLanguages($active = true)
        {
            return [
                ['id_lang' => 1, 'iso_code' => 'fr'],
                ['id_lang' => 2, 'iso_code' => 'en'],
            ];
        }
    }

    class Tools
    {
        public static function getValue($key, $default = false)
        {
            if (isset($_POST[$key])) {
                return $_POST[$key];
            }

            return isset($_GET[$key]) ? $_GET[$key] : $default;
        }

        public static function getIsset($key)
        {
            return isset($_POST[$key]) || isset($_GET[$key]);
        }

        public static function isSubmit($key)
        {
            return self::getIsset($key);
        }

        public static function file_get_contents($path)
        {
            return file_get_contents($path);
        }
    }

    class Link
    {
        public function getImageLink($rewrite, $id, $type)
        {
            return 'https://shop.test/' . $id . '-' . $type . '/' . $rewrite . '.jpg';
        }

        public function getProductLink($id)
        {
            return 'https://shop.test/p/' . (int) $id . '.html';
        }

        public function getCMSLink($cms)
        {
            return 'https://shop.test/content/' . (int) $cms->id . '.html';
        }

        public function getCategoryLink($category)
        {
            return 'https://shop.test/c/' . (int) $category->id;
        }

        public function getAdminLink($controller, $token = true, $sf = [], $params = [])
        {
            return 'index.php?controller=' . $controller;
        }
    }

    class FakeController
    {
        public $php_self = '';
        public $registered = [];

        public function registerStylesheet($id, $path, $opts = [])
        {
            $this->registered[] = $id . '.css';
        }

        public function registerJavascript($id, $path, $opts = [])
        {
            $this->registered[] = $id . '.js';
        }
    }

    class Context
    {
        private static $instance;
        public $language;
        public $shop;
        public $link;
        public $controller;
        public $smarty;

        public static function getContext()
        {
            if (!self::$instance) {
                self::$instance = new self();
                self::$instance->language = (object) ['id' => 1];
                self::$instance->shop = (object) ['id' => 1];
                self::$instance->link = new Link();
                self::$instance->controller = new FakeController();
            }

            return self::$instance;
        }
    }

    class Module
    {
        public $name;
        public $context;
        public $_path;
        public $version;
        public $tab;
        public $author;
        public $need_instance;
        public $bootstrap;
        public $displayName;
        public $description;
        public $ps_versions_compliancy;
        public $confirmUninstall;

        public function __construct()
        {
            $this->context = Context::getContext();
            $this->_path = '/modules/' . $this->name . '/';
        }

        public function l($s)
        {
            return $s;
        }

        public function install()
        {
            return true;
        }

        public function uninstall()
        {
            return true;
        }

        public function registerHook($hook)
        {
            $GLOBALS['saitoaid_hooks'][] = $hook;

            return true;
        }

        public function isRegisteredInHook($hook)
        {
            return in_array($hook, isset($GLOBALS['saitoaid_hooks']) ? $GLOBALS['saitoaid_hooks'] : [], true);
        }

        public static function isInstalled($name)
        {
            return false;
        }
    }

    /** Onglets du back-office : enregistrés en mémoire (menu Saito). */
    class Tab
    {
        public static $tabs = [];
        public $id;
        public $class_name;
        public $module;
        public $id_parent;
        public $active;
        public $icon;
        public $name;

        public function __construct($id = null)
        {
            if ($id && isset(self::$tabs[$id])) {
                foreach (self::$tabs[$id] as $k => $v) {
                    $this->$k = $v;
                }
            }
        }

        public static function getIdFromClassName($name)
        {
            foreach (self::$tabs as $id => $tab) {
                if ($tab['class_name'] === $name) {
                    return $id;
                }
            }

            return in_array($name, ['IMPROVE', 'AdminCatalog'], true) ? 1 : 0;
        }

        public function save()
        {
            $this->id = $this->id ?: count(self::$tabs) + 10;
            self::$tabs[$this->id] = get_object_vars($this);

            return true;
        }

        public function delete()
        {
            unset(self::$tabs[$this->id]);

            return true;
        }
    }

    class Validate
    {
        public static function isLoadedObject($o)
        {
            return is_object($o) && !empty($o->id);
        }
    }

    class ImageType
    {
        public static function getFormattedName($name)
        {
            return $name . '_default';
        }
    }

    class Image
    {
        public static $images = [];
        public $id;
        public $image_format = 'jpg';

        public function __construct($id = null)
        {
            foreach (self::$images as $list) {
                foreach ($list as $row) {
                    if ((int) $row['id_image'] === (int) $id) {
                        $this->id = (int) $id;
                    }
                }
            }
        }

        public static function getImages($idLang, $idProduct)
        {
            return isset(self::$images[$idProduct]) ? self::$images[$idProduct] : [];
        }

        public function getImgPath()
        {
            return implode('/', str_split((string) $this->id)) . '/' . $this->id;
        }
    }

    class Product
    {
        public static function getProductName($id, $attr = null, $lang = null)
        {
            return 'Produit ' . (int) $id . ' <b>';
        }
    }

    class CMS
    {
        public $id;
        public $meta_title;

        public function __construct($id, $lang = null)
        {
            $this->id = $id;
            $this->meta_title = 'Page ' . $id;
        }
    }

    class Category
    {
        public $id;
        public $name;

        public function __construct($id, $lang = null)
        {
            $this->id = $id;
            $this->name = 'Catégorie ' . $id;
        }
    }

    /** Base en mémoire : comprend les requêtes de SaitoAidAssignment. */
    class Db
    {
        private static $instance;
        public $rows = [];

        public static function getInstance()
        {
            return self::$instance ?: (self::$instance = new self());
        }

        public function execute($sql)
        {
            return true;
        }

        private function match(array $row, $sql)
        {
            $checks = [
                '/`entity_type` = \'([a-z]+)\'/' => 'entity_type',
                '/`mention_key` = \'([a-z0-9_\-]+)\'/' => 'mention_key',
                '/`origin` = \'([a-z0-9]+)\'/' => 'origin',
                '/`id_entity` = (\d+)/' => 'id_entity',
                '/`id_shop` = (\d+)/' => 'id_shop',
            ];
            foreach ($checks as $re => $field) {
                if (preg_match($re, $sql, $m) && (string) $row[$field] !== $m[1]) {
                    return false;
                }
            }
            if (preg_match('/`id_entity` IN \(([\d,]+)\)/', $sql, $m) && !in_array((int) $row['id_entity'], array_map('intval', explode(',', $m[1])), true)) {
                return false;
            }

            return true;
        }

        private function select($sql)
        {
            $out = [];
            foreach ($this->rows as $row) {
                if ($this->match($row, $sql)) {
                    $out[] = $row;
                }
            }

            return $out;
        }

        public function getValue($sql)
        {
            if (false !== strpos($sql, 'link_rewrite')) {
                return 'nom-produit';
            }
            if (false !== strpos($sql, 'COUNT(*)')) {
                return count($this->select($sql));
            }
            $rows = $this->select($sql);

            return $rows ? $rows[0]['mention_key'] : false;
        }

        public function getRow($sql)
        {
            $rows = $this->select($sql);

            return $rows ? $rows[0] : false;
        }

        public function executeS($sql)
        {
            if (false !== strpos($sql, 'tab`')) {
                return []; // Ordre du menu Saito : sans objet ici.
            }
            return $this->select($sql);
        }

        public function insert($table, array $data)
        {
            $this->rows[] = array_map('stripslashes', array_map('strval', $data));

            return true;
        }

        public function update($table, array $data, $where)
        {
            foreach ($this->rows as $i => $row) {
                if ($this->match($row, $where)) {
                    $this->rows[$i] = array_merge($row, array_map('stripslashes', array_map('strval', $data)));
                }
            }

            return true;
        }

        public function delete($table, $where)
        {
            foreach ($this->rows as $i => $row) {
                if ($this->match($row, $where)) {
                    unset($this->rows[$i]);
                }
            }
            $this->rows = array_values($this->rows);

            return true;
        }
    }

    /** Faux constructeur de formulaire Symfony. */
    class FakeFormBuilder
    {
        public $fields = [];
        public $data = [];

        public function add($name, $type, array $options)
        {
            $this->fields[$name] = $options;

            return $this;
        }

        public function setData($data)
        {
            $this->data = $data;
        }
    }

    /* ---------------- Outillage ---------------- */

    $failures = 0;
    $count = 0;
    function check($label, $condition)
    {
        global $failures, $count;
        ++$count;
        if (!$condition) {
            ++$failures;
            echo "ÉCHEC : $label\n";
        }
    }

    function reset_request()
    {
        $_POST = [];
        $_GET = [];
    }

    require dirname(__DIR__) . '/saitoaidisclosure/saitoaidisclosure.php';
    $ctx = Context::getContext();

    /* ---------------- 1. Fonctions pures ---------------- */

    $iconDir = dirname(__DIR__) . '/saitoaidisclosure/views/img/eu/';
    foreach (['ai', 'ai-generated', 'ai-modified'] as $file) {
        $svg = SaitoAidCore::recolorEuSvg(file_get_contents($iconDir . $file . '-black.svg'), '#123456', '#abcdef', 50);
        check("recolorEuSvg($file) : structure reconnue", is_array($svg) && false !== strpos($svg['paths'], 'fill="#123456"') && false !== strpos($svg['paths'], 'fill="#abcdef"') && false !== strpos($svg['paths'], 'fill-opacity="0.5"'));
    }
    check('recolorEuSvg : couleur invalide remplacée', false !== strpos(SaitoAidCore::recolorEuSvg(file_get_contents($iconDir . 'ai-black.svg'), 'red;x', '#fff')['paths'], 'fill="#000000"'));
    check('recolorEuSvg : SVG inconnu → null', null === SaitoAidCore::recolorEuSvg('<svg></svg>', '#000', '#fff'));
    foreach (SaitoAidCore::euIcons() as $key => $icon) {
        foreach (array_keys(SaitoAidCore::iconVariants()) as $variant) {
            check("icône $key/$variant présente", is_file($iconDir . SaitoAidCore::euIconFile($key, $variant)));
        }
    }

    check('detectSource : généré', 'trained' === SaitoAidCore::detectSource('xx Iptc4xmpExt:DigitalSourceType="http://cv.iptc.org/newscodes/digitalsourcetype/trainedAlgorithmicMedia"')['source']);
    check('detectSource : modifié', 'composite' === SaitoAidCore::detectSource('digitalsourcetype/compositeWithTrainedAlgorithmicMedia')['source']);
    check('detectSource : généré prioritaire', 'trained' === SaitoAidCore::detectSource('digitalsourcetype/compositeWithTrainedAlgorithmicMedia digitalsourcetype/trainedAlgorithmicMedia')['source']);
    check('detectSource : C2PA', true === SaitoAidCore::detectSource('jumb....c2pa')['c2pa']);
    check('detectSource : rien', '' === SaitoAidCore::detectSource('JFIF')['source']);

    $csv = SaitoAidCore::csv([['=1+1', 'a"b', '@x'], ['ok', '', '-3']]);
    check('csv : BOM, séparateur, injection neutralisée', 0 === strpos($csv, "\xEF\xBB\xBF") && false !== strpos($csv, "\"'=1+1\";\"a\"\"b\";\"'@x\"") && false !== strpos($csv, "\"'-3\""));

    check('imageIdFromUrl : URL réécrite physiomins', 274082 === SaitoAidCore::imageIdFromUrl('https://www.physiomins.com/274082-pdt_360/soin-physiomins-regulation.jpg'));
    check('imageIdFromUrl : URL brute', 123 === SaitoAidCore::imageIdFromUrl('/img/p/1/2/3/123-large_default.jpg'));
    check('imageIdFromUrl : bannière CMS ignorée', 0 === SaitoAidCore::imageIdFromUrl('/img/cms/Banniere/banniere-accueil-mobile.jpg'));
    check('keyFromLabel : accents', 'image_generee_par_ia' === SaitoAidCore::keyFromLabel('Image générée par IA'));

    $mentions = SaitoAidCore::sanitizeMentions([
        ['key' => '', 'label' => 'Généré <b>par</b> IA', 'text' => [1 => 'Texte FR', 2 => ''], 'display' => 'both', 'icon' => 'eu_ai', 'size' => '500', 'source' => 'trained'],
        ['key' => 'genere_par_ia', 'label' => 'Doublon', 'text' => [1 => 'X'], 'display' => 'icon', 'icon' => 'custom', 'icon_url' => 'javascript:alert(1)'],
        ['key' => '', 'label' => '', 'text' => [1 => '', 2 => '']],
        ['key' => 'perso', 'label' => 'Perso', 'text' => [], 'display' => 'icon', 'icon' => 'custom', 'icon_url' => '/img/cms/ia.svg', 'source' => 'bidon'],
    ], [1, 2]);
    check('sanitizeMentions : ligne vide supprimée', 3 === count($mentions));
    check('sanitizeMentions : balises retirées, clé générée', 'Généré par IA' === $mentions[0]['label'] && 'genere_par_ia' === $mentions[0]['key']);
    check('sanitizeMentions : clé dédoublonnée', 'genere_par_ia_2' === $mentions[1]['key']);
    check('sanitizeMentions : URL javascript: refusée → texte seul', '' === $mentions[1]['icon_url'] && 'text' === $mentions[1]['display']);
    check('sanitizeMentions : taille bornée', 120 === $mentions[0]['size']);
    check('sanitizeMentions : texte vide non conservé', [1 => 'Texte FR'] === $mentions[0]['text']);
    check('sanitizeMentions : sans texte → libellé dans chaque langue', [1 => 'Perso', 2 => 'Perso'] === $mentions[2]['text']);
    check('sanitizeMentions : icône perso gardée, source inconnue vidée', '/img/cms/ia.svg' === $mentions[2]['icon_url'] && 'icon' === $mentions[2]['display'] && '' === $mentions[2]['source']);
    check('mentionText : repli langue par défaut', 'Texte FR' === SaitoAidCore::mentionText($mentions[0], 2, 1));

    /* ---------------- 2. Module : installation et réglages ---------------- */

    $module = new SaitoAiDisclosure();
    check('install()', true === $module->install());
    $tabs = [];
    foreach (Tab::$tabs as $tab) {
        $tabs[$tab['class_name']] = $tab['id_parent'];
    }
    ksort($tabs);
    $menu = Tab::getIdFromClassName('AdminSaito');
    check('menu Saito : onglets créés', ['AdminSaito', 'AdminSaitoAiDisclosure', 'AdminSaitoAiDisclosureRegistry', 'AdminSaitoDashboard', 'AdminSaitoDocs'] === array_keys($tabs));
    // PrestaShop 9 a retiré l() des contrôleurs d'administration (erreur 500).
    foreach (glob(dirname(__DIR__) . '/saitoaidisclosure/controllers/admin/*.php') as $file) {
        check('PrestaShop 9 : pas de $this->l() dans ' . basename($file), false === strpos(file_get_contents($file), '$this->l('));
    }
    check('menu Saito : Registre IA sous Saito', $menu > 0 && $menu === $tabs['AdminSaitoAiDisclosureRegistry']);
    check('menu Saito : logo (displayBackOfficeHeader)', $module->isRegisteredInHook('displayBackOfficeHeader'));
    $settings = $module->getSettings();
    check('installation : 4 mentions par défaut', 4 === count($settings['mentions']));
    check('installation : texte FR et EN', "Texte rédigé avec l'aide de l'intelligence artificielle, relu par notre équipe." === $settings['mentions'][1]['text'][1]
        && 'Text written with the help of artificial intelligence, reviewed by our team.' === $settings['mentions'][1]['text'][2]);

    // Enregistrement depuis la page de configuration : apostrophes, accents,
    // guillemets et chevrons doivent traverser Configuration::updateValue().
    reset_request();
    $_POST['submitSaitoAid'] = 1;
    $_POST['saitoaid'] = [
        'mentions' => [
            ['key' => 'ai_image', 'label' => 'Image générée par IA', 'text' => [1 => 'Image générée par l\'IA « test » & co', 2 => 'AI image'], 'display' => 'both', 'icon' => 'eu_ai_generated', 'size' => 0, 'source' => 'trained'],
            ['key' => 'ai_assisted', 'label' => "Rédigé avec l'aide de l'IA", 'text' => [1 => 'Rédigé avec l\'aide de l\'IA'], 'display' => 'text', 'icon' => '', 'source' => 'composite'],
            ['key' => 'ai_icon', 'label' => 'Icône seule', 'text' => [1 => 'Contenu IA'], 'display' => 'icon', 'icon' => 'eu_ai_modified', 'size' => 30, 'source' => 'composite'],
        ],
        'product_hook' => 'displayProductAdditionalInfo',
        'cms_enabled' => 1,
        'category_enabled' => 1,
        'image_labels' => 1,
        'image_min_width' => 120,
        'font_size' => 13,
        'color' => '#336699',
        'icon_size' => 24,
        'image_icon_size' => 20,
        'icon_variant' => 'black',
        'image_variant' => 'custom',
        'icon_bg_color' => '#ff0000',
        'icon_text_color' => '#ffffff',
        'jsonld' => 1,
        'detect_import' => 1,
        'detect_generated' => 'ai_image',
        'detect_modified' => 'ai_icon',
    ];
    $smartyVars = [];
    $ctx->smarty = new class($smartyVars) {
        private $vars;

        public function __construct(&$vars)
        {
            $this->vars = &$vars;
        }

        public function assign($k, $v = null)
        {
            if (is_array($k)) {
                $this->vars = array_merge($this->vars, $k);
            } else {
                $this->vars[$k] = $v;
            }
        }
    };
    $ctx->controller = new class() extends FakeController {
        public function addCSS($p)
        {
        }

        public function addJS($p)
        {
        }
    };
    $module = new class() extends SaitoAiDisclosure {
        public function display($file, $tpl)
        {
            return '[' . $tpl . ']';
        }

        public function displayConfirmation($s)
        {
            return '[ok]';
        }

        public function displayError($s)
        {
            return '[erreur]';
        }
    };
    $out = $module->getContent();
    check('getContent : enregistrement confirmé', 0 === strpos($out, '[ok]'));
    $fresh = new SaitoAiDisclosure();
    $saved = $fresh->getMention('ai_image');
    check('réglages : texte avec apostrophe, guillemets et & intact après Configuration', 'Image générée par l\'IA « test » & co' === $saved['text'][1]);
    check('réglages : détection modifiée → ai_icon', 'ai_icon' === $fresh->setting('detect_modified'));
    check('réglages : mention supprimée absente', null === $fresh->getMention('ai_generated'));

    /* ---------------- 3. Rendu des mentions ---------------- */

    $html = $fresh->mentionHtml($fresh->getMention('ai_image'));
    check('mentionHtml : paragraphe, icône UE noire, texte échappé', 0 === strpos($html, '<p class="saito-ai-disclosure-mention saito-ai-disclosure-mention--both"')
        && false !== strpos($html, '/modules/saitoaidisclosure/views/img/eu/ai-generated-black.svg')
        && false !== strpos($html, 'width="76" height="24"')
        && false !== strpos($html, 'l&#039;IA « test » &amp; co')
        && false !== strpos($html, 'alt=""'));
    $icon = $fresh->mentionHtml($fresh->getMention('ai_icon'));
    check('mentionHtml : icône seule → texte en alternatif, hauteur propre 30px', false !== strpos($icon, 'alt="Contenu IA"') && false !== strpos($icon, 'height="30"') && false === strpos($icon, 'saito-ai-disclosure-text'));
    $label = $fresh->mentionHtml($fresh->getMention('ai_image'), 'image');
    check('mentionHtml image : étiquette, SVG recoloré (variante perso)', 0 === strpos($label, '<span class="saito-ai-disclosure-image-label') && false !== strpos($label, '<svg') && false !== strpos($label, 'fill="#ff0000"'));
    $ctx->language->id = 2;
    check('mentionHtml : langue EN', false !== strpos($fresh->mentionHtml($fresh->getMention('ai_image')), '>AI image<'));
    check('mentionHtml : repli FR si texte EN absent', false !== strpos($fresh->mentionHtml($fresh->getMention('ai_assisted')), "Rédigé avec l&#039;aide de l&#039;IA"));
    $ctx->language->id = 1;
    check('displayHeader : variables CSS', false !== strpos($fresh->hookDisplayHeader(), '--saito-ai-disclosure-size:13px;--saito-ai-disclosure-color:#336699'));

    /* ---------------- 4. Produit : back-office puis front ---------------- */

    Image::$images = [
        10 => [['id_image' => 101, 'cover' => 1], ['id_image' => 102, 'cover' => 0]],
        20 => [['id_image' => 201, 'cover' => 1]],
    ];
    reset_request();
    $fresh->hookActionProductUpdate(['id_product' => 10]);
    check('actionProductUpdate sans le formulaire du module : rien', 0 === count(Db::getInstance()->rows));

    $_POST = ['saitoaid_present' => 1, 'saitoaid_product' => 'ai_assisted', 'saitoaid_image' => [101 => 'ai_image', 102 => '', 201 => 'ai_image']];
    $fresh->hookActionProductUpdate(['id_product' => 10]);
    check('actionProductUpdate : mention produit', 'ai_assisted' === SaitoAidAssignment::get('product', 10));
    check('actionProductUpdate : image du produit', 'ai_image' === SaitoAidAssignment::get('image', 101));
    check('actionProductUpdate : image d\'un autre produit ignorée', '' === SaitoAidAssignment::get('image', 201));
    $_POST['saitoaid_product'] = 'cle_inconnue';
    $fresh->hookActionProductUpdate(['id_product' => 10]);
    check('actionProductUpdate : clé inconnue → mention retirée', '' === SaitoAidAssignment::get('product', 10));
    $_POST['saitoaid_product'] = 'ai_assisted';
    $fresh->hookActionProductUpdate(['id_product' => 10]);
    reset_request();

    $front = new SaitoAiDisclosure();
    $ctx->controller = new FakeController();
    $ctx->controller->php_self = 'product';
    $_GET['id_product'] = 10;
    check('fiche produit : mention sur le hook réglé', false !== strpos($front->hookDisplayProductAdditionalInfo(['product' => ['id_product' => 10]]), 'data-saito-ai-disclosure="ai_assisted"'));
    check('fiche produit : une seule fois par page', '' === $front->hookDisplayProductAdditionalInfo(['product' => ['id_product' => 10]]));
    check('fiche produit : autre hook muet', '' === (new SaitoAiDisclosure())->hookDisplayReassurance([]));
    $ctx->controller->php_self = 'cart';
    check('displayReassurance hors fiche : muet', '' === (new SaitoAiDisclosure())->hookDisplayProductAdditionalInfo([]));
    $ctx->controller->php_self = 'product';

    $front = new SaitoAiDisclosure();
    $front->hookActionFrontControllerSetMedia();
    check('assets : CSS et JS (images signalées)', ['saitoaid-front.css', 'saitoaid-front.js'] === $ctx->controller->registered);
    $footer = $front->hookDisplayBeforeBodyClosingTag();
    check('pied de page : carte des étiquettes d\'images', false !== strpos($footer, 'id="saito-ai-disclosure-images"') && false !== strpos($footer, '"101":'));
    check('pied de page : rien d\'exécutable dans le JSON', false === strpos(explode('id="saito-ai-disclosure-jsonld"', $footer)[0], '<span'));
    preg_match('#<script type="application/ld\+json" id="saito-ai-disclosure-jsonld">(.*)</script>#', $footer, $m);
    $ld = isset($m[1]) ? json_decode($m[1], true) : null;
    check('JSON-LD : produit (CreativeWork composite)', $ld && 'CreativeWork' === $ld['@graph'][0]['@type'] && 'https://schema.org/CompositeWithTrainedAlgorithmicMediaDigitalSource' === $ld['@graph'][0]['digitalSourceType'] && 'Produit 10' === $ld['@graph'][0]['name']);
    check('JSON-LD : image (ImageObject générée)', $ld && 'ImageObject' === $ld['@graph'][1]['@type'] && 'https://shop.test/101-large_default/nom-produit.jpg' === $ld['@graph'][1]['contentUrl']);

    check('widget : mention fixe', false !== strpos($front->renderWidget(null, ['mention' => 'ai_icon']), 'data-saito-ai-disclosure="ai_icon"'));
    check('widget : contenu donné', false !== strpos($front->renderWidget(null, ['entity' => 'image', 'id' => 101]), 'data-saito-ai-disclosure="ai_image"'));
    check('widget : page courante', false !== strpos($front->renderWidget(null, []), 'ai_assisted'));
    check('widget : type inconnu', '' === $front->renderWidget(null, ['entity' => 'order', 'id' => 1]));

    /* ---------------- 5. CMS et catégories ---------------- */

    $builder = new FakeFormBuilder();
    $front->hookActionCmsPageFormBuilderModifier(['form_builder' => $builder, 'id' => 5, 'data' => ['title' => 'x']]);
    check('CMS : champ ajouté avec les mentions', isset($builder->fields['saitoaid_mention']) && 'ai_image' === $builder->fields['saitoaid_mention']['choices']['Image générée par IA']);
    $front->hookActionAfterUpdateCmsPageFormHandler(['id' => 5, 'form_data' => ['saitoaid_mention' => 'ai_image']]);
    check('CMS : enregistrement', 'ai_image' === SaitoAidAssignment::get('cms', 5));
    $builder = new FakeFormBuilder();
    $front->hookActionCmsPageFormBuilderModifier(['form_builder' => $builder, 'id' => 5, 'data' => ['title' => 'x']]);
    check('CMS : valeur préremplie, données d\'origine conservées', 'ai_image' === $builder->data['saitoaid_mention'] && 'x' === $builder->data['title']);
    $front->hookActionAfterUpdateCategoryFormHandler(['id' => 3, 'form_data' => ['saitoaid_mention' => 'ai_assisted']]);
    reset_request();
    $ctx->controller->php_self = 'category';
    $_GET['id_category'] = 3;
    check('catégorie : mention en tête', false !== strpos((new SaitoAiDisclosure())->hookDisplayHeaderCategory([]), 'ai_assisted'));
    $ctx->controller->php_self = 'cms';
    $_GET = ['id_cms' => 5];
    check('CMS : mention sous le contenu', false !== strpos((new SaitoAiDisclosure())->hookDisplayCMSDisputeInformation([]), 'ai_image'));
    $front->hookActionAfterUpdateCmsPageFormHandler(['id' => 5, 'form_data' => ['saitoaid_mention' => null]]);
    check('CMS : mention retirée', '' === SaitoAidAssignment::get('cms', 5));

    /* ---------------- 6. Détection à l'ajout d'image ---------------- */

    Image::$images[30] = [['id_image' => 301, 'cover' => 1], ['id_image' => 302, 'cover' => 0], ['id_image' => 303, 'cover' => 0]];
    foreach ([301 => 'xmp digitalsourcetype/trainedAlgorithmicMedia', 302 => 'jumb c2pa digitalsourcetype/compositeWithTrainedAlgorithmicMedia', 303 => 'JFIF rien'] as $id => $content) {
        $dir = _PS_PRODUCT_IMG_DIR_ . implode('/', str_split((string) $id));
        @mkdir($dir, 0777, true);
        file_put_contents($dir . '/' . $id . '.jpg', $content);
    }
    $front->hookActionWatermark(['id_image' => 301, 'id_product' => 30]);
    $front->hookActionWatermark(['id_image' => 302, 'id_product' => 30]);
    $front->hookActionWatermark(['id_image' => 303, 'id_product' => 30]);
    $rows = [];
    foreach (Db::getInstance()->rows as $row) {
        $rows[$row['entity_type'] . $row['id_entity']] = $row;
    }
    check('détection : image générée (IPTC)', isset($rows['image301']) && 'ai_image' === $rows['image301']['mention_key'] && 'iptc' === $rows['image301']['origin']);
    check('détection : image modifiée (C2PA)', isset($rows['image302']) && 'ai_icon' === $rows['image302']['mention_key'] && 'c2pa' === $rows['image302']['origin']);
    check('détection : image ordinaire non signalée', !isset($rows['image303']));
    SaitoAidAssignment::set('image', 301, 'ai_assisted');
    $front->hookActionWatermark(['id_image' => 301, 'id_product' => 30]);
    check('détection : ne remplace pas une mention existante', 'ai_assisted' === SaitoAidAssignment::get('image', 301));

    /* ---------------- 7. Registre et suppression ---------------- */

    check('registre : compte par mention', 1 === SaitoAidAssignment::count(['mention' => 'ai_icon']));
    check('registre : filtre origine', 1 === SaitoAidAssignment::count(['origin' => 'c2pa']));
    $front->hookActionObjectImageDeleteAfter(['object' => (object) ['id' => 302]]);
    check('image supprimée : mention retirée', '' === SaitoAidAssignment::get('image', 302));
    $front->hookActionProductDelete(['id_product' => 10]);
    check('produit supprimé : mention retirée', '' === SaitoAidAssignment::get('product', 10));
    check('uninstall()', true === $front->uninstall() && false === Configuration::get(SaitoAiDisclosure::CONFIG_KEY));

    // Nettoyage des images de test.
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(_PS_PRODUCT_IMG_DIR_, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir(_PS_PRODUCT_IMG_DIR_);

    echo "$count vérifications, $failures échec(s).\n";
    exit($failures ? 1 : 0);
}
