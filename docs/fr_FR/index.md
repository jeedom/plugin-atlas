# Plugin Atlas

Le plugin Atlas est un outil essentiel pour gérer votre box Jeedom Atlas. Il vous permet de configurer le WiFi, créer un point d'accès (Hotspot) et surtout, de **restaurer complètement votre système** en cas de problème.

---

## Mises à jour de sécurité

Sur l’image Atlas native Debian 12, le plugin active les correctifs de sécurité Debian lors de l’installation de ses dépendances. Si vous avez désactivé l’installation automatique des dépendances, relancez-les depuis la configuration du plugin.

Debian vérifie et installe chaque jour les correctifs du dépôt de sécurité. Le noyau spécifique de l’Atlas et les dépôts tiers sont exclus. Certains services peuvent redémarrer pendant l’opération. La box ne redémarre pas automatiquement.

La **configuration du plugin** affiche l’état de l’automatisation et la date du dernier passage réussi, même si aucun correctif n’était nécessaire. Le compteur additionne les paquets installés ou mis à jour par `unattended-upgrade` le jour de ce passage, jusqu’à l’heure indiquée. Il exclut les installations manuelles par APT. Si l’historique est inaccessible ou qu’aucun passage n’est enregistré, le compteur indique **Indisponible**.

Le plugin contrôle chaque heure la dernière actualisation des dépôts et le dernier passage réussi. Sans succès pendant **7 jours** pour l’une de ces tâches, un message apparaît dans Jeedom. La configuration indique quelle tâche est en retard. Une vérification réussie sans paquet à installer suffit.

Si Debian demande un redémarrage ou si `needrestart` détecte des bibliothèques obsolètes encore utilisées, un autre message vous invite à **redémarrer la box complète**. Choisissez un moment où vos automatismes peuvent être interrompus. Le contrôle ne relance aucun service. Chaque message disparaît au prochain contrôle une fois le problème résolu.

Consultez le journal `atlas_packages` pour l’activation et `/var/log/unattended-upgrades/unattended-upgrades.log` pour les installations quotidiennes.

##  Restauration Système (Recovery Mode)

### Pourquoi utiliser la restauration système ?

La fonctionnalité de restauration système est **cruciale** pour votre box Atlas. Elle vous permet de :

- **Restaurer votre système** en cas de dysfonctionnement grave
- **Réinstaller Jeedom** à partir d'une image propre
- **Récupérer votre box** si elle ne démarre plus correctement
- **Créer une clé USB de restauration** pour une intervention d'urgence

### ⚠️ Important : Préparez votre backup

> **ATTENTION** : Avant toute restauration système, il est **IMPÉRATIF** de :
> 1. **Créer une sauvegarde complète** de votre Jeedom
> 2. **Télécharger cette sauvegarde en local** sur votre ordinateur
> 3. **Vérifier que la sauvegarde est complète** et accessible
>
> La restauration système **effacera toutes vos données** !

### Comment accéder au Recovery Mode ?

**Depuis Jeedom (Core 4.4.20 et supérieur) :**

La fonctionnalité de recovery est désormais **intégrée directement dans le core de Jeedom**, ce qui la rend plus stable et accessible.

