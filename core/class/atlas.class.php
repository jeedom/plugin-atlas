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
require_once __DIR__  . '/../../../../core/php/core.inc.php';

class atlas extends eqLogic {
  /*     * *************************Attributs****************************** */

  /*
   * Permet de définir les possibilités de personnalisation du widget (en cas d'utilisation de la fonction 'toHtml' par exemple)
   * Tableau multidimensionnel - exemple: array('custom' => true, 'custom::layout' => false)
	public static $_widgetPossibility = array();
   */

  public static function securityUpdatesStatus($_withHistory = true) {
    $script = __DIR__ . '/../../resources/security-updates.sh';
    exec('sh ' . escapeshellarg($script) . ' --status' . ($_withHistory ? '' : ' --brief'), $lines, $code);
    if ($code === 0 && empty($lines)) {
      return null;
    }
    $policy = '/etc/apt/apt.conf.d/99jeedom-atlas-security';
    $lists = '/var/lib/apt/periodic/update-stamp';
    $lastUpdate = is_file($lists) ? filemtime($lists) : null;
    $lastRun = isset($lines[1]) ? (int) $lines[1] : null;
    // Laisser sept jours après l'activation pour le premier passage de chaque tâche.
    $since = is_file($policy) ? filemtime($policy) : null;
    $limit = time() - 7 * 86400;
    return array(
      'active' => ($lines[0] ?? '') === 'active',
      'lastUpdate' => $lastUpdate,
      'lastRun' => $lastRun,
      'packages' => isset($lines[2]) ? (int) $lines[2] : null,
      'listsLate' => ($lastUpdate ?? $since ?? PHP_INT_MAX) <= $limit,
      'runLate' => ($lastRun ?? $since ?? PHP_INT_MAX) <= $limit,
      'reboot' => is_file('/run/reboot-required'),
    );
  }

  private static function updateSecurityMessage($_id, $_show, $_text) {
    $exists = !empty(message::byPluginLogicalId(__CLASS__, $_id));
    if ($_show && !$exists) {
      message::add(__CLASS__, $_text, '', $_id);
    } elseif (!$_show && $exists) {
      message::removeAll(__CLASS__, $_id);
    }
  }

  public static function cronHourly() {
    $updates = self::securityUpdatesStatus(false);
    if ($updates === null) {
      return;
    }
    self::updateSecurityMessage('securityUpdatesLate', $updates['listsLate'] || $updates['runLate'],
      __('Depuis au moins 7 jours, Debian n’a pas réussi à actualiser ses dépôts ou à vérifier les mises à jour de sécurité. Consultez la configuration du plugin Atlas.', __FILE__));

    $reboot = $updates['reboot'];
    if (!$reboot && is_executable('/usr/sbin/needrestart')) {
      // Le mode batch ne relance rien. Ne conserver ni noms de services ni PID.
      exec('sudo -n /usr/bin/timeout 60 /usr/sbin/needrestart -b -l 2>/dev/null', $output, $code);
      if ($code !== 0) {
        log::add(__CLASS__, 'debug', 'needrestart indisponible (' . $code . ')');
        return;
      }
      $reboot = !empty(preg_grep('/^NEEDRESTART-(SVC|SESS): /', $output));
    }
    self::updateSecurityMessage('securityReboot', $reboot,
      __('Redémarrez la box complète pour appliquer toutes les mises à jour. Le redémarrage de Jeedom seul ne suffit pas.', __FILE__));
  }

  public static function additionnalDependancyCheck() {
    exec('sh ' . escapeshellarg(__DIR__ . '/../../resources/security-updates.sh') . ' --check', $output, $status);
    return array('state' => $status === 0 ? 'ok' : 'nok');
  }

  public static function dependancy_info() {
    $return = array();
    $return['progress_file'] = jeedom::getTmpFolder(__CLASS__) . '/dependance';
    $return['state'] = 'ok';
    log::add(__CLASS__, 'debug', 'sys > ' . system::getCmdSudo() . system::get('cmd_check') . '-E "rsync|cloud\-guest\-utils" | wc -l');
    if (exec(system::getCmdSudo() . system::get('cmd_check') . '-E "rsync|cloud\-guest\-utils" | wc -l') < 4) {
      $return['state'] = 'nok';
    }
    return $return;
  }

  public static function dependancy_install() {
    log::remove(__CLASS__ . '_update');
    return array('script' => __DIR__ . '/../../resources/install_#stype#.sh ' . jeedom::getTmpFolder(__CLASS__) . '/dependance', 'log' => log::getPathToLog(__CLASS__ . '_update'));
  }

  /*     * ***********************Methode static*************************** */

  /* ----- RECOVERY et MIGRATION ----- */
  public static function put_ini_file($file, $array, $i = 0) {
    $str = "[core]\n";
    foreach ($array as $k => $v) {
      if (is_array($v)) {
        $str .= str_repeat(" ", $i * 2) . "[$k]" . PHP_EOL;
        $str .= self::put_ini_file("", $v, $i + 1);
      } else
        $str .= str_repeat(" ", $i * 2) . "$k = $v" . PHP_EOL;
    }
    if ($file)
      return file_put_contents($file, $str);
    else
      return $str;
  }

