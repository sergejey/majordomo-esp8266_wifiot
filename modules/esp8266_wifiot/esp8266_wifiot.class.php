<?php
/**
 * ESP8266 (Wifi-IoT)
 * @package project
 * @author Wizard <sergejey@gmail.com>
 * @copyright http://majordomo.smartliving.ru/ (c)
 * @version 0.1 (wizard, 14:06:33 [Jun 20, 2016])
 */
//
//
if (!function_exists('esp8266_wifiot_text')) {
    function esp8266_wifiot_text($key, $default = '')
    {
        static $loaded = false;
        $requestedKey = $key;
        if (!$loaded) {
            $loaded = true;
            if (defined('ROOT')) {
                $lang = defined('SETTINGS_SITE_LANGUAGE') ? strtolower((string)SETTINGS_SITE_LANGUAGE) : '';
                if ($lang == 'ua') {
                    $lang = 'uk';
                }
                $prefix = ROOT . 'languages/esp8266_wifiot_';
                if ($lang != '' && file_exists($prefix . $lang . '.php')) {
                    include_once($prefix . $lang . '.php');
                }
                if (file_exists($prefix . 'default.php')) {
                    include_once($prefix . 'default.php');
                }
            }
        }
        $name = 'LANG_' . $requestedKey;
        return defined($name) ? constant($name) : $default;
    }
}
class esp8266_wifiot extends module
{
    /**
     * esp8266_wifiot
     *
     * Module class constructor
     *
     * @access private
     */
    function esp8266_wifiot()
    {
        $this->name = "esp8266_wifiot";
        $this->title = "ESP8266 (Wifi-IoT)";
        $this->module_category = "<#LANG_SECTION_DEVICES#>";
        $this->checkInstalled();
    }

    /**
     * Localized module text with English fallback.
     *
     * @access public
     */
    function t($key, $default = '')
    {
        return esp8266_wifiot_text($key, $default);
    }

    /**
     * saveParams
     *
     * Saving module parameters
     *
     * @access public
     */
    function saveParams($data = 0)
    {
        $p = array();
        if (isset($this->id)) {
            $p["id"] = $this->id;
        }
        if (isset($this->view_mode)) {
            $p["view_mode"] = $this->view_mode;
        }
        if (isset($this->edit_mode)) {
            $p["edit_mode"] = $this->edit_mode;
        }
        if (isset($this->data_source)) {
            $p["data_source"] = $this->data_source;
        }
        if (isset($this->tab)) {
            $p["tab"] = $this->tab;
        }
        return parent::saveParams($p);
    }

    /**
     * getParams
     *
     * Getting module parameters from query string
     *
     * @access public
     */
    function getParams()
    {
        global $id;
        global $mode;
        global $view_mode;
        global $edit_mode;
        global $data_source;
        global $tab;
        if (isset($id)) {
            $this->id = $id;
        }
        if (isset($mode)) {
            $this->mode = $mode;
        }
        if (isset($view_mode)) {
            $this->view_mode = $view_mode;
        }
        if (isset($edit_mode)) {
            $this->edit_mode = $edit_mode;
        }
        if (isset($data_source)) {
            $this->data_source = $data_source;
        }
        if (isset($tab)) {
            $this->tab = $tab;
        }
    }

    /**
     * Run
     *
     * Description
     *
     * @access public
     */
    function run()
    {
        global $session;
        $out = array();
        if ($this->action == 'admin') {
            $this->admin($out);
        } else {
            $this->usual($out);
        }
        if (isset($this->owner->action)) {
            $out['PARENT_ACTION'] = $this->owner->action;
        }
        if (isset($this->owner->name)) {
            $out['PARENT_NAME'] = $this->owner->name;
        }
        $out['VIEW_MODE'] = $this->view_mode;
        $out['EDIT_MODE'] = $this->edit_mode;
        $out['MODE'] = $this->mode;
        $out['ACTION'] = $this->action;
        $out['DATA_SOURCE'] = $this->data_source;
        $out['TAB'] = $this->tab;
        $this->data = $out;
        $p = new parser(DIR_TEMPLATES . $this->name . "/" . $this->name . ".html", $this->data, $this);
        $this->result = $p->result;
    }

