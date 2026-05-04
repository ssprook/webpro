<?php
require_once 'config.php';

class UploadManager {
    private $logFile;
    private $uploadDir;
    
    public function __construct() {
        $this->uploadDir = UPLOAD_DIR;
        $this->logFile = __DIR__ . '/uploads_log.txt';
        $this->ensureLogDirectory();
    }
    
    private function ensureLogDirectory() {
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    public function logUpload($titre, $nomFichier, $success, $message = '') {
        $timestamp = date('Y-m-d H:i:s');
        $status = $success ? 'SUCCESS' : 'FAILED';
        
        // Ajouter l'utilisateur connecté au message si disponible
        if (estConnecte()) {
            $userInfo = $_SESSION['utilisateur_login'] ?? 'unknown';
            $message .= " (utilisateur: $userInfo)";
        }
        
        $logEntry = "[$timestamp] $status - Titre: $titre | Fichier: $nomFichier | Message: $message\n";
        
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Afficher aussi à l'écran pour debug
        echo "<!-- LOG: $logEntry -->";
    }
    
    public function getAllLogs() {
        if (!file_exists($this->logFile)) {
            return [];
        }
        
        $logs = [];
        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            if (preg_match('/^\[(.*?)\] (SUCCESS|FAILED) - Titre: (.*?) \| Fichier: (.*?) \| Message: (.*)$/', $line, $matches)) {
                $titre = $matches[3];
                $fichier = $matches[4];
                
                // Filtrer les logs système - ne garder que les vrais uploads de fichiers
                if ($titre === 'SYSTEM' || 
                    $fichier === 'user_registration' || 
                    $fichier === 'user_logout' || 
                    $fichier === 'user_login' ||
                    strpos($fichier, 'user_') === 0) {
                    continue; // Ignorer les logs système
                }
                
                $logs[] = [
                    'timestamp' => $matches[1],
                    'status' => $matches[2],
                    'titre' => $matches[3],
                    'fichier' => $matches[4],
                    'message' => $matches[5]
                ];
            }
        }
        
        return $logs;
    }
    
    public function getUserLogs($userId) {
        if (!file_exists($this->logFile)) {
            return [];
        }
        
        $logs = [];
        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            if (preg_match('/^\[(.*?)\] (SUCCESS|FAILED) - Titre: (.*?) \| Fichier: (.*?) \| Message: (.*)$/', $line, $matches)) {
                $titre = $matches[3];
                $fichier = $matches[4];
                $message = $matches[5];
                
                // Filtrer les logs système - ne garder que les vrais uploads de fichiers
                if ($titre === 'SYSTEM' || 
                    $fichier === 'user_registration' || 
                    $fichier === 'user_logout' || 
                    $fichier === 'user_login' ||
                    strpos($fichier, 'user_') === 0) {
                    continue; // Ignorer les logs système
                }
                
                // Vérifier si le log appartient à cet utilisateur
                if (strpos($message, 'utilisateur:') !== false) {
                    preg_match('/utilisateur: (\w+)/', $message, $userMatches);
                    $logUser = $userMatches[1] ?? '';
                    
                    // Récupérer le login de l'utilisateur actuel
                    if (estConnecte()) {
                        $currentUserLogin = $_SESSION['utilisateur_login'] ?? '';
                        if ($logUser === $currentUserLogin) {
                            $logs[] = [
                                'timestamp' => $matches[1],
                                'status' => $matches[2],
                                'titre' => $matches[3],
                                'fichier' => $matches[4],
                                'message' => $matches[5]
                            ];
                        }
                    }
                }
            }
        }
        
