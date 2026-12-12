import '@fontsource-variable/inter';
import Chart from 'chart.js/auto';
import './timeline';
import 'emoji-picker-element';

const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';

document.documentElement.dataset.timezone = timezone;
document.cookie = `taursa_timezone=${encodeURIComponent(timezone)}; path=/; max-age=31536000; SameSite=Lax`;

document.addEventListener('livewire:init', () => {
    Livewire.hook('request', ({ options }) => {
        options.headers['X-Timezone'] = timezone;
    });
});

Chart.defaults.font.family = "'Inter Variable', 'SF Pro Text', -apple-system, sans-serif";
Chart.defaults.font.size = 11;
Chart.defaults.color = '#8c8c96';

const charts = new Map();

function chartConfig(el) {
    try {
        return JSON.parse(el.dataset.chart || '{}');
    } catch {
        return null;
    }
}

function renderChart(el) {
    if (!el || el.tagName !== 'CANVAS') return;

    const config = chartConfig(el);
    if (!config) return;

    const key = el.dataset.chartKey || el.id;
    const existing = charts.get(key);

    if (existing && existing.__raw === el.dataset.chart) {
        return;
    }

    if (existing) {
        existing.destroy();
    }

    const chart = new Chart(el, config);
    chart.__raw = el.dataset.chart;
    charts.set(key, chart);
}

function initCharts(root = document) {
    root.querySelectorAll('canvas[data-chart]').forEach(renderChart);
}

document.addEventListener('DOMContentLoaded', () => initCharts());
document.addEventListener('livewire:navigated', () => initCharts());

document.addEventListener('livewire:init', () => {
    Livewire.hook('morph.updated', ({ el }) => {
        if (el.matches?.('canvas[data-chart]')) {
            renderChart(el);
        }
        el.querySelectorAll?.('canvas[data-chart]').forEach(renderChart);
    });
});

window.TaursaCharts = {
    render: renderChart,
    init: initCharts,
};

const toastRegion = () => document.getElementById('toast-region');

function showToast({ message = '', variant = 'default', timeout = 3800 } = {}) {
    const region = toastRegion();
    if (!region || !message) return;

    const toast = document.createElement('div');
    toast.className =
        'animate-taursa-in pointer-events-auto flex items-start gap-3 border border-line bg-elevated px-4 py-3 text-sm text-ink shadow-2xl';
    toast.innerHTML = `
        <span class="mt-1 size-1.5 shrink-0 rounded-full ${
            variant === 'success' ? 'bg-positive' : variant === 'danger' ? 'bg-negative' : 'bg-brand'
        }"></span>
        <span class="flex-1 leading-5">${String(message)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')}</span>
        <button type="button" class="text-muted transition-colors hover:text-ink" aria-label="Dismiss">&times;</button>
    `;

    const remove = () => {
        toast.classList.add('opacity-0', 'translate-y-1');
        window.setTimeout(() => toast.remove(), 180);
    };

    toast.querySelector('button')?.addEventListener('click', remove);
    region.appendChild(toast);
    window.setTimeout(remove, timeout);
}

document.addEventListener('livewire:init', () => {
    Livewire.on('notify', (event) => {
        const payload = Array.isArray(event) ? event[0] : event;
        showToast(payload);
    });
});



if (window.PardisEngine) {
    window.PardisEngine.toPersianNum = (value) => String(value);
}

function normalizeTime24(value) {
    const raw = String(value ?? '').trim();
    if (raw === '') return '';

    if (raw.includes(':')) {
        const [hours = '', minutes = ''] = raw.split(':');
        return `${hours.replace(/\D/g, '').slice(0, 2).padStart(2, '0')}:${minutes.replace(/\D/g, '').slice(0, 2)}`;
    }

    const digits = raw.replace(/\D/g, '').slice(0, 4);
    if (digits === '') return '';

    if (digits.length <= 2) return digits;

    return `${digits.slice(0, 2)}:${digits.slice(2)}`;
}

function updateJalaliDatetimeField(field) {
    const dateInput = field.querySelector('input[data-jalali-date]');
    const timeInput = field.querySelector('input[data-jalali-time]');
    const hidden = field.querySelector('[data-jalali-datetime-hidden]');
    if (!dateInput || !timeInput || !hidden) return;

    const date = dateInput.dataset.gregorian || '';
    const time = normalizeTime24(timeInput.value) || '00:00';
    hidden.value = date === '' ? '' : `${date}T${time}`;
    hidden.dispatchEvent(new Event('input', { bubbles: true }));
}

