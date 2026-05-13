<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class Ad_FreeDeliveryProgressBar extends Module
{
    public function __construct()
    {
        $this->name = 'ad_freedeliveryprogressbar';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'astrodesign.pl';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Free delivery progress bar');
        $this->description = $this->l('Displays progress bar to free delivery.');
    }

    public function install()
    {
        if (!parent::install() ||
            !$this->registerHook('displayProductAdditionalInfo') ||
            !$this->registerHook('displayCartGridBodyBefore2') ||
            !$this->registerHook('displayShoppingCart') ||
            !$this->registerHook('displayCheckoutSummaryTop') ||
            !$this->registerHook('header')
        ) {
            return false;
        }

        Configuration::updateValue('FREEPROBAR_THRESHOLD', 100);
        Configuration::updateValue('FREEPROBAR_COLOR', '#d4af37');

        $texts_missing = [];
        $texts_achieved = [];
        foreach (Language::getLanguages(false) as $lang) {
            $texts_missing[$lang['id_lang']] = 'Amount left for free delivery: <b>[amount]</b>';
            $texts_achieved[$lang['id_lang']] = 'You have free delivery!';
        }
        Configuration::updateValue('FREEPROBAR_TEXT_MISSING', $texts_missing, true);
        Configuration::updateValue('FREEPROBAR_TEXT_ACHIEVED', $texts_achieved, true);

        return true;
    }

    public function uninstall()
    {
        return parent::uninstall() &&
            Configuration::deleteByName('FREEPROBAR_THRESHOLD') &&
            Configuration::deleteByName('FREEPROBAR_COLOR') &&
            Configuration::deleteByName('FREEPROBAR_TEXT_MISSING') &&
            Configuration::deleteByName('FREEPROBAR_TEXT_ACHIEVED');
    }

        public function getContent()
        {
            $output = '';

            if (Tools::isSubmit('submitFreeProBar')) {
                $threshold = (float) Tools::getValue('FREEPROBAR_THRESHOLD');
                $color = (string) Tools::getValue('FREEPROBAR_COLOR');

                if ($threshold < 0) {
                    $output .= $this->displayError($this->l('Free delivery amount cannot be negative.'));
                }

                if (!Validate::isColor($color)) {
                    $output .= $this->displayError($this->l('Invalid color value.'));
                }

                $texts_missing = [];
                $texts_achieved = [];

                foreach (Language::getLanguages(false) as $lang) {
                    $idLang = (int) $lang['id_lang'];

                    $missing = (string) Tools::getValue('FREEPROBAR_TEXT_MISSING_' . $idLang, '');
                    $achieved = (string) Tools::getValue('FREEPROBAR_TEXT_ACHIEVED_' . $idLang, '');

                    $texts_missing[$idLang] = trim(strip_tags($missing));
                    $texts_achieved[$idLang] = trim(strip_tags($achieved));
                }

                if (empty($output)) {
                    Configuration::updateValue('FREEPROBAR_THRESHOLD', max(0, $threshold));
                    Configuration::updateValue('FREEPROBAR_COLOR', $color);
                    Configuration::updateValue('FREEPROBAR_TEXT_MISSING', $texts_missing, true);
                    Configuration::updateValue('FREEPROBAR_TEXT_ACHIEVED', $texts_achieved, true);

                    $output .= $this->displayConfirmation($this->l('Settings have been saved.'));
                }
            }

            return $output . $this->renderForm();
        }

    protected function renderForm()
    {
        $defaultLang = (int)Configuration::get('PS_LANG_DEFAULT');

        $fieldsForm = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Settings'),
                    'icon' => 'icon-cogs',
                ],
                'input' => [
                    [
                        'type' => 'text',
                        'label' => $this->l('Free delivery amount'),
                        'name' => 'FREEPROBAR_THRESHOLD',
                        'desc' => $this->l('The amount from which free delivery is active (in the default shop currency).'),
                        'required' => true,
                    ],
                    [
                        'type' => 'color',
                        'label' => $this->l('Main color'),
                        'name' => 'FREEPROBAR_COLOR',
                        'required' => true,
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Text - missing amount'),
                        'name' => 'FREEPROBAR_TEXT_MISSING',
                        'lang' => true,
                        'desc' => $this->l('Use [amount] to display the missing amount. Example: "Amount left for free delivery: [amount]"'),
                    ],
                    [
                        'type' => 'text',
                        'label' => $this->l('Text - free delivery'),
                        'name' => 'FREEPROBAR_TEXT_ACHIEVED',
                        'lang' => true,
                        'desc' => $this->l('Text when free delivery is already achieved.'),
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Save'),
                    'class' => 'btn btn-default pull-right',
                ],
            ],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = $defaultLang;
        $helper->allow_employee_form_lang = $defaultLang;
        $helper->title = $this->displayName;
        $helper->submit_action = 'submitFreeProBar';

        $helper->languages = $this->context->controller->getLanguages();
        $helper->id_language = $this->context->language->id;

        $helper->fields_value['FREEPROBAR_THRESHOLD'] = Configuration::get('FREEPROBAR_THRESHOLD');
        $helper->fields_value['FREEPROBAR_COLOR'] = Configuration::get('FREEPROBAR_COLOR');

        foreach ($helper->languages as $lang) {
            $helper->fields_value['FREEPROBAR_TEXT_MISSING'][$lang['id_lang']] = Configuration::get('FREEPROBAR_TEXT_MISSING', $lang['id_lang']);
            $helper->fields_value['FREEPROBAR_TEXT_ACHIEVED'][$lang['id_lang']] = Configuration::get('FREEPROBAR_TEXT_ACHIEVED', $lang['id_lang']);
        }

        return $helper->generateForm([$fieldsForm]);
    }

    public function hookHeader()
    {
        $this->context->controller->addCSS($this->_path . 'views/css/freeprobar.css');
    }

    public function getWidgetVariables($hookName, array $configuration = [])
    {
        $cart = $this->context->cart;
        $total = $cart->getOrderTotal(true, Cart::ONLY_PRODUCTS);
        
        $base_threshold = (float)Configuration::get('FREEPROBAR_THRESHOLD');
        $id_currency = $this->context->currency->id;
        $threshold = Tools::convertPrice($base_threshold, $id_currency);
        
        $remaining = $threshold - $total;
        $percentage = $threshold > 0 ? ($total / $threshold) * 100 : 100;
        
        $id_lang = $this->context->language->id;
        $text_missing = Configuration::get('FREEPROBAR_TEXT_MISSING', $id_lang);
        if (!$text_missing) {
            $text_missing = 'Free delivery from: <strong>[amount]</strong>';
        }
        
        $text_achieved = Configuration::get('FREEPROBAR_TEXT_ACHIEVED', $id_lang);
        if (!$text_achieved) {
            $text_achieved = '<strong>You have free delivery!</strong>';
        }

        $remaining_formatted = Tools::displayPrice($remaining > 0 ? $remaining : 0);
        $text_missing = str_replace('[amount]', $remaining_formatted, $text_missing);

        return [
            'total' => $total,
            'threshold' => $threshold,
            'remaining' => $remaining > 0 ? $remaining : 0,
            'percentage' => $percentage > 100 ? 100 : $percentage,
            'text_missing' => $text_missing,
            'text_achieved' => $text_achieved,
            'color' => Configuration::get('FREEPROBAR_COLOR') ?: '#d4af37'
        ];
    }

    public function renderWidget()
    {
        $variables = $this->getWidgetVariables(null);
        $this->context->smarty->assign($variables);
        return $this->display(__FILE__, 'views/templates/hook/bar.tpl');
    }

    public function hookDisplayProductAdditionalInfo($params)
    {
        return $this->renderWidget();
    }

    public function hookDisplayShoppingCart($params)
    {
        return $this->renderWidget();
    }

    public function hookDisplayCheckoutSummaryTop($params)
    {
        return $this->renderWidget();
    }
}