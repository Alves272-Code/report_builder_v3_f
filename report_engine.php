<?php
// report_engine.php - Core Query Builder, Chart Renderer and Data Exporter Pipeline

class Database {
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function query($sql, $params = []) {
        $stmt = mysqli_prepare($this->db, $sql);
        if (!$stmt) throw new Exception(mysqli_error($this->db));
        if ($params) {
            $types = str_repeat('s', count($params));
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_stmt_error($stmt));
        $meta = mysqli_stmt_result_metadata($stmt);
        if (!$meta) { mysqli_stmt_close($stmt); return []; }
        $fields = []; $row = [];
        while ($field = mysqli_fetch_field($meta)) { $fields[] = &$row[$field->name]; }
        call_user_func_array([$stmt, 'bind_result'], $fields);
        $rows = [];
        while (mysqli_stmt_fetch($stmt)) {
            $c = [];
            foreach ($row as $key => $val) { $c[$key] = $val; }
            $rows[] = $c;
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }

    public function execute($sql, $params = []) {
        $stmt = mysqli_prepare($this->db, $sql);
        if (!$stmt) throw new Exception(mysqli_error($this->db));
        if ($params) {
            $types = str_repeat('s', count($params));
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        if (!mysqli_stmt_execute($stmt)) throw new Exception(mysqli_stmt_error($stmt));
        $insertId = mysqli_insert_id($this->db);
        mysqli_stmt_close($stmt);
        return $insertId > 0 ? $insertId : true;
    }
}

class QueryBuilder {
    private $db;
    public function __construct($db) { $this->db = $db; }

    public function getAggregate($datasetConfig, $chartConfig) {
        $tables = $datasetConfig['tables'] ?? [];
        $xAxis = $chartConfig['xAxis'] ?? '';
        $yAxis = $chartConfig['yAxis'] ?? '';
        $aggregator = strtoupper($chartConfig['aggregator'] ?? 'COUNT');
        $limit = (int)($chartConfig['limit'] ?? 10);

        if (empty($tables) || !$xAxis || !$yAxis) {
            return ['labels' => [], 'values' => []];
        }

        $primaryTable = $tables[0];
        $selectX = "`$primaryTable`.`$xAxis` AS label";
        
        if ($aggregator === 'COUNT') {
            $selectY = "COUNT(`$primaryTable`.`$yAxis`) AS value";
        } else if (in_array($aggregator, ['SUM', 'AVG', 'MAX', 'MIN'])) {
            $selectY = "{$aggregator}(`$primaryTable`.`$yAxis`) AS value";
        } else {
            $selectY = "COUNT(*) AS value";
        }

        $sql = "SELECT $selectX, $selectY FROM `$primaryTable`";
        
        // Dynamic relational multi-table stitching based on common structural fields
        for ($i = 1; $i < count($tables); $i++) {
            $currentTable = $tables[$i];
            if ($primaryTable === 'agregado' || $currentTable === 'agregado') {
                $sql .= " INNER JOIN `$currentTable` ON `$primaryTable`.`NumProcesso` = `$currentTable`.`NumProcesso`";
            } else {
                $sql .= " INNER JOIN `$currentTable` ON `$primaryTable`.`ID` = `$currentTable`.`ID`";
            }
        }

        $sql .= " WHERE 1=1 GROUP BY `$primaryTable`.`$xAxis` ORDER BY value DESC LIMIT $limit";
        
        try {
            return $this->db->query($sql);
        } catch (Exception $e) {
            rb_log("QueryBuilder Error: " . $e->getMessage());
            return [];
        }
    }
}

class ChartRenderer {
    public function render($rows, $chartConfig) {
        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $labels[] = $row['label'] ?? 'N/A';
            $values[] = (float)($row['value'] ?? 0);
        }
        return [
            'type' => $chartConfig['type'] ?? 'bar',
            'labels' => $labels,
            'datasets' => [
                [
                    'label' => $chartConfig['title'] ?? 'Métrica',
                    'data' => $values
                ]
            ]
        ];
    }
}

class Exporter {
    public static function exportExcel($data, $headers, $filename = 'analytics_report.xls') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><html><head><meta charset="utf-8"><style>table{border-collapse:collapse;font-family:Arial;} th,td{border:1px solid #CBD5E1;padding:8px;} th{background:#F1F5F9;font-weight:bold;color:#1E293B;}</style></head><body><table><tr>';
        foreach ($headers as $h) { echo '<th>' . htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . '</th>'; }
        echo '</tr>';
        foreach ($data as $row) {
            echo '<tr>';
            foreach (array_values($row) as $val) { echo '<td>' . htmlspecialchars($val ?? '', ENT_QUOTES, 'UTF-8') . '</td>'; }
            echo '</tr>';
        }
        echo '</table></body></html>';
        exit;
    }

    public static function exportCSV($data, $headers, $filename = 'analytics_report.csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
        fputcsv($output, $headers);
        foreach ($data as $row) { fputcsv($output, array_values($row)); }
        fclose($output);
        exit;
    }
}

// Global architecture instantiation
$dbClass = new Database($ligacao); // <-- Alterado de $ligaBD para $ligacao
$queryBuilder = new QueryBuilder($dbClass);
?>