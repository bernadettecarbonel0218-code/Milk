const $ = s => document.querySelector(s);
const open = s => $(s)?.classList.remove('hidden');
const close = s => $(s)?.classList.add('hidden');

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.password-toggle').forEach(b => b.onclick = () => {
        let i = document.getElementById(b.dataset.passwordTarget);
        i.type = i.type === 'password' ? 'text' : 'password';
        b.setAttribute('aria-pressed', i.type === 'text');
    });

    [['#openCowModal', '#cowModal'], ['#closeCowModal', '#cowModal'],
     ['#cancelCowModal', '#cowModal'], ['#openMilkModal', '#milkModal'],
     ['#closeMilkModal', '#milkModal'], ['#cancelMilkModal', '#milkModal'],
     ['#openBulkModal', '#bulkModal'], ['#closeBulkModal', '#bulkModal'],
     ['#cancelBulkModal', '#bulkModal']].forEach(([button, modal]) => {
        let el = $(button);
        if (el) el.onclick = () => button.startsWith('#open') ? open(modal) : close(modal);
    });

    let breed = $('#breed'), custom = $('#customBreedWrap');
    if (breed) breed.onchange = () => {
        let other = breed.value === 'Other';
        custom.classList.toggle('hidden', !other);
        $('#custom_breed').required = other;
    };
    breed?.dispatchEvent(new Event('change'));

    let morning = $('#morning'), evening = $('#evening');
    let updateMilk = () => {
        if ($('#milkTotalPreview')) $('#milkTotalPreview').textContent =
            'Total: ' + (((+morning?.value) || 0) + ((+evening?.value) || 0)).toFixed(2) + ' L';
    };
    morning?.addEventListener('input', updateMilk);
    evening?.addEventListener('input', updateMilk);
    updateMilk();

    $('#bulkModal')?.addEventListener('input', () => {
        document.querySelectorAll('.bulk-row').forEach(row => {
            let m = row.querySelector('[name$="[morning]"]');
            let e = row.querySelector('[name$="[evening]"]');
            let total = row.querySelector('.bulk-total');
            if (m.value === '' && e.value === '') total.textContent = '-';
            else total.textContent = (((+m.value) || 0) + ((+e.value) || 0)).toFixed(2) + ' L';
        });
    });

    let period = $('#period');
    period?.addEventListener('change', () => {
        $('#customDateFields')?.classList.toggle('hidden', period.value !== 'custom');
        $('#start_date').required = period.value === 'custom';
        $('#end_date').required = period.value === 'custom';
        if ($('#specificDateWrap')) {
            $('#specificDateWrap').classList.toggle('hidden', period.value !== 'date');
            if (period.value !== 'date') period.form.submit();
        }
    });

    ['search', 'date'].forEach(id => $('#' + id)?.addEventListener('change', function () {
        if (id !== 'date' || this.value) this.form.submit();
    }));

    $('#printReportBtn')?.addEventListener('click', () => window.print());
    $('#logoutLink')?.addEventListener('click', e => {
        if (!confirm('Log out of Moo Milk Tracker?')) e.preventDefault();
    });
});
