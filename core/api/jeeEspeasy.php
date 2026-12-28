<?php

/* This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
 */
require_once dirname(__FILE__) . "/../../../../core/php/core.inc.php";

if (!jeedom::apiAccess(init('apikey'), 'espeasy')) {
 echo __('Clef API non valide, vous n\'êtes pas autorisé à effectuer cette action (espeasy)', __FILE__);
 die();
}	

$device = init('device');
$ip = init('ip');
// L'ESP peut donner sa propre adresse (%ip%). Elle est utilisée à la place de celle de la connexion,
// identique pour tous les ESP derrière un NAT (Docker en mode bridge par exemple).
if (filter_var(init('unitIp'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && init('unitIp') != '0.0.0.0') {
	$ip = init('unitIp');
}
$taskid = init('taskid');
$cmd = init('cmd');
$value = init('value');

$elogic = espeasy::byLogicalId($ip, 'espeasy');
if (!is_object($elogic)) {
	if (config::byKey('include_mode','espeasy') != 1) {
		return false;
	}
	$elogic = new espeasy();
	$elogic->setEqType_name('espeasy');
	$elogic->setLogicalId($ip);
	$elogic->setName($device);
	$elogic->setIsEnable(1);
	$elogic->setConfiguration('ip',$ip);
	$elogic->setConfiguration('device',$device);
	$elogic->save();
	event::add('espeasy::includeDevice',
	array(
		'state' => 1
	)
);
} else {
	if ($device != $elogic->getConfiguration('device')) {
		$elogic->setConfiguration('device',$device);
		$elogic->save();
	}
}

$cmdlogic = espeasyCmd::byEqLogicIdAndLogicalId($elogic->getId(),$cmd);
if (!is_object($cmdlogic)) {
	$cmdlogic = new espeasyCmd();
	$cmdlogic->setLogicalId($cmd);
	$cmdlogic->setName($cmd);
	$cmdlogic->setType('info');
	$cmdlogic->setSubType('numeric');
	$cmdlogic->setEqLogic_id($elogic->getId());
	$cmdlogic->setConfiguration('taskid',$taskid);
	$cmdlogic->setConfiguration('cmd',$cmd);
}
$cmdlogic->setConfiguration('value',$value);
$cmdlogic->event($value);
$cmdlogic->save();

return true;
?>
