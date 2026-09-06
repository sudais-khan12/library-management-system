document.addEventListener('DOMContentLoaded', function () {
    fetch(window.BASE_URL + '/api/chart-data.php')
        .then(function (res) { return res.json(); })
        .then(function (data) {
            renderMonthlyChart(data.monthly);
            renderCategoryChart(data.categories);
            renderTopBooksChart(data.topBooks);
        });
});

var palette = ['#2c5f6f', '#d98e04', '#3d7a63', '#a3313a', '#7a5cad', '#4a90a4'];

function renderMonthlyChart(payload) {
    var el = document.getElementById('monthlyChart');
    if (!el) return;
    new Chart(el, {
        type: 'line',
        data: {
            labels: payload.labels,
            datasets: [{
                label: 'Books Issued',
                data: payload.data,
                borderColor: palette[0],
                backgroundColor: 'rgba(44,95,111,0.12)',
                tension: 0.35,
                fill: true,
            }],
        },
        options: {
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}

function renderCategoryChart(payload) {
    var el = document.getElementById('categoryChart');
    if (!el) return;
    new Chart(el, {
        type: 'doughnut',
        data: {
            labels: payload.labels,
            datasets: [{ data: payload.data, backgroundColor: palette }],
        },
        options: { plugins: { legend: { position: 'bottom' } } },
    });
}

function renderTopBooksChart(payload) {
    var el = document.getElementById('topBooksChart');
    if (!el) return;
    new Chart(el, {
        type: 'bar',
        data: {
            labels: payload.labels,
            datasets: [{ label: 'Times Borrowed', data: payload.data, backgroundColor: palette[1] }],
        },
        options: {
            indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
}
