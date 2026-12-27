document.addEventListener("DOMContentLoaded", function() {
  fetch('php/check_session.php')
    .then(response => response.json())
    .then(data => {
      if (data.logged_in) {
        const nav = document.querySelector('nav');
        if (nav) {
          const adminDiv = document.createElement('div');
          adminDiv.className = 'admin-nav-info';
          adminDiv.style.cssText = 'display: flex; align-items: center; gap: 15px; margin-left: auto; padding-right: 20px;';
          
          adminDiv.innerHTML = `
            <div style="display: flex; align-items: center; gap: 6px; color: white;">
              <i class="fa-solid fa-user-shield" style="color: #ffd700;"></i>
              <span style="font-weight: bold;">${data.username}</span>
            </div>
            <a href="php/admin_dashboard.php" style="background: rgba(255,255,255,0.2); padding: 5px 10px; border-radius: 4px; color: white; text-decoration: none; font-size: 14px;">
              <i class="fa-solid fa-gauge"></i> Dashboard
            </a>
            <a href="php/logout.php" style="background: #d9534f; padding: 5px 10px; border-radius: 4px; color: white; text-decoration: none; font-size: 14px;">
              <i class="fa-solid fa-right-from-bracket"></i> Log out
            </a>
          `;
          
          nav.appendChild(adminDiv);
        }
      }
    })
    .catch(error => console.error('Error checking session:', error));
});