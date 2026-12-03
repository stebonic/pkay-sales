// Progressive enhancements (kept external so the strict CSP does not block inline handlers).
document.addEventListener('DOMContentLoaded', function () {
  // Image fallback when a product image is missing/broken.
  document.querySelectorAll('img[data-fallback]').forEach(function (img) {
    img.addEventListener('error', function () {
      img.src = img.getAttribute('data-fallback');
    }, { once: true });
  });

  // Auto-submit a form when a marked control changes (e.g. delivery option).
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () {
      if (el.form) {
        el.form.submit();
      }
    });
  });
});
