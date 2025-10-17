<?php
// Page pour visualiser tous les messages de contact reçus
$messages_dir = __DIR__ . '/messages_backup/';

// Créer le dossier s'il n'existe pas
if (!is_dir($messages_dir)) {
    mkdir($messages_dir, 0755, true);
}

// Récupérer tous les fichiers HTML
$files = glob($messages_dir . '*.html');
rsort($files); // Plus récents en premier

// Statistiques
$total_messages = count($files);
$today_messages = 0;
$this_week_messages = 0;

foreach ($files as $file) {
    $file_time = filemtime($file);
    if (date('Y-m-d', $file_time) === date('Y-m-d')) {
        $today_messages++;
    }
    if ($file_time > strtotime('-7 days')) {
        $this_week_messages++;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages de Contact - I2SN</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            margin-bottom: 30px;
            text-align: center;
        }
        .header h1 {
            color: #667eea;
            font-size: 32px;
            margin-bottom: 10px;
        }
        .header p {
            color: #666;
            font-size: 16px;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-number {
            font-size: 42px;
            font-weight: bold;
            color: #43e97b;
            margin-bottom: 5px;
        }
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        .stat-icon {
            font-size: 30px;
            margin-bottom: 10px;
            color: #667eea;
        }
        .messages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        .message-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s;
            cursor: pointer;
        }
        .message-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .message-header {
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .message-name {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        .message-date {
            font-size: 12px;
            color: #999;
        }
        .message-subject {
            font-size: 16px;
            color: #667eea;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .message-preview {
            color: #666;
            font-size: 14px;
            line-height: 1.6;
            max-height: 60px;
            overflow: hidden;
            margin-bottom: 15px;
        }
        .message-footer {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 8px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: scale(1.05);
        }
        .btn-secondary {
            background: #f0f0f0;
            color: #666;
        }
        .btn-secondary:hover {
            background: #e0e0e0;
        }
        .empty-state {
            background: white;
            padding: 60px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .empty-state i {
            font-size: 80px;
            color: #e0e0e0;
            margin-bottom: 20px;
        }
        .empty-state h2 {
            color: #999;
            font-size: 24px;
            margin-bottom: 10px;
        }
        .empty-state p {
            color: #999;
        }
        @media (max-width: 768px) {
            .messages-grid {
                grid-template-columns: 1fr;
            }
            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-envelope-open-text"></i> Messages de Contact</h1>
            <p>Tous les messages reçus via le formulaire de contact I2SN</p>
        </div>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-inbox"></i></div>
                <div class="stat-number"><?php echo $total_messages; ?></div>
                <div class="stat-label">Messages Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
                <div class="stat-number"><?php echo $today_messages; ?></div>
                <div class="stat-label">Aujourd'hui</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar-week"></i></div>
                <div class="stat-number"><?php echo $this_week_messages; ?></div>
                <div class="stat-label">Cette Semaine</div>
            </div>
        </div>

        <?php if (empty($files)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h2>Aucun message pour le moment</h2>
                <p>Les messages de contact apparaîtront ici dès réception.</p>
            </div>
        <?php else: ?>
            <div class="messages-grid">
                <?php foreach ($files as $file): 
                    $filename = basename($file);
                    $parts = explode('_', $filename);
                    $date_part = $parts[0] ?? '';
                    $time_part = $parts[1] ?? '';
                    $name_part = str_replace(['.html', '_'], [' ', ' '], implode('_', array_slice($parts, 2)));
                    
                    $date_formatted = date('d/m/Y', filemtime($file));
                    $time_formatted = date('H:i', filemtime($file));
                ?>
                    <div class="message-card" onclick="window.open('messages_backup/<?php echo $filename; ?>', '_blank')">
                        <div class="message-header">
                            <div class="message-name"><?php echo htmlspecialchars($name_part); ?></div>
                            <div class="message-date">
                                <i class="fas fa-clock"></i> <?php echo $date_formatted; ?> à <?php echo $time_formatted; ?>
                            </div>
                        </div>
                        <div class="message-footer">
                            <a href="messages_backup/<?php echo $filename; ?>" target="_blank" class="btn btn-primary" onclick="event.stopPropagation()">
                                <i class="fas fa-eye"></i> Voir
                            </a>
                            <button class="btn btn-secondary" onclick="event.stopPropagation(); if(confirm('Supprimer ce message?')) { deleteMessage('<?php echo $filename; ?>'); }">
                                <i class="fas fa-trash"></i> Supprimer
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function deleteMessage(filename) {
            // Vous pouvez implémenter la suppression ici
            alert('Fonctionnalité de suppression à implémenter');
        }
    </script>
</body>
</html>
