@props([
    'omzet7',
    'omzet30',
    'id' => 'omzet-chart-' . uniqid(),
])

@php
    $buatSeri = function (int $jumlahHari, $koleksi): array {
        $map = collect($koleksi)->mapWithKeys(fn ($r) => [(string) $r->tanggal => (float) $r->omzet]);
        $hariIni = today();
        $hasil = [];
        for ($i = $jumlahHari - 1; $i >= 0; $i--) {
            $tgl = $hariIni->copy()->subDays($i);
            $key = $tgl->toDateString();
            $hasil[] = [
                'tanggal' => $key,
                'label'   => $tgl->locale('id')->translatedFormat('d M'),
                'lengkap' => $tgl->locale('id')->translatedFormat('d M Y'),
                'nilai'   => (float) ($map->get($key) ?? 0),
            ];
        }
        return $hasil;
    };

    $seri7 = $buatSeri(7, $omzet7);
    $seri30 = $buatSeri(30, $omzet30);
    $total7 = array_sum(array_column($seri7, 'nilai'));
    $total30 = array_sum(array_column($seri30, 'nilai'));
    $payload = [
        '7'  => ['items' => $seri7, 'total' => $total7, 'rata' => $total7 / 7],
        '30' => ['items' => $seri30, 'total' => $total30, 'rata' => $total30 / 30],
    ];
@endphp

<x-ui.card {{ $attributes->merge(['class' => '']) }} padding="md">
    <x-slot:header>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-[18px] font-semibold tracking-display text-ink-black">Grafik Omzet</h2>
                <p class="mt-0.5 text-[12px] text-muted-gray">Pemasukan terverifikasi harian — arahkan kursor ke titik untuk detail.</p>
            </div>

            <div class="inline-flex items-center gap-1 rounded-full bg-canvas-mist p-1 border border-faint-border self-start sm:self-auto" role="group" aria-label="Rentang grafik omzet">
                <button type="button"
                        data-chart-range="7"
                        data-chart-target="{{ $id }}"
                        aria-pressed="true"
                        class="rounded-full px-3.5 py-1 text-[12px] font-medium bg-ink-black text-pure-white transition cursor-pointer">
                    7 Hari
                </button>
                <button type="button"
                        data-chart-range="30"
                        data-chart-target="{{ $id }}"
                        aria-pressed="false"
                        class="rounded-full px-3.5 py-1 text-[12px] font-medium text-slate-ink hover:text-ink-black transition cursor-pointer">
                    30 Hari
                </button>
            </div>
        </div>
    </x-slot:header>

    <div id="{{ $id }}" data-omzet-chart data-series="{{ json_encode($payload) }}">
        <!-- Metrik Ringkas Periode Terpilih -->
        <div class="flex flex-wrap items-baseline justify-between gap-4 mb-4">
            <div>
                <p class="text-[11px] uppercase tracking-[0.05em] text-muted-gray" data-chart-period-label>Total 7 Hari Terakhir</p>
                <p class="mt-0.5 text-[24px] font-semibold tracking-display text-ink-black tabular-nums" data-chart-total>
                    Rp {{ number_format($total7, 0, ',', '.') }}
                </p>
            </div>
            <div class="text-left sm:text-right">
                <p class="text-[11px] uppercase tracking-[0.05em] text-muted-gray">Rata-rata / Hari</p>
                <p class="mt-0.5 text-[15px] font-medium text-slate-ink tabular-nums" data-chart-avg>
                    Rp {{ number_format($total7 / 7, 0, ',', '.') }}
                </p>
            </div>
        </div>

        <!-- Area Grafik SVG Interaktif -->
        <div class="relative rounded-[20px] bg-surface-alt border border-faint-border p-3 sm:p-4">
            <div data-chart-tooltip
                 class="hidden pointer-events-none absolute top-3 right-3 z-10 rounded-full bg-ink-black text-pure-white px-3.5 py-1.5 text-[12px] shadow-float tabular-nums">
                <span data-tt-date class="text-pure-white/70"></span>
                <span class="mx-1.5 text-pure-white/30">&middot;</span>
                <span data-tt-val class="font-semibold"></span>
            </div>

            <svg data-chart-svg viewBox="0 0 640 220" class="w-full h-[210px] sm:h-[230px] overflow-visible" role="img" aria-label="Grafik tren omzet harian"></svg>
        </div>
    </div>
</x-ui.card>

