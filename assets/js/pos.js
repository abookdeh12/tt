// POS JavaScript

var cart = [];
var total = 0;

// Add item to cart
document.querySelectorAll('.item-card').forEach(function(card) {
    card.addEventListener('click', function() {
        if (this.classList.contains('out-of-stock')) {
            alert('This item is out of stock!');
            return;
        }
        
        var id = this.dataset.id;
        var name = this.dataset.name;
        var price = parseFloat(this.dataset.price);
        var stock = parseInt(this.dataset.stock);
        
        // Check if item already in cart
        var existingItem = cart.find(item => item.id == id);
        
        if (existingItem) {
            if (existingItem.quantity < stock) {
                existingItem.quantity++;
            } else {
                alert('Not enough stock!');
                return;
            }
        } else {
            cart.push({
                id: id,
                name: name,
                price: price,
                quantity: 1,
                stock: stock
            });
        }
        
        updateCart();
    });
});

// Update cart display
function updateCart() {
    var cartDiv = document.getElementById('cart-items');
    cartDiv.innerHTML = '';
    total = 0;
    
    cart.forEach(function(item, index) {
        var itemDiv = document.createElement('div');
        itemDiv.className = 'cart-item';
        itemDiv.innerHTML = `
            <div>
                <strong>${item.name}</strong><br>
                ${item.price.toLocaleString()} LBP x ${item.quantity}
            </div>
            <div>
                <button onclick="updateQuantity(${index}, -1)" class="btn-small">-</button>
                <span style="margin: 0 10px;">${item.quantity}</span>
                <button onclick="updateQuantity(${index}, 1)" class="btn-small">+</button>
                <button onclick="removeItem(${index})" class="btn-small btn-danger">×</button>
            </div>
        `;
        cartDiv.appendChild(itemDiv);
        
        total += item.price * item.quantity;
    });
    
    document.getElementById('cart-total').textContent = total.toLocaleString() + ' LBP';
}

// Update item quantity
function updateQuantity(index, change) {
    var item = cart[index];
    var newQuantity = item.quantity + change;
    
    if (newQuantity <= 0) {
        removeItem(index);
    } else if (newQuantity <= item.stock) {
        item.quantity = newQuantity;
        updateCart();
    } else {
        alert('Not enough stock!');
    }
}

// Remove item from cart
function removeItem(index) {
    cart.splice(index, 1);
    updateCart();
}

// Clear cart
function clearCart() {
    if (confirm('Are you sure you want to clear the cart?')) {
        cart = [];
        updateCart();
    }
}

// Checkout
function checkout() {
    if (cart.length === 0) {
        alert('Cart is empty!');
        return;
    }
    
    var clientId = document.getElementById('pos_client_id').value;
    
    // Create form and submit
    var form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="checkout" value="1">
        <input type="hidden" name="cart_data" value='${JSON.stringify(cart)}'>
        <input type="hidden" name="total_amount" value="${total}">
        <input type="hidden" name="client_id" value="${clientId}">
    `;
    document.body.appendChild(form);
    form.submit();
}

// Checkout as Debt
function checkoutAsDebt() {
    if (cart.length === 0) {
        alert('Cart is empty!');
        return;
    }
    
    var clientId = document.getElementById('pos_client_id').value;
    var clientName = document.getElementById('client_search_pos').value;
    
    if (!clientId || !clientName) {
        alert('Please select a client for debt transaction!');
        document.getElementById('client_search_pos').focus();
        return;
    }
    
    // Generate description from cart items
    var description = 'POS Items: ';
    cart.forEach(function(item, index) {
        if (index > 0) description += ', ';
        description += item.name + ' x' + item.quantity;
    });
    
    // Create form and submit as debt
    var form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="add_debt" value="1">
        <input type="hidden" name="debt_client_id" value="${clientId}">
        <input type="hidden" name="debt_amount" value="${total}">
        <input type="hidden" name="debt_description" value="${description}">
        <input type="hidden" name="cart_data" value='${JSON.stringify(cart)}'>
    `;
    document.body.appendChild(form);
    form.submit();
}

