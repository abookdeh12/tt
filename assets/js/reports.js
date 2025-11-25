// Reports JavaScript

// Search in tables
function searchTable(tableType) {
    var input = document.getElementById('search' + tableType.charAt(0).toUpperCase() + tableType.slice(1));
    var filter = input.value.toUpperCase();
    var table = document.getElementById(tableType + 'Table');
    var tr = table.getElementsByTagName('tr');
    
    for (var i = 1; i < tr.length; i++) {
        var td = tr[i].getElementsByTagName('td');
        var found = false;
        
        for (var j = 0; j < td.length; j++) {
            if (td[j]) {
                var txtValue = td[j].textContent || td[j].innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }
        
        tr[i].style.display = found ? '' : 'none';
    }
}

// Export table to Excel
function exportToExcel(tableId) {
    var table = document.getElementById(tableId + 'Table');
    var rows = table.querySelectorAll('tr');
    var csvContent = "data:text/csv;charset=utf-8,";
    
    // Add report header
    csvContent += "BDE Gym System - " + tableId.charAt(0).toUpperCase() + tableId.slice(1) + " Report\n";
    csvContent += "Generated: " + new Date().toLocaleString() + "\n";
    
    // Get date range if available
    var startDate = document.querySelector('input[name="start_date"]');
    var endDate = document.querySelector('input[name="end_date"]');
    if (startDate && endDate) {
        csvContent += "Period: " + startDate.value + " to " + endDate.value + "\n";
    }
    csvContent += "\n";
    
    // Process table rows
    rows.forEach(function(row, index) {
        var cols = row.querySelectorAll(index === 0 ? 'th' : 'td');
        var rowData = [];
        
        cols.forEach(function(col, colIndex) {
            // Skip action columns
            if (!col.textContent.includes('View Details') && !col.querySelector('button')) {
                rowData.push('"' + col.textContent.replace(/"/g, '""').trim() + '"');
            }
        });
        
        if (rowData.length > 0) {
            csvContent += rowData.join(",") + "\n";
        }
    });
    
    // Add summary if it's daily revenue
    if (tableId === 'dailyRevenue') {
        var totalUSD = 0;
        var totalLBP = 0;
        
        for (var i = 1; i < rows.length; i++) {
            var cells = rows[i].querySelectorAll('td');
            if (cells[1]) {
                var usd = parseFloat(cells[1].textContent.replace(/[^0-9.-]+/g, ""));
                totalUSD += isNaN(usd) ? 0 : usd;
            }
            if (cells[2]) {
                var lbp = parseFloat(cells[2].textContent.replace(/[^0-9.-]+/g, ""));
                totalLBP += isNaN(lbp) ? 0 : lbp;
            }
        }
        
        csvContent += "\n";
        csvContent += "Total USD,$" + totalUSD.toFixed(2) + "\n";
        csvContent += "Total LBP," + totalLBP.toLocaleString() + " LBP\n";
    }
    
    // Download file
    var encodedUri = encodeURI(csvContent);
    var link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", tableId + "_report_" + new Date().toISOString().split('T')[0] + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// View day details
function viewDayDetails(date) {
    // Create modal to show details
    var modal = document.createElement('div');
    modal.className = 'modal';
    modal.style.display = 'block';
    modal.innerHTML = `
        <div class="modal-content">
            <span class="close" onclick="this.parentElement.parentElement.remove()">&times;</span>
            <h2>Sales Details for ${date}</h2>
            <div id="dayDetailsContent">Loading...</div>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Fetch details
    fetch('api/get_day_details.php?date=' + date)
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                document.getElementById('dayDetailsContent').innerHTML = 'Error: ' + (data.message || 'Unknown error');
                return;
            }
            
            var content = '<div class="details-container">';
            
            // Package Sales
            content += '<h3>Package Sales</h3><table class="data-table">';
            content += '<tr><th>Client</th><th>Package</th><th>Amount</th></tr>';
            
            if (data.packageSales && data.packageSales.length > 0) {
                data.packageSales.forEach(function(sale) {
                    content += `<tr>
                        <td>${sale.client_name}</td>
                        <td>${sale.package_name}</td>
                        <td>${sale.currency === 'USD' ? '$' : ''}${sale.amount} ${sale.currency === 'LBP' ? 'LBP' : ''}</td>
                    </tr>`;
                });
            } else {
                content += '<tr><td colspan="3">No package sales</td></tr>';
            }
            
            content += '</table>';
            
            // POS Sales
            content += '<h3>POS Sales</h3><table class="data-table">';
            content += '<tr><th>Client</th><th>Amount</th></tr>';
            
            if (data.posSales && data.posSales.length > 0) {
                data.posSales.forEach(function(sale) {
                    content += `<tr>
                        <td>${sale.client_name || 'Walk-in'}</td>
                        <td>${sale.total_amount} LBP</td>
                    </tr>`;
                });
            } else {
                content += '<tr><td colspan="2">No POS sales</td></tr>';
            }
            
            content += '</table>';
            
            // Debt Payments
            content += '<h3>Debt Payments</h3><table class="data-table">';
            content += '<tr><th>Client</th><th>Amount</th><th>Description</th></tr>';
            
            if (data.debtPayments && data.debtPayments.length > 0) {
                data.debtPayments.forEach(function(debt) {
                    content += `<tr>
                        <td>${debt.client_name}</td>
                        <td>${debt.amount} LBP</td>
                        <td>${debt.description}</td>
                    </tr>`;
                });
            } else {
                content += '<tr><td colspan="3">No debt payments</td></tr>';
            }
            
            content += '</table>';
            
            // Expenses
            content += '<h3>Expenses</h3><table class="data-table">';
            content += '<tr><th>Description</th><th>Amount</th></tr>';
            
            if (data.expenses && data.expenses.length > 0) {
                data.expenses.forEach(function(expense) {
                    content += `<tr>
                        <td>${expense.description}</td>
                        <td>${expense.currency === 'USD' ? '$' : ''}${expense.amount} ${expense.currency === 'LBP' ? 'LBP' : ''}</td>
                    </tr>`;
                });
            } else {
                content += '<tr><td colspan="2">No expenses</td></tr>';
            }
            
            content += '</table>';
            
            // Add export button
            content += `<button onclick="exportDayDetails('${date}')" class="btn-export">Export to Excel</button>`;
            
            content += '</div>';
            document.getElementById('dayDetailsContent').innerHTML = content;
        })
        .catch(error => {
            document.getElementById('dayDetailsContent').innerHTML = 'Error loading details';
        });
}
