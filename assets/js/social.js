// Social Media JavaScript

// Show tab
function showTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(function(tab) {
        tab.classList.remove('active');
    });
    
    // Remove active from all buttons
    document.querySelectorAll('.tab-button').forEach(function(btn) {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName + '_tab').classList.add('active');
    
    // Mark button as active
    event.target.classList.add('active');
}

// Send bulk WhatsApp messages
function sendBulkMessages() {
    var message = document.getElementById('message_text').value;
    var targetGroup = document.getElementById('target_group').value;
    
    if (!message) {
        alert('Please enter a message');
        return;
    }
    
    if (!targetGroup) {
        alert('Please select a target group');
        return;
    }
    
    // Show progress
    document.getElementById('sending_progress').style.display = 'block';
    
    // Get phone numbers based on target group
    fetch('get_phone_numbers.php?group=' + targetGroup)
        .then(response => response.json())
        .then(data => {
            if (data.phones && data.phones.length > 0) {
                var total = data.phones.length;
                var sent = 0;
                
                // Send messages one by one
                data.phones.forEach(function(phone, index) {
                    setTimeout(function() {
                        // Format message
                        var encodedMessage = encodeURIComponent(message);
                        var whatsappUrl = 'https://wa.me/' + phone + '?text=' + encodedMessage;
                        
                        // Open WhatsApp in new tab
                        window.open(whatsappUrl, '_blank');
                        
                        sent++;
                        
                        // Update progress
                        var progress = (sent / total) * 100;
                        document.getElementById('progress_fill').style.width = progress + '%';
                        document.getElementById('progress_text').textContent = sent + ' / ' + total;
                        
                        if (sent === total) {
                            setTimeout(function() {
                                alert('All messages sent!');
                                document.getElementById('sending_progress').style.display = 'none';
                                
                                // Save to database
                                fetch('api/save_message_log.php', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                    },
                                    body: JSON.stringify({
                                        message: message,
                                        target_group: targetGroup,
                                        recipients_count: total
                                    })
                                });
                            }, 1000);
                        }
                    }, index * 2000); // 2 second delay between messages
                });
            } else {
                alert('No phone numbers found for selected group');
                document.getElementById('sending_progress').style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error fetching phone numbers');
            document.getElementById('sending_progress').style.display = 'none';
        });
}

// Auto-save message draft
var draftTimeout;
document.getElementById('message_text').addEventListener('keyup', function() {
    clearTimeout(draftTimeout);
    var message = this.value;
    
    draftTimeout = setTimeout(function() {
        localStorage.setItem('message_draft', message);
    }, 1000);
});

// Load draft on page load
window.onload = function() {
    var draft = localStorage.getItem('message_draft');
    if (draft) {
        document.getElementById('message_text').value = draft;
    }
};
