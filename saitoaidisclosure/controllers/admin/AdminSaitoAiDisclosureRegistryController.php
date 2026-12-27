<?php
/**
 * Saito > Registre IA : tous les contenus et images signalés, avec la
 * mention, la date et l'origine (manuelle ou détectée), filtres, compteurs
 * et export CSV. Portage de includes/registry.php du plugin WordPress.
 *
 * @author    Troteseil Lucas
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'saitoaidisclosure/saitoaidisclosure.php';

class AdminSaitoAiDisclosureRegistryController extends ModuleAdminController
{
    const PER_PAGE = 50;

    /** @var SaitoAiDisclosure */
    public $module;

    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->meta_title = $this->module->l('Registre IA', 'AdminSaitoAiDisclosureRegistryController');
    }

    /**
     * @return array
     */
    private function filters()
    {
        return [
            'type' => (string) Tools::getValue('saitoaid_type', ''),
            'mention' => SaitoAidCore::cleanKey(Tools::getValue('saitoaid_mention', '')),
            'origin' => (string) Tools::getValue('saitoaid_origin', ''),
        ];
    }

    /**
     * @return array
     */
    private function typeLabels()
    {
        return [
            'product' => $this->module->l('Produit', 'AdminSaitoAiDisclosureRegistryController'),
            'image' => $this->module->l('Image produit', 'AdminSaitoAiDisclosureRegistryController'),
            'cms' => $this->module->l('Page CMS', 'AdminSaitoAiDisclosureRegistryController'),
            'category' => $this->module->l('Catégorie', 'AdminSaitoAiDisclosureRegistryController'),
        ];
    }

    /**
     * @return array
     */
    private function originLabels()
    {
        return [
            'manual' => $this->module->l('Manuelle', 'AdminSaitoAiDisclosureRegistryController'),
            'iptc' => $this->module->l('Détectée (IPTC)', 'AdminSaitoAiDisclosureRegistryController'),
            'c2pa' => $this->module->l('Détectée (C2PA)', 'AdminSaitoAiDisclosureRegistryController'),
        ];
    }

    public function postProcess()
    {
        if (Tools::getValue('saitoaid_export')) {
            $this->exportCsv();
        }
        if (Tools::isSubmit('submitSaitoAidScan')) {
            $this->scanImages();
        }
        parent::postProcess();
    }

    public function initContent()
    {
        parent::initContent();

        $filters = $this->filters();
        $page = max(1, (int) Tools::getValue('saitoaid_page', 1));
        $total = SaitoAidAssignment::count($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $rows = [];
        foreach (SaitoAidAssignment::search($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE) as $row) {
            $rows[] = $this->describe($row);
        }

        $counts = [];
        foreach ($this->module->mentionChoices() as $key => $label) {
            $counts[] = ['key' => $key, 'label' => $label, 'count' => SaitoAidAssignment::count(['mention' => $key])];
        }

        $base = $this->context->link->getAdminLink('AdminSaitoAiDisclosureRegistry');
        $query = array_filter([
            'saitoaid_type' => $filters['type'],
            'saitoaid_mention' => $filters['mention'],
            'saitoaid_origin' => $filters['origin'],
        ]);

        $this->context->smarty->assign([
            'saitoaid_rows' => $rows,
            'saitoaid_total' => $total,
            'saitoaid_counts' => $counts,
            'saitoaid_filters' => $filters,
            'saitoaid_types' => $this->typeLabels(),
            'saitoaid_origins' => $this->originLabels(),
            'saitoaid_choices' => $this->module->mentionChoices(),
            'saitoaid_page' => $page,
            'saitoaid_pages' => $pages,
            'saitoaid_base_url' => $base,
            'saitoaid_query' => $query ? '&' . http_build_query($query) : '',
            'saitoaid_export_url' => $base . '&saitoaid_export=1' . ($query ? '&' . http_build_query($query) : ''),
            'saitoaid_config_url' => $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->module->name]),
        ]);

        $this->content = $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->module->name . '/views/templates/admin/registry.tpl');
        $this->context->smarty->assign('content', $this->content);
    }

    /**
     * Ligne lisible du registre : nom du contenu, lien d'édition, mention.
     *
     * @param array $row
     *
     * @return array
     */
    private function describe(array $row)
    {
        $idLang = (int) $this->context->language->id;
        $id = (int) $row['id_entity'];
        $link = $this->context->link;
        $name = '';
        $edit = '';

        switch ($row['entity_type']) {
            case 'product':
                $name = (string) Product::getProductName($id, null, $idLang);
                $edit = $link->getAdminLink('AdminProducts', true, ['id_product' => $id], ['id_product' => $id, 'updateproduct' => 1]);
                break;
            case 'image':
                $idProduct = (int) Db::getInstance()->getValue('SELECT `id_product` FROM `' . _DB_PREFIX_ . 'image` WHERE `id_image` = ' . $id);
                $name = $idProduct ? sprintf($this->module->l('Image n° %1$d de « %2$s »', 'AdminSaitoAiDisclosureRegistryController'), $id, Product::getProductName($idProduct, null, $idLang)) : sprintf($this->module->l('Image n° %d (supprimée)', 'AdminSaitoAiDisclosureRegistryController'), $id);
                $edit = $idProduct ? $link->getAdminLink('AdminProducts', true, ['id_product' => $idProduct], ['id_product' => $idProduct, 'updateproduct' => 1]) : '';
                break;
            case 'cms':
                $cms = new CMS($id, $idLang);
                $name = Validate::isLoadedObject($cms) ? (string) $cms->meta_title : sprintf($this->module->l('Page n° %d (supprimée)', 'AdminSaitoAiDisclosureRegistryController'), $id);
                $edit = $link->getAdminLink('AdminCmsContent', true, ['cmsPageId' => $id], ['id_cms' => $id, 'updatecms' => 1]);
                break;
            case 'category':
                $category = new Category($id, $idLang);
                $name = Validate::isLoadedObject($category) ? (string) $category->name : sprintf($this->module->l('Catégorie n° %d (supprimée)', 'AdminSaitoAiDisclosureRegistryController'), $id);
                $edit = $link->getAdminLink('AdminCategories', true, ['categoryId' => $id], ['id_category' => $id, 'updatecategory' => 1]);
                break;
        }
        $types = $this->typeLabels();
        $origins = $this->originLabels();
        $mention = $this->module->getMention($row['mention_key']);

        return [
            'type' => $row['entity_type'],
            'type_label' => isset($types[$row['entity_type']]) ? $types[$row['entity_type']] : $row['entity_type'],
            'id' => $id,
            'name' => '' !== $name ? $name : '#' . $id,
            'edit' => $edit,
            'mention' => $mention ? $mention['label'] : sprintf($this->module->l('%s (mention supprimée)', 'AdminSaitoAiDisclosureRegistryController'), $row['mention_key']),
            'origin' => isset($origins[$row['origin']]) ? $origins[$row['origin']] : $row['origin'],
            'date' => $row['date_upd'],
        ];
    }

    private function exportCsv()
    {
        $rows = [[
            $this->module->l('Type', 'AdminSaitoAiDisclosureRegistryController'), $this->module->l('ID', 'AdminSaitoAiDisclosureRegistryController'), $this->module->l('Contenu', 'AdminSaitoAiDisclosureRegistryController'), $this->module->l('Mention', 'AdminSaitoAiDisclosureRegistryController'), $this->module->l('Origine', 'AdminSaitoAiDisclosureRegistryController'), $this->module->l('Date', 'AdminSaitoAiDisclosureRegistryController'),
        ]];
        foreach (SaitoAidAssignment::search($this->filters(), 0) as $row) {
            $item = $this->describe($row);
            $rows[] = [$item['type_label'], $item['id'], $item['name'], $item['mention'], $item['origin'], $item['date']];
        }
        $csv = SaitoAidCore::csv($rows);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="registre-ia-' . date('Y-m-d') . '.csv"');
        header('Content-Length: ' . strlen($csv));
        echo $csv;
        exit;
    }

    /**
     * Analyse des images produit existantes (originaux conservés par
     * PrestaShop), par lots pour ne pas dépasser le temps d'exécution.
     */
    private function scanImages()
    {
        $offset = max(0, (int) Tools::getValue('saitoaid_scan_offset', 0));
        $batch = 300;
        $ids = Db::getInstance()->executeS(
            'SELECT `id_image` FROM `' . _DB_PREFIX_ . 'image` ORDER BY `id_image` LIMIT ' . $offset . ', ' . $batch
        ) ?: [];
        $found = 0;
        foreach ($ids as $row) {
            if ('' === SaitoAidAssignment::get('image', (int) $row['id_image']) && '' !== $this->module->detectImage((int) $row['id_image'])) {
                ++$found;
            }
        }
        $total = (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'image`');
        $done = min($total, $offset + count($ids));
        $this->confirmations[] = sprintf(
            $this->module->l('Images analysées : %1$d sur %2$d. Mentions posées dans ce lot : %3$d.', 'AdminSaitoAiDisclosureRegistryController'),
            $done,
            $total,
            $found
        );
        if ($done < $total) {
            $this->context->smarty->assign('saitoaid_scan_next', $done);
        }
    }
}
