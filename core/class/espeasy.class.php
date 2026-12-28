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

/* * ***************************Includes********************************* */
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';


class espeasy extends eqLogic {

  /**
   * Encode les caractères qui couperaient ou fausseraient l'adresse (espace, #, &, accents...).
   * Ce qui est déjà encodé (%20) n'est pas modifié.
   */
  public static function encodeValue($_value) {
    return preg_replace_callback('/%(?![0-9A-Fa-f]{2})|[^\x21-\x7e]|[#&"<>]/', function ($_match) {
      return rawurlencode($_match[0]);
    }, (string) $_value);
  }

  public static function sendCommand( $ip, $value ) {
    $url = 'http://' . $ip . '/control?cmd=' . self::encodeValue($value);
    $retour = @file_get_contents($url, false, stream_context_create(array('http' => array('timeout' => 10))));
    if ($retour === false) {
      log::add('espeasy', 'error', __('Pas de réponse de ', __FILE__) . $url);
    }
  }

  /**
   * Adresses IPv4 de la machine, sans la boucle locale que les ESP ne peuvent pas joindre
   */
  public static function getLocalAddresses() {
    $return = array();
    if (function_exists('net_get_interfaces')) {
      foreach ((array) net_get_interfaces() as $interface) {
        foreach ((isset($interface['unicast']) ? $interface['unicast'] : array()) as $unicast) {
          if (isset($unicast['address'])) {
            $return[] = $unicast['address'];
          }
        }
      }
    } else {
      $return = preg_split('/\s+/', trim((string) shell_exec('hostname -I')));
    }
    $return = array_filter($return, function ($_ip) {
      return filter_var($_ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && strpos($_ip, '127.') !== 0;
    });
    return array_values(array_unique($return));
  }

  /**
   * Adresse sur laquelle le démon écoute : celle choisie dans la configuration, sinon l'adresse interne de Jeedom
   */
  public static function getListenAddress() {
    $addr = trim((string) config::byKey('listenAddr', 'espeasy', ''));
    return ($addr != '') ? $addr : trim((string) config::byKey('internalAddr'));
  }

  public static function deamon_info() {
    $return = array();
    $return['log'] = 'espeasy_node';
    $return['state'] = 'nok';
    $pid = trim( shell_exec ('ps ax | grep "espeasy/resources/espeasy.js" | grep -v "grep" | wc -l') );
    if ($pid != '' && $pid != '0') {
      $return['state'] = 'ok';
    }
    $return['launchable'] = 'ok';
    return $return;
  }

  public static function deamon_start() {
    self::deamon_stop();
    $deamon_info = self::deamon_info();
    if ($deamon_info['launchable'] != 'ok') {
      throw new Exception(__('Veuillez vérifier la configuration', __FILE__));
    }
    $listen = self::getListenAddress();
    $locals = self::getLocalAddresses();
    if (count($locals) > 0 && filter_var($listen, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && $listen != '0.0.0.0' && strpos($listen, '127.') !== 0 && !in_array($listen, $locals)) {
      throw new Exception(__('Cette adresse n\'existe pas ou plus sur la machine, choisissez-en une autre dans la configuration du plugin', __FILE__) . ' : ' . $listen);
    }
    log::add('espeasy', 'info', 'Lancement du démon espeasy');

    $url = network::getNetworkAccess('internal', 'proto:127.0.0.1:port:comp') . '/plugins/espeasy/core/api/jeeEspeasy.php?apikey=' . jeedom::getApiKey('espeasy');

    $log = log::getLogLevel('espeasy');
    $sensor_path = realpath(dirname(__FILE__) . '/../../resources');

    $cmd = 'nice -n 19 node ' . $sensor_path . '/espeasy.js ' . escapeshellarg($listen) . ' ' . escapeshellarg($url) . ' ' . escapeshellarg($log);

    log::add('espeasy', 'debug', 'Lancement démon espeasy sur ' . $listen);

    $result = exec('nohup ' . $cmd . ' >> ' . log::getPathToLog('espeasy_node') . ' 2>&1 &');
    if (strpos(strtolower($result), 'error') !== false || strpos(strtolower($result), 'traceback') !== false) {
      log::add('espeasy', 'error', $result);
      return false;
    }

    $i = 0;
    while ($i < 30) {
      $deamon_info = self::deamon_info();
      if ($deamon_info['state'] == 'ok') {
        break;
      }
      sleep(1);
      $i++;
    }
    if ($i >= 30) {
      log::add('espeasy', 'error', 'Impossible de lancer le démon espeasy, vérifiez le port', 'unableStartDeamon');
      return false;
    }
    message::removeAll('espeasy', 'unableStartDeamon');
    log::add('espeasy', 'info', 'Démon espeasy lancé');
    return true;
  }

  public static function deamon_stop() {
    exec('kill $(ps aux | grep "/espeasy.js" | awk \'{print $2}\')');
    log::add('espeasy', 'info', 'Arrêt du service espeasy');
    $deamon_info = self::deamon_info();
    if ($deamon_info['state'] == 'ok') {
      sleep(1);
      exec('kill -9 $(ps aux | grep "/espeasy.js" | awk \'{print $2}\')');
    }
    $deamon_info = self::deamon_info();
    if ($deamon_info['state'] == 'ok') {
      sleep(1);
      exec('sudo kill -9 $(ps aux | grep "/espeasy.js" | awk \'{print $2}\')');
    }
  }

  public function preUpdate() {
    if ($this->getConfiguration('ip') == '') {
      throw new Exception(__('L\'adresse ne peut etre vide',__FILE__));
    }
  }

  public function preSave() {
    $this->setLogicalId($this->getConfiguration('ip'));
  }
}

class espeasyCmd extends cmd {
  public function execute($_options = null) {
    switch ($this->getType()) {
      case 'info' :
      return $this->getConfiguration('value');
      break;
      case 'action' :
      // remplace les commandes Jeedom intégrées (#[Objet][Equipement][Commande]#) par leur valeur
      $request = cmd::cmdToValue($this->getConfiguration('request'));
      switch ($this->getSubType()) {
        case 'slider':
        $request = str_replace('#slider#', $_options['slider'], $request);
        break;
        case 'color':
        $request = str_replace('#color#', $_options['color'], $request);
        break;
        case 'message':
        if ($_options != null)  {
          $replace = array('#title#', '#message#');
          $replaceBy = array($_options['title'], $_options['message']);
          if ( $_options['title'] == '') {
            throw new Exception(__('Le sujet ne peuvent être vide', __FILE__));
          }
          $request = str_replace($replace, $replaceBy, $request);
        }
        else
        $request = 1;
        break;
        default : $request == null ?  1 : $request;
      }

      $eqLogic = $this->getEqLogic();

      espeasy::sendCommand(
      $eqLogic->getConfiguration('ip') ,
      $request );

      return $request;
    }
    return true;
  }

  public function preSave() {
    if ($this->getType() == "action") {
      $eqLogic = $this->getEqLogic();
      log::add('espeasy','info','http://' . $eqLogic->getConfiguration('ip') . '/control?cmd=' . $this->getConfiguration('request'));
      $this->setConfiguration('value', 'http://' . $eqLogic->getConfiguration('ip') . '/control?cmd=' . $this->getConfiguration('request'));
      //$this->save();
    }
  }
}
