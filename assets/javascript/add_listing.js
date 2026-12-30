window.addEventListener("load", function() {
    const page_loader     = document.getElementById('page-loader');
    const form            = document.getElementById('listing_form');
    const price           = document.getElementById('price');
    const min_price       = document.getElementById('min_price');
    const error_message   = document.getElementById('error');
    const image_upload    = document.getElementById('image_upload');
    const preview_grid    = document.getElementById('preview_grid');
    const upload_dropzone = document.getElementById('upload_dropzone');

    const MAX_IMAGES = 12;
    const MAX_SIZE   = 10 * 1024 * 1024;
    const ALLOWED    = ['image/jpeg', 'image/png'];

    let selected_files = [];
    let preview_urls   = [];

    // keep min price in sync with price
    price.addEventListener('input', () => {
        min_price.value = price.value;
    });

    // Set min price to price if greater
    min_price.addEventListener('input', () => {
        if(Number(min_price.value) > Number(price.value)) {
            min_price.value = price.value;
        }
    });

    // add chosen files, in the order the browser gives them
    image_upload.addEventListener('change', function (e) {
        const files = Array.from(e.target.files);
        let rejected = '';

        for (const file of files) {
            if (selected_files.length >= MAX_IMAGES) {
                rejected = 'You can only upload up to ' + MAX_IMAGES + ' pics.';
                break;
            }
            if (!ALLOWED.includes(file.type)) {
                rejected = 'Images must be JPG or PNG.';
                continue;
            }
            if (file.size > MAX_SIZE) {
                rejected = 'Each image must be 10MB or smaller.';
                continue;
            }
            selected_files.push(file);
        }

        error_message.innerText = rejected;
        update_previews();
        image_upload.value = '';
    });

    // build previews synchronously so the order always matches selected_files
    function update_previews() {
        preview_urls.forEach(url => URL.revokeObjectURL(url));
        preview_urls = [];
        preview_grid.innerHTML = '';

        selected_files.forEach((file, index) => {
            const url = URL.createObjectURL(file);
            preview_urls.push(url);

            const card = document.createElement('div');
            card.className = 'preview-card';

            const img = document.createElement('img');
            img.src = url;
            img.alt = 'Preview';

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'remove-img-button';
            btn.title = 'Remove image';
            btn.innerHTML = '<i class="ri-close-line"></i>';
            btn.addEventListener('click', () => remove_image(index));

            card.append(img, btn);
            preview_grid.appendChild(card);
        });

        upload_dropzone.style.display = selected_files.length >= MAX_IMAGES ? 'none' : 'flex';
    }

    function remove_image(index) {
        selected_files.splice(index, 1);
        update_previews();
    }

    // submit with FormData + fetch (no DataTransfer needed, works on phones)
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        error_message.innerText = '';

        if (selected_files.length === 0) {
            error_message.innerText = 'Please upload at least one image';
            return;
        }

        const btn = form.querySelector('.submit-button');
        btn.disabled = true;

        const fd = new FormData(form);
        fd.delete('images[]');
        selected_files.forEach(f => fd.append('images[]', f, f.name));
        fd.append('add_listing', '1');

        try {
            page_loader.style.display = 'block';
            const res = await fetch(window.location.href, { method: 'POST', body: fd });

            // PHP redirects on success (or if the session expired)
            if (res.redirected) {
                window.location.href = res.url;
                return;
            }

            // PHP re-rendered the page: show its error and take the fresh CSRF token
            const doc = new DOMParser().parseFromString(await res.text(), 'text/html');

            const msg = doc.getElementById('error');
            error_message.innerText = msg && msg.textContent.trim()
                ? msg.textContent.trim()
                : 'Something went wrong. Please try again.';

            const fresh = doc.querySelector('input[name="csrf_token"]');
            if (fresh) {
                form.querySelector('input[name="csrf_token"]').value = fresh.value;
            }
        } catch (err) {
            page_loader.style.display = 'none';
            error_message.innerText = 'Upload failed. Check your connection and try again.';
        } finally {
            btn.disabled = false;
        }
    })
});