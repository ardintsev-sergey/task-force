const FILE_TYPES = ['gif', 'jpg', 'jpeg', 'png'];
const overlay = document.querySelector('.overlay');
const popup = document.querySelector('.pop-up');
const imgPreviewElement = document.querySelector('.avatar-preview');

const actionButtons = document.querySelectorAll('.action-btn');

actionButtons.forEach(function (el) {
    el.addEventListener('click', function (evt) {
        evt.preventDefault();
        const modalType = evt.currentTarget.dataset.action;
        const modal = document.querySelector('.pop-up--' + modalType);
        if (!modal || !overlay) return;
        modal.classList.remove('pop-up--close');
        modal.classList.add('pop-up--open');
        overlay.classList.add('db');
    })
});

const buttonsClose = document.querySelectorAll('.button--close');

buttonsClose.forEach(function (el) {
    el.addEventListener('click', function (evt) {
        const modalOpen = document.querySelector('.pop-up--open');
        if (!modalOpen || !overlay) return;
        modalOpen.classList.remove('pop-up--open');
        modalOpen.classList.add('pop-up--close');
        overlay.classList.remove('db');

    })
});

let buttonInput = document.querySelector('#button-input');

if (buttonInput) {
    buttonInput.addEventListener('change', function (evt) {
        const file = evt.target.files[0];
        const fileName = file.name.toLowerCase();

        const matches = FILE_TYPES.some(function (it) {
            return fileName.endsWith(it);
        });
        if (matches) {
            const reader = new FileReader();
            reader.addEventListener('load', function () {
                imgPreviewElement.src = reader.result;
            });
            reader.readAsDataURL(file);
        }
    });
}

document.querySelectorAll('.active-stars[data-rating-input]').forEach(function (starRating) {
    const input = document.querySelector(starRating.dataset.ratingInput);
    const stars = starRating.querySelectorAll('[data-rating]');
    stars.forEach(function (star) {
        star.addEventListener('click', function () {
            const rating = Number(star.dataset.rating);
            input.value = rating;
            stars.forEach(function (item) {
                const value = Number(item.dataset.rating);
                item.querySelector('span').classList.toggle('fill-star', value <= rating);
                item.setAttribute('aria-pressed', String(value === rating));
            });
            input.dispatchEvent(new Event('change', {bubbles: true}));
        });
    });
});
