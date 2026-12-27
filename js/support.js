// JavaScript para sa pag-abli ug pag-sirado sa modal
document.addEventListener("DOMContentLoaded", function() {
  const modal = document.getElementById("messageModal");
  const btn = document.getElementById("openModalBtn");
  const span = document.getElementById("closeModalBtn");

  if (btn) {
    btn.onclick = function() { 
      modal.style.display = "block"; 
    }
  }

  if (span) {
    span.onclick = function() { 
      modal.style.display = "none"; 
    }
  }

  window.onclick = function(event) { 
    if (event.target == modal) { 
      modal.style.display = "none"; 
    } 
  }
});