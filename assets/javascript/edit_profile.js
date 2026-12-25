window.addEventListener("load", function() {
    function setupImagePreview(inputId, gridId, dropzoneId) {
        const input = document.getElementById(inputId);
        const previewGrid = document.getElementById(gridId);
        const dropzone = document.getElementById(dropzoneId);

        input.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;

            // Clear any existing preview
            previewGrid.innerHTML = '';

            const reader = new FileReader();
            reader.onload = function (e) {
                // Create card matching your CSS
                const card = document.createElement('div');
                card.className = 'preview-card';

                const img = document.createElement('img');
                img.src = e.target.result;
                img.alt = 'Selected preview';

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'remove-img-button';
                removeBtn.innerHTML = '&times;';

                // Remove image and restore upload dropzone
                removeBtn.addEventListener('click', function () {
                    input.value = ''; // Reset file input
                    previewGrid.innerHTML = '';
                    dropzone.style.display = 'flex';
                });

                card.appendChild(img);
                card.appendChild(removeBtn);
                previewGrid.appendChild(card);

                // Hide the dropzone while an image is selected
                dropzone.style.display = 'none';
            };

            reader.readAsDataURL(file);
        });
    }

    // Initialize both uploaders
    setupImagePreview('profile_image_upload', 'profile_preview_grid', 'profile_dropzone');
    setupImagePreview('cover_image_upload', 'cover_preview_grid', 'cover_dropzone');
});