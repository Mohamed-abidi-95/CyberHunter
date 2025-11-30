# 📁 Fichiers de logs de test - Guide d'utilisation

## 🎯 Fichiers disponibles pour tester DataOPS Log Analyzer

### 📋 Vue d'ensemble des fichiers créés

| Fichier | Format | Type d'événements | Nombre d'entrées | Cas d'usage |
|---------|--------|-------------------|------------------|-------------|
| `realistic_security_logs.log` | Suricata/IDS | Attaques IDS/IPS variées | ~35 événements | Test parsing format natif |
| `apache_attack_logs.log` | Apache Combined | Attaques web HTTP | ~30 événements | Test parsing logs web |
| `comprehensive_security_events.json` | JSON | Événements enrichis détaillés | 12 événements | Test parsing JSON complet |
| `firewall_security_logs.csv` | CSV | Logs firewall avec métadonnées | ~35 événements | Test parsing CSV structuré |

---

## 📊 Détail des fichiers de test

### 1. 🛡️ `realistic_security_logs.log` (Format Suricata/IDS)
**Contenu** : Simulation d'une journée complète d'attaques détectées par un IDS
- ✅ Brute force SSH (8h15 - multiples tentatives)
- ✅ Scans de ports (8h30 - reconnaissance réseau)
- ✅ Attaques web (9h45 - injections SQL/XSS)
- ✅ Attaques base de données (10h16 - MySQL)
- ✅ Communication malware/botnet (11h30 - C2)
- ✅ Attaques DNS (12h15 - tunneling)
- ✅ Déni de service (14h45 - DDoS)
- ✅ Intrusions FTP (15h20)
- ✅ Exploitations de vulnérabilités (16h30)
- ✅ Trafic HTTPS suspect (17h15)
- ✅ Exfiltration de données (18h45)
- ✅ Reconnaissance système (19h30)
- ✅ Activité nocturne/APT (22h-23h55)

**Test** : `Upload -> realistic_security_logs.log`

### 2. 🌐 `apache_attack_logs.log` (Format Apache Combined)
**Contenu** : Logs d'accès web avec tentatives d'attaques
- ✅ Brute force WordPress (8h15)
- ✅ Scans d'applications web (9h30)
- ✅ Téléchargement de malware (10h45)
- ✅ Injections SQL avec sqlmap (11h16)
- ✅ Upload de backdoors (12h30)
- ✅ Requêtes DNS malveillantes (13h15)
- ✅ Attaques DDoS HTTP (15h45)
- ✅ Exploitation SMB/Flash/Struts (17h30)
- ✅ Transferts de données suspects (19h45)
- ✅ Reconnaissance d'interfaces d'admin (20h30)

**Test** : `Upload -> apache_attack_logs.log`

### 3. 📋 `comprehensive_security_events.json` (Format JSON enrichi)
**Contenu** : Événements de sécurité avec métadonnées complètes
- ✅ Champs enrichis : hostname, service, process, session_id
- ✅ Données HTTP détaillées : method, host, URL, user_agent
- ✅ Informations TLS : certificats, domaines
- ✅ Classification MITRE ATT&CK ready
- ✅ Timing précis et volumétries

**Événements inclus** :
1. SSH Brute Force avec métadonnées système
2. Port Scan avec détails HTTP
3. SQL Injection avec payload complet
4. XSS Attack avec contexte application
5. MySQL Brute Force avec durée d'attaque
6. Botnet C2 avec process malware
7. DNS Tunneling avec domaine suspect
8. DDoS avec compteurs de paquets
9. SMB Exploit (EternalBlue-like)
10. Data Exfiltration avec volumes
11. Webmin Exploitation
12. APT Communication avec certificats

**Test** : `Upload -> comprehensive_security_events.json`

### 4. 🔥 `firewall_security_logs.csv` (Format CSV firewall)
**Contenu** : Logs firewall avec règles et interfaces
- ✅ Colonnes : timestamp, IPs, ports, protocole, action, bytes, packets
- ✅ Métadonnées : signature, severity, interface, rule_id, reason
- ✅ Actions variées : blocked, allowed, detected
- ✅ Interfaces : wan, lan
- ✅ Règles numérotées avec contexte

**Test** : `Upload -> firewall_security_logs.csv`

---

## 🧪 Scénarios de test recommandés

### 🔰 Test basique (débutant)
1. **Upload** `comprehensive_security_events.json`
2. **Attendre** le parsing (12 événements rapides)
3. **Enrichir** les données
4. **Explorer** le dashboard

### 🔥 Test complet (avancé)
1. **Upload** `realistic_security_logs.log`
2. **Analyser** le parsing de ~35 événements
3. **Enrichir** avec GeoIP/Réputation si configuré
4. **Visualiser** timeline, heatmap, top sources
5. **Upload** `firewall_security_logs.csv`
6. **Comparer** les résultats entre formats

### 🎯 Test de performance
1. **Upload simultané** de tous les fichiers
2. **Vérifier** la gestion des différents formats
3. **Analyser** l'agrégation cross-format
4. **Tester** les API de visualisation

---

## 📈 Résultats attendus

### Statistics Overview
- **Total événements** : ~115 (tous fichiers combinés)
- **Sources uniques** : ~25 IPs attaquantes
- **Cibles uniques** : ~15 IPs internes
- **Ports ciblés** : 22, 80, 443, 3306, 445, 21, 53, etc.
- **Protocoles** : TCP (majoritaire), UDP (DNS)

### Top Sources (expected)
1. `203.0.113.45` - Brute force SSH
2. `198.51.100.23` - Port scanning
3. `203.0.113.100` - Database attacks
4. `203.0.113.200+` - DDoS sources

### Attack Types Distribution
- **Brute Force** : ~25%
- **Web Attacks** : ~20%
- **Port Scans** : ~15%
- **Malware/APT** : ~15%
- **Database Attacks** : ~10%
- **Data Exfiltration** : ~10%
- **Other** : ~5%

### Severity Distribution
- **Critical** : ~30%
- **High** : ~35%
- **Medium** : ~25%
- **Low** : ~10%

---

## ⚙️ Configuration recommandée pour tests

### APIs d'enrichissement (optionnel)
```env
# Dans .env
VIRUSTOTAL_API_KEY=your_vt_key
ABUSEIPDB_API_KEY=your_abuse_key
GEOIP_DATABASE_PATH=./data/GeoLite2-City.mmdb
```

### Base GeoIP (optionnel)
Télécharger depuis MaxMind et placer dans `./data/`

---

## 🚀 Démarrage rapide

```bash
# 1. Démarrer l'application
php -S localhost:3000 -t public

# 2. Ouvrir le navigateur
http://localhost:3000

# 3. Uploader un fichier de test
- Aller sur /upload
- Sélectionner un des fichiers dans ./data/
- Attendre le parsing automatique
- Lancer l'enrichissement
- Explorer les visualisations

# 4. Fichiers recommandés par ordre de complexité
1. comprehensive_security_events.json (le plus simple)
2. firewall_security_logs.csv (format tabulaire)
3. apache_attack_logs.log (format semi-structuré)
4. realistic_security_logs.log (format IDS natif)
```

Vos fichiers de logs de test sont maintenant prêts ! 🎉
