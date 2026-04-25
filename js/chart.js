/**
 * chart.js - AidForward Project
 * Dedicated charting module for dynamic data visualization.
 * Handles creation, updating, and theming of charts with pink/maroon palette.
 * Uses Chart.js (already loaded via CDN in HTML)
 */

// Global registry to store chart instances for potential updates
window.chartRegistry = window.chartRegistry || {};

/**
 * Initialize all charts on the dashboard or status pages.
 * This function is called from main.js or directly when DOM is ready.
 */
function initAllCharts() {
  // Sector Donut Chart (dashboard & status page both could have)
  initSectorChart();
  // Efficiency Trend Line
  initEfficiencyLineChart();
  // Regional Bar Chart
  initRegionalBarChart();
  // Additional: funding over time (if needed)
  initFundingTimelineChart();
}

/**
 * Sector distribution doughnut chart
 */
function initSectorChart() {
  const canvas = document.getElementById('sectorDonutChart') || document.getElementById('sectorChart');
  if (!canvas) return;
  
  // Destroy existing chart instance if present
  if (window.chartRegistry.sectorChart) {
    window.chartRegistry.sectorChart.destroy();
  }
  
  const ctx = canvas.getContext('2d');
  const sectorChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels: ['Health (32%)', 'Education (24%)', 'Infrastructure (18%)', 'Governance (14%)', 'Agriculture (12%)'],
      datasets: [{
        data: [32, 24, 18, 14, 12],
        backgroundColor: ['#d45a7a', '#b13e5e', '#9a2e4e', '#6b1a36', '#f3a2b5'],
        borderColor: 'white',
        borderWidth: 2,
        hoverOffset: 12
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      plugins: {
        legend: { position: 'bottom', labels: { font: { family: 'Inter', size: 12 }, color: '#2c1a24' } },
        tooltip: { backgroundColor: '#6b1a36', titleColor: '#fef7f9', bodyColor: '#ffe4ec' }
      },
      cutout: '55%'
    }
  });
  window.chartRegistry.sectorChart = sectorChart;
}

/**
 * Efficiency line chart (trend over years)
 */
function initEfficiencyLineChart() {
  const canvas = document.getElementById('efficiencyLineChart');
  if (!canvas) return;
  
  if (window.chartRegistry.efficiencyChart) {
    window.chartRegistry.efficiencyChart.destroy();
  }
  
  const ctx = canvas.getContext('2d');
  const lineChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: ['2022', '2023', '2024', '2025', '2026'],
      datasets: [{
        label: 'Aid Effectiveness (%)',
        data: [52.1, 54.3, 56.8, 57.5, 58.3],
        borderColor: '#b13e5e',
        backgroundColor: 'rgba(177, 62, 94, 0.05)',
        borderWidth: 3,
        pointBackgroundColor: '#d45a7a',
        pointBorderColor: '#ffffff',
        pointRadius: 5,
        pointHoverRadius: 7,
        tension: 0.3,
        fill: true
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      scales: {
        y: { 
          min: 48, 
          max: 65, 
          title: { display: true, text: 'Effectiveness (%)', color: '#6b4b5a' },
          grid: { color: '#f0dbe2' }
        },
        x: { title: { display: true, text: 'Year', color: '#6b4b5a' }, grid: { display: false } }
      },
      plugins: {
        tooltip: { backgroundColor: '#8b2a4a' }
      }
    }
  });
  window.chartRegistry.efficiencyChart = lineChart;
}

/**
 * Regional bar chart
 */