// Client search for POS
document.getElementById('client_search_pos').addEventListener('keyup', function() {
    var searchTerm = this.value;
    if (searchTerm.length < 2) {
        return;
    }
    
    fetch('search_clients.php?term=' + encodeURIComponent(searchTerm))
        .then(response => response.json())
        .then(data => {
            if (data.length > 0) {
                var client = data[0];
                document.getElementById('pos_client_id').value = client.id;
                
                // Add debt indicator emoji if client has debt
                var debtIndicator = client.total_debt > 0 ? '💳 ' : '';
                var displayName = debtIndicator + client.name;
                
                this.value = displayName;
                
                // Change input style if client has debt
                if (client.total_debt > 0) {
                    this.style.color = '#dc3545';
                    this.style.fontWeight = 'bold';
                    this.title = 'Client has debt: ' + parseInt(client.total_debt).toLocaleString() + ' LBP';
                } else {
                    this.style.color = '';
                    this.style.fontWeight = '';
                    this.title = '';
                }
            }
        })
        .catch(error => console.error('Error:', error));
});

// Client search for debt
document.getElementById('debt_client_search').addEventListener('keyup', function() {
    var searchTerm = this.value;
    if (searchTerm.length < 2) {
        return;
    }
    
    fetch('search_clients.php?term=' + encodeURIComponent(searchTerm))
        .then(response => response.json())
        .then(data => {
            if (data.length > 0) {
                var client = data[0];
                document.getElementById('debt_client_id').value = client.id;
                
                // Add debt indicator emoji if client has debt
                var debtIndicator = client.total_debt > 0 ? '💳 ' : '';
                var displayName = debtIndicator + client.name;
                
                this.value = displayName;
                
                // Change input style if client has debt
                if (client.total_debt > 0) {
                    this.style.color = '#dc3545';
                    this.style.fontWeight = 'bold';
                    this.title = 'Client has existing debt: ' + parseInt(client.total_debt).toLocaleString() + ' LBP';
                } else {
                    this.style.color = '';
                    this.style.fontWeight = '';
                    this.title = '';
                }
            }
        })
        .catch(error => console.error('Error:', error));
});

// Show debt modal
function showDebtModal() {
    document.getElementById('debtModal').style.display = 'block';
}

// Close modal
document.querySelector('.close').onclick = function() {
    document.getElementById('debtModal').style.display = 'none';
}

// Export debts to Excel
function exportDebts() {
    var table = document.querySelector('.data-table');
    var rows = table.querySelectorAll('tr');
    var csvContent = "data:text/csv;charset=utf-8,";
    
    csvContent += "BDE Gym System - Debts Report\n";
    csvContent += "Date: " + new Date().toLocaleDateString() + "\n\n";
    
    rows.forEach(function(row, index) {
        var cols = row.querySelectorAll(index === 0 ? 'th' : 'td');
        var rowData = [];
        cols.forEach(function(col, colIndex) {
            // Skip the last column (actions)
            if (colIndex < cols.length - 1) {
                rowData.push('"' + col.textContent.replace(/"/g, '""') + '"');
            }
        });
        csvContent += rowData.join(",") + "\n";
    });
    
    // Calculate total debt
    var totalDebt = 0;
    for (var i = 1; i < rows.length; i++) {
        var amountText = rows[i].querySelectorAll('td')[1].textContent;
        var amount = parseFloat(amountText.replace(/[^0-9.-]+/g, ""));
        totalDebt += amount;
    }
    
    csvContent += "\n";
    csvContent += "Total Debt," + totalDebt.toLocaleString() + " LBP\n";
    
    var encodedUri = encodeURI(csvContent);
    var link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", "debts_" + new Date().toISOString().split('T')[0] + ".csv");
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
