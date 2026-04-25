/**
 * main.js - AidForward Project
 * Shared functionality: mobile navigation, active link highlighting,
 * dynamic content load simulation, and sample data fetch from data.json
 * Pink & Maroon theme interactive behaviors
 */

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', () => {
  initMobileNav();
  highlightActiveNav();
  loadSampleData();
  initPageSpecificBehaviors();
});

/**
 * Mobile hamburger menu toggle
 */
function initMobileNav() {
  const hamburger = document.getElementById('hamburger');
  const navLinks = document.getElementById('navLinks');
  
  if (hamburger && navLinks) {
    hamburger.addEventListener('click', (e) => {
      e.stopPropagation();
      navLinks.classList.toggle('show');
      // Change icon between bars and times
      const icon = hamburger.querySelector('i');
      if (icon) {
        if (navLinks.classList.contains('show')) {
          icon.classList.remove('fa-bars');
          icon.classList.add('fa-times');
        } else {
          icon.classList.remove('fa-times');
          icon.classList.add('fa-bars');
        }
      }
    });

    // Close menu when clicking outside (optional)
    document.addEventListener('click', (event) => {
      if (navLinks.classList.contains('show') && 
          !navLinks.contains(event.target) && 
          !hamburger.contains(event.target)) {
        navLinks.classList.remove('show');
        const icon = hamburger.querySelector('i');
        if (icon) {
          icon.classList.remove('fa-times');
          icon.classList.add('fa-bars');
        }
      }
    });
  }
}

/**
 * Highlight active navigation link based on current page URL
 */
function highlightActiveNav() {
  const currentPath = window.location.pathname.split('/').pop() || 'index.html';
  const navItems = document.querySelectorAll('.nav-links a');
  
  navItems.forEach(link => {
    const linkPath = link.getAttribute('href');
    if (linkPath === currentPath) {
      link.classList.add('active');
    } else if (currentPath === '' && linkPath === 'index.html') {
      link.classList.add('active');
    } else {
      link.classList.remove('active');
    }
  });
}

/**
 * Fetch and display sample project data from data/data.json
 * Updates elements that have data-* attributes or specific containers
 * Graceful fallback if JSON not available
 */