📖 **Documentation officielle** : [https://doc.jeedom.com/fr_FR/installation/recovery](https://doc.jeedom.com/fr_FR/installation/recovery)

###  Deux modes de restauration disponibles

#### 1. Restauration sur mémoire interne (EMMC)

Cette option restaure directement votre système sur la mémoire interne de la box Atlas :

- **Durée moyenne** : environ 15 minutes
- **Procédure** : automatique, guidée par l'interface
- **Après restauration** : retirer la clé USB puis débrancher/rebrancher électriquement la box

#### 2. Création d'une clé USB de restauration

Cette option crée une clé USB bootable pour restaurer votre système :

- **Prérequis** : clé USB de 10 Go minimum (sera formatée)
- **Brancher** : sur le port USB noir du bas à droite de la box
- **Durée** : environ 15 minutes
- **Après création** : redémarrer la box avec la clé USB branchée

###  Étapes de restauration détaillées

1. **Préparation**
   - Téléchargez votre backup en local
   - Préparez une clé USB de 10 Go minimum (si nécessaire)
   - Assurez-vous d'avoir accès au réseau

2. **Lancement**
   - Accédez au mode Recovery depuis Jeedom
   - Choisissez votre méthode (EMMC ou USB)
   - Cliquez sur "LANCER"

3. **Processus automatique**
   - Téléchargement de l'image Jeedom (si nécessaire)
   - Vérification de l'image
   - Copie et installation (affichage de la progression)
   - Finalisation du système

4. **Finalisation**
   - Suivez les instructions à l'écran
   - Redémarrage automatique ou manuel selon le mode
   - Reconnexion à Jeedom
   - Restauration de votre backup

###  Astuces et recommandations

- **Sauvegardez régulièrement** : programmez des backups automatiques
- **Testez vos sauvegardes** : vérifiez qu'elles peuvent être restaurées
- **Gardez une clé USB de recovery** : pratique en cas d'urgence
- **Notez vos identifiants** : vous en aurez besoin après la restauration
- **Patience** : la restauration prend du temps, ne l'interrompez pas

---

##  Configuration WiFi

Le plugin Atlas vous permet de connecter facilement votre box Atlas à un réseau WiFi (avec ou sans mot de passe).

### Configuration

1. Allez dans **Plugins → Communication → Atlas**
2. Sélectionnez l'équipement **Wifi**
3. **Activez** l'équipement
4. Sélectionnez votre réseau WiFi (2.4 GHz ou 5 GHz)
5. Entrez le **mot de passe** (si nécessaire)
6. **Sauvegardez**

> **Note** : Pour le moment, le plugin prend en compte uniquement les accès avec DHCP.

---

##  Hotspot WiFi (BETA)

### Fonctionnalité

Le mode Hotspot vous permet de transformer votre box Atlas en **point d'accès WiFi**, créant ainsi un réseau sans fil auquel d'autres appareils peuvent se connecter.

> **Branchez la box en Ethernet avant d’activer le hotspot.** Le plugin utilise la même interface pour le WiFi client et le point d’accès. L’activation du hotspot coupe donc la connexion WiFi de la box à votre réseau. Si vous accédez à Jeedom par cette connexion, utilisez l’adresse IP Ethernet pour vous reconnecter.

### Caractéristiques

- **DNS fonctionnel** : résolution de noms de domaine
- **Partage du réseau** par routage IPv4 et traduction d’adresses (NAT)
- **Partage de connexion** : les clients peuvent accéder à Internet via la box

### Activation

1. Dans la partie **Wifi** du plugin, activez le WiFi puis cochez **Hotspot**.
2. Saisissez un nom de réseau de 1 à 32 octets et une clé de 8 à 63 octets. Un caractère accentué peut occuper plusieurs octets. Si les champs sont vides, le plugin propose un nom basé sur l’adresse MAC Ethernet et génère une clé aléatoire de 16 caractères.
3. **Sauvegardez**. Le hotspot démarre en arrière-plan. Après le rechargement de la page, cliquez sur l’icône en forme d’œil à côté de la clé pour l’afficher ou la masquer.

> ⚠️ **Attention** : Cette fonctionnalité est en version BETA. Des améliorations sont en cours.

### Activation par API

La méthode JSON-RPC `activeHotSpot` du plugin `atlas` active le WiFi et le hotspot. Les paramètres `ssidHotspot` et `mdpHotspot` sont facultatifs. Si vous les omettez, le plugin conserve les valeurs déjà configurées.

La réponse contient le champ `ssid` et le statut `accepted`. La configuration est enregistrée et le démarrage se poursuit en arrière-plan. Attendez que le réseau apparaisse avant de vous y connecter.

Le champ `password` est renvoyé uniquement si cet appel a généré une nouvelle clé. L’application d’installation doit la conserver. Pour retrouver une clé existante, utilisez le bouton œil dans la configuration du plugin. Les appels avec une clé API utilisateur nécessitent un profil administrateur.

### Adresse IP du hotspot

Le hotspot crée son propre réseau en `/24`. Le champ **Adresse IP du hotspot** définit l'adresse de la box sur ce réseau (par défaut `192.168.50.1`, le réseau est alors `192.168.50.0/24`).

- Les appareils qui se connectent reçoivent automatiquement une adresse entre `.10` et `.250`.
- Les adresses `.2` à `.9` et `.251` à `.254` ne sont jamais distribuées : vous pouvez les configurer manuellement sur vos équipements (IP fixe), avec comme passerelle et DNS l'adresse du hotspot.
- L'adresse doit être une adresse privée (`10.x.x.x`, `172.16.x.x` à `172.31.x.x` ou `192.168.x.x`) se terminant par `.1` à `.9` ou `.251` à `.254` (hors de la plage distribuée aux appareils). Sinon, elle est considérée comme invalide.
- Le réseau choisi ne doit pas être déjà utilisé par votre réseau local (Ethernet). Si c'est le cas, ou si l'adresse saisie est invalide, le plugin l'indique dans les logs et le hotspot démarre sur un réseau aléatoire : les adresses des appareils changent alors à chaque démarrage.

### Réservations DHCP

Le champ **Réservations DHCP** permet d'attribuer toujours la même adresse IP à un appareil (caméra, capteur...) sans toucher à sa configuration. Saisissez une réservation par ligne : adresse MAC, adresse IP et, en option, un nom.

```
AA:BB:CC:DD:EE:FF 192.168.50.20 Caméra
11-22-33-44-55-66;192.168.50.21
```

- L'adresse IP doit appartenir au réseau du hotspot et ne pas être l'adresse du hotspot.
- Une même adresse MAC ou IP ne peut apparaître qu'une fois.
- Les lignes invalides sont ignorées et signalées dans les logs du plugin.
- Les réservations ne sont appliquées que si l'adresse IP du hotspot est fixe (voir ci-dessus).

Après la sauvegarde, débranchez puis rebranchez l'appareil (ou redémarrez-le) pour qu'il récupère sa nouvelle adresse.

### Redémarrage du hotspot

Le plugin vérifie régulièrement l'état du hotspot. Il n'est redémarré que s'il est arrêté ou si sa configuration (nom, clé, adresse IP, réservations) a été modifiée : les appareils connectés ne sont pas déconnectés inutilement.

Pour revenir en mode client, décochez **Hotspot**, sélectionnez votre réseau WiFi et sauvegardez. Désactiver le WiFi arrête aussi le hotspot.

Si le réseau reste invisible ou si les clients ne reçoivent pas d’adresse IP, consultez le journal **atlas_hotspot** dans **Analyse → Logs**. Il contient les messages de démarrage et d’arrêt de `lnxrouter`, de `hostapd` et de `dnsmasq`.

---

##  Besoin d'aide ?

Une question ? Un problème ? N'hésitez pas à consulter la communauté :

 **[Community Jeedom](https://community.jeedom.com/)**

---

##  Ressources complémentaires

- [Documentation officielle du Recovery](https://doc.jeedom.com/fr_FR/installation/recovery)
- [Guide des sauvegardes Jeedom](https://doc.jeedom.com/fr_FR/core/4.4/backup)
- [Forum Community Jeedom](https://community.jeedom.com/)
