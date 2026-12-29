<?php

$dictionary = array(
	'ESP8266_UNKNOWN_PIN' => 'Unknown pin number: %s',
);

foreach ($dictionary as $key => $value) {
	if (!defined('LANG_' . $key)) {
		define('LANG_' . $key, $value);
	}
}