  public static function startMigration($target = 'emmc') {
    log::clear('migrate');
    log::clear('downloadImage');
    config::save('migrationText', 'prelancement');
    config::save('migration', 0);
    config::save('migrationTextfine', __('Détection en cours...', __FILE__));
    sleep(5);
    $path_target = '';
    log::add(__CLASS__, 'debug', 'PATH TARGET');
    if (file_exists('/dev/mmcblk2') && $target == 'emmc') {
      $path_target = '/dev/mmcblk2';
      config::save('migrationText', 'emmc');
      config::save('migrationTextfine', __('Support eMMC détecté sur mmcblk2.', __FILE__));
      sleep(3);
      if (self::ddImg($path_target)) {
        sleep(3);
        self::recoveryemmcMount($path_target);
        return 'ok';
      }
      return 'nok';
    } elseif (file_exists('/dev/mmcblk1') && $target == 'emmc') {
      $path_target = '/dev/mmcblk1';
      config::save('migrationText', 'emmc');
      config::save('migrationTextfine', __('Support eMMC détecté sur mmcblk1.', __FILE__));
      sleep(3);
      if (self::ddImg($path_target)) {
        sleep(3);
        self::recoveryemmcMount($path_target);
        return 'ok';
      }
      return 'nok';
    } elseif (file_exists('/dev/sda') && $target == 'usb') {
      $path_target = '/dev/sda';
      config::save('migrationText', 'usb');
      config::save('migrationTextfine', __('Clé USB détectée sur sda.', __FILE__));
      sleep(3);
      if (self::ddImg($path_target)) {
        sleep(3);
        self::recoveryUsbMount($path_target);
        return 'ok';
      };
      return 'nok';
    } else {
      log::add(__CLASS__, 'debug', 'ERREUR TARGET DEVICE');
      config::save('migrationText', 'errorTarget');
      return 'nok';
    }
  }

  public static function recoveryUsbMount($devusb = '/dev/sda') {
    config::save('migrationText', 'finalUSB');
    config::save('migration', 101);
    if (!file_exists('/mnt/usb')) {
      log::add(__CLASS__, 'debug', 'creation /mnt/usb');
      shell_exec('sudo mkdir /mnt/usb');
    }
    shell_exec('sudo umount /mnt/usb');
    log::add(__CLASS__, 'debug', 'FSDISK -d');
    config::save('migrationTextfine', __('Capacité de stockage en cours de vérification.', __FILE__));
    sleep(2);
    shell_exec('sudo sfdisk -d ' . $devusb . ' > sda_partition_bak.dmp');
    config::save('migration', 110);
    log::add(__CLASS__, 'debug', __('Création de la partition.', __FILE__));
    config::save('migrationTextfine', __('Création de la partition.', __FILE__));
    sleep(2);
    shell_exec('sudo growpart -N ' . $devusb . ' 1');
    shell_exec('sudo growpart ' . $devusb . ' 1');
    config::save('migration', 120);
    log::add(__CLASS__, 'debug', __('Vérification de la partition de démarrage.', __FILE__));
    config::save('migrationTextfine', __('Vérification de la partition de démarrage.', __FILE__));
    sleep(2);
    shell_exec('sudo e2fsck -fy ' . $devusb . '1');
    log::add(__CLASS__, 'debug', __('Redimensionnement de la partition de démarrage.', __FILE__));
    config::save('migrationTextfine', __('Redimensionnement de la partition de démarrage.', __FILE__));
    sleep(2);
    shell_exec('sudo resize2fs ' . $devusb . '1 12G');
    config::save('migration', 130);
    log::add(__CLASS__, 'debug', __('Montage de la partition.', __FILE__));
    config::save('migrationTextfine', __('Montage de la partition pour modification.', __FILE__));
    sleep(2);
    shell_exec('sudo mount ' . $devusb . '1 /mnt/usb');
    if (!file_exists('/mnt/usb/var/www/html/data/imgOs')) {
      shell_exec('sudo mkdir /mnt/usb/var/www/html/data/imgOs');
    } else {
      if (file_exists('/mnt/usb/var/www/html/data/imgOs/jeedomAtlas.img.gz')) {
        config::save('migrationTextfine', __('Ancienne image Jeedom en cours de suppression.', __FILE__));
        sleep(2);
        shell_exec('sudo rm /mnt/usb/var/www/html/data/imgOs/jeedomAtlas.img.gz');
      }
    }
    log::add(__CLASS__, 'debug', __('Montage de la clé USB', __FILE__));
    config::save('migrationTextfine', __('Ajout du fichier de configuration de restauration.', __FILE__));
    sleep(2);
    $ini_array = parse_ini_file('/mnt/usb/var/www/html/data/custom/custom.config.ini');
    log::add(__CLASS__, 'debug', '--------------');
    $ini_array['product_name'] = 'Jeedom Atlas Recovery';
    $ini_array['path_wizard'] = 'data/custom/atlasRecoveryWizard.json';
    $ini_array['product_connection_image'] = 'core/img/logo-jeedom-atlas-recovery-grand-nom-couleur.svg';
    self::put_ini_file('/mnt/usb/var/www/html/data/custom/custom.config.ini', $ini_array);
    config::save('migration', 140);
    log::add(__CLASS__, 'debug', __('Changement du HostName.', __FILE__));
    config::save('migrationTextfine', __('Changement du HostName.', __FILE__));
    sleep(2);
    shell_exec('sudo bash -c \'echo "JeedomAtlasRecovery" > /mnt/usb/etc/hostname\'');
    log::add(__CLASS__, 'debug', __('Changement du HostName réalisé.', __FILE__));
    shell_exec('sudo cp /var/www/html/plugins/atlas/data/recovery/atlasRecoveryWizard.json /mnt/usb/var/www/html/' . $ini_array['path_wizard']);
    shell_exec('sudo cp /var/www/html/plugins/atlas/data/recovery/logo-jeedom-atlas-recovery-grand-nom-couleur.svg /mnt/usb/var/www/html/' . $ini_array['product_connection_image']);
    config::save('migration', 150);
    log::add(__CLASS__, 'debug', '--------------');
    log::add(__CLASS__, 'debug', __('Image Jeedom Atlas ajoutée sur la clé USB.', __FILE__));
    config::save('migrationTextfine', __('Image Jeedom Atlas ajoutée sur la clé USB.', __FILE__));
    sleep(2);
    shell_exec('sudo cp /var/www/html/data/imgOs/jeedomAtlas.img.gz /mnt/usb/var/www/html/data/imgOs/jeedomAtlas.img.gz');
    log::add(__CLASS__, 'debug', 'Fin');
    config::save('migrationText', 'endUSB');
    config::save('migrationTextfine', __('Fin.', __FILE__));
    config::save('migration', 200);
  }

