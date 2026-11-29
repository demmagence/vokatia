import '../css/app.css';
import Alpine from 'alpinejs';
import { attendancePanel } from './attendance';
import { donutChart, radarChart, trendChart } from './charts';
import { journalForm } from './journal-form';
import { locationPicker, placementMap } from './maps';

/*
|--------------------------------------------------------------------------
| Registrasi komponen Alpine.js
|--------------------------------------------------------------------------
*/
Alpine.data('attendancePanel', attendancePanel);
Alpine.data('journalForm', journalForm);
Alpine.data('radarChart', radarChart);
Alpine.data('trendChart', trendChart);
Alpine.data('donutChart', donutChart);
Alpine.data('placementMap', placementMap);
Alpine.data('locationPicker', locationPicker);

window.Alpine = Alpine;
Alpine.start();

/*
|--------------------------------------------------------------------------
| Dialog native: fallback light-dismiss untuk browser tanpa dukungan closedby
|--------------------------------------------------------------------------
*/
if (!('closedBy' in HTMLDialogElement.prototype)) {
    // Cek posisi pointer (bukan event.target), karena padding dialog juga bertarget <dialog>.
    const isOutside = (event, dialog) => {
        const rect = dialog.getBoundingClientRect();
        return event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom;
    };

    document.addEventListener('pointerdown', (event) => {
        const dialog = event.target.closest?.('dialog[closedby="any"][open]');
        if (dialog) {
            dialog.dataset.pressedOutside = String(isOutside(event, dialog));
        }
    });

    document.addEventListener('pointerup', (event) => {
        const dialog = event.target.closest?.('dialog[closedby="any"][open]');
        if (dialog && dialog.dataset.pressedOutside === 'true' && isOutside(event, dialog)) {
            dialog.close();
        }
    });
}

/*
|--------------------------------------------------------------------------
| PWA: registrasi service worker
|--------------------------------------------------------------------------
*/
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}
