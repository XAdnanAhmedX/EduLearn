// EduLearn LMS - Global JavaScript Logic
/* This file handles common interactions across the platform. 
   It's designed to be simple and easy for beginners to read. */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Lucide Icons
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // 2. Handle missing page links with a friendly message
    // This makes the prototype feel "working" even if some pages aren't built yet.
    const allLinks = document.querySelectorAll('a');
    allLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            const href = link.getAttribute('href');
            
            // If the link is empty or just "#", show a message
            if (!href || href === '#') {
                e.preventDefault();
                alert("This feature is coming soon! Our team is working hard to bring it to you.");
            }
        });
    });

    // 3. Handle Logout specifically
    const logoutLinks = document.querySelectorAll('.btn-danger');
    logoutLinks.forEach(link => {
        if (link.innerText.includes('Logout')) {
            link.addEventListener('click', (e) => {
                const confirmed = confirm("Are you sure you want to logout?");
                if (!confirmed) {
                    e.preventDefault();
                }
            });
        }
    });

    // 4. Role Selection Logic (Simple demo)
    // You can add more interactive logic here as the project grows.
});

// Helper function to show a notification
function showNotification(message, type = 'success') {
    const color = type === 'success' ? '#10b981' : '#ef4444';
    console.log(`%c Notification: ${message}`, `color: white; background: ${color}; padding: 4px; border-radius: 4px;`);
    alert(message);
}
