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

exec('sh ' . escapeshellarg(__DIR__ . '/../resources/security-updates.sh') . ' --status', $updates, $status);
if ($status === 0 && empty($updates)) {
  return;
}
?>
<div class="row">
  <p class="col-sm-4">
    <strong>{{Mises à jour de sécurité}}</strong><br>
    <?php if (($updates[0] ?? '') === 'active') { ?>
      <span class="label label-success">{{Actives}}</span>
    <?php } else { ?>
      <span class="label label-warning">{{À vérifier}}</span>
      {{Relancez les dépendances du plugin.}}
    <?php } ?>
  </p>
  <p class="col-sm-4">
    <strong>{{Dernier passage réussi}}</strong><br>
    <?= isset($updates[1]) ? date('d/m/Y H:i', (int) $updates[1]) : '{{Aucun passage enregistré}}' ?>
  </p>
  <p class="col-sm-4">
    <strong>{{Paquets installés ou mis à jour}}</strong>
    <i class="fas fa-question-circle tooltips" title="{{Total des installations et mises à jour automatiques le jour du dernier passage réussi, jusqu’à celui-ci.}}"></i><br>
    <?= isset($updates[2]) ? (int) $updates[2] : '{{Indisponible}}' ?>
  </p>
</div>
