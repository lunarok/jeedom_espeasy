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

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect()) {
  include_file('desktop', '404', 'php');
  die();
}
?>


<form class="form-horizontal">
  <div class="form-group">
    <fieldset>

      <div class="form-group">
        <label class="col-lg-4 control-label">{{Adresse d'écoute du démon}} :</label>
        <div class="col-lg-4">
          <select class="configKey form-control" data-l1key="listenAddr">
            <?php
              echo '<option value="">{{Automatique}} (' . htmlspecialchars(config::byKey('internalAddr')) . ')</option>';
              $addresses = espeasy::getLocalAddresses();
              $current = config::byKey('listenAddr', 'espeasy', '');
              if ($current != '' && $current != '0.0.0.0' && !in_array($current, $addresses)) {
                echo '<option value="' . htmlspecialchars($current) . '">' . htmlspecialchars($current) . ' ({{absente de la machine}})</option>';
              }
              foreach ($addresses as $address) {
                echo '<option value="' . $address . '">' . $address . '</option>';
              }
            ?>
            <option value="0.0.0.0">{{Toutes les interfaces}}</option>
          </select>
          <span class="help-block">{{Relancez le démon après un changement. Avec Docker en mode bridge, choisissez toutes les interfaces.}}</span>
        </div>
      </div>

      <div class="form-group">
        <label class="col-lg-4 control-label">{{IP Controleur à saisir dans ESPeasy (onglet config)}} :</label>
        <div class="col-lg-4">
          <?php
            $listen = espeasy::getListenAddress();
            echo htmlspecialchars(($listen == '0.0.0.0') ? config::byKey('internalAddr') : $listen);
          ?>
        </div>
      </div>

      <div class="form-group">
        <label class="col-lg-4 control-label">{{Port Controleur à saisir dans ESPeasy (onglet config)}} :</label>
        <div class="col-lg-4">
          8121
        </div>
      </div>

      <div class="form-group">
        <label class="col-lg-4 control-label">{{Publish template à saisir dans ESPeasy (onglet tools, puis bouton advanced)}} :</label>
        <div class="col-lg-4">device=%sysname%&taskid=%id%&cmd=%valname%&value=%value%&unitIp=%ip%
          <span class="help-block">{{unitIp=%ip% est nécessaire si Jeedom est dans un Docker en mode bridge ou derrière un NAT. Les ESP déjà configurés sans ce paramètre continuent de fonctionner.}}</span>
        </div>
      </div>



    </fieldset>
  </form>


</div>