@once
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const NS = 'http://www.w3.org/2000/svg';
        const fmtRp = (n) => 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
        const fmtRingkas = (n) => {
            if (n >= 1000000000) return 'Rp ' + (n / 1000000000).toFixed(1).replace(/\.0$/, '') + 'M';
            if (n >= 1000000) return 'Rp ' + (n / 1000000).toFixed(1).replace(/\.0$/, '') + 'jt';
            if (n >= 1000) return 'Rp ' + Math.round(n / 1000) + 'rb';
            return 'Rp ' + Math.round(n);
        };

        const elSvg = (tag, attrs = {}) => {
            const node = document.createElementNS(NS, tag);
            Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, String(v)));
            return node;
        };

        const renderChart = (root, rangeKey) => {
            const series = JSON.parse(root.dataset.series || '{}');
            const data = series[rangeKey];
            if (!data || !data.items?.length) return;

            const svg = root.querySelector('[data-chart-svg]');
            const totalEl = root.querySelector('[data-chart-total]');
            const avgEl = root.querySelector('[data-chart-avg]');
            const periodEl = root.querySelector('[data-chart-period-label]');
            const tooltip = root.querySelector('[data-chart-tooltip]');
            const ttDate = root.querySelector('[data-tt-date]');
            const ttVal = root.querySelector('[data-tt-val]');

            if (totalEl) totalEl.textContent = fmtRp(data.total);
            if (avgEl) avgEl.textContent = fmtRp(data.rata);
            if (periodEl) periodEl.textContent = rangeKey === '30' ? 'Total 30 Hari Terakhir' : 'Total 7 Hari Terakhir';
            tooltip?.classList.add('hidden');

            const items = data.items;
            const W = 640, H = 220;
            const padL = 62, padR = 16, padT = 18, padB = 34;
            const plotW = W - padL - padR;
            const plotH = H - padT - padB;

            const rawMax = Math.max(...items.map((d) => d.nilai), 0);
            const maxVal = rawMax > 0 ? Math.ceil((rawMax * 1.15) / 1000) * 1000 : 100000;

            svg.innerHTML = '';

            // Defs: warm Pigura Matahari gold gradient fill
            const gradId = root.id + '-grad-' + rangeKey;
            const defs = elSvg('defs');
            const grad = elSvg('linearGradient', { id: gradId, x1: '0', y1: '0', x2: '0', y2: '1' });
            grad.appendChild(elSvg('stop', { offset: '0%', 'stop-color': '#d49b24', 'stop-opacity': '0.24' }));
            grad.appendChild(elSvg('stop', { offset: '100%', 'stop-color': '#d49b24', 'stop-opacity': '0.0' }));
            defs.appendChild(grad);
            svg.appendChild(defs);

            // Gridlines & Y-axis labels (4 steps)
            const steps = 4;
            for (let i = 0; i <= steps; i++) {
                const ratio = i / steps;
                const y = padT + plotH - ratio * plotH;
                const val = maxVal * ratio;
                svg.appendChild(elSvg('line', {
                    x1: padL, y1: y, x2: W - padR, y2: y,
                    stroke: '#e7ecf1', 'stroke-width': 1,
                    'stroke-dasharray': i === 0 ? '' : '3 3',
                }));
                const lbl = elSvg('text', {
                    x: padL - 10, y: y + 4,
                    'text-anchor': 'end', fill: '#64748b',
                    'font-size': '11', 'font-family': 'inherit',
                });
                lbl.textContent = fmtRingkas(val);
                svg.appendChild(lbl);
            }

            // Compute coordinates
            const coords = items.map((d, idx) => {
                const x = items.length === 1
                    ? padL + plotW / 2
                    : padL + (idx / (items.length - 1)) * plotW;
                const y = padT + plotH - (d.nilai / maxVal) * plotH;
                return { ...d, x, y };
            });

            // Area path & Line path (with crisp draw-in animation)
            const lineD = coords.map((c, i) => `${i === 0 ? 'M' : 'L'} ${c.x.toFixed(1)} ${c.y.toFixed(1)}`).join(' ');
            const areaD = `${lineD} L ${coords[coords.length - 1].x.toFixed(1)} ${(padT + plotH).toFixed(1)} L ${coords[0].x.toFixed(1)} ${(padT + plotH).toFixed(1)} Z`;

            const areaPath = elSvg('path', { d: areaD, fill: `url(#${gradId})` });
            const linePath = elSvg('path', {
                d: lineD, fill: 'none', stroke: '#c58b16',
                'stroke-width': 2.5, 'stroke-linecap': 'round', 'stroke-linejoin': 'round',
            });
            svg.appendChild(areaPath);
            svg.appendChild(linePath);

            if (typeof linePath.getTotalLength === 'function') {
                const len = linePath.getTotalLength();
                linePath.style.strokeDasharray = `${len}`;
                linePath.style.strokeDashoffset = `${len}`;
                areaPath.style.opacity = '0';
                requestAnimationFrame(() => {
                    linePath.style.transition = 'stroke-dashoffset 920ms cubic-bezier(0.16, 1, 0.3, 1)';
                    linePath.style.strokeDashoffset = '0';
                    areaPath.style.transition = 'opacity 680ms ease 200ms';
                    areaPath.style.opacity = '1';
                });
            }

            // X-axis date labels (show all for 7d, every 5 days + last for 30d)
            const labelEvery = rangeKey === '30' ? 5 : 1;
            coords.forEach((c, idx) => {
                if (idx % labelEvery === 0 || idx === coords.length - 1) {
                    const t = elSvg('text', {
                        x: c.x, y: H - 10,
                        'text-anchor': idx === 0 ? 'start' : (idx === coords.length - 1 ? 'end' : 'middle'),
                        fill: '#64748b', 'font-size': '11', 'font-family': 'inherit',
                    });
                    t.textContent = c.label;
                    svg.appendChild(t);
                }
            });

            // Static subtle dots for 7-day view
            if (rangeKey === '7') {
                coords.forEach((c) => {
                    svg.appendChild(elSvg('circle', {
                        cx: c.x, cy: c.y, r: 3.5,
                        fill: '#ffffff', stroke: '#c58b16', 'stroke-width': 2,
                    }));
                });
            }

            // Crosshair + Active Point (hover)
            const crosshair = elSvg('line', {
                x1: 0, y1: padT, x2: 0, y2: padT + plotH,
                stroke: '#c7d2e0', 'stroke-width': 1.2, 'stroke-dasharray': '3 3',
                visibility: 'hidden',
            });
            const activeDot = elSvg('circle', {
                cx: 0, cy: 0, r: 5.5,
                fill: '#c58b16', stroke: '#ffffff', 'stroke-width': 2.5,
                visibility: 'hidden',
            });
            svg.appendChild(crosshair);
            svg.appendChild(activeDot);

            // Invisible hit zones per point
            const stepW = coords.length > 1 ? plotW / (coords.length - 1) : plotW;
            coords.forEach((c) => {
                const hit = elSvg('rect', {
                    x: Math.max(padL, c.x - stepW / 2),
                    y: padT,
                    width: stepW,
                    height: plotH,
                    fill: 'transparent',
                    style: 'cursor: crosshair;',
                });

                const showPoint = () => {
                    crosshair.setAttribute('x1', c.x);
                    crosshair.setAttribute('x2', c.x);
                    crosshair.setAttribute('visibility', 'visible');
                    activeDot.setAttribute('cx', c.x);
                    activeDot.setAttribute('cy', c.y);
                    activeDot.setAttribute('visibility', 'visible');
                    if (ttDate) ttDate.textContent = c.lengkap;
                    if (ttVal) ttVal.textContent = fmtRp(c.nilai);
                    tooltip?.classList.remove('hidden');
                };

                hit.addEventListener('mouseenter', showPoint);
                hit.addEventListener('click', showPoint);
                svg.appendChild(hit);
            });

            svg.addEventListener('mouseleave', () => {
                crosshair.setAttribute('visibility', 'hidden');
                activeDot.setAttribute('visibility', 'hidden');
                tooltip?.classList.add('hidden');
            });
        };

        document.querySelectorAll('[data-omzet-chart]').forEach((root) => {
            renderChart(root, '7');
        });

        document.querySelectorAll('[data-chart-range]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.chartTarget;
                const range = btn.dataset.chartRange || '7';
                const root = document.getElementById(targetId);
                if (!root) return;

                document.querySelectorAll(`[data-chart-target="${targetId}"]`).forEach((b) => {
                    const active = b === btn;
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                    b.classList.toggle('bg-ink-black', active);
                    b.classList.toggle('text-pure-white', active);
                    b.classList.toggle('text-slate-ink', !active);
                });

                renderChart(root, range);
            });
        });
    });
</script>
@endpush
@endonce
