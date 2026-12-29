<?php

$dictionary = array(
	'ESP8266_UNKNOWN_PIN' => 'Невідомий номер виводу: %s',
);

foreach ($dictionary as $key => $value) {
	if (!defined('LANG_' . $key)) {
		define('LANG_' . $key, $value);
	}
}
