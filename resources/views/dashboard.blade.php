<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Merchant Dashboard</title>
    <link href="{{ asset('app.css') }}" rel="stylesheet">
</head>

<body>
    <h2 id="title">Merchant Dashboard</h2>
    <p>
        <input id="key" value="test-key-123">
        <button id="load">Load</button>
        <span id="error"></span>
    </p>
    <div class="cards">
        <div class="card">Current cycle usage<b id="usage">-</b></div>
        <div class="card">Projected overage revenue<b id="overage">-</b></div>
        <div class="card">Active plans<b id="plans">-</b></div>
    </div>
    <h3>Top 5 customers this month</h3>
    <table>
        <thead>
            <tr>
                <th>Customer</th>
                <th>Usage</th>
                <th>% of allowance</th>
            </tr>
        </thead>
        <tbody id="top"></tbody>
    </table>
    <h3>Churn risk (usage down more than 50%)</h3>
    <ul id="churn"></ul>
    <h3>Daily usage, last 30 days</h3>
    <svg id="chart" viewBox="0 0 600 240" style="width:100%;height:auto;border:1px solid #cbd5e1"></svg>
</body>

<script>
    const $ = id => document.getElementById(id);
    const el = (tag, text) => Object.assign(document.createElement(tag), {
        textContent: text
    });
    async function load() {
        const key = $('key').value.trim();
        if (key === '') {
            $('error').textContent = 'Enter your API key and click Load.';
            return;
        }

        let res;
        try {
            res = await fetch('/api/merchants/dashboard', {
                headers: {
                    'X-Api-Key': key,
                    Accept: 'application/json'
                }
            });
        } catch (e) {
            $('error').textContent = 'Network error.';
            return;
        }
        $('error').textContent = res.ok ? '' : `Request failed (${res.status})`;
        if (!res.ok) return;
        const d = await res.json();
        $('title').textContent = `Merchant Dashboard: ${d.merchant}`;
        $('usage').textContent =
            `${d.cycle_usage.toLocaleString('en-IN')} / ${d.cycle_allowance.toLocaleString('en-IN')}`;
        $('overage').textContent = `₹ ${Number(d.projected_overage_revenue).toLocaleString('en-IN')}`;
        $('plans').textContent = d.active_plans.join(', ');
        $('top').replaceChildren(...d.top_customers.map(c => {
            const row = document.createElement('tr');
            row.append(el('td', c.customer), el('td', c.units.toLocaleString('en-IN')), el('td',
                `${c.percent_of_allowance ?? '-'}%`));
            return row;
        }));
        drawChart(d.daily_trend);

        $('churn').replaceChildren(...d.churn_risk.map(c => el('li',
            `${c.customer}: ${c.drop_percent}% drop`)));
    }
    $('load').onclick = load;
    load();

    function drawChart(trend) {
        const NS = 'http://www.w3.org/2000/svg';
        const svg = $('chart');
        svg.replaceChildren();

        const node = (tag, attrs = {}, text) => {
            const n = document.createElementNS(NS, tag);
            for (const k in attrs) n.setAttribute(k, attrs[k]);
            if (text !== undefined) n.textContent = text;
            return n;
        };
        const label = (t) => new Date(`${t}T00:00:00`).toLocaleDateString('en-IN', {
            day: 'numeric',
            month: 'short'
        });

        svg.append(node('text', {
                x: 300,
                y: 18,
                'text-anchor': 'middle',
                'font-size': 14,
                'font-weight': 'bold'
            },
            'Daily usage (units per day)'));

        if (!trend.length) {
            svg.append(node('text', {
                x: 300,
                y: 120,
                'text-anchor': 'middle',
                'font-size': 13,
                fill: '#64748b'
            }, 'No usage data yet'));
            return;
        }

        const L = 60,
            R = 580,
            T = 30,
            B = 200; // plot area
        const max = Math.max(1, ...trend.map(p => Number(p.units)));
        const x = i => L + i * (R - L) / Math.max(1, trend.length - 1);
        const y = v => B - (v / max) * (B - T);

        // grid lines with y-axis values
        [0, 0.5, 1].forEach(f => {
            const v = Math.round(max * f);
            svg.append(node('line', {
                x1: L,
                x2: R,
                y1: y(v),
                y2: y(v),
                stroke: '#e2e8f0'
            }));
            svg.append(node('text', {
                    x: L - 6,
                    y: y(v) + 4,
                    'text-anchor': 'end',
                    'font-size': 11,
                    fill: '#64748b'
                },
                v.toLocaleString('en-IN')));
        });

        // the line
        svg.append(node('polyline', {
            points: trend.map((p, i) => `${x(i)},${y(Number(p.units))}`).join(' '),
            fill: 'none',
            stroke: '#2563eb',
            'stroke-width': 2,
        }));

        // dots with hover tooltips
        trend.forEach((p, i) => {
            const dot = node('circle', {
                cx: x(i),
                cy: y(Number(p.units)),
                r: 4,
                fill: '#2563eb'
            });
            dot.append(node('title', {},
                `${label(p.usage_date)}: ${Number(p.units).toLocaleString('en-IN')} units`));
            svg.append(dot);
        });

        // date labels on the x-axis: first, middle, last
        [...new Set([0, Math.floor((trend.length - 1) / 2), trend.length - 1])].forEach(i => {
            svg.append(node('text', {
                    x: x(i),
                    y: B + 16,
                    'text-anchor': 'middle',
                    'font-size': 11,
                    fill: '#64748b'
                },
                label(trend[i].usage_date)));
        });

        // axis titles
        svg.append(node('text', {
            x: 320,
            y: 232,
            'text-anchor': 'middle',
            'font-size': 12
        }, 'Date'));
        svg.append(node('text', {
            x: 14,
            y: 115,
            'text-anchor': 'middle',
            'font-size': 12,
            transform: 'rotate(-90 14 115)'
        }, 'Units'));
    }
</script>

</html>