  public static function recoveryemmcMount($devemmc = '/dev/mmcblk1') {
    config::save('migrationText', 'finalUSB');
    config::save('migration', 101);
    if (!file_exists('/mnt/usb')) {
      log::add(__CLASS__, 'debug', __('Création', __FILE__) . ' /mnt/usb');
      shell_exec('sudo mkdir /mnt/usb');
    }
    config::save('migration', 120);
    shell_exec('sudo umount /mnt/usb');
    log::add(__CLASS__, 'debug', 'FSDISK -d');
    config::save('migrationTextfine', __('Espace de stockage en cours de vérification.', __FILE__));
    sleep(2);
    shell_exec('sudo sfdisk -d ' . $devemmc . ' > mmcblk1_partition_bak.dmp');
    log::add(__CLASS__, 'debug', __('Création de la partition.', __FILE__));
    config::save('migrationTextfine', __('Création de la partition.', __FILE__));
    sleep(2);
    config::save('migration', 140);
    shell_exec('sudo growpart -N ' . $devemmc . ' 1');
    shell_exec('sudo growpart ' . $devemmc . ' 1');
    config::save('migrationTextfine', __('Vérification de la partition de démarrage.', __FILE__));
    sleep(2);
    config::save('migration', 150);
    log::add(__CLASS__, 'debug', __('Vérification de la partition de démarrage.', __FILE__));
    shell_exec('sudo e2fsck -fy ' . $devemmc . '1');
    config::save('migration', 180);
    config::save('migrationTextfine', __('Redimentionnement de la partition de démarrage.', __FILE__));
    sleep(2);
    log::add(__CLASS__, 'debug', __('Redimentionnement de la partition de démarrage.', __FILE__));
    shell_exec('sudo resize2fs ' . $devemmc . 'p1');
    log::add(__CLASS__, 'debug', __('Montage de la partition.', __FILE__));
    log::add(__CLASS__, 'debug', 'Fin');
    config::save('migrationText', 'endEMMC');
    config::save('migrationTextfine', __('Fin.', __FILE__));
    sleep(2);
    config::save('migration', 200);
  }

  public static function ddImg($target) {
    log::add(__CLASS__, 'debug', 'IN CREATE LOG');
    config::save('migrationText', 'verifdd');
    if (self::downloadImage()) {
      config::save('migrationText', 'dd');
      sleep(3);
      config::save('migrationTextfine', __('Image en cours de gravure.', __FILE__));
      log::add(__CLASS__, 'debug', '(sudo cat /var/www/html/data/imgOs/jeedomAtlas.img.gz | sudo gunzip | sudo dd of=' . $target . ' bs=512 status=progress) > ' . log::getPathToLog('migrate') . ' 2>&1');
      shell_exec('(sudo cat /var/www/html/data/imgOs/jeedomAtlas.img.gz | sudo gunzip | sudo dd of=' . $target . ' bs=512 status=progress) > ' . log::getPathToLog('migrate') . ' 2>&1');
      return true;
    } else {
      log::add(__CLASS__, 'debug', 'ERREUR IMAGE MIGRATE');
      config::save('migrationText', 'errorDd');
      return false;
    }
  }

  public static function marketImg($text = true) {
    log::add(__CLASS__, 'debug', __('Informations démandées au Market.', __FILE__));
    if ($text == true) {
      config::save('migrationTextfine', __('Informations demandées au Market.', __FILE__));
      sleep(2);
    }
    if (class_exists('repo_market') && class_exists('marketClient', false)) {
      $urlArray = marketClient::request('GET', '/box-images/atlas');
    } else {
      $jsonrpc = repo_market::getJsonRpc();
      if (!$jsonrpc->sendRequest('box::atlas_image_url')) {
        throw new Exception($jsonrpc->getErrorMessage());
      }
      $urlArray = $jsonrpc->getResult();
    }
    if (!empty($urlArray['url']) && !empty($urlArray['SHA256']) && !empty($urlArray['size'])) {
      return $urlArray;
    }
    return false;
  }

