(function ($) {
  'use strict';

  var defaultLabel = '';

  function renderResult(type, message) {
    var icon = type === 'success' ? '✓' : '✕';
    var className = type === 'success' ? 'is-success' : 'is-error';

    return (
      '<div class="powr-result ' +
      className +
      '">' +
      '<span class="powr-result__icon" aria-hidden="true">' +
      icon +
      '</span>' +
      '<p class="powr-result__message">' +
      $('<div>').text(message).html() +
      '</p>' +
      '</div>'
    );
  }

  function setLoading($btn, loading) {
    if (!defaultLabel) {
      defaultLabel = $btn.text().trim();
    }

    if (loading) {
      $btn
        .addClass('is-loading')
        .prop('disabled', true)
        .html(
          '<span class="powr-spinner" aria-hidden="true"></span> Testing…'
        );
      return;
    }

    $btn
      .removeClass('is-loading')
      .prop('disabled', false)
      .text(defaultLabel);
  }

  $(function () {
    var $btn = $('#powr-dir-test-connection');
    var $result = $('#powr-dir-test-result');

    if (!$btn.length) {
      return;
    }

    defaultLabel = $btn.text().trim();

    $btn.on('click', function () {
      $result.empty();
      setLoading($btn, true);

      $.post(powrDirAdmin.ajaxUrl, {
        action: 'powr_dir_test_connection',
        nonce: powrDirAdmin.nonce,
        base_url: $('#powr_api_base_url').val(),
        token: $('#powr_api_token').val(),
      })
        .done(function (response) {
          if (response && response.success) {
            $result.html(
              renderResult('success', response.data.message)
            );
          } else {
            var msg =
              (response && response.data && response.data.message) ||
              'Connection failed.';
            $result.html(renderResult('error', msg));
          }
        })
        .fail(function () {
          $result.html(
            renderResult('error', 'Request failed. Please try again.')
          );
        })
        .always(function () {
          setLoading($btn, false);
        });
    });
  });
})(jQuery);
