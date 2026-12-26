<?php
/**
* 2007-2019 PrestaShop
*
* NOTICE OF LICENSE
*
* This source file is subject to the Academic Free License (AFL 3.0)
* that is bundled with this package in the file LICENSE.txt.
* It is also available through the world-wide-web at this URL:
* http://opensource.org/licenses/afl-3.0.php
* If you did not receive a copy of the license and are unable to
* obtain it through the world-wide-web, please send an email
* to license@prestashop.com so we can send you a copy immediately.
*
* DISCLAIMER
*
* Do not edit or add to this file if you wish to upgrade PrestaShop to newer
* versions in the future. If you wish to customize PrestaShop for your
* needs please refer to http://www.prestashop.com for more information.
*
*  @author    PrestaShop SA <contact@prestashop.com>
*  @copyright 2007-2019 PrestaShop SA
*  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
*  International Registered Trademark & Property of PrestaShop SA
*/

if (!defined('_PS_VERSION_')) {
    exit;
}

class Myadminextra extends Module
{
    protected $config_form = false;

    /**
     * Hidden admin tabs for this module's ModuleAdminControllers.
     * PrestaShop 1.7 routes index.php?controller=X to a module controller only if
     * a ps_tab row with class_name=X and module=myadminextra exists. PS creates
     * these on install()/reset; existing installs need the row added manually
     * (see NOTES.md).
     */
    public $tabs = [
        [
            'name' => 'Print Delivery Slips',
            'class_name' => 'AdminPrintDeliverySlips',
            'visible' => false,
            'parent_class_name' => '',
        ],
    ];

    public function __construct()
    {
        $this->name = 'myadminextra';
        $this->tab = 'administration';
        $this->version = '0.1.7.1';
        $this->author = 'vallka';
        $this->need_instance = 0;

        /**
         * Set $this->bootstrap to true if your module is compliant with bootstrap (PrestaShop 1.6)
         */
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('My Admin Extra');
        $this->description = $this->l('Here is my great start on PS modules');

        $this->ps_versions_compliancy = array('min' => '1.7', 'max' => _PS_VERSION_);
    }

    /**
     * Don't forget to create update methods if needed:
     * http://doc.prestashop.com/display/PS16/Enabling+the+Auto-Update
     */
    public function install()
    {
        Configuration::updateValue('MYADMINEXTRA_LIVE_MODE', false);

        return parent::install() &&
            $this->registerHook('backOfficeHeader') &&
            $this->registerHook('displayBackOfficeFooter');
    }

    public function uninstall()
    {
        Configuration::deleteByName('MYADMINEXTRA_LIVE_MODE');

        return parent::uninstall();
    }

    /**
     * Load the configuration form
     */
    public function getContent()
    {
        /**
         * If values have been submitted in the form, process.
         */
        if (((bool)Tools::isSubmit('submitMyadminextraModule')) == true) {
            $this->postProcess();
        }

        $this->context->smarty->assign('module_dir', $this->_path);

        $output = $this->context->smarty->fetch($this->local_path.'views/templates/admin/configure.tpl');

        return $output.$this->renderForm();
    }

