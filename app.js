/**
 * app.js - Enterprise Analytics Reactive Frontend Pipeline Engine
 */
const state = {
    fields: {},
    selectedTables: [],
    chartInstances: {},
    activeChartConfig: { id: 0, title: '', type: 'bar', tables: [], fields: [], xAxis: '', yAxis: '', aggregator: 'COUNT', limit: 10 },
    chartCount: 0,
    dashboardCount: 0
};

const PALETTE = ['#16a34a', '#2563eb', '#db2777', '#ca8a04', '#7c3aed', '#ea580c', '#0d9488'];

window.toggleWidgetSize = function(btn) {
    const widget = btn.closest('.widget-col');
    if (widget.classList.contains('col-span-12')) {
        widget.classList.remove('col-span-12');
        widget.classList.add('col-span-6');
    } else {
        widget.classList.remove('col-span-6');
        widget.classList.add('col-span-12');
    }
};

document.addEventListener('DOMContentLoaded', function() {
    loadFields();
    loadCharts();
    loadDashboards();
    setupReactiveEventListeners();
    showStep('chart');
});

function showStep(stepId) {
    document.querySelectorAll('.step-content').forEach(el => el.classList.remove('active', 'block', 'hidden'));
    document.querySelectorAll('.step-content').forEach(el => el.classList.add('hidden'));
    
    const target = document.getElementById(`step-${stepId}`);
    if(target) {
        target.classList.remove('hidden');
        target.classList.add('active', 'block');
    }

    document.querySelectorAll('.nav-step-item').forEach(el => {
        el.className = "nav-step-item w-full flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-xl transition-all duration-200 text-slate-400 hover:bg-slate-800/60 hover:text-white";
    });
    const activeNav = document.querySelector(`.nav-step-item[data-step="${stepId.split('-')[0]}"]`);
    if(activeNav) {
        activeNav.className = "nav-step-item w-full flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-xl transition-all duration-200 text-white bg-slate-800 border border-slate-700/50 shadow-sm";
    }

    const titleMap = {
        'chart': 'Meus Gráficos Salvos',
        'chart-form': 'Estúdio de Engenharia de Gráficos',
        'dashboard': 'Meus Dashboards Operacionais',
        'dashboard-form': 'Workspace Construtor de Painéis'
    };
    document.getElementById('page-title').innerText = titleMap[stepId] || 'Analytics Studio';

    const countBadge = document.getElementById('count-badge');
    if (countBadge) {
        if (stepId.startsWith('dashboard')) {
            countBadge.innerText = `${state.dashboardCount} Dashboards`;
        } else {
            countBadge.innerText = `${state.chartCount} Gráficos`;
        }
    }

    // Gestão Dinâmica do Botão "Criar Novo"
    const btnCreate = document.getElementById('btn-create-new');
    if (btnCreate) {
        if (stepId.startsWith('dashboard')) {
            btnCreate.setAttribute('onclick', 'createNewDashboard()');
            btnCreate.innerHTML = '<i class="fa-solid fa-plus text-xs"></i><span>Novo Dashboard</span>';
        } else {
            btnCreate.setAttribute('onclick', 'createNewChart()');
            btnCreate.innerHTML = '<i class="fa-solid fa-plus text-xs"></i><span>Novo Gráfico</span>';
        }
    }
}

function loadFields() {
    fetch('api.php?action=get_fields')
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                state.fields = data.fields;
                populateTableSelect();
            }
        });
}

function populateTableSelect() {
    const select = document.getElementById('table-select');
    if(!select) return;
    select.innerHTML = '';
    Object.keys(state.fields).forEach(key => {
        const opt = document.createElement('option');
        opt.value = key;
        opt.text = state.fields[key].tabela;
        select.appendChild(opt);
    });
}

function addTableToChart() {
    const val = document.getElementById('table-select').value;
    if(!val || state.selectedTables.includes(val)) return;
    state.selectedTables.push(val);
    renderTableBadges();
    refreshFieldsAxis();
    triggerLivePreview();
}

function removeTableFromChart(tableKey) {
    state.selectedTables = state.selectedTables.filter(t => t !== tableKey);
    renderTableBadges();
    refreshFieldsAxis();
    triggerLivePreview();
}

