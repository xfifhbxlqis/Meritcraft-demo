// MERITCRAFT JAVASCRIPT

// Demo alert
function demo(msg = 'Ini hanya pratonton sistem. Fungsi backend belum disambungkan.') {
    alert(msg);
}

// Search table rows
function searchRows(el) {
    const q = el.value.toLowerCase();

    document.querySelectorAll('tbody tr').forEach(row => {
        row.style.display =
            row.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
}

// Duplicate entry popup
function showDuplicatePopup(message) {
    const popup = document.getElementById('duplicateModal');
    const messageBox = document.getElementById('duplicateMessage');

    if (popup && messageBox) {
        messageBox.textContent = message;
        popup.style.display = 'flex';
    }
}

function closeDuplicatePopup() {
    const popup = document.getElementById('duplicateModal');

    if (popup) {
        popup.style.display = 'none';
    }
}

// Display date
function updateToday() {
    const dateElement = document.getElementById('today');

    if (dateElement) {
        const now = new Date();

        dateElement.textContent =
            'Tarikh : ' +
            now.toLocaleDateString('ms-MY', {
                weekday: 'long'
            }) +
            ' ' +
            now.toLocaleDateString('en-GB');
    }
}

// Run after HTML loaded
document.addEventListener('DOMContentLoaded', function() {
    updateToday();
});
