<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Pro Studio | Enterprise BI</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] },
                    colors: {
                        brand: { 50: '#f0fdf4', 100: '#dcfce7', 600: '#16a34a', 700: '#15803d', 900: '#14532d' },
                        slate: { 50: '#f8fafc', 100: '#f1f5f9', 200: '#e2e8f0', 700: '#334155', 800: '#1e293b', 900: '#0f172a' }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-slate-50 text-slate-800 antialiased flex h-screen overflow-hidden">

    <aside class="w-64 bg-slate-900 border-r border-slate-800 flex flex-col hidden md:flex text-slate-300">
        <div class="h-16 flex items-center px-6 border-b border-slate-800 bg-slate-950">
            <div class="flex items-center gap-2.5 text-white font-bold text-lg tracking-tight">
                <i class="fa-solid fa-chart-line text-emerald-500 text-xl"></i>
                <span>Analytics<span class="text-emerald-400 font-medium">Pro</span></span>
            </div>
        </div>
        <nav class="flex-1 p-4 space-y-1.5 overflow-y-auto">
            <button onclick="showStep('chart')" data-step="chart" class="nav-step-item w-full flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-xl transition-all duration-200 text-white bg-slate-800 border border-slate-700/50 shadow-sm">
                <i class="fa-solid fa-chart-simple w-5 text-center text-emerald-400"></i> Meus Gráficos
            </button>
            <button onclick="showStep('dashboard')" data-step="dashboard" class="nav-step-item w-full flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-xl transition-all duration-200 text-slate-400 hover:bg-slate-800/60 hover:text-white">
                <i class="fa-solid fa-layer-group w-5 text-center"></i> Dashboards
            </button>
        </nav>
        <div class="p-4 border-t border-slate-800 bg-slate-950/40">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400 font-bold text-sm shadow-inner">
                    BI
                </div>
                <div class="text-xs">
                    <p class="font-semibold text-white">Console Admin</p>
                    <p class="text-slate-500 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Sessão Segura</p>
                </div>
            </div>
        </div>
    </aside>

    <main class="flex-1 flex flex-col h-screen overflow-hidden">
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-8 sticky top-0 z-10 shadow-sm">
            <div>
                <h1 class="text-lg font-bold text-slate-900 tracking-tight" id="page-title">Meus Gráficos Salvos</h1>
                <p class="text-xs text-slate-500 hidden sm:block">Configure, agrupe e exporte dados estruturados em tempo real.</p>
            </div>
            <div class="flex items-center gap-3">
                <span id="count-badge" class="bg-slate-100 text-slate-700 text-xs font-semibold px-3 py-1 rounded-full border border-slate-200">0 Items</span>
                <button id="btn-create-new" onclick="createNewChart()" class="bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 rounded-xl text-sm font-semibold transition shadow-sm border border-slate-950 flex items-center gap-2">
                    <i class="fa-solid fa-plus text-xs"></i><span>Novo Gráfico</span>
                </button>
            </div>
        </header>

        <div class="flex-1 p-8 overflow-y-auto max-w-7xl w-full mx-auto">
            
            <div id="step-chart" class="step-content block">
                <div id="chart-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6"></div>
            </div>

            <div id="step-chart-form" class="step-content hidden">
                <div class="flex flex-col lg:flex-row gap-8 items-start">
                    <div class="w-full lg:w-7/12 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                        <h2 class="text-base font-bold text-slate-900 mb-5 border-b border-slate-100 pb-3 flex items-center gap-2">
                            <i class="fa-solid fa-sliders text-emerald-500"></i> Parâmetros Estruturais
                        </h2>
                        <form id="chart-form" onsubmit="saveChart(event)" class="space-y-5">
                            <input type="hidden" id="chart-id" value="0">
                            
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Título Comercial do Relatório</label>
                                    <input type="text" id="chart-title" class="w-full rounded-xl border-slate-200 border p-3 text-sm focus:ring-2 focus:ring-slate-900/5 focus:border-slate-900 transition outline-none shadow-sm" required placeholder="Ex: Distribuição de Agregados por Concelho">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Visualização</label>
                                    <select id="chart-type" class="w-full rounded-xl border-slate-200 border p-3 text-sm bg-white outline-none focus:border-slate-900 transition shadow-sm cursor-pointer">
                                        <option value="bar">📊 Gráfico de Barras</option>
                                        <option value="line">📈 Gráfico de Linhas</option>
                                        <option value="pie">🍕 Gráfico Circular</option>
                                        <option value="doughnut">🍩 Gráfico de Anel</option>
                                    </select>
                                </div>
                            </div>

                            <div class="bg-slate-50 p-5 rounded-xl border border-slate-200/80 shadow-inner">
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Vincular Fontes de Dados (Tabelas)</label>
                                <div class="flex gap-2">
                                    <select id="table-select" class="flex-1 rounded-xl border-slate-200 border p-2.5 text-sm outline-none bg-white shadow-sm"></select>
                                    <button type="button" onclick="addTableToChart()" class="bg-slate-900 text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-slate-800 shadow transition">Anexar</button>
                                </div>
                                <div id="selected-tables" class="mt-3 flex flex-wrap gap-2"></div>
                            </div>
                            
                            <div class="border border-slate-200 rounded-xl overflow-hidden shadow-sm">
                                <div class="bg-slate-100 px-4 py-2 text-xs font-bold uppercase tracking-wider text-slate-600 border-b border-slate-200">Campos Ativos no Modelo</div>
                                <div id="chart-fields-container" class="max-h-40 overflow-y-auto p-4 text-xs text-slate-500 space-y-1 bg-white">
                                    Nenhuma tabela anexada ao modelo.
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Eixo X (Dimensão)</label>
                                    <select id="chart-x" class="w-full rounded-xl border-slate-200 border p-3 text-sm outline-none bg-white focus:border-slate-900 transition shadow-sm" required></select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Eixo Y (Métrica)</label>
                                    <select id="chart-y" class="w-full rounded-xl border-slate-200 border p-3 text-sm outline-none bg-white focus:border-slate-900 transition shadow-sm" required></select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Operação Matriz</label>
                                    <select id="chart-aggregator" class="w-full rounded-xl border-slate-200 border p-3 text-sm outline-none bg-white focus:border-slate-900 transition shadow-sm">
                                        <option value="COUNT">Frequência (COUNT)</option>
                                        <option value="SUM">Somatório (SUM)</option>
                                        <option value="AVG">Média (AVG)</option>
                                        <option value="MAX">Máximo (MAX)</option>
                                        <option value="MIN">Mínimo (MIN)</option>
                                    </select>
                                </div>
                            </div>

                            <div class="flex gap-3 pt-4 border-t border-slate-100">
                                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm transition shadow-sm border border-emerald-700">
                                    Salvar Gráfico
                                </button>
                                <button type="button" onclick="showStep('chart')" class="bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 px-5 py-2.5 rounded-xl font-semibold text-sm transition shadow-sm">
                                    Cancelar
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="w-full lg:w-5/12 sticky top-6">
                        <div class="bg-slate-900 rounded-2xl shadow-xl p-1.5 border border-slate-800">
                            <div class="bg-white rounded-xl overflow-hidden flex flex-col h-[420px]">
                                <div class="bg-slate-50 p-3 text-center border-b border-slate-200 flex items-center justify-between">
                                    <div class="flex gap-1.5">
                                        <div class="w-2.5 h-2.5 rounded-full bg-slate-300"></div>
                                        <div class="w-2.5 h-2.5 rounded-full bg-slate-300"></div>
                                        <div class="w-2.5 h-2.5 rounded-full bg-slate-300"></div>
                                    </div>
                                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">LIVE DATA ENGINE PREVIEW</span>
                                    <div class="w-10"></div>
                                </div>
                                <div class="p-6 flex-1 w-full relative min-h-0 bg-white">
                                    <canvas id="chartPreviewCanvas"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="step-dashboard" class="step-content hidden">
                <div id="dashboard-list" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6"></div>
            </div>

            <div id="step-dashboard-form" class="step-content hidden">
                <form id="dashboard-form" onsubmit="saveDashboard(event)" class="space-y-6">
                    <input type="hidden" id="dashboard-id" value="0">
                    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Nome do Dashboard</label>
                            <input type="text" id="dashboard-name" class="w-full rounded-xl border-slate-200 border p-3 text-sm focus:ring-slate-900 focus:border-slate-900 outline-none shadow-sm" required placeholder="Ex: Painel Executivo de Habitação">
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Descrição Operacional</label>
                            <input type="text" id="dashboard-desc" class="w-full rounded-xl border-slate-200 border p-3 text-sm focus:ring-slate-900 focus:border-slate-900 outline-none shadow-sm" placeholder="Ex: Análise consolidada das matrizes habitacionais">
                        </div>
                        <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl p-3 h-[46px] shadow-inner">
                            <label class="text-xs font-bold text-slate-600 uppercase tracking-wider cursor-pointer select-none" for="dashboard-public">Acesso Público Compartilhado</label>
                            <input type="checkbox" id="dashboard-public" class="w-4 h-4 text-emerald-600 border-slate-300 rounded focus:ring-emerald-500 cursor-pointer">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <div class="lg:col-span-3 bg-white border border-slate-200 rounded-2xl p-5 shadow-sm">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-3 flex items-center gap-2"><i class="fa-solid fa-cubes text-emerald-500"></i> Widgets Livres</h3>
                            <p class="text-[11px] text-slate-400 mb-4 leading-relaxed">Arraste os componentes de relatórios diretamente para a malha de trabalho ao lado.</p>
                            <div id="sidebar-available-charts" class="space-y-2 min-h-[150px] p-2 bg-slate-50 rounded-xl border border-dashed border-slate-300"></div>
                        </div>

                        <div class="lg:col-span-9 bg-slate-100 rounded-2xl border-2 border-dashed border-slate-300 min-h-[450px]">
                            <div id="dashboard-widgets-container" class="row grid grid-cols-1 md:grid-cols-12 gap-4 min-h-[450px] w-full p-6 pb-20 items-start content-start border border-transparent"></div>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-sm transition">Salvar Painel Integrado</button>
                        <button type="button" onclick="showStep('dashboard')" class="bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 px-5 py-2.5 rounded-xl font-semibold text-sm shadow-sm">Cancelar Workspace</button>
                    </div>
                </form>
            </div>

        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="app.js"></script>
</body>
</html>