function renderTableBadges() {
    const container = document.getElementById('selected-tables');
    container.innerHTML = '';
    state.selectedTables.forEach(t => {
        const badge = document.createElement('span');
        badge.className = 'inline-flex items-center gap-1.5 bg-slate-100 text-slate-700 text-xs font-medium px-2.5 py-1 rounded-xl border border-slate-200 shadow-sm';
        badge.innerHTML = `${state.fields[t].tabela} <i class="fa-solid fa-xmark text-slate-400 hover:text-slate-900 cursor-pointer ml-1" onclick="removeTableFromChart('${t}')"></i>`;
        container.appendChild(badge);
    });
}

function refreshFieldsAxis() {
    const xSelect = document.getElementById('chart-x');
    const ySelect = document.getElementById('chart-y');
    const fieldsContainer = document.getElementById('chart-fields-container');
    
    if(!xSelect || !ySelect) return;
    xSelect.innerHTML = '';
    ySelect.innerHTML = '';
    fieldsContainer.innerHTML = '';

    if(state.selectedTables.length === 0) {
        fieldsContainer.innerHTML = 'Nenhuma tabela anexada ao modelo.';
        return;
    }

    state.selectedTables.forEach(t => {
        const campos = state.fields[t].campos;
        Object.keys(campos).forEach(c => {
            const labelText = `${state.fields[t].tabela} → ${campos[c]}`;
            
            const optX = document.createElement('option');
            optX.value = c; optX.text = labelText;
            xSelect.appendChild(optX);

            const optY = document.createElement('option');
            optY.value = c; optY.text = labelText;
            ySelect.appendChild(optY);

            const fieldRow = document.createElement('div');
            fieldRow.className = 'flex items-center gap-1.5 p-1 hover:bg-slate-50 rounded';
            fieldRow.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-500 text-[10px]"></i> <span>${labelText} (<span class="font-mono text-slate-400">${c}</span>)</span>`;
            fieldsContainer.appendChild(fieldRow);
        });
    });
}

function setupReactiveEventListeners() {
    ['chart-title', 'chart-type', 'chart-x', 'chart-y', 'chart-aggregator'].forEach(id => {
        const el = document.getElementById(id);
        if(el) el.addEventListener('change', triggerLivePreview);
    });
    const titleEl = document.getElementById('chart-title');
    if(titleEl) titleEl.addEventListener('input', triggerLivePreview);
}

function triggerLivePreview() {
    if(state.selectedTables.length === 0) return;
    
    const payload = {
        dataset: { tables: state.selectedTables },
        chart: {
            title: document.getElementById('chart-title').value.trim() || 'Visualização Real-time',
            type: document.getElementById('chart-type').value,
            xAxis: document.getElementById('chart-x').value,
            yAxis: document.getElementById('chart-y').value,
            aggregator: document.getElementById('chart-aggregator').value,
            limit: 10
        }
    };

    fetch('api.php?action=preview_chart', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then(res => res.json()).then(data => {
        if(data.success && data.chart) {
            renderCanvas(document.getElementById('chartPreviewCanvas'), data.chart);
        }
    });
}

function renderCanvas(canvasEl, chartPayload) {
    if(!canvasEl) return;
    const ctx = canvasEl.getContext('2d');
    const type = chartPayload.type;
    
    if(canvasEl.chartInstance) canvasEl.chartInstance.destroy();

    const formattedDatasets = (chartPayload.datasets || []).map((ds, i) => ({
        ...ds,
        backgroundColor: type === 'line' ? 'rgba(22, 163, 74, 0.05)' : PALETTE.map(c => c + 'cc'),
        borderColor: PALETTE[i % PALETTE.length],
        borderWidth: 2,
        tension: 0.4,
        fill: type === 'line',
        borderRadius: type === 'bar' ? 6 : 0
    }));

    canvasEl.chartInstance = new Chart(ctx, {
        type: type,
        data: { labels: chartPayload.labels, datasets: formattedDatasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
            scales: type === 'pie' || type === 'doughnut' ? {} : {
                y: { grid: { color: '#f1f5f9' }, beginAtZero: true },
                x: { grid: { display: false } }
            }
        }
    });
}

function createNewChart() {
    state.selectedTables = [];
    document.getElementById('chart-form').reset();
    document.getElementById('chart-id').value = '0';
    renderTableBadges();
    refreshFieldsAxis();
    if(document.getElementById('chartPreviewCanvas').chartInstance) {
        document.getElementById('chartPreviewCanvas').chartInstance.destroy();
    }
    showStep('chart-form');
}

function saveChart(e) {
    if(e) e.preventDefault();
    
    const id = document.getElementById('chart-id').value;
    const title = document.getElementById('chart-title').value;
    const type = document.getElementById('chart-type').value;
    const xAxis = document.getElementById('chart-x').value;
    const yAxis = document.getElementById('chart-y').value;
    const aggregator = document.getElementById('chart-aggregator').value;
    
    if (!title.trim()) { alert('Por favor, defina um título para o gráfico.'); return; }
    if (state.selectedTables.length === 0) { alert('Por favor, selecione pelo menos uma tabela.'); return; }

    const configObj = {
        tables: state.selectedTables,
        xAxis: xAxis,
        yAxis: yAxis,
        aggregator: aggregator
    };
    
    const payload = {
        id: id ? parseInt(id) : 0,
        title: title,
        type: type,
        config: configObj
    };
    
    fetch('api.php?action=chart', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            loadCharts(); 
            showStep('chart'); 
        } else {
            alert('Erro ao guardar: ' + data.message);
        }
    });
}

