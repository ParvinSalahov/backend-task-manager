(() => {
    const data = window.taskStats;
    if (typeof Chart === 'undefined' || !data) {
        document.querySelectorAll('.chart-card canvas').forEach((canvas) => {
            const message = document.createElement('p');
            message.className = 'chart-fallback';
            message.textContent = 'Charts could not load. Check your internet connection and reload.';
            canvas.after(message);
        });
        return;
    }

    const palette = ['#087f60', '#75bba0', '#e4b45d', '#d66b70', '#527d9c', '#a3b8ad'];
    const createChart = (elementId, chartType, rows) => {
        const canvas = document.getElementById(elementId);
        if (!canvas) {
            return;
        }
        new Chart(canvas, {
            type: chartType,
            data: {
                labels: rows.map((row) => row.label),
                datasets: [{
                    label: 'Tasks',
                    data: rows.map((row) => Number(row.total)),
                    backgroundColor: palette,
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: chartType === 'bar' ? 'top' : 'bottom' } },
                scales: chartType === 'bar'
                    ? { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    : {}
            }
        });
    };

    createChart('statusChart', 'doughnut', data.status || []);
    createChart('priorityChart', 'bar', data.priority || []);
    createChart('categoryChart', 'pie', data.category || []);
})();