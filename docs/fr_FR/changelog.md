# Changelog Atlas

# Changelog plugin Atlas

>**IMPORTANT**
>
>Pour rappel s'il n'y a pas d'information sur la mise à jour, c'est que celle-ci concerne uniquement de la mise à jour de documentation, de traduction ou de texte.

# 17/12/2026

- WiFi : le réseau enregistré reste sélectionné même s'il n'est pas détecté lors du scan (mention « Non détecté lors du scan ») au lieu d'être remplacé par le premier réseau de la liste, ce qui pouvait connecter la box au mauvais réseau à la sauvegarde.
- Ajout d'une option **Tentatives de reconnexion** sur l'équipement WiFi : nombre de tentatives de reconnexion automatique au réseau (vide = 4 par défaut, 0 = illimité) ([#10](https://github.com/jeedom/plugin-atlas/issues/10))

# 16/12/2026

- Retrait de la gestion des correctifs automatiques Debian du plugin. Le réglage et les alertes passent dans le Core Jeedom, onglet OS/DB.
- **Après la mise à jour**, si le hotspot est coché et le WiFi désactivé, le hotspot s’arrête au prochain contrôle. Activez les deux options pour le conserver.
- Arrêt de toutes les instances du hotspot sur wlan0 avant une relance.
- Application des réglages WiFi en arrière-plan après sauvegarde ou activation par API.
- Affichage de la clé avec le bouton œil. L’API activeHotSpot renvoie le SSID et la clé si elle vient d’être générée.
- Correction des actions AJAX de connexion et de déconnexion WiFi sous PHP 8.
- Compatibilité avec les images Atlas sans prise en charge de nftables ou du module xt_comment.
- Détection de l’interface Ethernet eth0 ou end0 pour l’état du réseau, l’adresse IP et l’adresse MAC.
- Génération d’une clé aléatoire si elle est vide et transmission de la clé du hotspot sans l’afficher dans la ligne de commande.
- Ajout du journal atlas_hotspot pour diagnostiquer les échecs de démarrage et d’arrêt.

# 11/12/2026

- Hotspot : vérification de l'adresse IP du hotspot (adresse privée, hors plage distribuée aux appareils).
- Hotspot : correction de l'arrêt du hotspot lorsqu'il est désactivé.
- Récupération des informations de l'image Atlas via la nouvelle API du Market lorsque le core la fournit

# 24/11/2026

- Hotspot : adresse IP du réseau fixe et configurable (le réseau ne change plus à chaque démarrage).
- Hotspot : ajout des réservations DHCP (adresse IP fixe par adresse MAC).
- Hotspot : le hotspot n'est plus redémarré toutes les 5 minutes, uniquement s'il est arrêté ou si sa configuration change.
- Hotspot : correction de la prise en compte des noms de réseau et clés contenant des espaces ou des caractères spéciaux.

# 04/04/2026

- Correction d'un bug qui pouvait se produire lors de la vérification de la connexion wifi

# 08/03/2024

- Désactivation des dépôts armbian obsolètes.

# 13/04/2022

- Orthographe et traductions

# 13/04/2021

- Dhcp sur Hotspot Wifi.

# 06/10/2021

- Ajout du Hotspot wifi (Beta);
- Correction d'un bug sur la sécurité ETH.

# 04/10/2021

- Sécurité pour les soucis liés à l'ethernet qui ne prend pas d'ip (modification en base 100M/TX).

# 30/09/2021

- Ajout création clé USB de restauration.

# 16/09/2021

- Ajout du Wifi.
- Suppression des dépendances.

# 24/08/2021

- Debut du plugin