    /**
     * BackEnd
     *
     * Module backend
     *
     * @access public
     */
    function admin(&$out)
    {
        if (isset($this->data_source) && !$_GET['data_source'] && !$_POST['data_source']) {
            $out['SET_DATASOURCE'] = 1;
        }
        if ($this->data_source == 'espdevices' || $this->data_source == '') {
            if ($this->view_mode == '' || $this->view_mode == 'search_espdevices') {
                $this->search_espdevices($out);
            }
            if ($this->view_mode == 'edit_espdevices') {
                $this->edit_espdevices($out, $this->id);
            }
            if ($this->view_mode == 'delete_espdevices') {
                $this->delete_espdevices($this->id);
                $this->redirect("?data_source=espdevices");
            }
        }
        if (isset($this->data_source) && !$_GET['data_source'] && !$_POST['data_source']) {
            $out['SET_DATASOURCE'] = 1;
        }
        if ($this->data_source == 'espdevices_data') {
            if ($this->view_mode == '' || $this->view_mode == 'search_espdevices_data') {
                $this->search_espdevices_data($out);
            }
            if ($this->view_mode == 'edit_espdevices_data') {
                $this->edit_espdevices_data($out, $this->id);
            }
        }
    }

    /**
     * FrontEnd
     *
     * Module frontend
     *
     * @access public
     */
    function usual(&$out)
    {
        //processing request
        $idesp = gr('idesp');
        $mac = gr('mac');
        $ip = gr('wanip');

        if (!$idesp) {
            return 0;
        }

        $device = SQLSelectOne("SELECT * FROM espdevices WHERE IDESP LIKE '" . DBSafe($idesp) . "'");
        if (!$device['ID']) {
            $device['IDESP'] = $idesp;
            $device['TITLE'] = $device['IDESP'];
            $device['ID'] = SQLInsert('espdevices', $device);
        }
        $device['IP'] = $ip;
        $device['MAC'] = $mac;
        $device['UPDATED'] = date('Y-m-d H:i:s');
        SQLUpdate('espdevices', $device);


        foreach ($_GET as $k => $v) {

            if ($k == 'script' || $k == 'idesp' || $v == '') {
                continue;
            }
            $prop = SQLSelectOne("SELECT * FROM espdevices_data WHERE TITLE LIKE '" . DBSafe($k) . "' AND DEVICE_ID='" . $device['ID'] . "'");
            $old_value = $prop['VALUE'];  // раскоментировано потому что нужно старое значение
            if ($v != $prop['VALUE']) {
                $prop['UPDATED'] = date('Y-m-d H:i:s');
            }
            $prop['VALUE'] = $v;
            if (!$prop['ID']) {
                $prop['TITLE'] = $k;
                $prop['DEVICE_ID'] = $device['ID'];
                SQLInsert('espdevices_data', $prop);
            } else {
                SQLUpdate('espdevices_data', $prop);
            }

            if ($prop['LINKED_OBJECT'] && $prop['LINKED_PROPERTY']) {
                setGlobal($prop['LINKED_OBJECT'] . '.' . $prop['LINKED_PROPERTY'], $prop['VALUE'], array($this->name => '0'));
            }
            if ($prop['LINKED_OBJECT'] && $prop['LINKED_METHOD']) {
                $params = array();
                $params['TITLE'] = $prop['TITLE'];
                $params['VALUE'] = $prop['VALUE'];     // рудимент оставляю чтобы рабатали давно настроенные системы
                $params['value'] = $prop['VALUE'];     // рудимент оставляю чтобы рабатали давно настроенные системы
                $params['OLD_VALUE'] = $old_value;            // новая метрика предыдущее значение
                $params['NEW_VALUE'] = $prop['VALUE'];        // новая метрика для совместимости с другими модулями
                callMethod($prop['LINKED_OBJECT'] . '.' . $prop['LINKED_METHOD'], $params);
            }
        }


    }

    /**
     * espdevices search
     *
     * @access public
     */
    function search_espdevices(&$out)
    {
        require(DIR_MODULES . $this->name . '/espdevices_search.inc.php');
    }

    /**
     * espdevices edit/add
     *
     * @access public
     */
    function edit_espdevices(&$out, $id)
    {
        require(DIR_MODULES . $this->name . '/espdevices_edit.inc.php');
    }

    /**
     * espdevices delete record
     *
     * @access public
     */
    function delete_espdevices($id)
    {
        $rec = SQLSelectOne("SELECT * FROM espdevices WHERE ID='$id'");
        // some action for related tables
        SQLExec("DELETE FROM espdevices WHERE ID='" . $rec['ID'] . "'");
    }

    /**
     * espdevices_data search
     *
     * @access public
     */
    function search_espdevices_data(&$out)
    {
        require(DIR_MODULES . $this->name . '/espdevices_data_search.inc.php');
    }