function loadCharts() {
    fetch('api.php?action=chart').then(res => res.json()).then(data => {
        if(data.success) {
            state.chartCount = data.charts.length;
            if (document.getElementById('step-chart').classList.contains('active')) {
                document.getElementById('count-badge').innerText = `${state.chartCount} Gráficos`;
            }
            
            const container = document.getElementById('chart-list');
            const sideDeck = document.getElementById('sidebar-available-charts');
            
            if(container) container.innerHTML = '';
            if(sideDeck) sideDeck.innerHTML = '';

            data.charts.forEach(c => {
                if(container) {
                    const card = document.createElement('div');
                    card.className = 'bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col justify-between';
                    card.innerHTML = `
                        <div>
                            <span class="text-[10px] uppercase font-bold tracking-widest text-slate-400 bg-slate-100 px-2 py-0.5 rounded-md">${c.type}</span>
                            <h3 class="text-sm font-bold text-slate-800 mt-2 line-clamp-1">${c.title}</h3>
                        </div>
                        <div class="flex gap-2 mt-5 pt-3 border-t border-slate-100">
                            <button onclick="editChart(${c.id})" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-lg transition"><i class="fa-solid fa-pen-to-square mr-1"></i>Editar</button>
                            <button onclick="deleteChart(${c.id})" class="text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-600 px-3 py-1.5 rounded-lg transition"><i class="fa-solid fa-trash mr-1"></i>Remover</button>
                        </div>
                    `;
                    container.appendChild(card);
                }

                if(sideDeck) {
                    const item = document.createElement('div');
                    item.className = 'bg-white border border-slate-200 rounded-xl p-2.5 shadow-sm text-xs font-semibold text-slate-700 cursor-grab flex items-center gap-2 select-none active:cursor-grabbing widget-col';
                    item.dataset.chartId = c.id;
                    item.innerHTML = `<i class="fa-solid fa-grip-vertical text-slate-300"></i> <span class="truncate">${c.title}</span>`;
                    sideDeck.appendChild(item);
                }
            });
            initSortable();
        }
    });
}

function editChart(id) {
    function populateForm(chartData) {
        const configData = typeof chartData.config === 'string' ? JSON.parse(chartData.config) : chartData.config;
        
        state.activeChartConfig = { id: chartData.id, title: chartData.title, type: chartData.type, config: configData };

        document.getElementById('chart-id').value = chartData.id;
        document.getElementById('chart-title').value = chartData.title;
        document.getElementById('chart-type').value = chartData.type;
        
        if (configData) {
            state.selectedTables = configData.tables || [];
            renderTableBadges();
            refreshFieldsAxis();
            
            setTimeout(() => {
                if (configData.xAxis) document.getElementById('chart-x').value = configData.xAxis;
                if (configData.yAxis) document.getElementById('chart-y').value = configData.yAxis;
                if (configData.aggregator) document.getElementById('chart-aggregator').value = configData.aggregator;
                triggerLivePreview();
            }, 50);
        }
        showStep('chart-form');
    }

    let fieldsPromise = Object.keys(state.fields || {}).length > 0 
        ? Promise.resolve() 
        : fetch('api.php?action=get_fields').then(r => r.json()).then(d => { if(d.success) state.fields = d.fields; });

    fieldsPromise.then(() => fetch(`api.php?action=chart&id=${id}`).then(res => res.json()))
    .then(data => {
        if (data.success && data.chart) populateForm(data.chart);
    });
}

