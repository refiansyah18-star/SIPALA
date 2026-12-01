/**
 * SIPALA Interactive Donut & Bar Charts (Pure Vanilla JS, Instant Hover Percentage)
 */
window.SipalaCharts = (function () {
    'use strict';

    function formatNumber(n) {
        return Number(n || 0).toLocaleString('id-ID');
    }

    function formatPct(pct) {
        var num = Number(pct || 0);
        return num.toFixed(1).replace('.', ',') + '%';
    }

    /**
     * Render interactive SVG Donut Chart.
     * Hovering (mouseenter) OR clicking any slice / legend item immediately shows its percentage (%).
     */
    function initDonut(config) {
        var container = document.getElementById(config.containerId);
        if (!container) return;

        var rawItems = Array.isArray(config.items) ? config.items : [];
        var total = rawItems.reduce(function (acc, item) {
            return acc + Number(item.count || 0);
        }, 0);

        var palette = ['#0A5E3D', '#1E9E63', '#3B7DD8', '#D29A1E', '#7C3AED', '#0D9488', '#D8463B'];
        var items = rawItems.map(function (item, idx) {
            var count = Number(item.count || 0);
            var pct = total > 0 ? (count / total) * 100 : 0;
            return {
                idx: idx,
                label: String(item.label || ''),
                shortLabel: String(item.short_label || item.label || ''),
                count: count,
                pct: pct,
                color: String(item.color || palette[idx % palette.length])
            };
        });

        var svgEl = container.querySelector('[data-donut-svg]');
        var centerValEl = container.querySelector('[data-donut-value]');
        var centerLabelEl = container.querySelector('[data-donut-label]');
        var centerSubEl = container.querySelector('[data-donut-sub]');
        var legendEl = container.querySelector('[data-donut-legend]');
        var metaBadgeEl = container.querySelector('[data-donut-meta]');

        if (!svgEl) return;

        var pinnedIndex = -1;
        var svgNs = 'http://www.w3.org/2000/svg';
        svgEl.innerHTML = '';

        // Background track ring
        var track = document.createElementNS(svgNs, 'circle');
        track.setAttribute('cx', '60');
        track.setAttribute('cy', '60');
        track.setAttribute('r', '45');
        track.setAttribute('fill', 'none');
        track.setAttribute('stroke', '#EFECE3');
        track.setAttribute('stroke-width', '15');
        svgEl.appendChild(track);

        var circles = [];
        var offset = 0;

        items.forEach(function (item) {
            if (item.pct <= 0) return;

            var c = document.createElementNS(svgNs, 'circle');
            c.setAttribute('cx', '60');
            c.setAttribute('cy', '60');
            c.setAttribute('r', '45');
            c.setAttribute('fill', 'none');
            c.setAttribute('pathLength', '100');
            c.setAttribute('stroke', item.color);
            c.setAttribute('stroke-width', '15');
            c.setAttribute('stroke-dasharray', item.pct.toFixed(3) + ' ' + (100 - item.pct).toFixed(3));
            c.setAttribute('stroke-dashoffset', (-offset).toFixed(3));
            c.style.cursor = 'pointer';
            c.style.transition = 'stroke-width 0.16s ease, opacity 0.16s ease';

            // Instant hover -> immediately show percentage
            c.addEventListener('mouseenter', function () {
                renderActiveState(item.idx);
            });
            c.addEventListener('mouseleave', function () {
                renderActiveState(pinnedIndex);
            });
            c.addEventListener('click', function (e) {
                e.stopPropagation();
                pinnedIndex = (pinnedIndex === item.idx) ? -1 : item.idx;
                renderActiveState(pinnedIndex);
            });

            svgEl.appendChild(c);
            circles.push({ idx: item.idx, el: c });
            offset += item.pct;
        });

        // Build compact legend with instant hover & click
        var legendRows = [];
        if (legendEl) {
            legendEl.innerHTML = '';
            items.forEach(function (item) {
                var li = document.createElement('li');
                li.className = 'sipala-legend-item';
                li.setAttribute('role', 'button');
                li.setAttribute('tabindex', '0');

                var dotSpan = document.createElement('span');
                dotSpan.className = 'sipala-legend-dot';
                dotSpan.style.backgroundColor = item.color;

                var nameSpan = document.createElement('span');
                nameSpan.className = 'sipala-legend-name';
                nameSpan.setAttribute('title', item.label);
                nameSpan.textContent = item.shortLabel;

                var countSpan = document.createElement('span');
                countSpan.className = 'sipala-legend-count';
                countSpan.textContent = formatNumber(item.count);

                var pctSpan = document.createElement('span');
                pctSpan.className = 'sipala-legend-pct';
                pctSpan.textContent = formatPct(item.pct);

                li.appendChild(dotSpan);
                li.appendChild(nameSpan);
                li.appendChild(countSpan);
                li.appendChild(pctSpan);

                li.addEventListener('mouseenter', function () {
                    renderActiveState(item.idx);
                });
                li.addEventListener('mouseleave', function () {
                    renderActiveState(pinnedIndex);
                });
                li.addEventListener('click', function () {
                    pinnedIndex = (pinnedIndex === item.idx) ? -1 : item.idx;
                    renderActiveState(pinnedIndex);
                });
                li.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        pinnedIndex = (pinnedIndex === item.idx) ? -1 : item.idx;
                        renderActiveState(pinnedIndex);
                    }
                });

                legendEl.appendChild(li);
                legendRows.push({ idx: item.idx, el: li });
            });
        }

        var centerBox = container.querySelector('[data-donut-center]');
        if (centerBox) {
            centerBox.style.cursor = 'pointer';
            centerBox.addEventListener('click', function () {
                pinnedIndex = -1;
                renderActiveState(-1);
            });
        }

        function renderActiveState(index) {
            var selected = items.find(function (it) { return it.idx === index; });

            circles.forEach(function (cObj) {
                if (index === -1) {
                    cObj.el.setAttribute('stroke-width', '15');
                    cObj.el.style.opacity = '1';
                } else if (cObj.idx === index) {
                    cObj.el.setAttribute('stroke-width', '19');
                    cObj.el.style.opacity = '1';
                } else {
                    cObj.el.setAttribute('stroke-width', '14');
                    cObj.el.style.opacity = '0.30';
                }
            });

            legendRows.forEach(function (rObj) {
                if (rObj.idx === index) {
                    rObj.el.classList.add('is-active');
                } else {
                    rObj.el.classList.remove('is-active');
                }
            });

            if (selected) {
                if (centerValEl) {
                    centerValEl.textContent = formatPct(selected.pct);
                    centerValEl.style.color = selected.color;
                }
                if (centerLabelEl) {
                    centerLabelEl.textContent = selected.shortLabel;
                }
                if (centerSubEl) {
                    centerSubEl.textContent = formatNumber(selected.count) + ' tiket';
                }
                if (metaBadgeEl) {
                    metaBadgeEl.textContent = selected.shortLabel + ': ' + formatPct(selected.pct);
                    metaBadgeEl.style.color = selected.color;
                    metaBadgeEl.style.fontWeight = '700';
                }
            } else {
                if (centerValEl) {
                    centerValEl.textContent = formatNumber(total);
                    centerValEl.style.color = '';
                }
                if (centerLabelEl) {
                    centerLabelEl.textContent = config.totalLabel || 'Total Tiket';
                }
                if (centerSubEl) {
                    centerSubEl.textContent = 'Arahkan kursor';
                }
                if (metaBadgeEl) {
                    metaBadgeEl.textContent = formatNumber(total) + ' tiket';
                    metaBadgeEl.style.color = '';
                    metaBadgeEl.style.fontWeight = '';
                }
            }
        }

        renderActiveState(-1);
    }

    /**
     * Render interactive Vertical Column Bar Chart (with instant hover & click).
     */
    function initBar(config) {
        var container = document.getElementById(config.containerId);
        if (!container) return;

        var rawItems = Array.isArray(config.items) ? config.items : [];
        var total = rawItems.reduce(function (acc, item) {
            return acc + Number(item.count || 0);
        }, 0);
        var maxCount = rawItems.reduce(function (max, item) {
            var c = Number(item.count || 0);
            return c > max ? c : max;
        }, 0);

        var palette = ['#D29A1E', '#7C3AED', '#3B7DD8', '#1E9E63', '#D8463B', '#0A5E3D'];
        var stageEl = container.querySelector('[data-bar-stage]');
        var infoBadgeEl = container.querySelector('[data-bar-info]');
        if (!stageEl) return;

        stageEl.innerHTML = '';
        var pinnedIdx = -1;
        var cols = [];

        rawItems.forEach(function (item, idx) {
            var count = Number(item.count || 0);
            var pct = total > 0 ? (count / total) * 100 : 0;
            var heightPct = maxCount > 0 ? Math.max(8, Math.round((count / maxCount) * 100)) : 8;
            var color = item.color || palette[idx % palette.length];
            var shortLabel = String(item.short_label || item.label || '');

            var col = document.createElement('div');
            col.className = 'sipala-vbar-col';
            col.setAttribute('role', 'button');
            col.setAttribute('tabindex', '0');
            col.setAttribute('title', String(item.label || '') + ': ' + formatNumber(count) + ' tiket (' + formatPct(pct) + ')');

            var valDiv = document.createElement('div');
            valDiv.className = 'sipala-vbar-val';
            valDiv.textContent = formatNumber(count);

            var trackDiv = document.createElement('div');
            trackDiv.className = 'sipala-vbar-track';

            var fillDiv = document.createElement('div');
            fillDiv.className = 'sipala-vbar-fill';
            fillDiv.style.height = (count > 0 ? heightPct : 4) + '%';
            fillDiv.style.backgroundColor = color;
            trackDiv.appendChild(fillDiv);

            var pctDiv = document.createElement('div');
            pctDiv.className = 'sipala-vbar-pct';
            pctDiv.textContent = formatPct(pct);

            var labelDiv = document.createElement('div');
            labelDiv.className = 'sipala-vbar-label';
            labelDiv.textContent = shortLabel;

            col.appendChild(valDiv);
            col.appendChild(trackDiv);
            col.appendChild(pctDiv);
            col.appendChild(labelDiv);

            col.addEventListener('mouseenter', function () {
                renderBarState(idx);
            });
            col.addEventListener('mouseleave', function () {
                renderBarState(pinnedIdx);
            });
            col.addEventListener('click', function () {
                pinnedIdx = (pinnedIdx === idx) ? -1 : idx;
                renderBarState(pinnedIdx);
            });
            col.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    pinnedIdx = (pinnedIdx === idx) ? -1 : idx;
                    renderBarState(pinnedIdx);
                }
            });

            stageEl.appendChild(col);
            cols.push({ idx: idx, el: col, item: item, count: count, pct: pct, color: color });
        });

        function renderBarState(index) {
            var chosen = cols.find(function (c) { return c.idx === index; });

            cols.forEach(function (c) {
                if (index === -1) {
                    c.el.classList.remove('is-active', 'is-dimmed');
                } else if (c.idx === index) {
                    c.el.classList.add('is-active');
                    c.el.classList.remove('is-dimmed');
                } else {
                    c.el.classList.remove('is-active');
                    c.el.classList.add('is-dimmed');
                }
            });

            if (infoBadgeEl) {
                if (chosen) {
                    infoBadgeEl.textContent = chosen.item.label + ': ' + formatNumber(chosen.count) + ' (' + formatPct(chosen.pct) + ')';
                    infoBadgeEl.style.color = chosen.color;
                    infoBadgeEl.style.fontWeight = '700';
                } else {
                    infoBadgeEl.textContent = config.defaultBadge || (formatNumber(total) + ' tiket');
                    infoBadgeEl.style.color = '';
                    infoBadgeEl.style.fontWeight = '';
                }
            }
        }
    }

    return {
        initDonut: initDonut,
        initBar: initBar
    };
})();
