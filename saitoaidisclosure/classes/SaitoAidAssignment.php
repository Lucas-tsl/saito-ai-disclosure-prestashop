<?php
/**
 * Mentions posées sur les contenus (table PREFIX_saitoaid_mention) :
 * équivalent de la méta _saito_ai_disclosure_mention du plugin WordPress.
 * Une ligne par contenu (produit, image produit, page CMS, catégorie) et
 * par boutique.
 *
 * @author    Troteseil Lucas
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class SaitoAidAssignment
{
    const TABLE = 'saitoaid_mention';

    /**
     * @return bool
     */
    public static function createTable()
    {
        return Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
                `entity_type` VARCHAR(16) NOT NULL,
                `id_entity` INT(10) UNSIGNED NOT NULL,
                `id_shop` INT(10) UNSIGNED NOT NULL,
                `mention_key` VARCHAR(64) NOT NULL,
                `origin` VARCHAR(16) NOT NULL DEFAULT \'manual\',
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`entity_type`, `id_entity`, `id_shop`),
                KEY `mention_key` (`mention_key`)
            ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4'
        );
    }

    /**
     * @return bool
     */
    public static function dropTable()
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');
    }

    /**
     * Boutique courante (boutique par défaut en contexte « toutes boutiques »).
     *
     * @return int
     */
    public static function shopId()
    {
        $context = Context::getContext();
        $id = isset($context->shop) && $context->shop ? (int) $context->shop->id : 0;

        return $id ?: (int) Configuration::get('PS_SHOP_DEFAULT');
    }

    /**
     * @param string $type
     * @param int $id
     * @param int|null $idShop
     *
     * @return string Identifiant de la mention, vide si aucune
     */
    public static function get($type, $id, $idShop = null)
    {
        if (!in_array($type, SaitoAidCore::ENTITY_TYPES, true) || (int) $id <= 0) {
            return '';
        }

        return (string) Db::getInstance()->getValue(
            'SELECT `mention_key` FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE `entity_type` = \'' . pSQL($type) . '\' AND `id_entity` = ' . (int) $id . '
            AND `id_shop` = ' . (int) ($idShop ?: self::shopId())
        );
    }

    /**
     * Mentions de plusieurs contenus du même type en une requête.
     *
     * @param string $type
     * @param int[] $ids
     *
     * @return array id => mention_key
     */
    public static function getMany($type, array $ids)
    {
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids || !in_array($type, SaitoAidCore::ENTITY_TYPES, true)) {
            return [];
        }
        $rows = Db::getInstance()->executeS(
            'SELECT `id_entity`, `mention_key` FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE `entity_type` = \'' . pSQL($type) . '\' AND `id_shop` = ' . (int) self::shopId() . '
            AND `id_entity` IN (' . implode(',', $ids) . ')'
        );
        $out = [];
        foreach ($rows ?: [] as $row) {
            $out[(int) $row['id_entity']] = $row['mention_key'];
        }

        return $out;
    }

    /**
     * Toutes les images produit signalées de la boutique (étiquettes posées
     * côté navigateur sur n'importe quelle page : fiche, listes, recherche).
     *
     * @param int $limit
     *
     * @return array id_image => mention_key
     */
    public static function allImages($limit = 2000)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_entity`, `mention_key` FROM `' . _DB_PREFIX_ . self::TABLE . '`
            WHERE `entity_type` = \'image\' AND `id_shop` = ' . (int) self::shopId() . '
            ORDER BY `date_upd` DESC LIMIT ' . (int) $limit
        );
        $out = [];
        foreach ($rows ?: [] as $row) {
            $out[(int) $row['id_entity']] = $row['mention_key'];
        }

        return $out;
    }

    /**
     * Pose, change ou retire (clé vide) la mention d'un contenu.
     *
     * @param string $type
     * @param int $id
     * @param string $key
     * @param string $origin manual, iptc ou c2pa
     * @param int|null $idShop
     *
     * @return bool
     */
    public static function set($type, $id, $key, $origin = 'manual', $idShop = null)
    {
        if (!in_array($type, SaitoAidCore::ENTITY_TYPES, true) || (int) $id <= 0) {
            return false;
        }
        $idShop = (int) ($idShop ?: self::shopId());
        $key = SaitoAidCore::cleanKey($key);
        $db = Db::getInstance();
        $where = '`entity_type` = \'' . pSQL($type) . '\' AND `id_entity` = ' . (int) $id . ' AND `id_shop` = ' . $idShop;

        if ('' === $key) {
            return $db->delete(self::TABLE, $where);
        }
        $origin = in_array($origin, SaitoAidCore::ORIGINS, true) ? $origin : 'manual';
        $current = $db->getRow('SELECT `mention_key`, `origin` FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE ' . $where);
        if ($current) {
            if ($current['mention_key'] === $key) {
                return true; // Inchangée : on garde la date et l'origine.
            }

            return $db->update(self::TABLE, [
                'mention_key' => pSQL($key),
                'origin' => pSQL($origin),
                'date_upd' => date('Y-m-d H:i:s'),
            ], $where);
        }

        return $db->insert(self::TABLE, [
            'entity_type' => pSQL($type),
            'id_entity' => (int) $id,
            'id_shop' => $idShop,
            'mention_key' => pSQL($key),
            'origin' => pSQL($origin),
            'date_upd' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Retire les mentions d'un contenu supprimé (toutes boutiques).
     *
     * @param string $type
     * @param int $id
     *
     * @return bool
     */
    public static function deleteEntity($type, $id)
    {
        return Db::getInstance()->delete(
            self::TABLE,
            '`entity_type` = \'' . pSQL($type) . '\' AND `id_entity` = ' . (int) $id
        );
    }

    /**
     * Lignes du registre IA.
     *
     * @param array $filters type, mention, origin
     * @param int $limit 0 = toutes
     * @param int $offset
     *
     * @return array
     */
    public static function search(array $filters, $limit = 50, $offset = 0)
    {
        $sql = 'SELECT * FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE ' . self::where($filters)
            . ' ORDER BY `date_upd` DESC, `entity_type`, `id_entity`';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . (int) $offset . ', ' . (int) $limit;
        }

        return Db::getInstance()->executeS($sql) ?: [];
    }

    /**
     * @param array $filters
     *
     * @return int
     */
    public static function count(array $filters)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . self::TABLE . '` WHERE ' . self::where($filters)
        );
    }

    /**
     * @param array $filters
     *
     * @return string
     */
    private static function where(array $filters)
    {
        $where = ['`id_shop` = ' . (int) self::shopId()];
        if (!empty($filters['type']) && in_array($filters['type'], SaitoAidCore::ENTITY_TYPES, true)) {
            $where[] = '`entity_type` = \'' . pSQL($filters['type']) . '\'';
        }
        if (!empty($filters['mention'])) {
            $where[] = '`mention_key` = \'' . pSQL(SaitoAidCore::cleanKey($filters['mention'])) . '\'';
        }
        if (!empty($filters['origin']) && in_array($filters['origin'], SaitoAidCore::ORIGINS, true)) {
            $where[] = '`origin` = \'' . pSQL($filters['origin']) . '\'';
        }

        return implode(' AND ', $where);
    }
}