  public static function downloadImage() {
    jeedom::cleanFileSystemRight();
    $urlArray = self::marketImg();
    if (!$urlArray) {
      log::add(__CLASS__, 'debug', __('Problème avec le Market.', __FILE__));
      return false;
    }
    $url = $urlArray['url'];
    $size = $urlArray['SHA256'];
    //$size = 'a0159ba90745ba72822bc3fc1e6aa2943ae0dccff545b9dcf20e17a4898fe751';
    log::add(__CLASS__, 'debug', __('Téléchargement', __FILE__) . ' > ' . $size);
    exec('sudo pkill -9 wget');
    $path_imgOs = '/var/www/html/data/imgOs';
    if (!file_exists($path_imgOs)) {
      mkdir($path_imgOs, 0644);
    }
    $find = false;
    $fichier = $path_imgOs . '/jeedomAtlas.img.gz';
    log::add(__CLASS__, 'debug', __('Fichier', __FILE__) . ' > ' . $fichier);
    if (file_exists($fichier)) {
      log::add(__CLASS__, 'debug', __('Image en cours de test (vérification SHA).', __FILE__));
      config::save('migrationTextfine', __('Image en cours de test (vérification SHA).', __FILE__));
      $sha_256 = hash_file('sha256', $fichier);
      log::add(__CLASS__, 'debug', __('Taille', __FILE__) . ' > ' . $size);
      log::add(__CLASS__, 'debug', __('SHA', __FILE__) . ' > ' . $sha_256);
      if ($size == $sha_256) {
        log::add(__CLASS__, 'debug', __('Image OK.', __FILE__));
        config::save('migrationTextfine', __('Image OK.', __FILE__));
        sleep(2);
        $find = true;
      } else {
        log::add(__CLASS__, 'debug', __('Image NOK.', __FILE__));
        config::save('migrationTextfine', __('Image NOK.', __FILE__));
        sleep(2);
        //RM fichier
        unlink($fichier);
      }
    }
    if ($find == false) {
      config::save('migrationText', 'upload');
      log::add(__CLASS__, 'debug', 'find a False');
      config::save('migrationTextfine', __('Image en cours de téléchargement sur nos serveurs.', __FILE__));
      jeedom::cleanFileSystemRight();
      log::add(__CLASS__, 'debug', 'URL > ' . $url);
      log::add(__CLASS__, 'debug', 'shell > sudo wget --progress=dot --dot=mega ' . $url . ' -a ' . log::getPathToLog('downloadImage') . ' -O ' . $path_imgOs . '/jeedomAtlas.img.gz >> ' . log::getPathToLog('downloadImage') . ' 2&>1');
      shell_exec('sudo wget --progress=dot --dot=mega ' . $url . ' -a ' . log::getPathToLog('downloadImage') . ' -O ' . $path_imgOs . '/jeedomAtlas.img.gz >> ' . log::getPathToLog('downloadImage'));
      sleep(10);
      $sha_256 = hash_file('sha256', $fichier);
      if ($size == $sha_256) {
        return true;
      } else {
        return false;
      }
    }
    return true;
  }

  public static function loopPercentage() {
    $urlArray = self::marketImg(false);
    $size = $urlArray['size'];
    $GO = $size;
    $MO = $GO * 1024;
    $KO = $MO * 1024;
    $BytesGlobal = $KO * 1024;
    $level_percentage = 0;
    config::save('migration', $level_percentage);
    while (config::byKey('migration') < 100) {
      log::add(__CLASS__, 'debug', $level_percentage);
      sleep(1);
      $level_percentage = self::percentageProgress($BytesGlobal);
      if (config::byKey('migration') < 101) {
        config::save('migration', $level_percentage);
      } else {
        log::add(__CLASS__, 'debug', 'NON save pour le 100%');
      }
    }
  }

  public static function percentageProgress($BytesGlobal) {
    $logMigrate = log::get('migrate', 0, 1);
    $logMigrateAll = log::get('migrate', 0, 10);

    $pos = self::posOut($logMigrateAll);
    $firstln = $logMigrate[0];
    log::add(__CLASS__, 'debug', __('AVANCEMENT', __FILE__) . ' : ' . $firstln);

    if ($pos == false) {
      $valueByte = stristr($firstln, 'bytes', true);
      $pourcentage = round((100 * $valueByte) / $BytesGlobal, 2);
      log::add(__CLASS__, 'debug', __('ETAT', __FILE__) . ' : ' . $pourcentage . '%');
      log::clear('migrate');
      if ($valueByte == '' || $valueByte == null) {
      } else {
        return $pourcentage;
      }
    } else {
      log::add(__CLASS__, 'debug', __('FIN', __FILE__) . ' 100%');
      return 100;
    }
  }


  public static function posOut($needles) {
    foreach ($needles as $needle) {
      $rep = strpos($needle, 'records');
      if ($rep != false) {
        log::add(__CLASS__, 'debug', __('Fin de migration.', __FILE__));
        return true;
      }
    }
    return false;
  }

  /* ------ FIN RECOVERY et MIGRATION ------ */


