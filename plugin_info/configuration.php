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

require_once __DIR__ . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
if (!isConnect('admin')) {
  throw new Exception('{{401 - Accès non autorisé}}');
}

$updates = atlas::securityUpdatesStatus();
if ($updates === null) {
  return;
}
?>
<div class="row">
  <p class="col-sm-3">
    <strong>{{Mises à jour de sécurité}}</strong><br>
    <?php if (!$updates['active']) { ?>
      <span class="label label-warning">{{À vérifier}}</span>
      {{Relancez les dépendances du plugin.}}
    <?php } elseif ($updates['listsLate'] || $updates['runLate']) { ?>
      <span class="label label-warning">{{En retard}}</span>
    <?php } else { ?>
      <span class="label label-success">{{Actives}}</span>
    <?php } ?>
  </p>
  <p class="col-sm-3">
    <strong>{{Actualisation des dépôts}}</strong><br>
    <?= $updates['lastUpdate'] ? date('d/m/Y H:i', $updates['lastUpdate']) : '{{Aucun passage enregistré}}' ?>
    <?php if ($updates['listsLate']) { ?><br><span class="label label-warning">{{Depuis au moins 7 jours}}</span><?php } ?>
  </p>
  <p class="col-sm-3">
    <strong>{{Dernier passage réussi}}</strong><br>
    <?= $updates['lastRun'] ? date('d/m/Y H:i', $updates['lastRun']) : '{{Aucun passage enregistré}}' ?>
    <?php if ($updates['runLate']) { ?><br><span class="label label-warning">{{Depuis au moins 7 jours}}</span><?php } ?>
  </p>
  <p class="col-sm-3">
    <strong>{{Paquets installés ou mis à jour}}</strong>
    <i class="fas fa-question-circle tooltips" title="{{Total des installations et mises à jour automatiques le jour du dernier passage réussi, jusqu’à celui-ci.}}"></i><br>
    <?= $updates['packages'] ?? '{{Indisponible}}' ?>
  </p>
</div>
<?php if ($updates['reboot'] || message::byPluginLogicalId('atlas', 'securityReboot')) { ?>
  <div class="alert alert-warning" role="alert">{{Redémarrez la box complète pour appliquer toutes les mises à jour. Le redémarrage de Jeedom seul ne suffit pas.}}</div>
<?php } ?>