function deleteChart(id) {
    if(!confirm('Deseja eliminar permanentemente este gráfico?')) return;
    fetch(`api.php?action=chart&id=${id}`, { method: 'DELETE' }).then(res => res.json()).then(data => {
        if(data.success) loadCharts();
    });
}

function loadDashboards() {
    fetch('api.php?action=dashboard').then(res => res.json()).then(data => {
        if(data.success) {
            state.dashboardCount = data.dashboards.length;
            if (document.getElementById('step-dashboard').classList.contains('active')) {
                document.getElementById('count-badge').innerText = `${state.dashboardCount} Dashboards`;
            }
            
            const container = document.getElementById('dashboard-list');
            if(!container) return;
            container.innerHTML = '';
            data.dashboards.forEach(d => {
                const card = document.createElement('div');
                card.className = 'bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col justify-between';
                card.innerHTML = `
                    <div>
                        <div class="flex justify-between items-start">
                            <h3 class="text-sm font-bold text-slate-800 tracking-tight">${d.name}</h3>
                            <span class="text-[9px] font-bold px-2 py-0.5 rounded-full ${d.is_public ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500'}">${d.is_public ? 'Público' : 'Privado'}</span>
                        </div>
                        <p class="text-xs text-slate-400 mt-1 line-clamp-2">${d.description || 'Sem descrição cadastrada.'}</p>
                    </div>
                    <div class="flex gap-2 mt-5 pt-3 border-t border-slate-100">
                        <a href="dashboard_view.php?id=${d.id}" target="_blank" class="text-xs font-semibold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 px-3 py-1.5 rounded-lg transition"><i class="fa-solid fa-arrow-up-right-from-square mr-1"></i>Abrir</a>
                        <button onclick="editDashboard(${d.id})" class="text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 px-3 py-1.5 rounded-lg transition">Configurar</button>
                        <button onclick="deleteDashboard(${d.id})" class="text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-600 px-3 py-1.5 rounded-lg transition">Excluir</button>
                    </div>
                `;
                container.appendChild(card);
            });
        }
    });
}

function initSortable() {
    $("#sidebar-available-charts").sortable({
        connectWith: "#dashboard-widgets-container",
        helper: "clone",
        appendTo: "body",
        zIndex: 9999,
        cursor: "grabbing"
    }).disableSelection();

    $("#dashboard-widgets-container").sortable({
        connectWith: "#sidebar-available-charts",
        tolerance: "pointer", 
        placeholder: "ui-sortable-placeholder col-span-6 widget-col",
        start: function(event, ui) {
            ui.placeholder.height(ui.item.outerHeight() || 120);
        },
        receive: function(event, ui) {
            const chartId = ui.item.attr('data-chart-id') || ui.item.data('chart-id');
            const chartTitle = ui.item.text().trim();

            ui.item.removeClass()
                   .addClass('bg-white border border-slate-200 rounded-xl p-4 shadow-sm text-xs font-semibold text-slate-700 cursor-grab col-span-6 widget-col ui-sortable-handle')
                   .attr('data-chart-id', chartId);

            ui.item.html(`
                <div class="flex justify-between items-center mb-2">
                    <span class="truncate"><i class="fa-solid fa-chart-bar text-emerald-500 mr-1"></i> ${chartTitle}</span>
                    <div class="flex gap-2">
                        <i class="fa-solid fa-arrows-left-right text-slate-300 hover:text-emerald-500 cursor-pointer" onclick="toggleWidgetSize(this)" title="Ajustar Tamanho"></i>
                        <i class="fa-solid fa-trash text-slate-300 hover:text-rose-600 cursor-pointer" onclick="this.closest('.widget-col').remove()" title="Remover"></i>
                    </div>
                </div>
                <div class="h-28 bg-slate-50 rounded border border-slate-100 flex items-center justify-center text-slate-400 font-normal italic">
                    Gráfico Adicionado ao Painel
                </div>
            `);
        }
    }).disableSelection();
}

