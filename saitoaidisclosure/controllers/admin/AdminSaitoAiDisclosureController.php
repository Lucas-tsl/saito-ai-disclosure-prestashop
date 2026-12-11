<?php
/**
 * Saito > Saito AI Disclosure : ouvre la configuration du module.
 *
 * @license   https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0-or-later
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminSaitoAiDisclosureController extends ModuleAdminController
{
    public function initContent()
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminModules', true, [], ['configure' => 'saitoaidisclosure']));
    }
}
