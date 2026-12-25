/* side bar open/close script */
window.addEventListener("load", function() {
  sidebar = document.getElementById("sidebar");
  mask = document.getElementById("mask");
  hamburger = document.getElementById("hamburger");
  
  function show_sidebar() {
    mask.style.display = "block"; // Show the mask first to allow opacity change
    requestAnimationFrame(() => {
      mask.style.opacity = "0.7"; // Set the opacity after the display
      mask.offsetHeight; // 
      sidebar.style.left = "0px"; // Slide the sidebar in
    });
  }
  
  function hide_sidebar() {
    sidebar.style.left = "-100%";
    mask.style.opacity = "0";
    
    setTimeout(() => {
      if (mask.style.opacity === '0') {
        mask.style.display = 'none';
      }
    }, 300); // Match with the CSS transition duration
  }
  
  // Add event listeners
  hamburger.addEventListener("click", () => {
    show_sidebar();
  });
  
  mask.addEventListener("click", () => {
    hide_sidebar();
  });
});