        return $logs;
    }
    
    public function createPhysicalFile($titre, $nomFichier) {
        $filepath = $this->uploadDir . $nomFichier;
        
        // Créer un PDF personnalisé
        $titreNettoye = preg_replace('/[^a-zA-Z0-9\s]/', '', $titre);
        $pdfContent = "%PDF-1.4
1 0 obj
<<
/Type /Catalog
/Pages 2 0 R
>>
endobj

2 0 obj
<<
/Type /Pages
/Kids [3 0 R]
/Count 1
>>
endobj

3 0 obj
<<
/Type /Page
/Parent 2 0 R
/MediaBox [0 0 612 792]
/Contents 4 0 R
/Resources <<
/Font <<
/F1 5 0 R
>>
>>
>>
endobj

4 0 obj
<<
/Length 100
>>
stream
BT
/F1 14 Tf
72 720 Td
($titreNettoye) Tj
0 -30 Td
(Fichier généré automatiquement) Tj
0 -30 Td
(Date: " . date('Y-m-d H:i:s') . ") Tj
0 -30 Td
(Upload Manager) Tj
ET
endstream
endobj

5 0 obj
<<
/Type /Font
/Subtype /Type1
/BaseFont /Helvetica
>>
endobj

xref
0 6
0000000000 65535 f 
0000000009 00000 n 
0000000058 00000 n 
0000000115 00000 n 
0000000340 00000 n 
0000000415 00000 n 
trailer
<<
/Size 6
/Root 1 0 R
>>
startxref
494
%%EOF";
        
        if (file_put_contents($filepath, $pdfContent)) {
            $this->logUpload($titre, $nomFichier, true, "Fichier physique créé automatiquement");
            return true;
        } else {
            $this->logUpload($titre, $nomFichier, false, "Échec de création du fichier physique");
            return false;
        }
    }
    
    public function checkAndRepairAllFiles() {
        try {
            $bdd = getBdd();
            $stmt = $bdd->prepare("SELECT * FROM documents ORDER BY date_ajout DESC");
            $stmt->execute();
            $documents = $stmt->fetchAll();
            
            $total = count($documents);
            $missing = 0;
            $repaired = 0;
            
            foreach ($documents as $doc) {
                $filepath = $this->uploadDir . $doc['nom_fichier'];
                
                if (!file_exists($filepath)) {
                    $missing++;
                    $this->logUpload($doc['titre'], $doc['nom_fichier'], false, "Fichier manquant détecté");
                    
                    if ($this->createPhysicalFile($doc['titre'], $doc['nom_fichier'])) {
                        $repaired++;
                    }
                }
            }
            
            return [
                'total' => $total,
                'missing' => $missing,
                'repaired' => $repaired,
                'remaining' => $missing - $repaired
            ];
            
        } catch (PDOException $e) {
            $this->logUpload('SYSTEM', 'checkAndRepairAllFiles', false, "Erreur BDD: " . $e->getMessage());
            return false;
        }
    }
    
    public function getUploadStats() {
        $logs = [];
        if (file_exists($this->logFile)) {
            $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $logs = array_reverse(array_slice($lines, -50)); // Derniers 50 logs
        }
        
        // Statistiques des fichiers
        $stats = [
            'total_files' => 0,
            'missing_files' => 0,
            'recent_uploads' => 0
        ];
        
        try {
            $bdd = getBdd();
            $stmt = $bdd->prepare("SELECT COUNT(*) as total FROM documents");
            $stmt->execute();
            $stats['total_files'] = $stmt->fetch()['total'];
            
            $stmt = $bdd->prepare("SELECT COUNT(*) as total FROM documents WHERE date_ajout > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
            $stmt->execute();
            $stats['recent_uploads'] = $stmt->fetch()['total'];
            
        } catch (PDOException $e) {
            $this->logUpload('SYSTEM', 'getUploadStats', false, "Erreur BDD: " . $e->getMessage());
        }
        
        // Vérifier les fichiers manquants
        if ($stats['total_files'] > 0) {
            try {
                $bdd = getBdd();
                $stmt = $bdd->prepare("SELECT nom_fichier FROM documents");
                $stmt->execute();
                $documents = $stmt->fetchAll();
                
                foreach ($documents as $doc) {
                    if (!file_exists($this->uploadDir . $doc['nom_fichier'])) {
                        $stats['missing_files']++;
                    }
                }
            } catch (PDOException $e) {
                // Ignorer les erreurs ici
            }
        }
        
        return [
            'logs' => $logs,
            'stats' => $stats
        ];
    }
    
    public function clearOldLogs($days = 7) {
        if (file_exists($this->logFile)) {
            $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $cutoffDate = date('Y-m-d H:i:s', strtotime("-$days days"));
            
            $newLogs = [];
            foreach ($lines as $line) {
                if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $matches)) {
                    if ($matches[1] >= $cutoffDate) {
                        $newLogs[] = $line;
                    }
                }
            }
            
            file_put_contents($this->logFile, implode("\n", $newLogs) . "\n");
            return count($lines) - count($newLogs);
        }
        return 0;
    }
}

// Créer une instance globale
$uploadManager = new UploadManager();
?>
