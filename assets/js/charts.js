document.addEventListener('DOMContentLoaded', function () {
    const data = window.TASK_STATS_DATA;
    if (!data || typeof Chart === 'undefined') {
        return;
    }

    function showEmptyMessage(canvasId, message) {
        const canvas = document.getElementById(canvasId);
        if (!canvas || !canvas.parentElement) {
            return;
        }
        const div = document.createElement('div');
        div.className = 'chart-empty';
        div.textContent = message || 'No data matches the selected filters.';
        canvas.parentElement.replaceChild(div, canvas);
    }

    function renderBarChart(canvasId, dataset, labelText) {
        if (!dataset || !dataset.labels || dataset.labels.length === 0) {
            showEmptyMessage(canvasId);
            return;
        }

        const canvas = document.getElementById(canvasId);
        if (!canvas) {
            return;
        }

        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: dataset.labels,
                datasets: [
                    {
                        label: labelText,
                        data: dataset.values,
                        backgroundColor: dataset.colors,
                        borderRadius: 6,
                        maxBarThickness: 56,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                    },
                },
            },
        });
    }

    if (!data.status || !data.status.labels || data.status.labels.length === 0) {
        showEmptyMessage('chartStatus');
    } else {
        new Chart(document.getElementById('chartStatus'), {
            type: 'doughnut',
            data: {
                labels: data.status.labels,
                datasets: [
                    {
                        data: data.status.values,
                        backgroundColor: data.status.colors,
                        borderWidth: 2,
                        borderColor: '#ffffff',
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                },
            },
        });
    }

    renderBarChart('chartPriority', data.priority, 'Tasks');

    renderBarChart('chartCategory', data.category, 'Tasks');

    renderBarChart('chartTag', data.tag, 'Tagged tasks');

    if (!data.monthly || !data.monthly.labels || data.monthly.labels.length === 0) {
        showEmptyMessage('chartMonthly');
    } else {
        new Chart(document.getElementById('chartMonthly'), {
            type: 'bar',
            data: {
                labels: data.monthly.labels,
                datasets: [
                    {
                        label: 'Tasks Created',
                        data: data.monthly.created,
                        backgroundColor: '#3b82f6',
                        borderRadius: 5,
                        maxBarThickness: 44,
                    },
                    {
                        label: 'Tasks Completed',
                        data: data.monthly.completed,
                        backgroundColor: '#16a34a',
                        borderRadius: 5,
                        maxBarThickness: 44,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                    },
                },
            },
        });
    }
});
