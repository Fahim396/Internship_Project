/**
 * Lightweight Vanilla JavaScript Canvas Charts for Admin Dashboard
 * Zero external library dependencies.
 */

const DashboardCharts = (() => {
    function getThemeColors() {
        const cs = getComputedStyle(document.documentElement);
        return {
            textPrimary: cs.getPropertyValue('--text-primary').trim() || '#0f172a',
            textSecondary: cs.getPropertyValue('--text-secondary').trim() || '#475569',
            textMuted: cs.getPropertyValue('--text-muted').trim() || '#64748b',
            borderColor: cs.getPropertyValue('--border-color').trim() || '#e2e8f0',
        };
    }

    function drawDonutChart(canvas, legendContainer, dataMap) {
        if (!canvas || !canvas.getContext) return;
        const theme = getThemeColors();
        const ctx = canvas.getContext('2d');
        const items = [
            { label: 'Pending', value: Number(dataMap['Pending'] || 0), color: '#f59e0b' },
            { label: 'In Progress', value: Number(dataMap['In Progress'] || 0), color: '#2563eb' },
            { label: 'Completed', value: Number(dataMap['Completed'] || 0), color: '#16a34a' },
        ];

        const total = items.reduce((acc, item) => acc + item.value, 0);
        const w = canvas.width;
        const h = canvas.height;
        const cx = w / 2;
        const cy = h / 2;
        const radius = Math.min(w, h) / 2 - 14;
        const innerRadius = radius * 0.58;

        ctx.clearRect(0, 0, w, h);

        if (total === 0) {
            ctx.beginPath();
            ctx.arc(cx, cy, radius, 0, Math.PI * 2);
            ctx.strokeStyle = theme.borderColor;
            ctx.lineWidth = radius - innerRadius;
            ctx.stroke();

            ctx.fillStyle = theme.textMuted;
            ctx.font = '600 13px sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('No tasks yet', cx, cy);
        } else {
            let startAngle = -Math.PI / 2;
            items.forEach((item) => {
                if (item.value <= 0) return;
                const sliceAngle = (item.value / total) * Math.PI * 2;
                ctx.beginPath();
                ctx.arc(cx, cy, radius, startAngle, startAngle + sliceAngle);
                ctx.arc(cx, cy, innerRadius, startAngle + sliceAngle, startAngle, true);
                ctx.closePath();
                ctx.fillStyle = item.color;
                ctx.fill();
                startAngle += sliceAngle;
            });

            ctx.fillStyle = theme.textPrimary;
            ctx.font = '700 22px sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(String(total), cx, cy - 8);

            ctx.fillStyle = theme.textMuted;
            ctx.font = '500 11px sans-serif';
            ctx.fillText('Total Tasks', cx, cy + 12);
        }

        if (legendContainer) {
            legendContainer.innerHTML = items.map((item) => {
                const pct = total > 0 ? Math.round((item.value / total) * 100) : 0;
                return `
                    <div class="legend-item">
                        <span class="legend-label">
                            <span class="legend-swatch" style="background:${item.color}"></span>
                            <span>${item.label}</span>
                        </span>
                        <strong>${item.value} (${pct}%)</strong>
                    </div>
                `;
            }).join('');
        }
    }

    function drawWeeklyAttendanceChart(canvas, days) {
        if (!canvas || !canvas.getContext || !Array.isArray(days)) return;
        const theme = getThemeColors();
        const ctx = canvas.getContext('2d');
        const w = canvas.width;
        const h = canvas.height;
        ctx.clearRect(0, 0, w, h);

        const padLeft = 34;
        const padRight = 14;
        const padTop = 18;
        const padBottom = 34;
        const plotW = w - padLeft - padRight;
        const plotH = h - padTop - padBottom;

        const maxVal = Math.max(
            4,
            ...days.map((d) => Number(d.present || 0) + Number(d.late || 0) + Number(d.absent || 0))
        );

        // Horizontal gridlines
        ctx.strokeStyle = theme.borderColor;
        ctx.fillStyle = theme.textMuted;
        ctx.font = '11px sans-serif';
        ctx.textAlign = 'right';
        ctx.textBaseline = 'middle';

        const steps = 4;
        for (let i = 0; i <= steps; i++) {
            const y = padTop + (plotH * i) / steps;
            const val = Math.round(maxVal - (maxVal * i) / steps);
            ctx.beginPath();
            ctx.moveTo(padLeft, y);
            ctx.lineTo(w - padRight, y);
            ctx.stroke();
            ctx.fillText(String(val), padLeft - 6, y);
        }

        const slotW = plotW / Math.max(1, days.length);
        const barW = Math.min(28, slotW * 0.52);

        days.forEach((day, idx) => {
            const x = padLeft + idx * slotW + (slotW - barW) / 2;
            const p = Number(day.present || 0);
            const l = Number(day.late || 0);
            const a = Number(day.absent || 0);

            const pH = (p / maxVal) * plotH;
            const lH = (l / maxVal) * plotH;
            const aH = (a / maxVal) * plotH;

            let currY = padTop + plotH;

            if (pH > 0) {
                currY -= pH;
                ctx.fillStyle = '#16a34a';
                ctx.fillRect(x, currY, barW, pH);
            }
            if (lH > 0) {
                currY -= lH;
                ctx.fillStyle = '#f59e0b';
                ctx.fillRect(x, currY, barW, lH);
            }
            if (aH > 0) {
                currY -= aH;
                ctx.fillStyle = theme.borderColor;
                ctx.fillRect(x, currY, barW, aH);
            }

            ctx.fillStyle = theme.textSecondary;
            ctx.font = '11px sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'top';
            ctx.fillText(day.label, x + barW / 2, padTop + plotH + 8);
        });
    }

    return {
        drawDonutChart,
        drawWeeklyAttendanceChart,
    };
})();
