// Gym JavaScript

// Client search for package assignment
document.getElementById('client_search').addEventListener('keyup', function() {
    var searchTerm = this.value;
    if (searchTerm.length < 1) {
        document.getElementById('client_results').innerHTML = '';
        return;
    }
    
    fetch('search_clients.php?term=' + encodeURIComponent(searchTerm))
        .then(response => response.json())
        .then(data => {
            var resultsDiv = document.getElementById('client_results');
            resultsDiv.innerHTML = '';
            
            if (data.length > 0) {
                var ul = document.createElement('ul');
                ul.style.listStyle = 'none';
                ul.style.padding = '10px';
                ul.style.background = 'white';
                ul.style.border = '1px solid #ddd';
                ul.style.position = 'absolute';
                ul.style.zIndex = '1000';
                ul.style.width = '100%';
                ul.style.maxHeight = '200px';
                ul.style.overflowY = 'auto';
                
                data.forEach(function(client) {
                    var li = document.createElement('li');
                    li.style.padding = '8px';
                    li.style.cursor = 'pointer';
                    
                    // Add debt indicator emoji if client has debt
                    var debtIndicator = client.total_debt > 0 ? '💳 ' : '';
                    var debtAmount = client.total_debt > 0 ? ' (Debt: ' + parseInt(client.total_debt).toLocaleString() + ' LBP)' : '';
                    
                    li.textContent = debtIndicator + client.name + ' - ' + client.phone + debtAmount;
                    
                    // Color coding for debt
                    if (client.total_debt > 0) {
                        li.style.color = '#dc3545';
                        li.style.fontWeight = 'bold';
                    }
                    
                    li.onclick = function() {
                        document.getElementById('client_search').value = client.name;
                        document.getElementById('client_id').value = client.id;
                        resultsDiv.innerHTML = '';
                    };
                    li.onmouseover = function() {
                        this.style.background = '#f0f0f0';
                    };
                    li.onmouseout = function() {
                        this.style.background = 'white';
                    };
                    ul.appendChild(li);
                });
                
                resultsDiv.appendChild(ul);
            }
        })
        .catch(error => console.error('Error:', error));
});

// Client search for attendance
document.getElementById('attendance_search').addEventListener('keyup', function() {
    var searchTerm = this.value;
    if (searchTerm.length < 1) {
        return;
    }
    
    fetch('search_clients.php?term=' + encodeURIComponent(searchTerm))
        .then(response => response.json())
        .then(data => {
            // Create dropdown similar to above
            if (data.length > 0) {
                // For simplicity, auto-select first result
                document.getElementById('attendance_client_id').value = data[0].id;
                this.value = data[0].name;
            }
        })
        .catch(error => console.error('Error:', error));
});

// Delete attendance
function deleteAttendance(id) {
    if (confirm('Are you sure you want to delete this attendance record?')) {
        fetch('delete_attendance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id: id })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error deleting attendance');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error deleting attendance');
        });
    }
}

// Filter attendance table
function filterAttendance() {
    const filter = document.getElementById('attendance_filter').value.toLowerCase();
    const table = document.querySelector('.data-table tbody');
    const rows = table.getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const cells = rows[i].getElementsByTagName('td');
        if (cells.length > 0) {
            const name = cells[1].textContent.toLowerCase();
            const phone = cells[1].getAttribute('data-phone') || '';
            const family = cells[1].getAttribute('data-family') || '';
            
            if (name.includes(filter) || phone.includes(filter) || family.includes(filter)) {
                rows[i].style.display = '';
            } else {
                rows[i].style.display = 'none';
            }
        }
    }
}

// Auto-check membership expiry
function checkMembershipExpiry() {
    fetch('check_expiry.php')
        .then(response => response.json())
        .then(data => {
            if (data.expired && data.expired.length > 0) {
                console.log('Expired memberships found:', data.expired);
                // Update status badges if needed
            }
        })
        .catch(error => console.error('Error:', error));
}

// Check every hour
setInterval(checkMembershipExpiry, 3600000);