  public static function cron5($_eqlogic_id = null) {
    if ($_eqlogic_id !== null) {
      $eqLogics = array(eqLogic::byId($_eqlogic_id));
    } else {
      $eqLogics = eqLogic::byType('atlas');
    }
    foreach ($eqLogics as $atlas) {
      log::add(__CLASS__, 'debug', 'Pull Cron Atlas');
      $atlas->wifiConnect();
      if ($atlas->getIsEnable() != 1) {
        continue;
      };
      $interfaces = self::getInterfaces();
      $wifisignal = str_replace('.', '', shell_exec("sudo tail -n +3 /proc/net/wireless | awk '{ print $3 }'"));
      $atlas->checkAndUpdateCmd('isconnect', (int) (($interfaces['wlan0']['operstate'] ?? '') == 'UP'));
      $atlas->checkAndUpdateCmd('isconnecteth', (int) (($interfaces['lan']['operstate'] ?? '') == 'UP'));
      $atlas->checkAndUpdateCmd('signal', $wifisignal);
      $atlas->checkAndUpdateCmd('lanip', $interfaces['lan']['ip'] ?? '');
      $atlas->checkAndUpdateCmd('wifiip', $interfaces['wlan0']['ip'] ?? '');
      if ($atlas->getConfiguration('wifiEnabled', 0) == 1) {
        $atlas->checkAndUpdateCmd('ssid', $atlas->getConfiguration('wifiSsid', ''));
      } else {
        $atlas->checkAndUpdateCmd('ssid', 'Aucun');
      }
    }
  }

  /* ----- SECURITY IP ----- */

  public static function securityIp($type = 'lan') {
    $interface = self::getInterfaces()[$type] ?? null;
    if ($interface === null) {
      return;
    }
    $type = $interface['ifname'];
    if ($interface['ip'] == '') {
      log::add(__CLASS__, 'debug', __('Aucune adresse IP détectée sur', __FILE__) . ' ' . $type . '. ' . __('Passage en 100M/TX', __FILE__));
      shell_exec(system::getCmdSudo() . 'ethtool -s ' . escapeshellarg($type) . ' speed 100 duplex full autoneg on');
    } else {
      log::add(__CLASS__, 'debug', 'ip ok sur ' . $type . ' / ' . $interface['ip']);
    }
  }

  /* ----- START ----- */

  public static function start() {
    log::add(__CLASS__, 'debug', __('Jeedom est démarré, vérification des connexions.', __FILE__));
    self::securityIp();
    $atlas = eqLogic::byLogicalId('wifi', __CLASS__);
    if (is_object($atlas)) {
      $atlas->wifiConnect();
    }
  }

  /* ----- WIFI ----- */

  public static function isWificonnected(string $ssid) {
    $safeSsid = escapeshellarg($ssid);
    $result = shell_exec("sudo nmcli d | grep -F -- {$safeSsid}");
    if (!is_string($result)) {
      return false;
    }
    log::add(__CLASS__, 'debug', $result);
    if (strpos($result, 'connected') === false && strpos($result, 'connecté') === false) {
      return false;
    }
    return true;
  }

  public static function isWifiProfileexist(string $ssid) {
    $result = shell_exec("nmcli --fields NAME con show");
    if (!is_string($result)) {
      return false;
    }
    $countProfile = substr_count($result, $ssid);
    if ($countProfile > 1) {
      log::add(__CLASS__, 'debug', __('Suppression des profils.', __FILE__));
      // $line is generated from shell : while read p; do echo "$p"; done
      shell_exec("nmcli --pretty --fields UUID,TYPE con show | grep wifi | awk '{print $1}' | while read line; do nmcli con delete uuid \$line; done");
      return true;
    } else if ($countProfile == 1) {
      return true;
    } else {
      return false;
    }
  }

  public static function listWifi($forced = false) {
    $eqLogic = eqLogic::byType(__CLASS__);
    log::add(__CLASS__, 'debug', 'Wifi enabled : ' . $eqLogic[0]->getConfiguration('wifiEnabled'));
    $return = [];
    if ($eqLogic[0]->getConfiguration('wifiEnabled') == true || $forced == true) {
      $scanresult = shell_exec('sudo nmcli -f SSID,SIGNAL,SECURITY,CHAN -t -m tabular dev wifi list');
      $results = explode("\n", $scanresult);
      $return = array();
      foreach ($results as $result) {
        log::add(__CLASS__, 'debug', $result);
        $result = str_replace('\:', '$%$%', $result);
        $wifiDetail = explode(':', $result);
        $chan = $wifiDetail[3];
        $security = $wifiDetail[2];
        if ($security == '') {
          $security = 'Aucune';
        }
        $signal =  $wifiDetail[1];
        $ssid = str_replace('$%$%', '\:', $wifiDetail[0]);
        if ($ssid != '') {
          log::add(__CLASS__, 'debug', $ssid . ' with signal ' . $signal . ' and security ' . $security . ' on channel ' . $chan);
          if (isset($return[$ssid]) && $return[$ssid]['signal'] > $signal) {
            continue;
          }
          $return[$ssid] = array('ssid' => $ssid, 'signal' => $signal, 'security' => $security, 'channel' => $chan);
        }
      }
    }
    return $return;
  }

  private static function getInterfaces() {
    $interfaces = [];
    foreach (network::getInterfacesInfo() ?? [] as $interface) {
      $interface['ip'] = '';
      foreach ($interface['addr_info'] as $address) {
        if ($address['family'] == 'inet') {
          $interface['ip'] = $address['local'];
          break;
        }
      }
      $interfaces[$interface['ifname']] = $interface;
    }
    $interfaces['lan'] = $interfaces['end0'] ?? $interfaces['eth0'] ?? null;
    return $interfaces;
  }

  public static function getMac($_interface = 'lan') {
    $interface = self::getInterfaces()[$_interface] ?? [];
    return [$interface['address'] ?? '', $interface['ip'] ?? ''];
  }

