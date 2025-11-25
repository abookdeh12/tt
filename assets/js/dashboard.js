// Dashboard JavaScript

// Show expense modal
function showExpenseModal() {
    document.getElementById('expenseModal').style.display = 'block';
}

// Close modal when clicking X
document.querySelector('.close').onclick = function() {
    document.getElementById('expenseModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    var modal = document.getElementById('expenseModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Handle expense form submission
document.getElementById('expenseForm').onsubmit = function(e) {
    e.preventDefault();
    
    var formData = new FormData(this);
    
    fetch('api/add_expense.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Expense added successfully!');
            location.reload();
        } else {
            alert('Error adding expense');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error adding expense');
    });
    
    document.getElementById('expenseModal').style.display = 'none';
}

// Export to Excel
function exportToExcel() {
    // Get table data
    var table = document.querySelector('.sales-table');
    var rows = table.querySelectorAll('tr');
    var csvContent = "data:text/csv;charset=utf-8,";
    
    // Add date header with day name
    var today = new Date();
    var dayName = today.toLocaleDateString('en-US', { weekday: 'long' });
    csvContent += "BDE Gym System - Daily Sales Report\n";
    csvContent += "Day: " + dayName + "\n";
    csvContent += "Date: " + today.toLocaleDateString() + "\n\n";
    
    // Add headers
    var headers = [];
    rows[0].querySelectorAll('th').forEach(function(header) {
        headers.push(header.textContent);
    });
    csvContent += headers.join(",") + "\n";
    
    // Add data rows
    for (var i = 1; i < rows.length; i++) {
        var row = [];
        rows[i].querySelectorAll('td').forEach(function(cell) {
            row.push('"' + cell.textContent.replace(/"/g, '""') + '"');
        });
        csvContent += row.join(",") + "\n";
    }
    
    // Calculate totals
    var totalUSD = document.querySelector('.stat-card:nth-child(1) .amount').textContent;
    var totalLBP = document.querySelector('.stat-card:nth-child(2) .amount').textContent;
    
    csvContent += "\n";
    csvContent += "Total USD," + totalUSD + "\n";
    csvContent += "Total LBP," + totalLBP + "\n";
    
    // Download file
    var encodedUri = encodeURI(csvContent);
    var link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "daily_sales_" + new Date().toISOString().split('T')[0] + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Save today's sales
function saveTodaysSales() {
    if (confirm('Save today\'s sales data?')) {
        // Get today's date
        var today = new Date().toISOString().split('T')[0];
        
        fetch('api/save_daily_sales.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                date: today
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Today\'s sales have been saved successfully!');
            } else {
                alert('Error saving sales: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error saving sales');
        });
    }
}

// Auto-refresh dashboard every 5 minutes
setInterval(function() {
    location.reload();
}, 300000);