function updateNativeDatetimeField(field) {
    const dateInput = field.querySelector('input[data-native-date]');
    const timeInput = field.querySelector('input[data-native-time]');
    const hidden = field.querySelector('[data-native-datetime-hidden]');
    if (!dateInput || !timeInput || !hidden) return;

    const time = normalizeTime24(timeInput.value) || '00:00';
    hidden.value = dateInput.value === '' ? '' : `${dateInput.value}T${time}`;
    hidden.dispatchEvent(new Event('input', { bubbles: true }));
}

function initNativeDatetimeFields(root = document) {
    root.querySelectorAll?.('[data-native-datetime-field]').forEach((field) => {
        if (field.dataset.nativeReady === 'true') return;
        field.dataset.nativeReady = 'true';

        field.querySelector('input[data-native-date]')?.addEventListener('input', () => updateNativeDatetimeField(field));
        field.querySelector('input[data-native-time]')?.addEventListener('input', () => updateNativeDatetimeField(field));
    });
}

function syncNativeDatetimeFields(root = document) {
    root.querySelectorAll?.('[data-native-datetime-field]').forEach((field) => {
        const hidden = field.querySelector('[data-native-datetime-hidden]');
        const date = field.querySelector('input[data-native-date]');
        const time = field.querySelector('input[data-native-time]');
        if (!hidden || !date || !time) return;

        if (hidden.value === '') {
            date.value = '';
            time.value = '';
        }
    });
}

// Capture the 24-hour mask before the Livewire model receives the value.
document.addEventListener('input', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.matches('input[data-24h-time]')) {
        event.target.value = normalizeTime24(event.target.value);
    }
}, true);

document.addEventListener('blur', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('input[data-24h-time]')) return;

    const value = normalizeTime24(event.target.value);
    if (value.length === 1) event.target.value = `0${value}:00`;
    else if (value.length === 2) event.target.value = `${value}:00`;
    else event.target.value = value.replace(/^(\d{1,2}):(\d)$/, '$1:0$2');

    const field = event.target.closest('[data-jalali-datetime-field], [data-native-datetime-field]');
    if (field?.matches('[data-jalali-datetime-field]')) updateJalaliDatetimeField(field);
    else if (field?.matches('[data-native-datetime-field]')) updateNativeDatetimeField(field);
}, true);

