'use strict';

(() => {
    const panel = document.querySelector('[data-sales-chart]');
    if (!panel) return;

    const key = 'orderforge-sales-chart';
    const modes = ['bar','line','area','donut'];
    const selector = panel.querySelector('[data-chart-mode]');
    const cartesian = panel.querySelector('.chart-wrapper');
    const chart = panel.querySelector('.chart');
    const donut = panel.querySelector('.sales-donut');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    const maximum = Number(panel.dataset.max);
    const months = Array.from(chart.querySelectorAll('[data-revenue]'), (element) => ({
        value: Number(element.dataset.revenue),
        period: element.dataset.period,
        amount: element.dataset.amount,
        label: element.getAttribute('aria-label'),
    }));

    const svgElement = (tag, attributes) => {
        const element = document.createElementNS('http://www.w3.org/2000/svg',tag);
        for (const [name,value] of Object.entries(attributes)) element.setAttribute(name,value);
        return element;
    };
    const points = months.map((month,index) => [
        (index + .5) * 100 / months.length,
        100 * (1 - month.value/maximum),
    ]);
    const svg = svgElement('svg', {
        viewBox:'0 0 100 100', preserveAspectRatio:'none', 'aria-hidden':'true', class:'chart-path',
    });
    if (points.length) {
        const coordinates = points.map((point) => point.join(',')).join(' ');
        const polygon = svgElement('polygon', {
            points:`${points[0][0]},100 ${coordinates} ${points.at(-1)[0]},100`,class:'chart-area',
        });
        svg.append(polygon,svgElement('polyline',{points:coordinates,class:'chart-line','vector-effect':'non-scaling-stroke'}));
    }
    chart.prepend(svg);

    const total = months.reduce((sum,month) => sum + month.value,0);
    const ring = document.createElement('div');
    ring.className = 'donut-ring';
    ring.setAttribute('aria-hidden','true');
    const center = document.createElement('span');
    center.className = 'donut-center';
    ring.append(center);
    donut.append(ring);

    if (total > 0) {
        const legend = document.createElement('ul');
        legend.className = 'donut-legend';
        legend.setAttribute('aria-label','Monthly revenue contribution');
        const percent = new Intl.NumberFormat('en-IN',{style:'percent',maximumFractionDigits:1});
        const palette = ['--donut-1','--donut-2','--donut-3','--donut-4','--donut-5','--donut-6'];
        const stops = [];
        let cursor = 0;
        let lastColor;
        center.textContent = 'Revenue share';
        months.forEach((month,index) => {
            const share = month.value / total;
            const color = `var(${palette[index % palette.length]})`;
            if (share) {
                const next = cursor + share*100;
                stops.push(`${color} ${cursor}% ${next}%`);
                cursor = next;
                lastColor = color;
            }
            const item = document.createElement('li');
            item.tabIndex = 0;
            item.style.setProperty('--legend-color',color);
            item.setAttribute('aria-label',`${month.label}, ${percent.format(share)} of revenue`);
            const label = document.createElement('span');
            label.textContent = month.period;
            const value = document.createElement('strong');
            value.textContent = month.amount;
            const fraction = document.createElement('span');
            fraction.textContent = percent.format(share);
            item.append(label,value,fraction);
            const highlight = () => { center.textContent = `${month.period} · ${fraction.textContent}`; };
            const reset = () => {
                if (!item.matches(':focus, :hover')) center.textContent = 'Revenue share';
            };
            item.addEventListener('pointerenter',highlight);
            item.addEventListener('pointerleave',reset);
            item.addEventListener('focus',highlight);
            item.addEventListener('blur',reset);
            legend.append(item);
        });
        stops.push(`${lastColor} 100%`);
        ring.style.backgroundImage = `conic-gradient(${stops.join(',')})`;
        donut.append(legend);
    } else {
        center.textContent = 'No revenue';
        const empty = document.createElement('p');
        empty.className = 'muted';
        empty.textContent = 'Monthly shares appear when invoices record revenue.';
        donut.append(empty);
    }

    let entrance;
    const show = (mode,animate = false) => {
        panel.dataset.chartType = mode;
        selector.value = mode;
        donut.hidden = mode !== 'donut';
        cartesian.hidden = mode === 'donut';
        entrance?.cancel();
        if (animate && !motion.matches) {
            const visible = mode === 'donut' ? donut : cartesian;
            entrance = visible.animate([{opacity:.55},{opacity:1}],{duration:180,easing:'ease-out'});
        }
    };
    let preference;
    try { preference = localStorage.getItem(key); } catch { /* Storage is optional. */ }
    show(modes.includes(preference) ? preference : 'bar');
    selector.closest('label').hidden = false;
    selector.addEventListener('change', () => {
        if (!modes.includes(selector.value)) return;
        show(selector.value,true);
        try { localStorage.setItem(key,selector.value); } catch { /* Keep the current choice. */ }
    });
})();