function createNewDashboard() {
    document.getElementById('dashboard-form').reset();
    document.getElementById('dashboard-id').value = '0';
    document.getElementById('dashboard-widgets-container').innerHTML = '';
    loadCharts();
    showStep('dashboard-form');
}

function saveDashboard(e) {
    if(e) e.preventDefault();
    
    const id = document.getElementById('dashboard-id').value;
    const name = document.getElementById('dashboard-name').value;
    const description = document.getElementById('dashboard-desc').value;
    
    const charts = [];
    document.querySelectorAll('#dashboard-widgets-container [data-chart-id]').forEach((el, index) => {
        charts.push({
            id: parseInt(el.dataset.chartId || el.getAttribute('data-chart-id')),
            size: el.classList.contains('col-span-12') ? 12 : 6,
            order: index
        });
    });

    const payload = {
        id: id ? parseInt(id) : 0,
        name: name,
        description: description,
        is_public: document.getElementById('dashboard-public').checked ? 1 : 0,
        config: { charts: charts }
    };

    fetch('api.php?action=dashboard', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    }).then(res => res.json()).then(data => {
        if(data.success) { showStep('dashboard'); loadDashboards(); }
    });
}

function editDashboard(id) {
    fetch(`api.php?action=dashboard&id=${id}`).then(res => res.json()).then(data => {
        if(data.success && data.dashboard) {
            const d = data.dashboard;
            document.getElementById('dashboard-id').value = d.id;
            document.getElementById('dashboard-name').value = d.name;
            document.getElementById('dashboard-desc').value = d.description;
            document.getElementById('dashboard-public').checked = parseInt(d.is_public) === 1;
            
            const container = document.getElementById('dashboard-widgets-container');
            container.innerHTML = '';
            
            let configObj = {};
            try { 
                let parsed = typeof d.config === 'string' ? JSON.parse(d.config) : d.config; 
                if (typeof parsed === 'string') parsed = JSON.parse(parsed);
                configObj = parsed;
            } catch(e) { configObj = {}; }

            const chartsList = configObj.charts || [];
            chartsList.sort((a,b) => a.order - b.order);

            fetch('api.php?action=chart').then(res => res.json()).then(cData => {
                if(cData.success) {
                    chartsList.forEach(widget => {
                        const originalChart = cData.charts.find(c => Number(c.id) === Number(widget.id));
                        if(originalChart) {
                            const item = document.createElement('div');
                            const sizeClass = widget.size === 12 ? 'col-span-12' : 'col-span-6';
                            
                            item.className = `bg-white border border-slate-200 rounded-xl p-4 shadow-sm text-xs font-semibold text-slate-700 cursor-grab ${sizeClass} widget-col ui-sortable-handle`;
                            item.dataset.chartId = originalChart.id;
                            
                            item.innerHTML = `
                                <div class="flex justify-between items-center mb-2">
                                    <span class="truncate"><i class="fa-solid fa-chart-bar text-emerald-500 mr-1"></i> ${originalChart.title}</span>
                                    <div class="flex gap-2">
                                        <i class="fa-solid fa-arrows-left-right text-slate-300 hover:text-emerald-500 cursor-pointer" onclick="toggleWidgetSize(this)" title="Ajustar Tamanho"></i>
                                        <i class="fa-solid fa-trash text-slate-300 hover:text-rose-600 cursor-pointer" onclick="this.closest('.widget-col').remove()" title="Remover"></i>
                                    </div>
                                </div>
                                <div class="h-28 bg-slate-50 rounded border border-slate-100 flex items-center justify-center text-slate-400 font-normal italic">
                                    Gráfico Restaurado
                                </div>`;
                            container.appendChild(item);
                        }
                    });
                    initSortable();
                }
            });
            showStep('dashboard-form');
        }
    });
}