    /**
     * espdevices_data edit/add
     *
     * @access public
     */
    function edit_espdevices_data(&$out, $id)
    {
        require(DIR_MODULES . $this->name . '/espdevices_data_edit.inc.php');
    }

    function propertySetHandle($object, $property, $value)
    {
        $table = 'espdevices_data';
        $properties = SQLSelect("SELECT * FROM $table WHERE LINKED_OBJECT LIKE '" . DBSafe($object) . "' AND LINKED_PROPERTY LIKE '" . DBSafe($property) . "'");
        $total = count($properties);
        if ($total) {
            for ($i = 0; $i < $total; $i++) {
                $name = $properties[$i]["TITLE"];
                if (strpos($name, 'gpiout') !== false || strpos($name, 'gpio') !== false) {
                    $device = SQLSelectOne("SELECT * FROM espdevices WHERE ID=" . DBSafe($properties[$i]["DEVICE_ID"]));
                    $ip = $device["IP"];
                    if (preg_match('/(\d+)/', $name, $m)) {
                        $pin = $m[1];
                        getURL("http://$ip/gpio?st=$value&pin=$pin", 0);
                    } else {
                        DebMes(sprintf($this->t('ESP8266_UNKNOWN_PIN', 'Unknown pin number: %s'), $name), 'esp8266');
                    }
                }
                $properties[$i]['VALUE'] = $value . '';
                $properties[$i]['UPDATED'] = date('Y-m-d H:i:s');
                SQLUpdate($table, $properties[$i]);
            }
        }
    }

    /**
     * Install
     *
     * Module installation routine
     *
     * @access private
     */
    function install($data = '')
    {
        $match_pattern = 'esp8266_wifiot';
        $code = "// esp8266_wifiot begin";
        $code .= "\n" . 'include_once(DIR_MODULES."esp8266_wifiot/esp8266_wifiot.class.php");';
        $code .= "\n" . '$wifiot=new esp8266_wifiot();';
        $code .= "\n" . '$wifiot->usual($out);';
        $code .= "\n// esp8266_wifiot end\n";
        $script = SQLSelectOne("SELECT * FROM scripts WHERE TITLE LIKE 'espdata'");
        if (!$script['ID']) {
            $script['TITLE'] = 'espdata';
            $script['DESCRIPTION'] = 'ESP data processing';
            $script['CODE'] = $code;
            SQLInsert('scripts', $script);
        } elseif (!preg_match('/' . $match_pattern . '/is', $script['CODE'])) {
            $script['CODE'] = $code . "\n" . $script['CODE'];
            SQLUpdate('scripts', $script);
        }
        parent::install();
    }

    /**
     * Uninstall
     *
     * Module uninstall routine
     *
     * @access public
     */
    function uninstall()
    {
        SQLExec('DROP TABLE IF EXISTS espdevices');
        SQLExec('DROP TABLE IF EXISTS espdevices_data');
        parent::uninstall();
    }

    /**
     * dbInstall
     *
     * Database installation routine
     *
     * @access private
     */
    function dbInstall($data)
    {
        /*
        espdevices -
        espdevices_data -
        */
        $data = <<<EOD
 espdevices: ID int(10) unsigned NOT NULL auto_increment
 espdevices: TITLE varchar(100) NOT NULL DEFAULT ''
 espdevices: IDESP varchar(100) NOT NULL DEFAULT ''
 espdevices: IP varchar(255) NOT NULL DEFAULT ''
 espdevices: MAC varchar(255) NOT NULL DEFAULT ''
 espdevices: UPDATED datetime
 espdevices_data: ID int(10) unsigned NOT NULL auto_increment
 espdevices_data: TITLE varchar(100) NOT NULL DEFAULT ''
 espdevices_data: VALUE varchar(255) NOT NULL DEFAULT ''
 espdevices_data: DEVICE_ID int(10) NOT NULL DEFAULT '0'
 espdevices_data: LINKED_OBJECT varchar(100) NOT NULL DEFAULT ''
 espdevices_data: LINKED_PROPERTY varchar(100) NOT NULL DEFAULT ''
 espdevices_data: LINKED_METHOD varchar(100) NOT NULL DEFAULT ''
 espdevices_data: UPDATED datetime
EOD;
        parent::dbInstall($data);
    }
// --------------------------------------------------------------------
}
/*
*
* TW9kdWxlIGNyZWF0ZWQgSnVuIDIwLCAyMDE2IHVzaW5nIFNlcmdlIEouIHdpemFyZCAoQWN0aXZlVW5pdCBJbmMgd3d3LmFjdGl2ZXVuaXQuY29tKQ==
*
*/
