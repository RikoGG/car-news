// js/script.js
// Simple client-side helpers
document.addEventListener('DOMContentLoaded', function(){
  // example: attach confirm to delete link-buttons if needed
  document.querySelectorAll('.link-button').forEach(function(btn){
    btn.addEventListener('click', function(e){
      if (!confirm('Are you sure?')) e.preventDefault();
    });
  });
});
// js/script.js
document.addEventListener('DOMContentLoaded', function(){
  // Sidebar toggle (improved)
  var toggle = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('adminSidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', function(){
      sidebar.classList.toggle('collapsed');
      // move content margin handled by CSS sibling selector
    });
  }

  // small: open site button
  document.querySelectorAll('.nav-open-site').forEach(a=>{
    a.setAttribute('target','_blank');
    a.setAttribute('rel','noopener noreferrer');
    });
  }
});

