var openModalLinks = document.getElementsByClassName("open-modal");
var closeModalLinks = document.getElementsByClassName("form-modal-close");
var overlay = document.getElementsByClassName("overlay")[0];

for (var i = 0; i < openModalLinks.length; i++) {
  var modalLink = openModalLinks[i];

  modalLink.addEventListener("click", function (event) {
    event.preventDefault();
    var modalId = event.currentTarget.getAttribute("data-for");

    var modal = document.getElementById(modalId);
    modal.setAttribute("style", "display: block");
    overlay.setAttribute("style", "display: block");

  });
}

function closeModal(event) {
  var modal = event.currentTarget.parentElement;

  modal.removeAttribute("style");
  overlay.removeAttribute("style");
}

for (var j = 0; j < closeModalLinks.length; j++) {
  var closeModalLink = closeModalLinks[j];

  closeModalLink.addEventListener("click", closeModal)
}

if (typeof jQuery !== "undefined") jQuery(function ($) {
  var form = $('#login-form');
  var requestError = $('#login-request-error');
  var submitButton = form.find('button[type="submit"]');

  if ($('#enter-form').is(':visible')) {
    $('.overlay').show();
  }

  form.on('beforeSubmit', function () {
    requestError.prop('hidden', true);
    submitButton.prop('disabled', true);
    $.ajax({
      url: form.attr('action'),
      type: 'POST',
      data: form.serialize(),
      dataType: 'json'
    }).done(function (result) {
      if (result.redirect) {
        window.location.assign(result.redirect);
      } else {
        form.yiiActiveForm('updateMessages', result.errors, true);
      }
    }).fail(function () {
      requestError.text('Не удалось выполнить вход. Попробуйте ещё раз.').prop('hidden', false);
    }).always(function () {
      submitButton.prop('disabled', false);
    });
    return false;
  });
});
