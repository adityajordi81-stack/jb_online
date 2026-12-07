document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const button = event.target.closest('[data-password-toggle]');
    if (button) {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        if (input instanceof HTMLInputElement) {
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(showPassword));
            button.textContent = showPassword ? 'Sembunyikan' : 'Lihat';
        }
        return;
    }

    const galleryButton = event.target.closest('[data-gallery-image]');
    if (galleryButton) {
        const image = document.getElementById('listing-modal-image');
        const thumbnails = document.getElementById('listing-modal-thumbnails');
        if (image instanceof HTMLImageElement && thumbnails && thumbnails.contains(galleryButton)) {
            image.src = galleryButton.dataset.galleryImage || '';
            image.alt = galleryButton.dataset.galleryAlt || 'Foto akun';
            thumbnails.querySelectorAll('[data-gallery-image]').forEach((thumbnail) => {
                thumbnail.classList.toggle('is-active', thumbnail === galleryButton);
                thumbnail.setAttribute('aria-pressed', String(thumbnail === galleryButton));
            });
        }
        return;
    }

    if (!(event.target instanceof Element)) {
        return;
    }

    const detailButton = event.target.closest('[data-listing-detail]');
    if (detailButton) {
        const modal = document.getElementById('listing-modal');
        if (!(modal instanceof HTMLDialogElement)) {
            return;
        }

        const image = document.getElementById('listing-modal-image');
        const title = document.getElementById('listing-modal-title');
        const game = document.getElementById('listing-modal-game');
        const description = document.getElementById('listing-modal-description');
        const price = document.getElementById('listing-modal-price');
        const whatsapp = document.getElementById('listing-modal-whatsapp');
        const thumbnails = document.getElementById('listing-modal-thumbnails');
        const galleryImages = JSON.parse(detailButton.dataset.images || '[]');

        if (image instanceof HTMLImageElement) {
            image.src = galleryImages[0] || detailButton.dataset.image || '';
            image.alt = 'Gambar ' + (detailButton.dataset.title || 'akun');
        }
        if (thumbnails) {
            thumbnails.replaceChildren();
            thumbnails.hidden = galleryImages.length < 2;
            galleryImages.forEach((source, index) => {
                const thumbnail = document.createElement('button');
                thumbnail.type = 'button';
                thumbnail.className = 'listing-modal-thumbnail' + (index === 0 ? ' is-active' : '');
                thumbnail.dataset.galleryImage = source;
                thumbnail.dataset.galleryAlt = 'Gambar ' + (detailButton.dataset.title || 'akun');
                thumbnail.setAttribute('aria-label', 'Lihat foto ' + (index + 1));
                thumbnail.setAttribute('aria-pressed', String(index === 0));

                const thumbnailImage = document.createElement('img');
                thumbnailImage.src = source;
                thumbnailImage.alt = '';
                thumbnailImage.loading = 'lazy';
                thumbnail.append(thumbnailImage);
                thumbnails.append(thumbnail);
            });
        }
        if (title) title.textContent = detailButton.dataset.title || '';
        if (game) game.textContent = detailButton.dataset.game || '';
        if (description) description.textContent = detailButton.dataset.description || '';
        if (price) price.textContent = detailButton.dataset.price || '';
        if (whatsapp instanceof HTMLAnchorElement) whatsapp.href = detailButton.dataset.whatsapp || '#';

        modal.showModal();
        document.body.classList.add('modal-open');
        return;
    }

    if (event.target.closest('[data-modal-close]')) {
        const modal = document.getElementById('listing-modal');
        if (modal instanceof HTMLDialogElement) modal.close();
    }
});

document.addEventListener('close', (event) => {
    if (event.target instanceof HTMLDialogElement) {
        document.body.classList.remove('modal-open');
    }
});

document.addEventListener('click', (event) => {
    const modal = document.getElementById('listing-modal');
    if (!(modal instanceof HTMLDialogElement) || event.target !== modal) {
        return;
    }
    modal.close();
});
