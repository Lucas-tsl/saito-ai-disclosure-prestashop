<?php
/**
 * Saito AI Disclosure 0.2.0 : menu Saito du back-office. Le Registre IA passe
 * de Catalogue > Registre IA à Personnaliser > Saito > Registre IA.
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
function upgrade_module_0_2_0($module)
{
    return $module->installSaitoMenu();
}
