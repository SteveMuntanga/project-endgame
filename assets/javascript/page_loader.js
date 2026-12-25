window.addEventListener('load', () => {
    
    const page_loader = document.getElementById("page-loader");

    // Show loader when leaving
    window.addEventListener('beforeunload', () => {
        page_loader.style.display = "block";
    });

    // Hide loader when page is shown (including back navigation)
    window.addEventListener('pageshow', (event) => {
        page_loader.style.display = "none";
    });

});