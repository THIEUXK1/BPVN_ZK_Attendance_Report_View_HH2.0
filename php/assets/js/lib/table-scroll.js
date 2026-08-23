// Cuon mot dong cua bang vao vung nhin.
//
// Khong dung scrollIntoView({block:'nearest'}) duoc: bang co <thead> position:sticky,
// scrollIntoView chi cuon toi thieu nen dong vua chon bi header che mat, va o dong dau
// tien khung khong keo han len dinh.
//
// Dung chung cho daily.js va grid.js — ca hai deu co bang header dinh.

window.hhRevealRow = (row) => {
    const wrap = row.closest('.table-wrap');
    if (!wrap) {
        row.scrollIntoView({ block: 'nearest' });
        return;
    }

    const tbody = wrap.querySelector('tbody');

    // Dong dau / dong cuoi: keo kich len dinh hoac xuong day, khong tinh toan nua.
    if (tbody && row === tbody.firstElementChild) {
        wrap.scrollTop = 0;
        return;
    }
    if (tbody && row === tbody.lastElementChild) {
        wrap.scrollTop = wrap.scrollHeight;
        return;
    }

    const thead = wrap.querySelector('thead');
    const headHeight = thead ? thead.getBoundingClientRect().height : 0;

    const wrapTop = wrap.getBoundingClientRect().top;
    const rect = row.getBoundingClientRect();
    const top = rect.top - wrapTop + wrap.scrollTop;
    const bottom = top + rect.height;

    if (top - headHeight < wrap.scrollTop) {
        // Bi header dinh che -> tru them chieu cao header
        wrap.scrollTop = top - headHeight;
    } else if (bottom > wrap.scrollTop + wrap.clientHeight) {
        wrap.scrollTop = bottom - wrap.clientHeight;
    }
};
