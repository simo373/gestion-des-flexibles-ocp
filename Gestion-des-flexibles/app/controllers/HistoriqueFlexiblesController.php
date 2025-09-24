<?php
require_once __DIR__ . '/../../core/Database.php';

class HistoriqueFlexiblesController
{
    public function index()
    {
        // Pagination
        $perPage = 20;
        $page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
        $offset = ($page - 1) * $perPage;
        
        // Recherche et filtres
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $mois = isset($_GET['mois']) ? $_GET['mois'] : '';

        try {
            $db = (new \Database())->getConnection();
            
            // Construction de la requête avec recherche et filtres
            $where = [];
            $params = [];

            if ($search !== '') {
                $where[] = "(designation LIKE ? OR engin LIKE ? OR observations LIKE ?)";
                $search_param = '%' . $search . '%';
                $params[] = $search_param;
                $params[] = $search_param;
                $params[] = $search_param;
            }

            if ($mois !== '') {
                $where[] = "DATE_FORMAT(date_demande, '%Y-%m') = ?";
                $params[] = $mois;
            }

            $where_clause = '';
            if (!empty($where)) {
                $where_clause = 'WHERE ' . implode(' AND ', $where);
            }
            
            // Compter le nombre total d'enregistrements pour la pagination
            $count_sql = "SELECT COUNT(*) FROM demandes_flexibles $where_clause";
            $count_stmt = $db->prepare($count_sql);
            $count_stmt->execute($params);
            $total = $count_stmt->fetchColumn();
            $totalPages = ceil($total / $perPage);
            
            // Récupérer les données avec pagination
            $sql = "SELECT * FROM demandes_flexibles $where_clause ORDER BY date_demande DESC LIMIT ? OFFSET ?";
            $stmt = $db->prepare($sql);
            
            // Bind des paramètres de filtres
            foreach ($params as $index => $value) {
                $stmt->bindValue($index + 1, $value, PDO::PARAM_STR);
            }
            
            // Bind des paramètres de pagination
            $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
            $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
            
            $stmt->execute();
            $demandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $total_demandes = $total;
            
            require __DIR__ . '/../views/historique-flexibles.php';
        } catch (Exception $e) {
            error_log("Erreur historique flexibles: " . $e->getMessage());
            $demandes = [];
            $total_demandes = 0;
            $totalPages = 0;
            require __DIR__ . '/../views/historique-flexibles.php';
        }
    }
}
