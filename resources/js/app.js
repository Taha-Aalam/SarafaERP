import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import JsBarcode from 'jsbarcode';
import QRCode from 'qrcode';

window.Alpine = Alpine;
window.Chart = Chart;

// Real barcodes and QR codes on printed jewellery tags
document.querySelectorAll('svg.barcode-svg').forEach((el) => {
    try {
        JsBarcode(el, el.dataset.barcode, {
            format: 'EAN13',
            displayValue: false,
            margin: 0,
            height: 30,
        });
    } catch {
        el.replaceWith(el.dataset.barcode);
    }
});

document.querySelectorAll('[data-qr]').forEach((el) => {
    QRCode.toCanvas(el, el.dataset.qr, { width: 40, margin: 0 }, () => {});
});

Alpine.start();