  public function wifiConnect() {
    if (!self::activeHotSpot()) {
      return;
    }
    $sudo = system::getCmdSudo();
    if (!$this->getConfiguration('wifiEnabled')) {
      shell_exec($sudo . 'nmcli dev disconnect wlan0');
      return;
    }
    $ssid = $this->getConfiguration('wifiSsid', '');
    if ($this->getConfiguration('hotspotEnabled') || $ssid === '' || self::isWificonnected($ssid)) {
      return;
    }
    log::add(__CLASS__, 'debug', __('Non connecté à', __FILE__) . ' ' . $ssid . '. ' . __('Connexion en cours...', __FILE__));
    shell_exec($sudo . 'ip link set wlan0 up');
    if (self::isWifiProfileexist($ssid)) {
      $exec = 'nmcli con up ' . escapeshellarg($ssid);
    } else {
      $exec = 'nmcli dev wifi connect ' . escapeshellarg($ssid);
      $password = $this->getConfiguration('wifiPassword', '');
      if ($password !== '') {
        $exec .= ' password ' . escapeshellarg($password);
      }
    }
    shell_exec($sudo . $exec);
  }

  /* ----- FIN WIFI ----- */

  /* ----- HotSpot ----- */

  private function getValidatedHotspotCredentials() {
    $ssid = $this->getConfiguration('ssidHotspot');
    $mdp = $this->getConfiguration('mdpHotspot');
    if (!is_string($ssid) || $ssid === '' || strlen($ssid) > 32) {
      throw new atlasHotspotException(__('Le SSID du hotspot doit contenir entre 1 et 32 octets.', __FILE__));
    }
    if (!is_string($mdp) || strlen($mdp) < 8 || strlen($mdp) > 63) {
      throw new atlasHotspotException(__('La clé du hotspot doit contenir entre 8 et 63 octets.', __FILE__));
    }
    return [$ssid, $mdp];
  }

  public static function activeHotSpot() {
    // Éviter deux démarrages simultanés par le cron et la sauvegarde de l'équipement.
    $lock = fopen(jeedom::getTmpFolder(__CLASS__) . '/hotspot.lock', 'ce');
    if (!$lock || !flock($lock, LOCK_EX)) {
      log::add(__CLASS__, 'error', __('Impossible de verrouiller la configuration du hotspot.', __FILE__));
      return false;
    }
    $atlas = eqLogic::byLogicalId('wifi', __CLASS__);
    if (!is_object($atlas)) {
      return false;
    }
    $enabled = $atlas->getConfiguration('wifiEnabled') && $atlas->getConfiguration('hotspotEnabled');
    if ($enabled) {
      try {
        [$ssid, $mdp] = $atlas->getValidatedHotspotCredentials();
      } catch (atlasHotspotException $e) {
        log::add(__CLASS__, 'error', $e->getMessage());
        return false;
      }
    }
    $router = system::getCmdSudo() . 'bash ' . escapeshellarg(__DIR__ . '/../../resources/lnxrouter');
    $log = ' >> ' . escapeshellarg(log::getPathToLog('atlas_hotspot')) . ' 2>&1';
    exec($router . ' -l -i wlan0', $instances, $status);
    if ($status != 0) {
      log::add(__CLASS__, 'error', __('Impossible de lister les instances du hotspot.', __FILE__));
      return false;
    }
    if ($enabled) {
      $hotspotOptions = ' --daemon --ap wlan0 ' . escapeshellarg($ssid) . ' --password-stdin';
      $gateway = self::getHotspotGateway($atlas);
      if ($gateway !== null) {
        $hotspotOptions .= ' -g ' . escapeshellarg($gateway);
        log::add(__CLASS__, 'debug', __('Passerelle du Hotspot :', __FILE__) . ' ' . $gateway);
        foreach (self::getHotspotDhcpReservations($atlas, $gateway) as $reservation) {
          $hotspotOptions .= ' --dhcp-host ' . escapeshellarg($reservation);
          log::add(__CLASS__, 'debug', __('Réservation DHCP du Hotspot :', __FILE__) . ' ' . $reservation);
        }
      } elseif (trim($atlas->getConfiguration('dhcpReservationsHotspot', '')) != '') {
        log::add(__CLASS__, 'warning', __('Réservations DHCP du Hotspot ignorées : la passerelle du Hotspot n\'est pas fixe.', __FILE__));
      }

      $signature = sha1($hotspotOptions . "\0" . $mdp);
      if (count($instances) == 1 && cache::byKey('atlas::hotspotSignature')->getValue('') === $signature) {
        log::add(__CLASS__, 'debug', __('Hotspot déjà actif avec la même configuration, pas de redémarrage.', __FILE__));
        return true;
      }
    }

    $stopFailed = false;
    foreach ($instances as $instance) {
      exec($router . ' -i wlan0 --stop ' . (int) $instance . $log, $output, $status);
      if ($status != 0) {
        $stopFailed = true;
      }
    }
    if ($stopFailed) {
      log::add(__CLASS__, 'error', __('Impossible d’arrêter le hotspot. Consultez le log atlas_hotspot.', __FILE__));
      return false;
    }
    cache::delete('atlas::hotspotSignature');
    if (!$enabled) {
      return true;
    }

    shell_exec(system::getCmdSudo() . 'nmcli dev disconnect wlan0');
    $process = popen($router . $hotspotOptions . $log, 'w');
    if ($process) {
      fwrite($process, $mdp . "\n");
    }
    if (!$process || pclose($process) != 0) {
      log::add(__CLASS__, 'error', __('Échec du démarrage du hotspot. Consultez le log atlas_hotspot.', __FILE__));
      return false;
    }
    cache::set('atlas::hotspotSignature', $signature);
    return true;
  }

