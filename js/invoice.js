/**
 * Azzstore - invoice.js
 * Logik Interaksi Halaman Invois (Salin No. Invois, Salin Jumlah Harga & Cetakan A4)
 */

let invoiceToastTimer = null;

function showInvoiceToast(message) {
    const toast = document.getElementById('invoiceToast');
    if (!toast) {
        alert(message);
        return;
    }
    toast.textContent = message;
    toast.style.display = 'block';

    clearTimeout(invoiceToastTimer);
    invoiceToastTimer = setTimeout(() => {
        toast.style.display = 'none';
    }, 2200);
}

function copyInvoiceNumber(invoiceNo, docLabel = 'Invois') {
    if (!invoiceNo) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(invoiceNo).then(() => {
            showInvoiceToast('No. ' + docLabel + ' Disalin: ' + invoiceNo);
        }).catch(() => {
            showInvoiceToast('No. ' + docLabel + ' Disalin!');
        });
    } else {
        showInvoiceToast('No. ' + docLabel + ' Disalin: ' + invoiceNo);
    }
}

function copyTotalPrice(priceText) {
    if (!priceText) return;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(priceText).then(() => {
            showInvoiceToast('Jumlah Bayaran Disalin: ' + priceText);
        }).catch(() => {
            showInvoiceToast('Jumlah Bayaran Disalin!');
        });
    } else {
        showInvoiceToast('Jumlah Bayaran Disalin: ' + priceText);
    }
}

function printInvoicePage() {
    window.print();
}
