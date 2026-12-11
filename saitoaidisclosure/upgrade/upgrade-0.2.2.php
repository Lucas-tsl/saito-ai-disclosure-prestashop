<?php
/**
 * 0.2.2 : le menu Saito reste ouvert sur la configuration du module
 * (hook actionAdminMenuTabsModifier), logo aligné sur les icônes natives.
 *
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * @param SaitoAiDisclosure $module
 *
 * @return bool
 */
function upgrade_module_0_2_2($module)
{
    return $module->installSaitoMenu();
}
