/* resources/js/statistik.js */
import Chart from 'chart.js/auto';

const scales = () => ({
    x: { ticks: { color: '#ebe6d9' }, grid: { display: false } },
    y: { beginAtZero: true, ticks: { stepSize: 1, color: '#ebe6d9' }, grid: { color: '#46433e' } },
});

/**
 * Rendert ein Balkendiagramm,
 * wenn das Canvas existiert.
 */
function drawAuthorChart(canvasId, labels, data) {
    const canvas = typeof canvasId === 'string' ? document.getElementById(canvasId) : canvasId;
    if (!canvas) return;

    const existing = Chart.getChart(canvas);
    if (existing) existing.destroy();

    return new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                data,
                borderWidth: 1,
                backgroundColor: '#ff752f',
                hoverBackgroundColor: '#ff9a61'
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: scales()
        }
    });
}

/**
 * Rendert ein Liniendiagramm für die Zyklus-Bewertungen,
 * wenn das Canvas existiert.
 */
function drawCycleChart(canvasId, labels, data) {
    const canvas = typeof canvasId === 'string' ? document.getElementById(canvasId) : canvasId;
    if (!canvas) return;

    const normalizedData = data.map((val) => (Number.isFinite(val) ? val : null));
    const validValues = normalizedData.filter((val) => val !== null);
    const average = validValues.length ? validValues.reduce((sum, val) => sum + val, 0) / validValues.length : 0;
    const averageData = Array(labels.length).fill(average);

    const existing = Chart.getChart(canvas);
    if (existing) existing.destroy();

    return new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    data: normalizedData,
                    borderColor: '#ff752f',
                    backgroundColor: 'rgba(255, 117, 47, .3)',
                    tension: 0.3,
                    label: '⌀ Bewertung',
                },
                {
                    data: averageData,
                    borderColor: '#87c9fa',
                    pointRadius: 0,
                    fill: false,
                    label: 'Durchschnitt',
                },
            ],
        },
        options: {
            plugins: { legend: { display: true, labels: { color: '#ebe6d9' } } },
            scales: scales(),
        },
    });
}


export function mountStatistikChart(canvas) {
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const values = JSON.parse(canvas.dataset.values || '[]');
    const draw = canvas.dataset.statistikChart === 'author' ? drawAuthorChart : drawCycleChart;
    const chart = draw(canvas, labels, values);
    return () => chart.destroy();
}

export { drawAuthorChart, drawCycleChart };