async function loadSampleData() {
  try {
    const response = await fetch('data/data.json');
    if (!response.ok) {
      console.warn('data.json not found — using static fallback data');
      injectFallbackData();
      return;
    }
    const projectData = await response.json();
    
    // Update dashboard-like elements if they exist on current page
    if (projectData.totalFunding && document.getElementById('totalFunding')) {
      document.getElementById('totalFunding').innerText = projectData.totalFunding;
    }
    if (projectData.activeProjects && document.getElementById('activeProjects')) {
      document.getElementById('activeProjects').innerText = projectData.activeProjects;
    }
    if (projectData.efficiencyRate && document.getElementById('efficiencyRate')) {
      document.getElementById('efficiencyRate').innerText = projectData.efficiencyRate;
    }
    if (projectData.peopleReached && document.getElementById('peopleReached')) {
      document.getElementById('peopleReached').innerText = projectData.peopleReached;
    }
    
    // Update any element with class="dynamic-stat" using data-key attribute
    const dynamicElements = document.querySelectorAll('[data-dynamic-key]');
    dynamicElements.forEach(el => {
      const key = el.getAttribute('data-dynamic-key');
      if (projectData[key] !== undefined) {
        el.innerText = projectData[key];
      }
    });
    
    // If projects table exists on dashboard, we can optionally inject more rows
    if (projectData.projects && document.getElementById('projectsTable')) {
      const tableBody = document.querySelector('#projectsTable tbody');
      if (tableBody && projectData.projects.length > 0) {
        // Clear existing rows only if we want to replace, but we'll append extra examples
        const existingRows = tableBody.querySelectorAll('tr');
        if (existingRows.length <= 1) { // if only header? Actually header is in thead, so safe to add
          projectData.projects.forEach(proj => {
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
              <td>${proj.name}</td>
              <td>${proj.region}</td>
              <td>${proj.sector}</td>
              <td>$${proj.fundingM}</td>
              <td>${proj.impactScore}<span class="trend up">▲</span></td>
              <td><span class="badge active">${proj.status}</span></td>
            `;
            tableBody.appendChild(newRow);
          });
        }
      }
    }
    
    console.log('✅ data.json loaded successfully');
  } catch (error) {
    console.warn('Could not load data.json, using inline fallback data', error);
    injectFallbackData();
  }
}

/**
 * Fallback static data in case data.json is missing
 */
function injectFallbackData() {
  if (document.getElementById('totalFunding')) {
    document.getElementById('totalFunding').innerText = '$204.8B';
  }
  if (document.getElementById('activeProjects')) {
    document.getElementById('activeProjects').innerText = '1,247';
  }
  if (document.getElementById('efficiencyRate')) {
    document.getElementById('efficiencyRate').innerText = '58.3%';
  }
  if (document.getElementById('peopleReached')) {
    document.getElementById('peopleReached').innerText = '342M';
  }
  const dynamicEls = document.querySelectorAll('[data-dynamic-key]');
  if (dynamicEls.length) {
    dynamicEls.forEach(el => {
      const key = el.getAttribute('data-dynamic-key');
      if (key === 'totalFunding') el.innerText = '$204.8B';
      else if (key === 'activeProjects') el.innerText = '1,247';
      else if (key === 'efficiency') el.innerText = '58.3%';
      else if (key === 'beneficiaries') el.innerText = '342M';
    });
  }
}

/**
 * Initialize page-specific enhancements:
 * - Animate progress bars when they come into view
 * - Tooltips or any interactive widgets
 */
function initPageSpecificBehaviors() {
  animateProgressBarsOnScroll();
  addTableRowHoverEffect();
  simulateRealTimeClock();
}

/**
 * Animate all .progress-fill elements when scrolled into view
 */
function animateProgressBarsOnScroll() {
  const progressBars = document.querySelectorAll('.progress-fill');
  if (progressBars.length === 0) return;
  
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const bar = entry.target;
        const width = bar.style.width;
        if (width && width !== '0%') {
          // Store original width, set to 0 then animate
          const targetWidth = width;
          bar.style.width = '0%';
          setTimeout(() => {
            bar.style.width = targetWidth;
            bar.style.transition = 'width 0.8s ease-out';
          }, 100);
        } else if (bar.getAttribute('data-target-width')) {
          const target = bar.getAttribute('data-target-width');
          bar.style.width = target;
          bar.style.transition = 'width 0.8s ease-out';
        }
        observer.unobserve(bar);
      }
    });
  }, { threshold: 0.3 });
  
  progressBars.forEach(bar => observer.observe(bar));
}

/**
 * Simple hover effect for table rows (enhance UX)
 */
function addTableRowHoverEffect() {
  const tables = document.querySelectorAll('.data-table');
  tables.forEach(table => {
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
      row.addEventListener('mouseenter', () => {
        row.style.backgroundColor = '#fef0f4';
        row.style.transition = '0.1s';
      });
      row.addEventListener('mouseleave', () => {
        row.style.backgroundColor = '';
      });
    });
  });
}

/**
 * Optional: display a small clock / last update for dashboard feel
 */
function simulateRealTimeClock() {
  const clockContainer = document.querySelector('.dashboard-container .page-header p');
  if (clockContainer && window.location.pathname.includes('dashboard.html')) {
    const updateSpan = document.createElement('small');
    updateSpan.style.display = 'block';
    updateSpan.style.fontSize = '0.75rem';
    updateSpan.style.marginTop = '0.5rem';
    updateSpan.style.color = '#b13e5e';
    const updateTime = () => {
      const now = new Date();
      updateSpan.innerHTML = `🕒 Last data sync: ${now.toLocaleTimeString()}`;
    };
    updateTime();
    clockContainer.appendChild(updateSpan);
    setInterval(updateTime, 30000);
  }
}

/**
 * Utility: function to refresh chart data from JSON (if needed)
 * Could be used if charts need external data reload
 */
window.refreshDashboardFromJSON = async function() {
  await loadSampleData();
  // optional: trigger chart updates if Chart.js instances are stored globally
  if (window.location.pathname.includes('dashboard.html') && window.updateChartsFromData) {
    window.updateChartsFromData();
  }
};

/**
 * Export any helper for debugging (optional)
 */
console.log('✅ main.js loaded — pink & maroon theme ready');