// Packages & Items JavaScript

// Edit item
function editItem(id) {
    var name = prompt('Enter new name:');
    var price = prompt('Enter new price:');
    var stock = prompt('Enter new stock:');
    
    if (name && price && stock) {
        fetch('api/update_item.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: id,
                name: name,
                price: price,
                stock: stock
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error updating item');
            }
        });
    }
}

// Delete item
function deleteItem(id) {
    if (confirm('Are you sure you want to delete this item?')) {
        fetch('api/delete_item.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({id: id})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error deleting item');
            }
        });
    }
}

// Edit package
function editPackage(id) {
    var name = prompt('Enter new name:');
    var price = prompt('Enter new price (USD):');
    var duration = prompt('Enter new duration (days):');
    
    if (name && price && duration) {
        fetch('api/update_package.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                id: id,
                name: name,
                price: price,
                duration: duration
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error updating package');
            }
        });
    }
}

// Delete package
function deletePackage(id) {
    if (confirm('Are you sure you want to delete this package?')) {
        fetch('api/delete_package.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({id: id})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Error deleting package');
            }
        });
    }
}

// Client search for membership update
document.getElementById('update_client_search').addEventListener('keyup', function() {
    var searchTerm = this.value;
    if (searchTerm.length < 2) {
        document.getElementById('update_client_results').innerHTML = '';
        return;
    }
    
    fetch('api/search_clients.php?term=' + encodeURIComponent(searchTerm))
        .then(response => response.json())
        .then(data => {
            var resultsDiv = document.getElementById('update_client_results');
            resultsDiv.innerHTML = '';
            
            if (data.length > 0) {
                var ul = document.createElement('ul');
                ul.style.listStyle = 'none';
                ul.style.padding = '10px';
                ul.style.background = 'white';
                ul.style.border = '1px solid #ddd';
                ul.style.maxHeight = '200px';
                ul.style.overflowY = 'auto';
                
                data.forEach(function(client) {
                    var li = document.createElement('li');
                    li.style.padding = '8px';
                    li.style.cursor = 'pointer';
                    li.textContent = client.name + ' ' + (client.family_name || '') + ' - ' + client.phone;
                    li.onclick = function() {
                        document.getElementById('update_client_search').value = client.name;
                        document.getElementById('update_client_id').value = client.id;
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

// Search refunds
function searchRefunds() {
    var searchTerm = document.getElementById('refundSearch').value;
    var table = document.getElementById('refundsTable');
    var rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (var i = 0; i < rows.length; i++) {
        var clientName = rows[i].cells[0].textContent.toLowerCase();
        
        if (clientName.includes(searchTerm.toLowerCase())) {
            rows[i].style.display = '';
        } else {
            rows[i].style.display = 'none';
        }
    }
}
