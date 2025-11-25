// Settings JavaScript

// Edit staff account
function editStaff(id) {
    // Create modal for editing
    var modal = document.createElement('div');
    modal.className = 'modal';
    modal.style.display = 'block';
    modal.innerHTML = `
        <div class="modal-content">
            <span class="close" onclick="this.parentElement.parentElement.remove()">&times;</span>
            <h2>Edit Staff Permissions</h2>
            <form id="editStaffForm">
                <input type="hidden" name="staff_id" value="${id}">
                <div class="form-group">
                    <label>Access Permissions</label>
                    <div class="checkbox-group">
                        <label><input type="checkbox" name="dashboard_access"> Dashboard</label>
                        <label><input type="checkbox" name="clients_access"> Clients</label>
                        <label><input type="checkbox" name="gym_access"> Gym</label>
                        <label><input type="checkbox" name="pos_access"> POS</label>
                        <label><input type="checkbox" name="reports_access"> Reports</label>
                        <label><input type="checkbox" name="packages_items_access"> Packages & Items</label>
                        <label><input type="checkbox" name="social_media_access"> Social Media</label>
                        <label><input type="checkbox" name="settings_access"> Settings</label>
                    </div>
                </div>
                <button type="submit" class="btn-primary">Update Permissions</button>
            </form>
        </div>
    `;
    document.body.appendChild(modal);
    
    // Handle form submission
    document.getElementById('editStaffForm').onsubmit = function(e) {
        e.preventDefault();
        
        var formData = new FormData(this);
        
        fetch('api/update_staff_permissions.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Permissions updated successfully!');
                location.reload();
            } else {
                alert('Error updating permissions');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error updating permissions');
        });
        
        modal.remove();
    };
}

// Delete staff account
function deleteStaff(id) {
    if (confirm('Are you sure you want to delete this staff account?')) {
        fetch('api/delete_staff.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({staff_id: id})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Staff account deleted successfully!');
                location.reload();
            } else {
                alert('Error deleting staff account');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error deleting staff account');
        });
    }
}

// Password strength checker
var passwordInput = document.querySelector('input[name="staff_password"]');
if (passwordInput) {
    passwordInput.addEventListener('keyup', function() {
        var strength = 0;
        var password = this.value;
        
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]+/)) strength++;
        if (password.match(/[A-Z]+/)) strength++;
        if (password.match(/[0-9]+/)) strength++;
        if (password.match(/[$@#&!]+/)) strength++;
        
        var strengthText = '';
        var strengthColor = '';
        
        switch(strength) {
            case 0:
            case 1:
                strengthText = 'Weak';
                strengthColor = 'red';
                break;
            case 2:
            case 3:
                strengthText = 'Medium';
                strengthColor = 'orange';
                break;
            case 4:
            case 5:
                strengthText = 'Strong';
                strengthColor = 'green';
                break;
        }
        
        // Show strength indicator
        var indicator = document.getElementById('password_strength');
        if (!indicator) {
            indicator = document.createElement('div');
            indicator.id = 'password_strength';
            indicator.style.marginTop = '5px';
            this.parentElement.appendChild(indicator);
        }
        
        indicator.textContent = 'Password Strength: ' + strengthText;
        indicator.style.color = strengthColor;
    });
}

// Theme preview
var themeInput = document.querySelector('input[name="theme_color"]');
if (themeInput) {
    themeInput.addEventListener('change', function() {
        document.documentElement.style.setProperty('--primary-color', this.value);
    });
}
