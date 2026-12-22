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
        <input id="key" value="demo-key-acme">
        <input id="mid" value="1" size="3">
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
    <svg viewBox="0 0 300 100" preserveAspectRatio="none">
        <polyline id="line" fill="none" stroke="#2563eb" vector-effect="non-scaling-stroke" stroke-width="2" />
    </svg>
</body>

<script>
    const $ = id => document.getElementById(id);
    const el = (tag, text) => Object.assign(document.createElement(tag), {
        textContent: text
    });
    async function load() {
        const res = await fetch(`/api/merchants/${$('mid').value}/dashboard`, {
            headers: {
                'X-Api-Key': $('key').value,
                Accept: 'application/json'
            }
        });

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

        const max = Math.max(1, ...d.daily_trend.map(p => Number(p.units)));
        $('line').setAttribute('points', d.daily_trend.map((p, i) => `${i * 300 / Math.max(1, d.daily_trend.length - 1)},${95 - p.units / max * 90}`).join(' '));

        $('churn').replaceChildren(...d.churn_risk.map(c => el('li', `${c.customer}: ${c.drop_percent}% drop`)));
    }
    $('load').onclick = load;
    load();
</script>

</html>
