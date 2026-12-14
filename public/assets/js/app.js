$(document).ready(function () {
    $('.datatable').DataTable();

    window.toastSuccess = function (msg) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: msg,
            showConfirmButton: false,
            timer: 3000
        });
    };
});


$(document).on('input', '.amount', function () {
    calculateTotal();
});

function calculateTotal() {
    let total = 0;
    $('.amount').each(function () {
        total += parseFloat($(this).val()) || 0;
    });
    $('#totalAmount').val(total.toFixed(2));
}

calculateTotal();

/**
 * Requirement 2: Dynamic Auto-Calculation on Bill Create (Frontend logic)
 * Attach this to your main app.js to handle the calculation rule.
 */
document.addEventListener("DOMContentLoaded", function () {
    const calcInputs = document.querySelectorAll('.dynamic-calc-input');

    calcInputs.forEach(input => {
        // Evaluate on typing and blur
        ['input', 'blur'].forEach(evt => {
            input.addEventListener(evt, function () {
                let row = this.closest('.detail-row');
                let ruleAttr = row.getAttribute('data-calc-rule');
                
                if (ruleAttr) {
                    try {
                        let rule = JSON.parse(ruleAttr);
                        let formulaStr = rule.expression;

                        // Replace variables in formula with actual input values
                        rule.fields.forEach(field => {
                            let fieldInput = row.querySelector(`[data-field-name="${field}"]`);
                            let val = fieldInput ? parseFloat(fieldInput.value) || 0 : 0;
                            
                            // regex to replace globally e.g., [basic]
                            let regex = new RegExp('\\[' + field + '\\]', 'g');
                            formulaStr = formulaStr.replace(regex, val);
                        });

                        // Clean formula string for safety before evaluating
                        let safeFormula = formulaStr.replace(/[^0-9+\-*/().]/g, '');
                        
                        let result = eval(safeFormula);
                        
                        // Target field update
                        let targetField = row.querySelector(`[data-field-name="${rule.target}"]`);
                        if (targetField) {
                            targetField.value = result.toFixed(2);
                            // Highlight the background briefly to show it auto-calculated
                            targetField.style.backgroundColor = '#d4edda';
                            setTimeout(() => { targetField.style.backgroundColor = ''; }, 500);
                        }
                    } catch (e) {
                        console.error("Calculation Error on row:", e);
                    }
                }
            });
        });
    });
});

/**
 * Requirement 3: SortableJS Initialization for Head Details Drag and Drop
 */
function initDragAndDropOrdering() {
    const list = document.getElementById('sortable-head-details');
    if (!list) return;

    // Assuming Sortable.js is loaded via CDN in your header
    new Sortable(list, {
        animation: 150,
        ghostClass: 'bg-light',
        onEnd: function () {
            let orderMappings = [];
            let rows = list.querySelectorAll('tr[data-id]');
            
            rows.forEach((row, index) => {
                let newOrder = index + 1; // 1-based index
                row.querySelector('.order-no-display').innerText = newOrder; // UI update
                
                orderMappings.push({
                    detail_id: row.getAttribute('data-id'),
                    order_no: newOrder
                });
            });

            // AJAX request to save to database
            fetch('/head_details/updateOrder', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ orders: orderMappings })
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    // Optional: Show a lightweight toast notification
                    console.log('Order updated securely');
                } else {
                    alert('Error saving order. Please refresh.');
                }
            })
            .catch(error => console.error('Error:', error));
        },
    });
}

// Initialize on page load if the table exists
document.addEventListener("DOMContentLoaded", initDragAndDropOrdering);