function initJalaliDatepickers(root = document) {
    if (!window.PardisDatepicker) {
        return;
    }

    root.querySelectorAll?.('input[data-jalali-date]').forEach((input) => {
        if (input._pardisDatepicker && !input._pardisDatepicker._popover?.isConnected) {
            input._pardisDatepicker.destroy();
            delete input._pardisDatepicker;
            input.dataset.pardisReady = 'false';
        }

        if (input.dataset.pardisReady === 'true') return;

        const field = input.closest('[data-jalali-field], [data-jalali-datetime-field]');
        if (!field) return;

        input.dataset.pardisReady = 'true';

        input._pardisDatepicker = new window.PardisDatepicker(input, {
            outputFormat: 'gregorian',
            onChange: (payload) => {
                input.dataset.gregorian = payload.iso;

                if (field.matches('[data-jalali-datetime-field]')) {
                    updateJalaliDatetimeField(field);
                } else {
                    const hidden = field.querySelector('[data-jalali-hidden]');
                    if (hidden) {
                        hidden.value = payload.iso;
                        hidden.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                }
            },
            onClear: () => {
                input.dataset.gregorian = '';

                if (field.matches('[data-jalali-datetime-field]')) {
                    updateJalaliDatetimeField(field);
                } else {
                    const hidden = field.querySelector('[data-jalali-hidden]');
                    if (hidden) {
                        hidden.value = '';
                        hidden.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                }
            },
        });
    });

    root.querySelectorAll?.('input[data-jalali-time]').forEach((input) => {
        if (input.dataset.pardisTimeReady === 'true') return;
        input.dataset.pardisTimeReady = 'true';
        input.addEventListener('input', () => updateJalaliDatetimeField(input.closest('[data-jalali-datetime-field]')));
    });
}

function syncJalaliDatepickers(root = document) {
    root.querySelectorAll?.('[data-jalali-field]').forEach((field) => {
        const input = field.querySelector('input[data-jalali-date]');
        const hidden = field.querySelector('[data-jalali-hidden]');
        if (!input || !hidden) return;

        if (hidden.value === '' && input.value !== '') {
            input._pardisDatepicker?.clear();
            input.value = '';
        }
    });

    root.querySelectorAll?.('[data-jalali-datetime-field]').forEach((field) => {
        const input = field.querySelector('input[data-jalali-date]');
        const time = field.querySelector('input[data-jalali-time]');
        const hidden = field.querySelector('[data-jalali-datetime-hidden]');
        if (!input || !hidden) return;

        if (hidden.value === '') {
            input._pardisDatepicker?.clear();
            input.value = '';
            input.dataset.gregorian = '';
            if (time) time.value = '';
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initJalaliDatepickers();
    syncJalaliDatepickers();
    initNativeDatetimeFields();
    syncNativeDatetimeFields();
});
document.addEventListener('livewire:navigated', () => {
    initJalaliDatepickers();
    syncJalaliDatepickers();
    initNativeDatetimeFields();
    syncNativeDatetimeFields();
});

document.addEventListener('livewire:init', () => {
    Livewire.hook('morphed', ({ el }) => {
        initJalaliDatepickers(el);
        syncJalaliDatepickers(el);
        initNativeDatetimeFields(el);
        syncNativeDatetimeFields(el);
    });
});

function formatNumberInput(value, trimFraction = false) {
    let raw = String(value ?? '').replace(/[,\s]/g, '');
    if (raw === '') return '';

    const negative = raw.startsWith('-');
    raw = raw.replace(/^[+-]/, '');

    const hasDecimal = raw.includes('.');
    const [integerPart, ...fractionParts] = raw.split('.');
    let integer = integerPart.replace(/\D/g, '') || '0';
    let fraction = fractionParts.join('').replace(/\D/g, '');

    if (trimFraction) {
        fraction = fraction.replace(/0+$/, '');
    }

    integer = integer.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');

    const decimal = fraction !== '' || (hasDecimal && !trimFraction) ? `.${fraction}` : '';

    return `${negative ? '-' : ''}${integer}${decimal}`;
}

function formatNumberInputElement(el, trimFraction = false) {
    const oldValue = el.value;
    const caret = el.selectionStart ?? oldValue.length;
    const beforeCaret = oldValue.slice(0, caret);
    const digitsBefore = (beforeCaret.match(/\d/g) || []).length;
    const dotBefore = beforeCaret.includes('.');
    const formatted = formatNumberInput(oldValue, trimFraction);

    if (formatted === oldValue) return;

    el.value = formatted;

    if (document.activeElement === el) {
        let digits = 0;
        let position = 0;

        while (position < formatted.length) {
            if (/\d/.test(formatted[position])) digits++;
            position++;

            if (digits >= digitsBefore) {
                if (dotBefore && formatted[position] === '.') position++;
                break;
            }
        }

        el.setSelectionRange(position, position);
    }
}

function formatNumberInputs(root = document) {
    if (root.matches?.('input[data-number]')) {
        formatNumberInputElement(root, true);
    }

    root.querySelectorAll?.('input[data-number]').forEach((el) => formatNumberInputElement(el, true));
}

document.addEventListener('DOMContentLoaded', () => scheduleNumberFormatting());
document.addEventListener('livewire:navigated', () => scheduleNumberFormatting());

document.addEventListener('input', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('input[data-number]')) return;

    formatNumberInputElement(event.target, false);
}, true);

document.addEventListener('blur', (event) => {
    if (!(event.target instanceof HTMLInputElement) || !event.target.matches('input[data-number]')) return;

    formatNumberInputElement(event.target, true);
}, true);

function scheduleNumberFormatting(root = document) {
    requestAnimationFrame(() => {
        formatNumberInputs(root);
        requestAnimationFrame(() => formatNumberInputs(root));
    });
}

document.addEventListener('livewire:init', () => {
    Livewire.hook('morph.updated', ({ el }) => scheduleNumberFormatting(el));
    Livewire.hook('morphed', ({ el }) => scheduleNumberFormatting(el));
});

document.addEventListener('alpine:init', () => {
    Alpine.data('dropdown', () => ({
        open: false,
        toggle() {
            this.open = !this.open;
        },
        close() {
            this.open = false;
        },
    }));

    Alpine.data('modal', () => ({
        open: false,
        show() {
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },
        hide() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
        },
    }));

    Alpine.data('copied', () => ({
        copied: false,
        copy(text) {
            navigator.clipboard?.writeText(text);
            this.copied = true;
            window.setTimeout(() => (this.copied = false), 1400);
        },
    }));
});
