/**
 * Shareholders Portal Interactive Scripts & Bento UI Helpers
 */

document.addEventListener('DOMContentLoaded', () => {
    // Auto initialize tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    const tooltipList = [...tooltipTriggerList].map(el => new bootstrap.Tooltip(el));

    // Dynamic Filter for Bento Tables
    const searchInputs = document.querySelectorAll('.table-search-input');
    searchInputs.forEach(input => {
        input.addEventListener('input', (e) => {
            const targetTableId = input.getAttribute('data-target-table');
            const targetTable = document.getElementById(targetTableId);
            if (!targetTable) return;

            const query = e.target.value.toLowerCase();
            const rows = targetTable.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
});

/**
 * Render Shareholder Portfolio Donut Chart
 */
function initPortfolioChart(canvasId, labels, data, colors) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors || [
                    '#6366f1',
                    '#10b981',
                    '#f59e0b',
                    '#06b6d4',
                    '#ec4899',
                    '#8b5cf6'
                ],
                borderWidth: 2,
                borderColor: '#0f172a',
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#94a3b8',
                        boxWidth: 12,
                        padding: 15,
                        font: { family: 'Plus Jakarta Sans', size: 12 }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const value = context.parsed;
                            return ` ${context.label}: $${value.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
                        }
                    }
                }
            },
            cutout: '70%'
        }
    });
}

/**
 * Render Voting Tallies Bar Chart
 */
function initVotingChart(canvasId, forShares, againstShares, abstainShares) {
    const ctx = document.getElementById(canvasId);
    if (!ctx) return;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: ['FOR (Approve)', 'AGAINST (Reject)', 'ABSTAIN'],
            datasets: [{
                label: 'Weighted Shares Count',
                data: [forShares, againstShares, abstainShares],
                backgroundColor: [
                    'rgba(16, 185, 129, 0.75)',
                    'rgba(244, 63, 94, 0.75)',
                    'rgba(6, 182, 212, 0.75)'
                ],
                borderColor: [
                    '#10b981',
                    '#f43f5e',
                    '#06b6d4'
                ],
                borderWidth: 1.5,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ` ${context.parsed.y.toLocaleString()} Shares`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: '#94a3b8', font: { family: 'Plus Jakarta Sans', size: 11 } }
                },
                y: {
                    grid: { color: 'rgba(255, 255, 255, 0.05)' },
                    ticks: { color: '#94a3b8', font: { family: 'Plus Jakarta Sans', size: 11 } },
                    beginAtZero: true
                }
            }
        }
    });
}

/**
 * Print Share Certificate
 */
function printCertificate(elementId) {
    const printContent = document.getElementById(elementId);
    if (!printContent) return;
    
    const win = window.open('', '', 'height=700,width=900');
    win.document.write('<html><head><title>Share Certificate</title>');
    win.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">');
    win.document.write('<style>body{background:#fff;color:#000;padding:2rem;font-family:serif;}.cert-box{border:5px double #000;padding:2rem;text-align:center;}</style>');
    win.document.write('</head><body>');
    win.document.write(printContent.innerHTML);
    win.document.write('</body></html>');
    win.document.close();
    win.focus();
    setTimeout(() => { win.print(); win.close(); }, 500);
}
