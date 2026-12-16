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

$filename = '/etc/apt/sources.list.d/armbian.list';
$cmdArmBian = "sudo sed -i 's|^deb http://apt.armbian.com|#deb http://apt.armbian.com|g' $filename";

function atlas_saveEquipments() {
	foreach (eqLogic::byType('atlas') as $atlas) {
		try {
			$atlas->save();
		} catch (atlasHotspotException $e) {
			// Une ancienne configuration invalide ne doit pas bloquer la mise à jour.
			log::add('atlas', 'error', $e->getMessage());
		}
	}
}

function atlas_install() {
	$eqLogic = atlas::byLogicalId('wifi', 'atlas');
	if (!is_object($eqLogic)) {
		message::add('atlas', __('Installation du Wifi', __FILE__));
		$eqLogic = new atlas();
		$eqLogic->setLogicalId('wifi');
		$eqLogic->setCategory('multimedia', 1);
		$eqLogic->setName(__('Wifi', __FILE__));
		$eqLogic->setEqType_name('atlas');
		$eqLogic->setIsVisible(1);
		$eqLogic->setIsEnable(1);
		$eqLogic->save();
	}
	atlas_saveEquipments();

	exec($cmdArmBian);
	exec('apt-get update');
}

function atlas_update() {
	// Retirer uniquement les anciennes alertes de la bêta.
	message::removeByPluginLogicalId('atlas', 'securityUpdatesLate');
	message::removeByPluginLogicalId('atlas', 'securityReboot');
	$eqLogic = atlas::byLogicalId('wifi', 'atlas');
	if (!is_object($eqLogic)) {
		message::add('atlas', __('Mise à jour du Wifi', __FILE__));
		$eqLogic = new atlas();
		$eqLogic->setLogicalId('wifi');
		$eqLogic->setCategory('multimedia', 1);
		$eqLogic->setName(__('Wifi', __FILE__));
		$eqLogic->setEqType_name('atlas');
		$eqLogic->setIsVisible(1);
		$eqLogic->setIsEnable(1);
		$eqLogic->save();
	}
	atlas_saveEquipments();

	exec($cmdArmBian);
	exec('apt-get update');
}