  /**
   * Retourne l'adresse IPv4 de passerelle du hotspot (sous-réseau /24 fixe).
   *
   * Sans passerelle fixe, lnxrouter tire un sous-réseau 192.168.x.0/24 aléatoire
   * à chaque démarrage, ce qui empêche les clients d'avoir une IP stable.
   * Le contrôle de conflit ignore wlan0 et les interfaces virtuelles créées par lnxrouter (x0wlan0...),
   * qui portent l'adresse du hotspot lui-même lorsqu'il est actif.
   *
   * @param eqLogic $atlas Équipement wifi du plugin
   * @return string|null Adresse de passerelle, ou null pour laisser lnxrouter choisir
   *                     (adresse invalide ou sous-réseau déjà utilisé par une autre interface)
   */
  public static function getHotspotGateway($atlas) {
    $gateway = trim($atlas->getConfiguration('gatewayHotspot'));
    // Adresse IPv4 privée, hors adresse réseau/broadcast et hors plage DHCP de lnxrouter (.10 à .250)
    $lastByte = (int) substr($gateway, strrpos($gateway, '.') + 1);
    if (!filter_var($gateway, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
      || filter_var($gateway, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE)
      || $lastByte < 1 || $lastByte > 254 || ($lastByte >= 10 && $lastByte <= 250)) {
      log::add(__CLASS__, 'error', __('Passerelle du Hotspot invalide (adresse privée se terminant par .1 à .9 ou .251 à .254 attendue), sous-réseau aléatoire utilisé :', __FILE__) . ' ' . $gateway);
      return null;
    }
    $subnetPrefix = substr($gateway, 0, strrpos($gateway, '.') + 1);
    foreach (network::getInterfacesInfo() ?? [] as $interface) {
      if (preg_match('/^(x[0-9]+)?wlan0$/', $interface['ifname'])) {
        continue;
      }
      foreach ($interface['addr_info'] as $address) {
        if ($address['family'] == 'inet' && strpos($address['local'], $subnetPrefix) === 0) {
          log::add(__CLASS__, 'error', __('Le sous-réseau du Hotspot est déjà utilisé par une autre interface, sous-réseau aléatoire utilisé :', __FILE__) . ' ' . $address['local']);
          return null;
        }
      }
    }
    return $gateway;
  }

  /**
   * Retourne les réservations DHCP valides du hotspot, au format attendu par lnxrouter (--dhcp-host).
   *
   * Format de la configuration : une réservation par ligne, "MAC IP [nom]",
   * séparateurs acceptés : espace, tabulation, virgule ou point-virgule.
   * Les lignes invalides, hors sous-réseau ou en doublon sont ignorées et loguées.
   *
   * @param eqLogic $atlas Équipement wifi du plugin
   * @param string $gateway Adresse de passerelle du hotspot (sous-réseau /24)
   * @return string[] Liste de "mac,ip" (MAC en minuscules, séparée par ':')
   */
  public static function getHotspotDhcpReservations($atlas, $gateway) {
    $subnetPrefix = substr($gateway, 0, strrpos($gateway, '.') + 1);
    $reservations = [];
    $usedMacs = [];
    $usedIps = [$gateway];
    $lines = preg_split('/\r\n|\r|\n/', (string) $atlas->getConfiguration('dhcpReservationsHotspot', ''));
    foreach ($lines as $line) {
      $line = trim($line);
      if ($line == '') {
        continue;
      }
      $parts = preg_split('/[\s,;]+/', $line);
      $mac = isset($parts[0]) ? strtolower(str_replace('-', ':', $parts[0])) : '';
      $ip = isset($parts[1]) ? $parts[1] : '';
      if (!preg_match('/^([0-9a-f]{2}:){5}[0-9a-f]{2}$/', $mac)) {
        log::add(__CLASS__, 'warning', __('Réservation DHCP ignorée, adresse MAC invalide :', __FILE__) . ' ' . $line);
        continue;
      }
      if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || strpos($ip, $subnetPrefix) !== 0) {
        log::add(__CLASS__, 'warning', __('Réservation DHCP ignorée, adresse IP invalide ou hors du réseau du Hotspot :', __FILE__) . ' ' . $line);
        continue;
      }
      $lastByte = (int) substr($ip, strlen($subnetPrefix));
      if ($lastByte < 1 || $lastByte > 254) {
        log::add(__CLASS__, 'warning', __('Réservation DHCP ignorée, adresse IP non attribuable :', __FILE__) . ' ' . $line);
        continue;
      }
      if (in_array($mac, $usedMacs) || in_array($ip, $usedIps)) {
        log::add(__CLASS__, 'warning', __('Réservation DHCP ignorée, adresse MAC ou IP déjà utilisée :', __FILE__) . ' ' . $line);
        continue;
      }
      $usedMacs[] = $mac;
      $usedIps[] = $ip;
      $reservations[] = $mac . ',' . $ip;
    }
    return $reservations;
  }



  /* ----- FIN ----- */