    /**
     * Create the form that will be displayed in the configuration of your module.
     */
    protected function renderForm()
    {
        $helper = new HelperForm();

        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);

        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitMyadminextraModule';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            .'&configure='.$this->name.'&tab_module='.$this->tab.'&module_name='.$this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = array(
            'fields_value' => $this->getConfigFormValues(), /* Add values for your inputs */
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        );

        return $helper->generateForm(array($this->getConfigForm()));
    }

    /**
     * Create the structure of your form.
     */
    protected function getConfigForm()
    {
        return array(
            'form' => array(
                'legend' => array(
                'title' => $this->l('Settings'),
                'icon' => 'icon-cogs',
                ),
                'input' => array(
                    array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l('Enter a valid email address'),
                        'name' => 'MYADMINEXTRA_CSS_TS',
                        'label' => $this->l('CSS Timestamp'),
                    ),
                    array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l('Enter a valid email address'),
                        'name' => 'MYADMINEXTRA_JS_TS',
                        'label' => $this->l('JS Timestamp'),
                    ),
                    array(
                        'col' => 3,
                        'type' => 'text',
                        'desc' => $this->l('Enter a valid email address'),
                        'name' => 'MYADMINEXTRA_CAT_IMG_TS',
                        'label' => $this->l('Catalog img Timestamp'),
                    ),
                    array(
                        'type' => 'switch',
                        'label' => $this->l('Live mode'),
                        'name' => 'MYADMINEXTRA_LIVE_MODE',
                        'is_bool' => true,
                        'desc' => $this->l('Use this module in live mode'),
                        'values' => array(
                            array(
                                'id' => 'active_on',
                                'value' => true,
                                'label' => $this->l('Enabled')
                            ),
                            array(
                                'id' => 'active_off',
                                'value' => false,
                                'label' => $this->l('Disabled')
                            )
                        ),
                    ),
                    array(
                        'col' => 3,
                        'type' => 'text',
                        'prefix' => '<i class="icon icon-envelope"></i>',
                        'desc' => $this->l('Enter a valid email address'),
                        'name' => 'MYADMINEXTRA_ACCOUNT_EMAIL',
                        'label' => $this->l('Email'),
                    ),
                    array(
                        'type' => 'password',
                        'name' => 'MYADMINEXTRA_ACCOUNT_PASSWORD',
                        'label' => $this->l('Password'),
                    ),
                ),
                'submit' => array(
                    'title' => $this->l('Save'),
                ),
            ),
        );
    }

    /**
     * Set values for the inputs.
     */
    protected function getConfigFormValues()
    {
        return array(
            'MYADMINEXTRA_CSS_TS' => Configuration::get('MYADMINEXTRA_CSS_TS', 1),
            'MYADMINEXTRA_JS_TS' => Configuration::get('MYADMINEXTRA_JS_TS', 1),
            'MYADMINEXTRA_CAT_IMG_TS' => Configuration::get('MYADMINEXTRA_CAT_IMG_TS', 1),
            'MYADMINEXTRA_LIVE_MODE' => Configuration::get('MYADMINEXTRA_LIVE_MODE', true),
            'MYADMINEXTRA_ACCOUNT_EMAIL' => Configuration::get('MYADMINEXTRA_ACCOUNT_EMAIL', 'contact@prestashop.com'),
            'MYADMINEXTRA_ACCOUNT_PASSWORD' => Configuration::get('MYADMINEXTRA_ACCOUNT_PASSWORD', null),
        );
    }

    /**
     * Save form data.
     */
    protected function postProcess()
    {
        $form_values = $this->getConfigFormValues();

        foreach (array_keys($form_values) as $key) {
            Configuration::updateValue($key, Tools::getValue($key));
        }
    }

    /**
    * Add the CSS & JavaScript files you want to be loaded in the BO.
    */
    public function hookBackOfficeHeader()
    {
        $this->context->controller->addJS($this->_path.'views/js/myadminextra.js?' . $this->version . '-' . filemtime(__DIR__.'/views/js/myadminextra.js'));
        //$this->context->controller->addCSS($this->_path.'views/css/myadminextra.css?' . $this->version . Configuration::get('MYADMINEXTRA_CSS_TS', 1));
        $this->context->controller->addCSS($this->_path.'views/css/myadminextra.css');

        /*if (Tools::getValue('module_name') == $this->name) {
            $this->context->controller->addJS($this->_path.'views/js/back.js');
            $this->context->controller->addCSS($this->_path.'views/css/back.css');
        }*/

        // pass for the report pages (custom_reporting, adminextrainfo)
        $access = _PS_MODULE_DIR_ . 'custom_reporting/access.php';
        if ($this->context->employee->isLoggedBack() && is_file($access)) {
            require_once $access;
            gq_reports_set_cookie();
        }

        // API token for app.gellifique.co.uk: only for a logged-in employee, never in a public file
        $token = $this->context->employee->isLoggedBack() ? json_encode((string) Configuration::getGlobalValue('MYADMINEXTRA_API_TOKEN')) : '""';
        // read-only webservice keys: this shop, and the UK shop (products/categories, for "copy from UK")
        $wskey = $this->context->employee->isLoggedBack() ? json_encode((string) Configuration::getGlobalValue('MYADMINEXTRA_WS_KEY')) : '""';
        $wskeyUk = $this->context->employee->isLoggedBack() ? json_encode((string) Configuration::getGlobalValue('MYADMINEXTRA_WS_KEY_UK')) : '""';

        return <<<EOD
<script>
var myadminextra_param = {$this->context->employee->id};
var myadminextra_token = {$token};
var myadminextra_wskey = {$wskey};
var myadminextra_wskey_uk = {$wskeyUk};
</script>

EOD;
    }

    public function hookDisplayBackOfficeFooter()
    {
        /* Place your code here. */
        $this->context->controller->addJS($this->_path.'views/js/myadminextra.js?' . $this->version . '-' . filemtime(__DIR__.'/views/js/myadminextra.js'));
        
    }
}