function initRegionalBarChart() {
  const canvas = document.getElementById('regionalBarChart') || document.getElementById('regionChart');
  if (!canvas) return;
  
  if (window.chartRegistry.regionChart) {
    window.chartRegistry.regionChart.destroy();
  }
  
  const ctx = canvas.getContext('2d');
  const barChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: ['Sub-Saharan Africa', 'South Asia', 'Latin America', 'Middle East', 'East Asia & Pacific'],
      datasets: [{
        label: 'Funding (Billion USD)',
        data: [48.2, 32.5, 21.7, 18.3, 14.9],
        backgroundColor: '#b13e5e',
        borderRadius: 8,
        barPercentage: 0.65,
        categoryPercentage: 0.8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: true,
      scales: {
        y: { 
          beginAtZero: true, 
          title: { display: true, text: 'USD Billions', color: '#6b4b5a' },
          grid: { color: '#f0dbe2' }
        },
        x: { ticks: { font: { size: 11 } }, title: { display: true, text: 'Region' } }
      },
      plugins: {
        tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: $${ctx.raw} Billion` } }
      }
    }
  });
  window.chartRegistry.regionChart = barChart;
}

/**
 * Optional: Funding timeline chart (extra for dashboard)
 */
function initFundingTimelineChart() {
  const canvas = document.getElementById('fundingTimelineChart');
  if (!canvas) return;
  
  if (window.chartRegistry.timelineChart) {
    window.chartRegistry.timelineChart.destroy();
  }
  
  const ctx = canvas.getContext('2d');
  const timelineChart = new Chart(ctx, {
    type: 'line',
    data: {
      labels: ['2019', '2020', '2021', '2022', '2023', '2024', '2025'],
      datasets: [
        {
          label: 'Total ODA (USD Billion)',
          data: [168, 178, 185, 192, 196, 201, 204.8],
          borderColor: '#d45a7a',
          backgroundColor: 'transparent',
          tension: 0.2,
          pointBackgroundColor: '#8b2a4a'
        },
        {
          label: 'Funds Reached Communities (Billion)',
          data: [92, 98, 104, 109, 113, 116, 119.2],
          borderColor: '#b13e5e',
          borderDash: [5, 5],
          backgroundColor: 'transparent',
          tension: 0.2
        }
      ]
    },
    options: {
      responsive: true,
      interaction: { mode: 'index', intersect: false },
      plugins: { tooltip: { callbacks: { label: (ctx) => `${ctx.dataset.label}: $${ctx.raw}B` } } },
      scales: { y: { title: { display: true, text: 'Billion USD' } } }
    }
  });
  window.chartRegistry.timelineChart = timelineChart;
}

/**
 * Update charts with new data (simulate real-time or fetch from data.json)
 * @param {Object} freshData - contains sectors, regional, efficiency arrays
 */
function updateChartsWithData(freshData) {
  if (freshData.sectorData && window.chartRegistry.sectorChart) {
    window.chartRegistry.sectorChart.data.datasets[0].data = freshData.sectorData;
    window.chartRegistry.sectorChart.update();
  }
  if (freshData.efficiencyTrend && window.chartRegistry.efficiencyChart) {
    window.chartRegistry.efficiencyChart.data.datasets[0].data = freshData.efficiencyTrend;
    window.chartRegistry.efficiencyChart.update();
  }
  if (freshData.regionalFunding && window.chartRegistry.regionChart) {
    window.chartRegistry.regionChart.data.datasets[0].data = freshData.regionalFunding;
    window.chartRegistry.regionChart.update();
  }
  console.log('✅ Charts updated with fresh data');
}

/**
 * Fetch live data from data.json and refresh charts
 */
async function refreshChartsFromJSON() {
  try {
    const response = await fetch('data/data.json');
    if (!response.ok) throw new Error('JSON not available');
    const data = await response.json();
    
    const chartData = {
      sectorData: data.sectorPercentages || [32, 24, 18, 14, 12],
      efficiencyTrend: data.efficiencyHistory || [52.1, 54.3, 56.8, 57.5, 58.3],
      regionalFunding: data.regionalValues || [48.2, 32.5, 21.7, 18.3, 14.9]
    };
    updateChartsWithData(chartData);
  } catch (error) {
    console.warn('Could not refresh charts from JSON, keeping existing data');
  }
}

/**
 * Auto-refresh charts every 30 seconds (dashboard live feel)
 */
function startAutoChartRefresh() {
  if (window.location.pathname.includes('dashboard.html') || window.location.pathname.includes('status.html')) {
    setInterval(() => {
      refreshChartsFromJSON();
    }, 30000);
  }
}

// Initialize charts when DOM is fully loaded
document.addEventListener('DOMContentLoaded', () => {
  initAllCharts();
  startAutoChartRefresh();
  
  // Also expose global update function for main.js to call
  window.updateChartsFromData = updateChartsWithData;
  window.refreshAllCharts = refreshChartsFromJSON;
});

console.log('✅ chart.js loaded — pink & maroon chart theme active');