  public function preSave() {
    if (!$this->getConfiguration('wifiEnabled') || !$this->getConfiguration('hotspotEnabled')) {
      return;
    }
    $this->setConfiguration('dns', 'wlan0');
    $this->setConfiguration('forwardingIPV4', true);
    if ($this->getConfiguration('ssidHotspot') === '') {
      $this->setConfiguration('ssidHotspot', 'JeedomAtlas-' . substr(str_replace(':', '', self::getMac()[0]), -4));
    }
    if ($this->getConfiguration('mdpHotspot') === '') {
      $this->setConfiguration('mdpHotspot', config::genKey(16));
    }
    $this->getValidatedHotspotCredentials();
    if (trim($this->getConfiguration('gatewayHotspot')) === '') {
      $this->setConfiguration('gatewayHotspot', '192.168.50.1');
    }
  }

  public function postSave() {
    $connect = $this->getCmd(null, 'connect');
    if (!is_object($connect)) {
      $connect = new atlasCmd();
      $connect->setLogicalId('connect');
      $connect->setIsVisible(1);
      $connect->setName(__('Connecter Wifi', __FILE__));
    }
    $connect->setType('action');
    $connect->setSubType('other');
    $connect->setEqLogic_id($this->getId());
    $connect->save();

    $disconnect = $this->getCmd(null, 'disconnect');
    if (!is_object($disconnect)) {
      $disconnect = new atlasCmd();
      $disconnect->setLogicalId('disconnect');
      $disconnect->setIsVisible(1);
      $disconnect->setName(__('Déconnecter Wifi', __FILE__));
    }
    $disconnect->setType('action');
    $disconnect->setSubType('other');
    $disconnect->setEqLogic_id($this->getId());
    $disconnect->save();

    $isconnect = $this->getCmd(null, 'isconnect');
    if (!is_object($isconnect)) {
      $isconnect = new atlasCmd();
      $isconnect->setName(__('Etat Wifi', __FILE__));
    }
    $isconnect->setEqLogic_id($this->getId());
    $isconnect->setLogicalId('isconnect');
    $isconnect->setType('info');
    $isconnect->setSubType('binary');
    $isconnect->save();

    $signal = $this->getCmd(null, 'signal');
    if (!is_object($signal)) {
      $signal = new atlasCmd();
      $signal->setName(__('Signal', __FILE__));
    }
    $signal->setEqLogic_id($this->getId());
    $signal->setLogicalId('signal');
    $signal->setType('info');
    $signal->setSubType('numeric');
    $signal->save();

    $lanip = $this->getCmd(null, 'lanip');
    if (!is_object($lanip)) {
      $lanip = new atlasCmd();
      $lanip->setName(__('Lan IP', __FILE__));
    }
    $lanip->setEqLogic_id($this->getId());
    $lanip->setLogicalId('lanip');
    $lanip->setType('info');
    $lanip->setSubType('string');
    $lanip->save();

    $wifiip = $this->getCmd(null, 'wifiip');
    if (!is_object($wifiip)) {
      $wifiip = new atlasCmd();
      $wifiip->setName(__('Wifi IP', __FILE__));
    }
    $wifiip->setEqLogic_id($this->getId());
    $wifiip->setLogicalId('wifiip');
    $wifiip->setType('info');
    $wifiip->setSubType('string');
    $wifiip->save();

    $ssid = $this->getCmd(null, 'ssid');
    if (!is_object($ssid)) {
      $ssid = new atlasCmd();
      $ssid->setName(__('SSID', __FILE__));
    }
    $ssid->setEqLogic_id($this->getId());
    $ssid->setLogicalId('ssid');
    $ssid->setType('info');
    $ssid->setSubType('string');
    $ssid->save();

    $refresh = $this->getCmd(null, 'refresh');
    if (!is_object($refresh)) {
      $refresh = new atlasCmd();
    }
    $refresh->setName(__('Rafraichir', __FILE__));
    $refresh->setLogicalId('refresh');
    $refresh->setEqLogic_id($this->getId());
    $refresh->setType('action');
    $refresh->setSubType('other');
    $refresh->save();
  }

  public function postAjax() {
    plugin::byId(__CLASS__)->launch('cron5');
  }
}

class atlasHotspotException extends InvalidArgumentException {}

class atlasCmd extends cmd {

  public function execute($_options = array()) {
    if ($this->getType() == '') {
      return '';
    }
    $eqLogic = $this->getEqlogic();
    $action = $this->getLogicalId();
    switch ($action) {
      case 'connect':
      case 'disconnect':
        $eqLogic->setConfiguration('wifiEnabled', $action == 'connect');
        $eqLogic->save();
        return plugin::byId('atlas')->launch('cron5');
      case 'repair':
        $ssidConf = $eqLogic->getConfiguration('wifiSsid');
        if ($ssidConf == "") {
          $eqLogic->setConfiguration('wifiSsid', shell_exec('iwgetid -r'));
          $eqLogic->save();
          message::add('wifip', __('Sauvegarde du SSID', __FILE__));
        }
        $connFile = shell_exec('nmcli --fields TYPE,FILENAME con show --active | grep -i wifi | cut -c46-600');
        message::add('atlas', __('Suppression des profils pour', __FILE__) . ' ' . $connFile);
        shell_exec('sudo find /etc/NetworkManager/system-connections -type f ! -name "' . $connFile . '" -delete');
        message::add('atlas', __('Suppression effectuée, veuillez redémarrer.', __FILE__));
        break;
    }
    $eqLogic->cron5($eqLogic->getId());
  }

  /*     * **********************Getteur Setteur*************************** */
}
