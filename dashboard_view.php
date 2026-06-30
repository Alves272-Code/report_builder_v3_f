<?php
// dashboard_view.php - Dynamic Public Execution Shared Dashboard Interface
require_once __DIR__ . '/config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) die('ID do Dashboard Inválido');

$dashboard = $dbClass->query("SELECT * FROM rb_dashboards WHERE id = ? AND status = 1", [$id]);
if (empty($dashboard)) die('Dashboard solicitado não existe ou foi arquivado.');
$dashboard = $dashboard[0];

$config = is_string($dashboard['config']) ? json_decode($dashboard['config'], true) : $dashboard['config'];
if (!$config) $config = [];

// Access enforcement logic
if (!$dashboard['is_public']) {
    $user = rb_current_user();
    if ($user === '' || $dashboard['created_by'] !== $user) {
        http_response_code(403);
        die('Acesso negado. Este painel requer autenticação de proprietário.');
    }
}

$chartsData = [];
$chartsList = $config['charts'] ?? [];
usort($chartsList, function($a, $b) { return ($a['order'] ?? 0) - ($b['order'] ?? 0); });

foreach ($chartsList as $item) {
    $chartId = $item['id'];
    $size = $item['size'] ?? 6;
    $chartRecord = $dbClass->query("SELECT * FROM rb_charts WHERE id = ? AND status = 1", [$chartId]);
    if (empty($chartRecord)) continue;
    $chart = $chartRecord[0];
    
    $chartConfig = json_decode($chart['config'], true) ?? [];
    $datasetConfig = ['tables' => $chartConfig['tables'] ?? []];
    
    $aggregate = $queryBuilder->getAggregate($datasetConfig, $chartConfig);
    $renderer = new ChartRenderer();
    $renderedPayload = $renderer->render($aggregate, $chartConfig);
    
    $chartsData[] = [
        'id' => $chartId,
        'title' => $chart['title'],
        'size' => $size,
        'data' => $renderedPayload
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($dashboard['name']) ?> | Hub Analytics Shared</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: { extend: { fontFamily: { sans: ['Inter', 'sans-serif'] } } }
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen p-8">
    <div class="max-w-7xl mx-auto">
        <header class="mb-8 border-b border-slate-200 pb-5">
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight"><?= htmlspecialchars($dashboard['name']) ?></h1>
            <?php if (!empty($dashboard['description'])): ?>
                <p class="text-sm text-slate-500 mt-1"><?= htmlspecialchars($dashboard['description']) ?></p>
            <?php endif; ?>
        </header>

        <div class="grid grid-cols-12 gap-6">
            <?php foreach ($chartsData as $chart): 
                $colSpan = $chart['size']; 
            ?>
                <div class="col-span-12 md:col-span-<?= $colSpan ?> bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
                    <h3 class="text-sm font-bold text-slate-700 mb-4 tracking-tight border-b border-slate-50 pb-2 uppercase text-xs tracking-wider text-slate-400"><?= htmlspecialchars($chart['title']) ?></h3>
                    <div class="h-80 relative w-full">
                        <canvas id="viewChart_<?= $chart['id'] ?>"></canvas>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <script>
    const chartsData = <?php echo json_encode($chartsData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    
    document.addEventListener('DOMContentLoaded', function() {
        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.color = '#64748b';

        chartsData.forEach(chart => {
            const canvas = document.getElementById(`viewChart_${chart.id}`);
            if (!canvas) return;
            
            new Chart(canvas.getContext('2d'), {
                type: chart.data.type || 'bar',
                data: {
                    labels: chart.data.labels || [],
                    datasets: (chart.data.datasets || []).map(ds => ({
                        ...ds,
                        backgroundColor: chart.data.type === 'line' ? 'rgba(22, 163, 74, 0.05)' : 'rgba(22, 163, 74, 0.75)',
                        borderColor: '#16a34a',
                        borderWidth: 2,
                        tension: 0.35,
                        borderRadius: chart.data.type === 'bar' ? 6 : 0
                    }))
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom', labels: { boxWidth: 10 } } },
                    scales: chart.data.type === 'pie' || chart.data.type === 'doughnut' ? {} : {
                        y: { grid: { color: '#f1f5f9' }, beginAtZero: true },
                        x: { grid: { display: false } }
                    }
                }
            });
        });
    });
    </script>
</body>
</html>