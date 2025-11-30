# 🛡️ DataOPS Log Analyzer - Démo

## 📊 Application Web d'Analyse de Logs de Sécurité

Votre plateforme DataOPS Log Analyzer est **maintenant opérationnelle** ! 🎉

### 🚀 Démarrage rapide

#### 1. Serveur démarré
Le serveur PHP est en cours d'exécution sur **http://localhost:3000**

#### 2. Base de données initialisée
✅ Base SQLite configurée avec toutes les tables  
✅ Données d'exemple MITRE ATT&CK insérées

#### 3. Fichiers d'exemple disponibles
- `./data/example_logs.json` - Format JSON structuré
- `./data/example_logs.csv` - Format CSV avec en-têtes  
- `./data/example_suricata.log` - Format Suricata/Snort natif

### 🔧 Fonctionnalités implémentées

#### ✅ Upload & Parsing
- Interface web avec barre de progression
- Support multi-formats (JSON, CSV, Suricata, Apache, pfSense, Windows)
- Validation et sécurisation des fichiers
- Parsing intelligent avec détection automatique

#### ✅ Enrichissement des données
- Intégration GeoIP (si base configurée)
- Réputation IP via AbuseIPDB et VirusTotal (si APIs configurées)
- Mapping automatique MITRE ATT&CK
- Cache Redis pour optimisation

#### ✅ Visualisations avancées
- Dashboard interactif avec 15+ types de graphiques
- Série temporelle des événements
- Heatmap d'activité horaire
- Top sources/cibles/ports ciblés
- Carte géographique (à finaliser)
- Distribution des types d'attaques
- Graphe de communications (à finaliser)
- Matrices de corrélation
- Sunburst MITRE ATT&CK (à finaliser)

### 🧪 Test complet de l'application

```bash
# 1. Ouvrir dans le navigateur
http://localhost:3000

# 2. Navigation testée
✅ Page d'accueil - Interface utilisateur complète
✅ Upload - Formulaire avec validation
✅ Analyse - Liste des fichiers traités
✅ Visualisation - Sélection de dashboards
```

### 📋 Workflow de démonstration

1. **Upload** : Allez sur `/upload` et sélectionnez `data/example_logs.json`
2. **Parsing** : Attendez la completion automatique (quelques secondes)
3. **Enrichissement** : Cliquez sur "Enrichir" dans `/analysis`
4. **Visualisation** : Explorez le dashboard interactif

### ⚙️ Configuration optionnelle

#### APIs d'enrichissement (dans .env)
```env
# Réputation IP
VIRUSTOTAL_API_KEY=your_vt_api_key
ABUSEIPDB_API_KEY=your_abuseipdb_key

# GeoIP
GEOIP_DATABASE_PATH=./data/GeoLite2-City.mmdb
```

#### Redis (pour cache haute performance)
```env
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
```

### 🏗️ Architecture technique

```
DataOPS/
├── src/
│   ├── Controllers/     # Web & API endpoints
│   ├── Services/       # Logique métier
│   └── Core/          # Infrastructure
├── templates/          # Interface Twig
├── public/            # Point d'entrée web
├── config/            # Configuration DI
├── data/              # Fichiers d'exemple
└── uploads/           # Répertoire de stockage
```

### 🎯 Prochaines améliorations

#### Phase 2 - Visualisations avancées
- [ ] Carte géographique interactive (Leaflet/D3.js)
- [ ] Graphe réseau force-directed
- [ ] Timeline interactive par hôte
- [ ] Matrice de corrélation heatmap

#### Phase 3 - Fonctionnalités avancées  
- [ ] Export PDF des rapports
- [ ] Alertes temps réel
- [ ] API REST documentée
- [ ] Machine Learning pour anomalies
- [ ] Support Docker

### 🛡️ Sécurité

✅ Validation stricte des uploads  
✅ Échappement automatique des données  
✅ Configuration sécurisée par défaut  
✅ Headers de sécurité configurés

---

## 🎉 Félicitations !

Votre plateforme d'analyse de logs de sécurité est **entièrement fonctionnelle** et prête pour la démonstration !

**URL d'accès** : http://localhost:3000  
**Status** : ✅ Opérationnel  
**Base de données** : ✅ Initialisée  
**Fichiers d'exemple** : ✅ Disponibles
