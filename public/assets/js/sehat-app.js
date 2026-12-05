/**
 * Sehat UI — shared Select2, Flatpickr, validation, AJAX list/form helpers.
 * Requires: jQuery, Select2, Flatpickr, SweetAlert2 (loaded before this file).
 */
(function (window, document, $) {
  'use strict';

  if (!$) {
    console.error('SehatUI requires jQuery.');
    return;
  }

  var csrfToken = function () {
    return $('meta[name="csrf-token"]').attr('content') || '';
  };

  var listXhrs = {};

  var SehatUI = {
    /** Display format used by Flatpickr inputs: dd-mm-yyyy */
    DATE_DISPLAY: 'd-m-Y',

    pad2: function (n) {
      return String(n).padStart(2, '0');
    },

    /** Format a Date as dd-mm-yyyy for UI inputs. */
    formatDisplayDate: function (d) {
      if (!(d instanceof Date) || isNaN(d.getTime())) {
        return '';
      }
      return this.pad2(d.getDate()) + '-' + this.pad2(d.getMonth() + 1) + '-' + d.getFullYear();
    },

    /** Format a Date as yyyy-mm-dd for comparisons / min-max attrs. */
    formatStorageDate: function (d) {
      if (!(d instanceof Date) || isNaN(d.getTime())) {
        return '';
      }
      return d.getFullYear() + '-' + this.pad2(d.getMonth() + 1) + '-' + this.pad2(d.getDate());
    },

    todayDisplay: function () {
      return this.formatDisplayDate(new Date());
    },

    todayStorage: function () {
      return this.formatStorageDate(new Date());
    },

    /**
     * Accept system dates: dd-mm-yyyy (preferred), yyyy-mm-dd, or parseable strings.
     */
    isValidSehatDate: function (value) {
      var dateVal = String(value || '').trim();
      if (!dateVal) {
        return false;
      }

      var dmy = dateVal.match(/^(\d{2})-(\d{2})-(\d{4})$/);
      if (dmy) {
        var day = parseInt(dmy[1], 10);
        var month = parseInt(dmy[2], 10);
        var year = parseInt(dmy[3], 10);
        var d = new Date(year, month - 1, day);
        return d.getFullYear() === year && d.getMonth() === month - 1 && d.getDate() === day;
      }

      if (/^\d{4}-\d{2}-\d{2}/.test(dateVal)) {
        var parsed = Date.parse(dateVal);
        return !isNaN(parsed);
      }

      return !isNaN(Date.parse(dateVal));
    },

    init: function (root) {
      var $root = root ? $(root) : $(document);
      this.select2($root);
      this.datepicker($root);
      this.bindAmountFields($root);
      this.bindAjaxForms($root);
      this.bindLiveValidation($root);
      this.bindDeletes($root);
      this.bindLists($root);
      this.bindFilterPanels($root);
      this.bindModals($root);
      this.passwordToggles($root);
      this.bindPatientForms($root);
      this.bindCreatePanels($root);
      return this;
    },

    /* ——— Password show / hide ——— */
    passwordToggles: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);

      $scope.find('input[type="password"], input[data-sehat-password-field]').each(function () {
        self.enhancePasswordField($(this));
      });

      if (!$(document).data('sehat-password-toggle-bound')) {
        $(document).data('sehat-password-toggle-bound', true);
        $(document).on('click.sehatPasswordToggle', '[data-sehat-password-toggle]', function (e) {
          e.preventDefault();
          e.stopPropagation();
          self.togglePasswordVisibility($(this));
        });
      }
    },

    enhancePasswordField: function ($input) {
      $input = $($input);
      if (!$input.length || $input.data('sehat-password-enhanced')) {
        return;
      }
      if ($input.is('[data-sehat-no-password-toggle]')) {
        return;
      }

      // Already wrapped (e.g. re-init)
      if ($input.parent().hasClass('sehat-password-wrap')) {
        $input.data('sehat-password-enhanced', true);
        $input.attr('data-sehat-password-field', '1');
        return;
      }

      $input.attr('data-sehat-password-field', '1');
      $input.data('sehat-password-enhanced', true);
      $input.addClass('sehat-password-input');

      var $wrap = $('<div class="sehat-password-wrap"></div>');
      $input.after($wrap);
      $wrap.append($input);

      var $btn = $(
        '<button type="button" class="sehat-password-toggle" data-sehat-password-toggle' +
          ' aria-label="Show password" title="Show password">' +
          '<i class="bi bi-eye" aria-hidden="true"></i>' +
          '</button>'
      );
      $wrap.append($btn);
    },

    togglePasswordVisibility: function ($btn) {
      $btn = $($btn);
      var $wrap = $btn.closest('.sehat-password-wrap');
      var $input = $wrap.find('input[data-sehat-password-field], input.sehat-password-input').first();
      if (!$input.length) {
        $input = $wrap.find('input').first();
      }
      if (!$input.length) {
        return;
      }

      var showing = $input.attr('type') === 'text';
      var nextType = showing ? 'password' : 'text';
      $input.attr('type', nextType);

      var $icon = $btn.find('i');
      if (nextType === 'text') {
        $icon.removeClass('bi-eye').addClass('bi-eye-slash');
        $btn.attr({ 'aria-label': 'Hide password', title: 'Hide password' });
      } else {
        $icon.removeClass('bi-eye-slash').addClass('bi-eye');
        $btn.attr({ 'aria-label': 'Show password', title: 'Show password' });
      }
    },

    /* ——— Select2 ——— */
    select2: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);

      $scope.find('select.js-select2, select[data-sehat-select2]').each(function () {
        var $el = $(this);

        if ($el.hasClass('select2-hidden-accessible')) {
          try {
            $el.select2('destroy');
          } catch (e) {
            /* ignore */
          }
        }

        var $modal = $el.closest('.modal');
        var $filterPanel = $el.closest('[data-sehat-filter-panel]');
        var placeholder = $el.data('placeholder') || $el.find('option[value=""]').text() || 'Select';
        var allowClear = $el.data('allow-clear');
        if (typeof allowClear === 'undefined') {
          allowClear = $el.find('option[value=""]').length > 0 && !$el.prop('multiple');
        } else if (allowClear === 'false' || allowClear === 0 || allowClear === '0') {
          allowClear = false;
        } else {
          allowClear = !!allowClear;
        }

        // Modals need local parent; filter-panel selects use body so menus aren't clipped
        var $dropdownParent = $modal.length ? $modal : $(document.body);

        var options = {
          theme: 'bootstrap-5',
          width: '100%',
          placeholder: placeholder,
          allowClear: !!allowClear,
          dropdownParent: $dropdownParent,
        };

        if ($filterPanel.length) {
          options.dropdownCssClass = 'sehat-select2-filter-dropdown';
        }

        if ($el.data('sehat-ajax-url')) {
          options.ajax = {
            url: $el.data('sehat-ajax-url'),
            dataType: 'json',
            delay: 250,
            data: function (params) {
              return { q: params.term || '', page: params.page || 1 };
            },
            processResults: function (data) {
              return {
                results: data.results || data.data || [],
                pagination: { more: !!(data.pagination && data.pagination.more) },
              };
            },
          };
          options.minimumInputLength = parseInt($el.data('minimum-input-length') || 0, 10);
        }

        $el.select2(options);

        // Multi-select: Select2's resizeSearch can shove the placeholder right — pin it left
        if ($el.prop('multiple')) {
          var pinSearch = function () {
            window.setTimeout(function () {
              self.fixMultiSelectSearch($el);
            }, 0);
          };
          pinSearch();
          $el.off('.sehatMultiFix')
            .on('select2:open.sehatMultiFix select2:close.sehatMultiFix select2:select.sehatMultiFix select2:unselect.sehatMultiFix select2:clear.sehatMultiFix change.sehatMultiFix', pinSearch);
        }
      });
    },

    fixMultiSelectSearch: function ($el) {
      $el = $($el);
      var $search = $el.next('.select2-container').find('.select2-selection--multiple .select2-search__field');
      if (!$search.length) {
        return;
      }
      $search.css({
        width: '100%',
        maxWidth: '100%',
        minWidth: '0',
        margin: '0',
        float: 'none',
        textAlign: 'left',
        direction: 'ltr',
      });
      $search.closest('.select2-search, .select2-search--inline').css({
        width: '100%',
        maxWidth: '100%',
        float: 'none',
        display: 'block',
        textAlign: 'left',
      });
    },

    destroySelect2: function ($el) {
      $el = $($el);
      if ($el.hasClass('select2-hidden-accessible')) {
        try {
          $el.select2('destroy');
        } catch (e) {
          /* ignore */
        }
      }
    },

    /* ——— Flatpickr ——— */
    datepicker: function ($root) {
      var $scope = $root && $root.jquery ? $root : $($root || document);

      $scope.find('.js-datepicker, [data-sehat-datepicker]').each(function () {
        var el = this;
        if (el._flatpickr) {
          el._flatpickr.destroy();
        }

        var format = el.getAttribute('data-date-format') || 'd-m-Y';
        var maxDateAttr = el.getAttribute('data-max-date');
        var minDateAttr = el.getAttribute('data-min-date');
        var options = {
          dateFormat: format,
          allowInput: true,
          disableMobile: false,
          altInput: !!el.getAttribute('data-alt-format'),
          altFormat: el.getAttribute('data-alt-format') || 'd-m-Y',
        };
        if (maxDateAttr) {
          options.maxDate = maxDateAttr === 'today' ? 'today' : maxDateAttr;
        }
        if (minDateAttr) {
          options.minDate = minDateAttr === 'today' ? 'today' : minDateAttr;
        }
        flatpickr(el, options);
      });

      $scope.find('[data-sehat-daterange]').each(function () {
        var wrap = this;
        var fromSel = wrap.getAttribute('data-from') || '[name="from"]';
        var toSel = wrap.getAttribute('data-to') || '[name="to"]';
        var from = wrap.querySelector(fromSel);
        var to = wrap.querySelector(toSel);
        var rangeInput = wrap.querySelector('.js-daterange, [data-sehat-range-input]');
        if (!from || !to) {
          return;
        }

        var format = wrap.getAttribute('data-date-format') || 'd-m-Y';

        // Single range picker (preferred) — syncs hidden/visible from + to fields.
        if (rangeInput) {
          if (rangeInput._flatpickr) {
            rangeInput._flatpickr.destroy();
          }

          var defaultDates = [];
          var fromVal = (from.value || rangeInput.getAttribute('data-date-from') || '').trim();
          var toVal = (to.value || rangeInput.getAttribute('data-date-to') || '').trim();
          if (fromVal) {
            defaultDates.push(fromVal);
          }
          if (toVal) {
            defaultDates.push(toVal);
          }

          flatpickr(rangeInput, {
            mode: 'range',
            dateFormat: format,
            allowInput: false,
            disableMobile: true,
            defaultDate: defaultDates.length ? defaultDates : null,
            onChange: function (selectedDates, _dateStr, instance) {
              if (selectedDates.length === 2) {
                from.value = instance.formatDate(selectedDates[0], format);
                to.value = instance.formatDate(selectedDates[1], format);
                $(from).trigger('change');
                $(to).trigger('change');
                $(rangeInput).trigger('change');
              } else if (selectedDates.length === 1) {
                from.value = instance.formatDate(selectedDates[0], format);
                to.value = '';
              } else {
                from.value = '';
                to.value = '';
                $(from).trigger('change');
                $(to).trigger('change');
                $(rangeInput).trigger('change');
              }
            },
            onReady: function (selectedDates, _dateStr, instance) {
              if (selectedDates.length === 2) {
                from.value = instance.formatDate(selectedDates[0], format);
                to.value = instance.formatDate(selectedDates[1], format);
              }
            },
          });

          return;
        }

        // Legacy: two linked single-date pickers.
        if (from._flatpickr) from._flatpickr.destroy();
        if (to._flatpickr) to._flatpickr.destroy();

        var fromPicker = flatpickr(from, {
          dateFormat: format,
          allowInput: true,
          onChange: function (selected) {
            if (selected[0]) {
              toPicker.set('minDate', selected[0]);
            }
          },
        });
        var toPicker = flatpickr(to, {
          dateFormat: format,
          allowInput: true,
          onChange: function (selected) {
            if (selected[0]) {
              fromPicker.set('maxDate', selected[0]);
            }
          },
        });
      });
    },

    /* ——— Validation ——— */
    fieldDisplayTarget: function ($field) {
      $field = $($field);
      if ($field.is('[data-patient-name-input]') && $field.prop('hidden')) {
        var $nameSelect = $field.closest('[data-patient-name-wrap]').find('[data-patient-name-select]');
        if ($nameSelect.length && $nameSelect.hasClass('select2-hidden-accessible')) {
          return $nameSelect.next('.select2-container');
        }
        if ($nameSelect.length && !$nameSelect.prop('hidden')) {
          return $nameSelect;
        }
      }
      if ($field.hasClass('select2-hidden-accessible')) {
        return $field.next('.select2-container');
      }
      return $field;
    },

    clearFieldError: function ($field) {
      $field = $($field);
      if (!$field.length) {
        return;
      }
      $field.removeClass('is-invalid');
      var $target = this.fieldDisplayTarget($field);
      $target.removeClass('is-invalid');
      var $group = $field.closest('.input-group, .sehat-amount-group');
      if ($group.length) {
        $group.removeClass('is-invalid');
        $group.next('.invalid-feedback').remove();
      }
      // Remove JS + Blade error messages immediately after the field / Select2
      $target.next('.invalid-feedback').remove();
    },

    showFieldError: function ($field, message) {
      $field = $($field);
      if (!$field.length || !message) {
        return;
      }
      this.clearFieldError($field);
      $field.addClass('is-invalid');
      var $target = this.fieldDisplayTarget($field);
      $target.addClass('is-invalid');

      // Compact table / amount-group controls: highlight only — never inject inline text
      // (breaks layout). Toast / form-level messaging covers the copy.
      var skipInline = $field.is('[data-sehat-no-inline-error]')
        || $field.hasClass('allocation-amount')
        || $field.closest('td, .allocation-amount-wrap').length > 0;
      if (skipInline) {
        $field.closest('.input-group, .sehat-amount-group').addClass('is-invalid');
        return;
      }

      var $anchor = $field.closest('.input-group, .sehat-amount-group');
      if (!$anchor.length) {
        $anchor = $target;
      }
      $anchor.after($('<div class="invalid-feedback sehat-js-error d-block"></div>').text(message));
    },

    clearErrors: function ($form) {
      $form = $($form);
      $form.find('.is-invalid').removeClass('is-invalid');
      $form.find('.invalid-feedback.sehat-js-error').remove();
      $form.find('.select2-container').removeClass('is-invalid');
    },

    findFieldByName: function ($form, key) {
      $form = $($form);
      var name = key.replace(/\.(\d+)\./g, '[$1][').replace(/\.(\w+)/g, '[$1]');
      if (name.indexOf('[') !== -1 && name.slice(-1) !== ']') {
        name += ']';
      }
      var $field = $form.find('[name="' + key + '"], [name="' + name + '"], [name="' + key + '[]"]').first();
      if (!$field.length) {
        $field = $form.find('[name="' + key.replace(/\./g, '][') + '"]').first();
      }
      return $field;
    },

    /**
     * Validate a single field with the same rules as validateForm.
     * @returns {{valid:boolean, message:?string}}
     */
    /**
     * Whole-rupee amount fields (no decimals). Matches name/class/data attributes.
     */
    isAmountField: function ($field) {
      $field = $($field);
      if (!$field.length || !$field.is('input')) {
        return false;
      }
      if ($field.is('[data-sehat-amount="false"], [data-sehat-skip-amount]')) {
        return false;
      }
      if ($field.is('.js-amount, .amount-input, [data-sehat-amount]')) {
        return true;
      }
      var name = String($field.attr('name') || '').toLowerCase();
      if (!name) {
        return false;
      }
      // Exclude percent / qty style fields
      if (/(percent|qty|quantity|stock|reorder|days|month|year|page|limit)/.test(name)) {
        return false;
      }
      return (
        name === 'amount' ||
        name === 'charges' ||
        name === 'price' ||
        name === 'mrp' ||
        name === 'purchase_rate' ||
        name === 'opening_balance' ||
        name === 'grand_total' ||
        name === 'line_amount' ||
        name === 'paid_amount' ||
        name === 'subtotal' ||
        name === 'total_discount' ||
        name === 'gst_amount' ||
        name === 'cgst' ||
        name === 'sgst' ||
        name === 'round_off' ||
        name === 'rate' ||
        /\[amount\]$/.test(name) ||
        /\[charges\]$/.test(name) ||
        /\[price\]$/.test(name) ||
        /\[mrp\]$/.test(name) ||
        /\[purchase_rate\]$/.test(name) ||
        /\[line_amount\]$/.test(name) ||
        /\[grand_total\]$/.test(name) ||
        /\[rate\]$/.test(name) ||
        name.indexOf('invoice[') === 0 && /(amount|total|subtotal|discount|cgst|sgst|round_off|mrp|rate)/.test(name)
      );
    },

    sanitizeAmountValue: function (raw, allowSigned) {
      var str = String(raw == null ? '' : raw);
      if (allowSigned) {
        var neg = str.trim().charAt(0) === '-';
        var digits = str.replace(/\D+/g, '');
        return neg && digits !== '' ? '-' + digits : digits;
      }
      return str.replace(/\D+/g, '');
    },

    bindAmountFields: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);
      var $inputs = $scope.find('input').addBack('input').filter(function () {
        return self.isAmountField($(this));
      });

      $inputs.each(function () {
        var $el = $(this);
        if ($el.data('sehat-amount-bound')) {
          return;
        }
        $el.data('sehat-amount-bound', true);
        var signed = $el.is('[data-sehat-amount-signed]') || Number($el.attr('min')) < 0;
        $el.attr({
          inputmode: 'numeric',
          pattern: signed ? '-?\\d*' : '\\d*',
          step: '1',
        });
        if (!$el.attr('placeholder')) {
          $el.attr('placeholder', '0');
        }
        $el.addClass('js-amount amount-input');

        $el.on('keydown.sehatAmount', function (e) {
          // Allow control/nav keys
          if (
            e.ctrlKey || e.metaKey || e.altKey ||
            [8, 9, 13, 27, 35, 36, 37, 38, 39, 40, 46].indexOf(e.keyCode) !== -1
          ) {
            return;
          }
          if (signed && e.key === '-' && String($el.val() || '').indexOf('-') === -1 && ($el[0].selectionStart || 0) === 0) {
            return;
          }
          // Block decimals, letters, specials — allow digits only
          if (!/^\d$/.test(e.key) && e.key.length === 1) {
            e.preventDefault();
          }
        });

        $el.on('input.sehatAmount paste.sehatAmount', function () {
          var cleaned = self.sanitizeAmountValue($el.val(), signed);
          if ($el.val() !== cleaned) {
            $el.val(cleaned);
          }
        });

        $el.on('blur.sehatAmount', function () {
          var cleaned = self.sanitizeAmountValue($el.val(), signed);
          $el.val(cleaned);
          if ($el.closest('form').data('sehat-validation-attempted')) {
            self.revalidateField($el);
          }
        });
      });
    },

    validateField: function ($field) {
      $field = $($field);
      if (!$field.length || $field.is(':disabled') || !$field.attr('name')) {
        return { valid: true, message: null };
      }

      var name = $field.attr('name');
      var val = $field.val();
      var empty = val === null || val === undefined || val === '' || (Array.isArray(val) && !val.length);

      if ($field.is('[data-sehat-required]') && empty) {
        return { valid: false, message: 'This field is required.' };
      }

      if ($field.is('input[type="email"]')) {
        var email = (val || '').toString().trim();
        if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
          return { valid: false, message: 'Please enter a valid email address.' };
        }
      }

      // Global integer amount rule
      if (this.isAmountField($field) && !empty) {
        var amountStr = (val || '').toString().trim();
        var signedField = $field.is('[data-sehat-amount-signed]') || Number($field.attr('min')) < 0;
        if (!(signedField ? /^-?\d+$/ : /^\d+$/).test(amountStr)) {
          return { valid: false, message: 'Amount must be a whole number (0-9 only). Decimals are not allowed.' };
        }
        var amountNum = Number(amountStr);
        var amin = $field.attr('min');
        var amax = $field.attr('max');
        if (amin !== undefined && amin !== '' && amountNum < Number(amin)) {
          return { valid: false, message: 'Amount must be at least ' + amin + '.' };
        }
        if (amax !== undefined && amax !== '' && amountNum > Number(amax)) {
          return { valid: false, message: 'Amount must be at most ' + amax + '.' };
        }
      } else if ($field.is('input[type="number"], [data-sehat-numeric]')) {
        var numStr = (val || '').toString().trim();
        if (numStr) {
          if (isNaN(Number(numStr))) {
            return { valid: false, message: 'Please enter a valid number.' };
          }
          var num = Number(numStr);
          var min = $field.attr('min');
          var max = $field.attr('max');
          if (min !== undefined && min !== '' && num < Number(min)) {
            return { valid: false, message: 'Value must be at least ' + min + '.' };
          }
          if (max !== undefined && max !== '' && num > Number(max)) {
            return { valid: false, message: 'Value must be at most ' + max + '.' };
          }
        }
      }

      if ($field.is('[maxlength]')) {
        var maxLen = parseInt($field.attr('maxlength'), 10);
        var strVal = (val || '').toString();
        if (maxLen > 0 && strVal.length > maxLen) {
          return { valid: false, message: 'Maximum length is ' + maxLen + ' characters.' };
        }
      }

      if ($field.is('[pattern]') && !empty) {
        try {
          var re = new RegExp('^(?:' + $field.attr('pattern') + ')$');
          if (!re.test((val || '').toString())) {
            return { valid: false, message: $field.attr('data-pattern-message') || 'Invalid format.' };
          }
        } catch (e) {
          /* ignore bad patterns */
        }
      }

      // Date check for Flatpickr / text date fields (system format: dd-mm-yyyy)
      if (($field.is('.js-datepicker, [data-sehat-datepicker]') || $field.attr('type') === 'date') && !empty) {
        var dateVal = (val || '').toString().trim();
        if (!this.isValidSehatDate(dateVal)) {
          return { valid: false, message: 'Please enter a valid date (DD-MM-YYYY).' };
        }
      }

      return { valid: true, message: null };
    },

    revalidateField: function ($field) {
      $field = $($field);
      if (!$field.length || !$field.is('input, select, textarea')) {
        return true;
      }
      var result = this.validateField($field);
      if (result.valid) {
        this.clearFieldError($field);
      } else {
        this.showFieldError($field, result.message);
      }
      return result.valid;
    },

    fieldHasError: function ($field) {
      $field = $($field);
      if ($field.hasClass('is-invalid')) {
        return true;
      }
      var $target = this.fieldDisplayTarget($field);
      if ($target.hasClass('is-invalid')) {
        return true;
      }
      return $target.next('.invalid-feedback').length > 0;
    },

    showErrors: function ($form, errors, options) {
      $form = $($form);
      options = options || {};
      this.clearErrors($form);
      $form.data('sehat-validation-attempted', true);

      if (!errors || typeof errors !== 'object') {
        return;
      }

      var self = this;
      Object.keys(errors).forEach(function (key) {
        var messages = errors[key];
        var msg = Array.isArray(messages) ? messages[0] : messages;
        var $field = self.findFieldByName($form, key);
        if (!$field.length) {
          return;
        }
        self.showFieldError($field, msg);
      });

      if (options.scroll === false) {
        return;
      }

      var $first = $form.find('.is-invalid').first();
      if ($first.length) {
        var $modalBody = $first.closest('.modal-body');
        if ($modalBody.length) {
          $modalBody.animate({ scrollTop: Math.max(0, $first.position().top - 20) }, 200);
        } else {
          $('html, body').animate({ scrollTop: Math.max(0, $first.offset().top - 100) }, 250);
        }
        try {
          $first.trigger('focus');
        } catch (e) {
          /* ignore */
        }
      }
    },

    validateForm: function ($form) {
      $form = $($form);
      this.clearErrors($form);
      $form.data('sehat-validation-attempted', true);
      var errors = {};
      var valid = true;
      var self = this;

      $form.find('input, select, textarea').each(function () {
        var $el = $(this);
        if (!$el.attr('name') || $el.is(':disabled')) {
          return;
        }
        // Skip duplicate select2 original if somehow double-processed — validate once per name
        var result = self.validateField($el);
        if (!result.valid) {
          errors[$el.attr('name')] = [result.message];
          valid = false;
        }
      });

      if (!valid) {
        this.showErrors($form, errors);
      }
      return valid;
    },

    bindLiveValidation: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);

      var $forms = $scope.is('form') ? $scope : $scope.find('form');
      // Also include forms that contain the root (modal body inject)
      if ($scope.closest('form').length) {
        $forms = $forms.add($scope.closest('form'));
      }

      $forms.each(function () {
        var $form = $(this);
        if ($form.data('sehat-live-bound')) {
          return;
        }
        $form.data('sehat-live-bound', true);

        // Server-rendered Blade errors count as a prior validation attempt
        if ($form.find('.is-invalid, .invalid-feedback').length) {
          $form.data('sehat-validation-attempted', true);
        }

        var runLive = function ($field) {
          if (!$field || !$field.length) {
            return;
          }
          if (!$field.is('input, select, textarea')) {
            return;
          }
          if (!$field.attr('name')) {
            return;
          }
          var attempted = !!$form.data('sehat-validation-attempted');
          var hasError = self.fieldHasError($field);
          if (!attempted && !hasError) {
            return;
          }
          self.revalidateField($field);
        };

        $form.on('input.sehatLive', 'input, textarea', function () {
          runLive($(this));
        });

        $form.on('change.sehatLive', 'input, select, textarea', function () {
          runLive($(this));
        });

        // Select2
        $form.on('select2:select.sehatLive select2:clear.sehatLive select2:unselect.sehatLive', 'select', function () {
          runLive($(this));
        });

        // Flatpickr writes to input and fires change; also listen via jQuery on altInput if present
        $form.on('change.sehatLive', '.js-datepicker, [data-sehat-datepicker]', function () {
          runLive($(this));
        });
      });
    },

    /* ——— Notifications ——— */
    toast: function (type, message) {
      if (!message) {
        return;
      }
      if (typeof Swal === 'undefined') {
        window.alert(message);
        return;
      }
      var icon = type === 'error' ? 'error' : type === 'warning' ? 'warning' : type === 'info' ? 'info' : 'success';
      var text = String(message);
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: icon,
        title: text,
        showConfirmButton: false,
        timer: Math.min(8000, Math.max(3200, text.length * 40)),
        timerProgressBar: true,
        customClass: { popup: 'sehat-swal-toast' },
      });
    },

    /**
     * Flatten Laravel-style { errors: { field: [msg] }, message } into unique strings.
     */
    collectErrorMessages: function (payload) {
      var messages = [];
      var seen = {};

      function push(msg) {
        msg = String(msg || '').trim();
        if (!msg || seen[msg]) {
          return;
        }
        seen[msg] = true;
        messages.push(msg);
      }

      if (!payload || typeof payload !== 'object') {
        return messages;
      }

      if (payload.errors && typeof payload.errors === 'object') {
        Object.keys(payload.errors).forEach(function (key) {
          var value = payload.errors[key];
          if (Array.isArray(value)) {
            value.forEach(push);
          } else if (value) {
            push(value);
          }
        });
      }

      if (payload.message) {
        push(payload.message);
      }
      if (payload.error) {
        push(payload.error);
      }

      return messages;
    },

    toastErrors: function (payload, fallback) {
      var messages = this.collectErrorMessages(payload);
      if (!messages.length) {
        this.toast('error', fallback || 'Something went wrong. Please try again.');
        return;
      }
      // One toast per unique backend message so none are lost.
      var self = this;
      messages.forEach(function (msg, index) {
        window.setTimeout(function () {
          self.toast('error', msg);
        }, index * 280);
      });
    },

    alert: function (options) {
      options = options || {};
      if (typeof Swal === 'undefined') {
        window.alert(options.text || options.title || '');
        return Promise.resolve({ isConfirmed: true });
      }
      return Swal.fire({
        icon: options.icon || 'info',
        title: options.title || '',
        text: options.text || '',
        confirmButtonText: options.confirmButtonText || 'OK',
        customClass: {
          confirmButton: 'btn btn-sehat-primary',
          popup: 'sehat-swal-popup',
        },
        buttonsStyling: false,
      });
    },

    /* ——— AJAX core ——— */
    ajax: function (options) {
      var opts = $.extend(true, {
        method: 'GET',
        dataType: 'json',
        headers: {
          'X-CSRF-TOKEN': csrfToken(),
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'application/json',
        },
      }, options || {});

      if (opts.loadingButton) {
        this.setButtonLoading($(opts.loadingButton), true, opts.loadingText);
      }
      if (opts.listLoading) {
        this.setListLoading($(opts.listLoading), true);
      }

      return $.ajax(opts)
        .fail(function (xhr) {
          if (xhr.status === 422) {
            if (opts.$form && xhr.responseJSON && xhr.responseJSON.errors) {
              SehatUI.showErrors(opts.$form, xhr.responseJSON.errors);
            }
            if (!opts.silent) {
              SehatUI.toastErrors(
                xhr.responseJSON,
                'Please fix the highlighted errors and try again.'
              );
            }
            return;
          }
          if (xhr.status === 419) {
            SehatUI.alert({
              icon: 'warning',
              title: 'Session expired',
              text: 'Please refresh the page and try again.',
            }).then(function () {
              window.location.reload();
            });
            return;
          }
          if (xhr.status === 401 || xhr.status === 403) {
            SehatUI.alert({
              icon: 'error',
              title: 'Unauthorized',
              text: (xhr.responseJSON && xhr.responseJSON.message) || 'You are not allowed to perform this action.',
            });
            return;
          }
          if (!opts.silent) {
            SehatUI.toastErrors(
              xhr.responseJSON,
              'Something went wrong. Please try again.'
            );
          }
        })
        .always(function () {
          if (opts.loadingButton) {
            SehatUI.setButtonLoading($(opts.loadingButton), false);
          }
          if (opts.listLoading) {
            SehatUI.setListLoading($(opts.listLoading), false);
          }
        });
    },

    setButtonLoading: function ($btn, loading, text) {
      $btn = $($btn);
      if (!$btn.length) {
        return;
      }
      if (loading) {
        if ($btn.data('sehat-original-html') === undefined) {
          $btn.data('sehat-original-html', $btn.html());
        }
        var label = text || $btn.attr('data-loading-text') || $btn.data('loading-text') || 'Please wait…';
        $btn
          .addClass('btn-sehat-loading')
          .prop('disabled', true)
          .attr({ 'aria-busy': 'true', 'aria-disabled': 'true' })
          .css({ visibility: 'visible', display: 'inline-flex' })
          .html(
            '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>' +
              '<span>' + label + '</span>'
          );
      } else {
        $btn
          .removeClass('btn-sehat-loading')
          .prop('disabled', false)
          .removeAttr('aria-busy aria-disabled')
          .css({ visibility: '', display: '' });
        if ($btn.data('sehat-original-html') !== undefined) {
          $btn.html($btn.data('sehat-original-html'));
          $btn.removeData('sehat-original-html');
        }
      }
    },

    setListLoading: function ($list, loading) {
      $list = $($list);
      if (!$list.length) {
        return;
      }
      if (loading) {
        $list.addClass('sehat-list-loading');
        if (!$list.find('> .sehat-list-overlay').length) {
          $list.css('position', $list.css('position') === 'static' ? 'relative' : $list.css('position'));
          $list.append(
            '<div class="sehat-list-overlay"><div class="spinner-border text-sehat-orange" role="status"></div></div>'
          );
        }
      } else {
        $list.removeClass('sehat-list-loading');
        $list.find('> .sehat-list-overlay').remove();
      }
    },

    /* ——— Forms ——— */
    bindAjaxForms: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);

      $scope.find('form[data-sehat-ajax]').each(function () {
        var $form = $(this);
        if ($form.data('sehat-ajax-bound')) {
          return;
        }
        $form.data('sehat-ajax-bound', true);

        $form.on('submit.sehatAjax', function (e) {
          e.preventDefault();
          self.submitForm($form);
        });
      });
    },

    submitForm: function ($form) {
      $form = $($form);
      if ($form.data('sehat-submitting')) {
        return;
      }

      var $patientForm = $form.find('[data-patient-form]').addBack('[data-patient-form]').first();
      if ($patientForm.length && typeof $patientForm.data('sehat-sync-name-picker') === 'function') {
        $patientForm.data('sehat-sync-name-picker')();
      }

      if ($form.is('[data-sehat-validate]') || $form.data('sehat-validate') !== undefined) {
        if (!this.validateForm($form)) {
          return;
        }
      }

      var $btn = $form.find('[type="submit"]').first();
      var method = ($form.find('input[name="_method"]').val() || $form.attr('method') || 'POST').toUpperCase();
      var url = $form.attr('action');
      var formData = new FormData($form[0]);

      $form.data('sehat-submitting', true);
      this.clearErrors($form);

      var self = this;
      this.ajax({
        url: url,
        method: method === 'GET' ? 'GET' : 'POST',
        data: formData,
        processData: false,
        contentType: false,
        $form: $form,
        loadingButton: $btn,
        loadingText: $form.data('loading-text') || $btn.data('loading-text'),
      })
        .done(function (res) {
          var message = (res && res.message) || 'Saved successfully.';
          self.toast('success', message);

          var listSel = $form.data('sehat-list') || '[data-sehat-list]';
          var $lists = $(listSel);
          var redirect = (res && res.redirect) || $form.data('sehat-redirect');
          var $modal = $form.closest('.modal');

          if ($modal.length && $form.data('sehat-close-modal') !== false) {
            self.closeModal($modal);
          }

          if ($form.data('sehat-reset-on-success')) {
            self.resetForm($form);
          }

          var closeCreate = $form.data('sehat-close-create');
          if (closeCreate) {
            self.setCreatePanel($(closeCreate), false);
          }

          if (redirect) {
            window.setTimeout(function () {
              window.location.href = redirect;
            }, 400);
            return;
          }

          if ($lists.length && ($form.data('sehat-refresh-list') !== false)) {
            var resetPage = method === 'POST' && !$form.find('input[name="_method"]').length;
            $lists.each(function () {
              self.refreshList($(this), resetPage ? { page: 1 } : null);
            });
          }

          if (typeof $form.data('sehat-on-success') === 'function') {
            $form.data('sehat-on-success')(res);
          }

          $(document).trigger('sehat:form-success', [res, $form]);
        })
        .always(function () {
          $form.data('sehat-submitting', false);
        });
    },

    /* ——— Modals (AJAX form shells) ——— */
    bindModals: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);

      $scope.find('[data-sehat-modal-open]').each(function () {
        var $el = $(this);
        if ($el.data('sehat-modal-open-bound')) {
          return;
        }
        $el.data('sehat-modal-open-bound', true);
        $el.on('click.sehatModal', function (e) {
          e.preventDefault();
          self.openFormModal({
            modal: $el.data('sehat-modal') || '#sehatFormModal',
            url: $el.data('url') || $el.attr('href'),
            title: $el.data('title') || $el.attr('title') || 'Form',
          });
        });
      });
    },

    openFormModal: function (options) {
      options = options || {};
      var $modal = $(options.modal || '#sehatFormModal');
      if (!$modal.length) {
        this.toast('error', 'Form modal is not available on this page.');
        return;
      }

      var url = options.url;
      if (!url) {
        return;
      }

      var self = this;
      var $title = $modal.find('[data-sehat-modal-title]');
      var $body = $modal.find('[data-sehat-modal-body]');
      if ($title.length) {
        $title.text(options.title || 'Form');
      }
      $body.html(
        '<div class="text-center py-5 text-muted">' +
          '<div class="spinner-border text-sehat-orange" role="status"></div>' +
          '<div class="mt-2 small">Loading…</div>' +
        '</div>'
      );

      var modalApi = bootstrap.Modal.getOrCreateInstance($modal[0], { backdrop: 'static', keyboard: true });
      modalApi.show();

      this.ajax({
        url: url,
        method: 'GET',
        dataType: 'html',
        headers: {
          'X-CSRF-TOKEN': csrfToken(),
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'text/html',
        },
      })
        .done(function (html) {
          $body.html(html);
          self.init($body);
          $modal.off('shown.bs.modal.sehatFocus').on('shown.bs.modal.sehatFocus', function () {
            var $first = $body.find('input:not([type=hidden]), select, textarea').filter(':visible').first();
            if ($first.length) {
              $first.trigger('focus');
            }
          });
        })
        .fail(function () {
          $body.html('<div class="alert alert-danger mb-0">Unable to load the form. Please try again.</div>');
        });
    },

    closeModal: function ($modal) {
      $modal = $($modal);
      if (!$modal.length) {
        return;
      }
      var instance = bootstrap.Modal.getInstance($modal[0]);
      if (instance) {
        instance.hide();
      }
      var $body = $modal.find('[data-sehat-modal-body]');
      if ($body.length) {
        $body.find('select.js-select2').each(function () {
          SehatUI.destroySelect2(this);
        });
        $body.empty();
      }
    },

    /* ——— Lists / pagination ——— */
    bindLists: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);

      $scope.find('[data-sehat-list]').each(function () {
        self.bindList($(this));
      });
    },

    bindFilterPanels: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);

      $scope.find('[data-sehat-filter]').each(function () {
        self.updateFilterBadge($(this));
      });

      // Bind once on document for delegated events
      if ($(document).data('sehat-filter-panel-doc-bound')) {
        return;
      }
      $(document).data('sehat-filter-panel-doc-bound', true);

      $(document).on('click.sehatFilterPanel', '[data-sehat-filter-toggle]', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var $wrap = $(this).closest('.sehat-filter-dropdown');
        var $panel = $wrap.find('[data-sehat-filter-panel]');
        var willOpen = !$panel.hasClass('is-open');
        self.closeAllFilterPanels();
        if (willOpen) {
          self.openFilterPanel($panel);
        }
      });

      $(document).on('click.sehatFilterPanel', '[data-sehat-filter-close]', function (e) {
        e.preventDefault();
        e.stopPropagation();
        self.closeFilterPanel($(this).closest('[data-sehat-filter-panel]'));
      });

      $(document).on('click.sehatFilterPanel', function (e) {
        if ($(e.target).closest('.sehat-filter-dropdown, .select2-container, .select2-dropdown').length) {
          return;
        }
        self.closeAllFilterPanels();
      });

      $(document).on('keydown.sehatFilterPanel', function (e) {
        if (e.key === 'Escape') {
          self.closeAllFilterPanels();
        }
      });
    },

    openFilterPanel: function ($panel) {
      $panel = $($panel);
      if (!$panel.length) {
        return;
      }
      $panel.addClass('is-open').attr('aria-hidden', 'false');
      $panel.closest('.sehat-filter-dropdown').find('[data-sehat-filter-toggle]').attr('aria-expanded', 'true');
      this.select2($panel);
    },

    closeFilterPanel: function ($panel) {
      $panel = $($panel);
      if (!$panel.length) {
        return;
      }
      $panel.removeClass('is-open').attr('aria-hidden', 'true');
      $panel.closest('.sehat-filter-dropdown').find('[data-sehat-filter-toggle]').attr('aria-expanded', 'false');
      $panel.find('select.js-select2').each(function () {
        try {
          $(this).select2('close');
        } catch (err) {
          /* ignore */
        }
      });
    },

    closeAllFilterPanels: function () {
      var self = this;
      $('[data-sehat-filter-panel].is-open').each(function () {
        self.closeFilterPanel($(this));
      });
    },

    updateFilterBadge: function ($filter) {
      $filter = $($filter);
      if (!$filter.length) {
        return;
      }
      var active = 0;
      $filter.find('[data-sehat-filter-panel] select').each(function () {
        if ($(this).is('[data-sehat-filter-ignore]')) {
          return;
        }
        var val = $(this).val();
        if (val !== null && val !== undefined && val !== '' && !(Array.isArray(val) && !val.length)) {
          active += 1;
        }
      });
      // Count a date range as one active filter when either end is set.
      var fromVal = ($filter.find('[data-sehat-filter-panel] [name="from"]').val() || '').trim();
      var toVal = ($filter.find('[data-sehat-filter-panel] [name="to"]').val() || '').trim();
      if (fromVal || toVal) {
        active += 1;
      }
      var $badge = $filter.find('[data-sehat-filter-badge]');
      if (!$badge.length) {
        return;
      }
      if (active > 0) {
        $badge.text(active).prop('hidden', false);
      } else {
        $badge.text('').prop('hidden', true);
      }
    },

    clearDateRange: function ($scope) {
      $scope = $($scope);
      $scope.find('.js-daterange, [data-sehat-range-input]').each(function () {
        if (this._flatpickr) {
          this._flatpickr.clear();
        } else {
          $(this).val('');
        }
      });
      $scope.find('[name="from"], [name="to"]').val('');
    },

    bindList: function ($list) {
      $list = $($list);
      if (!$list.length || $list.data('sehat-list-bound')) {
        return;
      }
      $list.data('sehat-list-bound', true);

      var self = this;
      var filterSel = $list.data('sehat-filter') || $list.closest('.sehat-card, .sehat-content').find('form[data-sehat-filter]').get(0);
      var $filter = filterSel ? $(filterSel) : $();

      if ($filter.length && !$filter.data('sehat-filter-bound')) {
        $filter.data('sehat-filter-bound', true);
        var searchTimer = null;

        $filter.on('submit.sehatList', function (e) {
          e.preventDefault();
          self.refreshList($list, { page: 1 }, true);
        });

        // Live search: debounce keyup / input on text fields (search box only)
        $filter.on('keyup.sehatList input.sehatList', 'input[type="text"], input[type="search"], input:not([type]), .sehat-search-input', function (e) {
          var $field = $(this);
          // Filter-panel fields + range picker apply only via Apply Filter.
          if ($field.closest('[data-sehat-filter-panel]').length || $field.is('.js-daterange, [data-sehat-range-input], .js-datepicker')) {
            return;
          }
          // Ignore pure modifier / navigation keys that don't change value
          if (e.type === 'keyup' && e.key && ['Shift', 'Control', 'Alt', 'Meta', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End', 'Tab', 'Escape'].indexOf(e.key) !== -1) {
            return;
          }
          clearTimeout(searchTimer);
          searchTimer = setTimeout(function () {
            self.refreshList($list, { page: 1 }, true);
          }, 350);
        });

        // Instant filter on select / datepicker change (Select2 triggers change)
        // Skip fields inside apply-style filter panels — those use Apply / Clear All
        $filter.on('change.sehatList', 'select, input[type="date"], .js-datepicker, .js-daterange', function () {
          if ($(this).closest('[data-sehat-filter-panel]').length) {
            return;
          }
          // Range picker fires while selecting the first date; wait until both ends exist.
          if ($(this).is('.js-daterange')) {
            var $wrap = $(this).closest('[data-sehat-daterange]');
            var fromVal = ($wrap.find('[name="from"]').val() || '').trim();
            var toVal = ($wrap.find('[name="to"]').val() || '').trim();
            if ((fromVal && !toVal) || (!fromVal && toVal)) {
              return;
            }
          }
          clearTimeout(searchTimer);
          self.refreshList($list, { page: 1 }, true);
        });

        $filter.on('click.sehatList', '[data-sehat-filter-reset]', function (e) {
          e.preventDefault();
          clearTimeout(searchTimer);
          var $panel = $(this).closest('[data-sehat-filter-panel]');
          if ($panel.length) {
            $panel.find('select').each(function () {
              var $sel = $(this);
              $sel.val(null);
              if ($sel.hasClass('select2-hidden-accessible')) {
                $sel.trigger('change.select2');
              }
            });
            self.clearDateRange($panel);
          } else {
            $filter[0].reset();
            $filter.find('select.js-select2').val(null).trigger('change.select2');
            self.clearDateRange($filter);
          }
          self.updateFilterBadge($filter);
          self.refreshList($list, { page: 1 }, true);
          if ($panel.length) {
            self.closeFilterPanel($panel);
          }
        });

        $filter.on('submit.sehatListApply', function () {
          self.updateFilterBadge($filter);
          var $panel = $filter.find('[data-sehat-filter-panel]:visible, [data-sehat-filter-panel].is-open');
          if ($panel.length) {
            self.closeFilterPanel($panel.first());
          }
        });
      }

      $list.on('click.sehatList', '.pagination a', function (e) {
        e.preventDefault();
        var href = $(this).attr('href');
        if (!href || href === '#') {
          return;
        }
        var page = 1;
        try {
          page = new URL(href, window.location.origin).searchParams.get('page') || 1;
        } catch (err) {
          var m = href.match(/[?&]page=(\d+)/);
          page = m ? m[1] : 1;
        }
        self.refreshList($list, { page: page }, false);
      });

      if (!$list.data('sehat-no-history')) {
        $(window).on('popstate.sehatList', function () {
          if (!$list.closest('body').length) {
            return;
          }
          self.refreshList($list, null, null, true);
        });
      }
    },

    buildListQuery: function ($list, overrides, fromUrl) {
      $list = $($list);
      var params = new URLSearchParams();

      if (fromUrl) {
        params = new URLSearchParams(window.location.search);
      } else {
        var filterSel = $list.data('sehat-filter');
        var $filter = filterSel
          ? $(filterSel)
          : $list.closest('.sehat-card, .sehat-content').find('form[data-sehat-filter]').first();

        if ($filter.length) {
          $.each($filter.serializeArray(), function (_, field) {
            if (field.value !== '') {
              params.append(field.name, field.value);
            }
          });
        } else {
          params = new URLSearchParams(window.location.search);
        }
      }

      overrides = overrides || {};
      Object.keys(overrides).forEach(function (key) {
        if (overrides[key] === null || overrides[key] === undefined || overrides[key] === '') {
          params.delete(key);
        } else {
          params.set(key, overrides[key]);
        }
      });

      return params;
    },

    refreshList: function ($list, overrides, pushHistory, fromPopstate) {
      $list = $($list);
      if (!$list.length) {
        return;
      }

      var url = $list.data('url') || window.location.pathname;
      var listId = $list.attr('id') || url;
      var params = this.buildListQuery($list, overrides, !!fromPopstate);
      var query = params.toString();
      var requestUrl = url + (query ? '?' + query : '');

      if (listXhrs[listId]) {
        try {
          listXhrs[listId].abort();
        } catch (e) {
          /* ignore */
        }
      }

      var self = this;
      var push = pushHistory === true;
      var replace = pushHistory === false;

      listXhrs[listId] = this.ajax({
        url: requestUrl,
        method: 'GET',
        dataType: 'html',
        headers: {
          'X-CSRF-TOKEN': csrfToken(),
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'text/html',
        },
        listLoading: $list,
        silent: false,
      })
        .done(function (html) {
          $list.html(html);
          self.init($list);
          $list.data('page', params.get('page') || 1);

          if (!fromPopstate && !$list.data('sehat-no-history')) {
            var newUrl = window.location.pathname + (query ? '?' + query : '');
            if (push) {
              history.pushState({ sehatList: true }, '', newUrl);
            } else if (replace || overrides) {
              history.replaceState({ sehatList: true }, '', newUrl);
            }
          }

          // Empty page after delete: step back one page when possible
          var page = parseInt(params.get('page') || '1', 10);
          var hasRows = $list.find('tbody tr').not(':has(td[colspan])').length > 0;
          var onlyEmpty = $list.find('tbody tr').length === 1 && $list.find('td[colspan]').length > 0;
          if (page > 1 && (!hasRows || onlyEmpty)) {
            self.refreshList($list, { page: page - 1 }, false);
          }
        })
        .always(function () {
          delete listXhrs[listId];
        });

      return listXhrs[listId];
    },

    /* ——— Form reset buttons ——— */
    bindCreatePanels: function ($root) {
      var self = this;
      if ($(document).data('sehat-form-reset-bound')) {
        return;
      }
      $(document).data('sehat-form-reset-bound', true);

      $(document).on('click.sehatFormReset', '[data-sehat-form-reset]', function (e) {
        e.preventDefault();
        var target = $(this).data('sehat-form-reset');
        var $form = target ? $(target).first() : $(this).closest('form');
        if ($form.length) {
          self.resetForm($form);
        }
      });
    },

    setCreatePanel: function ($panel, open) {
      // Kept for compatibility; create panels are now always visible where used.
      $panel = $($panel).first();
      if (!$panel.length) {
        return;
      }
      if (open) {
        $panel.prop('hidden', false).addClass('is-open');
      } else {
        $panel.removeClass('is-open').prop('hidden', true);
      }
    },

    resetForm: function ($form) {
      $form = $($form).first();
      if (!$form.length) {
        return;
      }

      $form[0].reset();
      this.clearErrors($form);

      $form.find('select.js-select2').each(function () {
        var $el = $(this);
        var isMultiple = $el.prop('multiple');
        if (isMultiple) {
          $el.val([]).trigger('change');
        } else {
          var hasEmpty = $el.find('option[value=""]').length > 0;
          $el.val(hasEmpty ? '' : ($el.find('option').first().val() || null)).trigger('change');
        }
      });

      // Restore sensible defaults for patient create.
      var $contractor = $form.find('[data-patient-contractor]');
      var $parent = $form.find('[data-patient-parent]');
      if ($contractor.length) {
        $contractor.empty().append($('<option>', { value: '', text: 'Select contractor' })).val('').trigger('change');
      }
      if ($parent.length) {
        $parent.empty().append($('<option>', { value: '', text: 'Select parent' })).val('').trigger('change');
      }

      $form.find('[name="patient_type"]').val('parent').trigger('change');
      $form.find('[name="charges"]').val('');
      var $regDate = $form.find('[data-patient-registration-date], [name="registration_date"]');
      if ($regDate.length) {
        $regDate.each(function () {
          var maxDate = this.getAttribute('data-max-date') || 'today';
          var todayStorage = SehatUI.todayStorage();
          var storageDefault = maxDate === 'today' ? todayStorage : maxDate;
          // Prefer today when it is still allowed by max-date (attrs stay Y-m-d).
          if (!maxDate || maxDate === 'today' || todayStorage <= maxDate) {
            storageDefault = todayStorage;
          }
          var displayDefault = SehatUI.formatDisplayDate(new Date(storageDefault + 'T00:00:00'));
          if (this._flatpickr) {
            this._flatpickr.setDate(displayDefault, true);
          } else {
            $(this).val(displayDefault);
          }
        });
      }
      $form.find('[data-family-parent-wrap], [data-family-relation-wrap]').prop('hidden', true);
      $form.find('[data-patient-parent], [data-patient-relation]').removeAttr('data-sehat-required');

      var $patientForm = $form.find('[data-patient-form]').addBack('[data-patient-form]').first();
      if ($patientForm.length && typeof $patientForm.data('sehat-set-reg-mode') === 'function') {
        $patientForm.data('sehat-set-reg-mode')('local', { forcePaymentStatus: true });
      }
      if ($patientForm.length && typeof $patientForm.data('sehat-reset-name-picker') === 'function') {
        $patientForm.data('sehat-reset-name-picker')();
      }
    },

    /* ——— Patient registration (company → contractor, family fields) ——— */
    bindPatientForms: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);

      $scope.find('[data-patient-form]').each(function () {
        var $form = $(this);
        if ($form.data('sehat-patient-bound')) {
          return;
        }
        $form.data('sehat-patient-bound', true);

        var contractorsUrl = $form.data('contractors-url');
        var parentsUrl = $form.data('parents-url');
        var patientsUrl = $form.data('patients-url');
        var excludeId = $form.data('exclude-id') || '';
        var nameAutocompleteEnabled = String($form.data('name-autocomplete') || '0') === '1';
        var $company = $form.find('[data-patient-company]');
        var $companyWrap = $form.find('[data-patient-company-wrap]');
        var $companySection = $form.find('[data-patient-company-section]');
        var $companySectionTitle = $form.find('[data-patient-company-section-title]');
        var $companyRequired = $form.find('[data-patient-company-required]');
        var $contractor = $form.find('[data-patient-contractor]');
        var $contractorWrap = $form.find('[data-patient-contractor-wrap]');
        var $contractorRequired = $form.find('[data-patient-contractor-required]');
        var $modeInput = $form.find('[data-patient-registration-mode]');
        var $regTabs = $form.find('[data-patient-reg-tab]');
        var $type = $form.find('[data-patient-type]');
        var $parent = $form.find('[data-patient-parent]');
        var $relation = $form.find('[data-patient-relation]');
        var $familyParentWrap = $form.find('[data-family-parent-wrap]');
        var $familyRelationWrap = $form.find('[data-family-relation-wrap]');
        var $familySection = $form.find('[data-patient-family-section]');
        var $familyWrap = $form.find('[data-patient-family-wrap]');
        var $nameWrap = $form.find('[data-patient-name-wrap]');
        var $nameInput = $form.find('[data-patient-name-input]');
        var $nameSelect = $form.find('[data-patient-name-select]');
        var $nameHint = $form.find('[data-patient-name-hint]');
        var $mobile = $form.find('[data-patient-mobile]');
        var $mobileWrap = $form.find('[data-patient-mobile-wrap]');
        var $mobileRequired = $form.find('[data-patient-mobile-required]');
        var $address = $form.find('[data-patient-address]');
        var $addressWrap = $form.find('[data-patient-address-wrap]');
        var $charges = $form.find('[data-patient-charges]');
        var $paymentStatus = $form.find('[data-patient-payment-status]');
        var $paymentType = $form.find('[data-patient-payment-type]');
        var $paymentTypeRequired = $form.find('[data-patient-payment-type-required]');
        var namePickerReady = false;

        function syncPaymentTypeRequirement(status, options) {
          options = options || {};
          var isPaid = status === 'paid';

          if (isPaid) {
            $paymentTypeRequired.prop('hidden', false);
            $paymentType.attr('data-sehat-required', 'data-sehat-required');
            if (options.defaultCash && !$paymentType.val()) {
              $paymentType.val('cash').trigger('change');
            }
          } else {
            $paymentTypeRequired.prop('hidden', true);
            $paymentType.removeAttr('data-sehat-required');
            if (options.clearType) {
              $paymentType.val('').trigger('change');
            }
          }
        }

        function placeMobileField(mode) {
          if (!$mobileWrap.length) {
            return;
          }
          if (mode === 'contractor') {
            $mobileWrap.insertAfter($familyWrap);
          } else if ($nameWrap.length) {
            $mobileWrap.insertAfter($nameWrap);
          }
        }

        function clearNamePicker(keepTypedName) {
          var typed = keepTypedName ? String($nameInput.val() || '') : '';
          if ($nameSelect.length) {
            $nameSelect.empty();
            if (typed) {
              $nameSelect.append($('<option>', { value: typed, text: typed, selected: true }));
            } else {
              $nameSelect.append($('<option>', { value: '', text: '' }));
            }
            if ($nameSelect.hasClass('select2-hidden-accessible')) {
              $nameSelect.val(typed || null).trigger('change.select2');
            } else {
              $nameSelect.val(typed || '');
            }
          }
          if (!keepTypedName) {
            $nameInput.val('');
          }
        }

        function applyExistingPatient(row) {
          if (!row) {
            return;
          }
          // Name only — do not copy previous record details into the form.
          $nameInput.val(row.name || '');
        }

        function canSearchPatients() {
          var mode = String($modeInput.val() || '');
          if (mode !== 'direct' && mode !== 'contractor') {
            return false;
          }
          if (!$company.val()) {
            return false;
          }
          if (mode === 'contractor' && !$contractor.val()) {
            return false;
          }
          return true;
        }

        function ensureNamePicker() {
          if (!nameAutocompleteEnabled || !$nameSelect.length || namePickerReady) {
            return;
          }
          namePickerReady = true;

          var $modal = $nameSelect.closest('.modal');
          $nameSelect.select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: $nameSelect.data('placeholder') || 'Search or type patient name',
            allowClear: true,
            tags: true,
            dropdownParent: $modal.length ? $modal : $(document.body),
            minimumInputLength: 0,
            ajax: {
              url: patientsUrl,
              dataType: 'json',
              delay: 250,
              data: function (params) {
                return {
                  q: params.term || '',
                  registration_mode: String($modeInput.val() || 'direct'),
                  company_id: $company.val() || '',
                  contractor_id: $contractor.val() || '',
                  exclude_id: excludeId || '',
                };
              },
              processResults: function (data) {
                return { results: (data && data.results) || [] };
              },
              transport: function (params, success, failure) {
                if (!canSearchPatients()) {
                  success({ results: [] });
                  return {
                    abort: function () {},
                  };
                }
                var $request = $.ajax(params);
                $request.then(success).fail(failure);
                return $request;
              },
            },
            createTag: function (params) {
              var term = $.trim(params.term || '');
              if (!term) {
                return null;
              }
              if (term.length > 50) {
                term = term.slice(0, 50);
              }
              return {
                id: 'new:' + term,
                text: term,
                name: term,
                existing: false,
              };
            },
            templateResult: function (item) {
              if (!item.id) {
                return item.text;
              }
              if (item.existing) {
                return item.text;
              }
              return $('<span>').text((item.name || item.text || '') + ' (new)');
            },
            templateSelection: function (item) {
              return item.name || item.text || '';
            },
          });

          $nameSelect.on('select2:select.sehatPatientName', function (e) {
            var row = e.params.data || {};
            if (row.existing) {
              // Name only — new records are always created; list is deduped by name.
              applyExistingPatient(row);
              return;
            }
            $nameInput.val(row.name || String(row.id || '').replace(/^new:/, '') || row.text || '');
          });

          $nameSelect.on('select2:clear.sehatPatientName', function () {
            $nameInput.val('');
          });
        }

        function setNamePickerMode(mode) {
          if (!nameAutocompleteEnabled || !$nameSelect.length) {
            $nameInput.prop('hidden', false);
            return;
          }

          var usePicker = mode === 'direct' || mode === 'contractor';
          if (usePicker) {
            ensureNamePicker();
            $nameInput.prop('hidden', true);
            $nameSelect.prop('hidden', false);
            if ($nameSelect.next('.select2-container').length) {
              $nameSelect.next('.select2-container').show();
            }
            $nameHint.prop('hidden', false);
            if (!canSearchPatients()) {
              clearNamePicker(false);
            }
          } else {
            $nameInput.prop('hidden', false);
            $nameSelect.prop('hidden', true);
            if ($nameSelect.next('.select2-container').length) {
              $nameSelect.next('.select2-container').hide();
            }
            $nameHint.prop('hidden', true);
          }
        }

        function syncNameFromPicker() {
          if (!$nameSelect.length || $nameSelect.prop('hidden') || !$nameSelect.hasClass('select2-hidden-accessible')) {
            return;
          }
          var data = $nameSelect.select2('data');
          var row = data && data[0] ? data[0] : null;
          if (!row || !row.id) {
            return;
          }
          $nameInput.val(row.name || String(row.id || '').replace(/^new:/, '') || row.text || '');
        }

        $form.data('sehat-sync-name-picker', syncNameFromPicker);
        $form.data('sehat-reset-name-picker', function () {
          clearNamePicker(false);
          setNamePickerMode(String($modeInput.val() || 'local'));
        });

        function setRegistrationMode(mode, options) {
          options = options || {};
          var allowed = { direct: true, contractor: true, local: true };
          var next = allowed[mode] ? mode : 'local';
          var current = String($modeInput.val() || 'local');

          $modeInput.val(next);
          $regTabs.each(function () {
            var active = $(this).data('patient-reg-tab') === next;
            $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
          });

          placeMobileField(next);
          setNamePickerMode(next);

          if (next === 'local') {
            $companySection.prop('hidden', true);
            $companyWrap.prop('hidden', true);
            $companyRequired.prop('hidden', true);
            $company.removeAttr('data-sehat-required').val(null).trigger('change');
            $contractorWrap.prop('hidden', true);
            $contractorRequired.prop('hidden', true);
            $contractor.removeAttr('data-sehat-required').val(null).trigger('change');
            $familySection.prop('hidden', true);
            $familyWrap.prop('hidden', true);
            $familyParentWrap.prop('hidden', true);
            $familyRelationWrap.prop('hidden', true);
            $type.removeAttr('data-sehat-required').val('parent').trigger('change.select2');
            $parent.removeAttr('data-sehat-required').val(null).trigger('change');
            $relation.val(null).trigger('change');
            $addressWrap.prop('hidden', false);
            $mobileWrap.prop('hidden', false);
            $mobileRequired.prop('hidden', true);
            $mobile.removeAttr('data-sehat-required');
          } else if (next === 'direct') {
            $companySection.prop('hidden', false);
            $companySectionTitle.text('Company assignment');
            $companyWrap.prop('hidden', false);
            $companyRequired.prop('hidden', false);
            $company.attr('data-sehat-required', 'data-sehat-required');
            $contractorWrap.prop('hidden', true);
            $contractorRequired.prop('hidden', true);
            $contractor.removeAttr('data-sehat-required');
            if (!options.keepContractor) {
              $contractor.val(null).trigger('change');
            }
            $familySection.prop('hidden', true);
            $familyWrap.prop('hidden', true);
            $familyParentWrap.prop('hidden', true);
            $familyRelationWrap.prop('hidden', true);
            $type.removeAttr('data-sehat-required').val('parent').trigger('change.select2');
            $parent.removeAttr('data-sehat-required').val(null).trigger('change');
            $relation.val(null).trigger('change');
            $addressWrap.prop('hidden', true);
            $address.val('');
            $mobileWrap.prop('hidden', false);
            $mobileRequired.prop('hidden', true);
            $mobile.removeAttr('data-sehat-required');
          } else {
            $companySection.prop('hidden', false);
            $companySectionTitle.text('Company & contractor');
            $companyWrap.prop('hidden', false);
            $companyRequired.prop('hidden', false);
            $company.attr('data-sehat-required', 'data-sehat-required');
            $contractorWrap.prop('hidden', false);
            $contractorRequired.prop('hidden', false);
            $contractor.attr('data-sehat-required', 'data-sehat-required');
            $familySection.prop('hidden', false);
            $familyWrap.prop('hidden', false);
            $type.attr('data-sehat-required', 'data-sehat-required');
            $addressWrap.prop('hidden', true);
            $address.val('');
            toggleFamilyFields();
          }

          if (!options.keepPaymentStatus && $paymentStatus.length) {
            var nextStatus = next === 'local' ? 'paid' : 'unpaid';
            var previousDefault = current === 'local' ? 'paid' : 'unpaid';
            if (options.forcePaymentStatus || nextStatus !== previousDefault) {
              $paymentStatus.val(nextStatus).trigger('change.select2');
              syncPaymentTypeRequirement(nextStatus, {
                clearType: nextStatus !== 'paid',
                defaultCash: nextStatus === 'paid',
              });
            }
          }

          if (current !== next) {
            clearNamePicker(false);
            self.clearErrors($form.closest('form').add($form));
          }
        }

        $form.data('sehat-set-reg-mode', setRegistrationMode);

        function toggleFamilyFields() {
          if (String($modeInput.val() || '') !== 'contractor') {
            $familyParentWrap.prop('hidden', true);
            $familyRelationWrap.prop('hidden', true);
            $parent.removeAttr('data-sehat-required');
            $mobileRequired.prop('hidden', true);
            $mobile.removeAttr('data-sehat-required');
            return;
          }

          var isParent = String($type.val() || 'parent') === 'parent';
          $familyParentWrap.prop('hidden', isParent);
          $familyRelationWrap.prop('hidden', isParent);

          if (isParent) {
            $parent.removeAttr('data-sehat-required').val(null).trigger('change');
            $relation.val(null).trigger('change');
            $mobileWrap.prop('hidden', false);
            $mobileRequired.prop('hidden', false);
            $mobile.attr('data-sehat-required', 'data-sehat-required');
          } else {
            $parent.attr('data-sehat-required', 'data-sehat-required');
            $mobileWrap.prop('hidden', true);
            $mobileRequired.prop('hidden', true);
            $mobile.removeAttr('data-sehat-required').val('');
          }
        }

        function refillSelect($select, items, placeholder, selected) {
          var current = selected != null ? String(selected) : String($select.val() || '');
          $select.empty();
          $select.append($('<option>', { value: '', text: placeholder }));
          (items || []).forEach(function (item) {
            var opt = $('<option>', {
              value: item.id,
              text: item.label || item.name,
            });
            if (item.contractor_id != null) {
              opt.attr('data-contractor', item.contractor_id);
            }
            if (current && String(item.id) === current) {
              opt.prop('selected', true);
            }
            $select.append(opt);
          });
          $select.trigger('change.select2');
        }

        function loadContractors(companyId, keepSelected) {
          if (!companyId || !contractorsUrl) {
            refillSelect($contractor, [], 'Select contractor', keepSelected ? $contractor.val() : '');
            return;
          }
          self.ajax({
            url: contractorsUrl,
            method: 'GET',
            data: { company_id: companyId },
            dataType: 'json',
          }).done(function (res) {
            var rows = (res && res.data) || [];
            refillSelect(
              $contractor,
              rows.map(function (row) {
                return {
                  id: row.id,
                  label: row.name + (row.contractor_code ? ' (' + row.contractor_code + ')' : ''),
                };
              }),
              'Select contractor',
              keepSelected ? $contractor.val() : ''
            );
          });
        }

        function loadParents(companyId, keepSelected) {
          if (!companyId || !parentsUrl || String($modeInput.val() || '') !== 'contractor') {
            refillSelect($parent, [], 'Select parent', '');
            return;
          }
          var payload = {
            company_id: companyId,
            exclude_id: excludeId,
          };
          if ($contractor.val()) {
            payload.contractor_id = $contractor.val();
          }
          self.ajax({
            url: parentsUrl,
            method: 'GET',
            data: payload,
            dataType: 'json',
          }).done(function (res) {
            var rows = (res && res.data) || [];
            refillSelect(
              $parent,
              rows.map(function (row) {
                return {
                  id: row.id,
                  label: row.name + (row.mobile ? ' (' + row.mobile + ')' : ''),
                  contractor_id: row.contractor_id,
                };
              }),
              'Select parent',
              keepSelected ? $parent.val() : ''
            );
          });
        }

        $regTabs.on('click.sehatPatient', function (e) {
          e.preventDefault();
          setRegistrationMode($(this).data('patient-reg-tab'));
        });

        $company.on('change.sehatPatient', function () {
          var companyId = $company.val();
          loadContractors(companyId, false);
          loadParents(companyId, false);
          clearNamePicker(false);
          setNamePickerMode(String($modeInput.val() || 'local'));
        });

        $contractor.on('change.sehatPatient', function () {
          if (String($modeInput.val() || '') === 'contractor') {
            loadParents($company.val(), true);
          }
          clearNamePicker(false);
          setNamePickerMode(String($modeInput.val() || 'local'));
        });

        $type.on('change.sehatPatient', function () {
          toggleFamilyFields();
        });

        $paymentStatus.on('change.sehatPatient', function () {
          syncPaymentTypeRequirement(String($paymentStatus.val() || ''), {
            clearType: String($paymentStatus.val() || '') !== 'paid',
            defaultCash: false,
          });
        });

        $parent.on('change.sehatPatient', function () {
          var $opt = $parent.find('option:selected');
          var contractorId = $opt.data('contractor');
          if (
            contractorId &&
            String($modeInput.val() || '') === 'contractor' &&
            String($contractor.val() || '') !== String(contractorId)
          ) {
            $contractor.val(String(contractorId)).trigger('change.select2');
          }
        });

        $mobile.on('input.sehatPatient', function () {
          var cleaned = String($mobile.val() || '').replace(/\D+/g, '').slice(0, 10);
          if ($mobile.val() !== cleaned) {
            $mobile.val(cleaned);
          }
        });

        $charges.on('input.sehatPatient', function () {
          var cleaned = String($charges.val() || '').replace(/\D+/g, '').slice(0, 5);
          if ($charges.val() !== cleaned) {
            $charges.val(cleaned);
          }
        });

        setRegistrationMode(String($modeInput.val() || 'local'), { keepContractor: true, keepPaymentStatus: true });
        syncPaymentTypeRequirement(String($paymentStatus.val() || ''), { clearType: false, defaultCash: false });
        toggleFamilyFields();
      });
    },

    /* ——— Deletes ——— */
    bindDeletes: function ($root) {
      var self = this;
      var $scope = $root && $root.jquery ? $root : $($root || document);

      $scope.find('[data-sehat-delete]').each(function () {
        var $el = $(this);
        if ($el.data('sehat-delete-bound')) {
          return;
        }
        $el.data('sehat-delete-bound', true);
        $el.on('click.sehatDelete', function (e) {
          e.preventDefault();
          self.confirmDelete({
            url: $el.data('url') || $el.attr('href'),
            method: ($el.data('method') || 'DELETE').toUpperCase(),
            message: $el.data('sehat-delete') || $el.data('message'),
            confirmButtonText: $el.data('confirm-text') || 'Yes, delete',
            title: $el.data('confirm-title') || 'Are you sure?',
            list: $el.data('sehat-list') || $el.closest('[data-sehat-list]'),
          });
        });
      });
    },

    confirmDelete: function (options) {
      options = options || {};
      var url = options.url;
      if (!url) {
        return;
      }

      var self = this;
      var message = options.message || 'Are you sure you want to delete this record? This action cannot be undone.';

      var run = function () {
        var method = options.method || 'DELETE';
        self.ajax({
          url: url,
          method: 'POST',
          data: {
            _token: csrfToken(),
            _method: method,
          },
        }).done(function (res) {
          self.toast('success', (res && res.message) || 'Deleted successfully.');
          var $list = options.list ? $(options.list) : $('[data-sehat-list]');
          if ($list.length) {
            $list.each(function () {
              self.refreshList($(this));
            });
          } else if (res && res.redirect) {
            window.location.href = res.redirect;
          } else {
            window.location.reload();
          }
        });
      };

      if (typeof Swal === 'undefined') {
        if (window.confirm(message)) {
          run();
        }
        return;
      }

      Swal.fire({
        icon: 'warning',
        title: options.title || 'Are you sure?',
        text: message,
        showCancelButton: true,
        confirmButtonText: options.confirmButtonText || 'Yes, delete',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
        customClass: {
          confirmButton: 'btn btn-sehat-primary mx-1',
          cancelButton: 'btn btn-sehat-ghost mx-1',
          popup: 'sehat-swal-popup',
        },
        buttonsStyling: false,
      }).then(function (result) {
        if (result.isConfirmed) {
          run();
        }
      });
    },
  };

  window.SehatUI = SehatUI;
  window.initSehatDatepickers = function (root) {
    SehatUI.datepicker(root || document);
  };

  function initLegacyLoadingButtons() {
    document.querySelectorAll('form[data-sehat-loading]:not([data-sehat-ajax])').forEach(function (form) {
      form.addEventListener('submit', function () {
        var btn = form.querySelector('button[type="submit"], input[type="submit"], button:not([type])');
        if (!btn || btn.classList.contains('btn-sehat-loading') || btn.disabled) {
          return;
        }
        var loadingText = form.getAttribute('data-loading-text') || btn.getAttribute('data-loading-text');
        // Defer disable so the browser can finish submitting the form first.
        window.setTimeout(function () {
          SehatUI.setButtonLoading($(btn), true, loadingText);
        }, 0);
      });
    });
  }

  function initLegacyConfirms() {
    document.querySelectorAll('[data-sehat-confirm]').forEach(function (el) {
      el.addEventListener('click', function (e) {
        var message = el.getAttribute('data-sehat-confirm') ||
          'Are you sure you want to delete this record? This action cannot be undone.';
        if (typeof Swal !== 'undefined') {
          e.preventDefault();
          Swal.fire({
            icon: 'warning',
            title: 'Confirm',
            text: message,
            showCancelButton: true,
            confirmButtonText: 'Yes',
            cancelButtonText: 'Cancel',
            customClass: {
              confirmButton: 'btn btn-sehat-primary mx-1',
              cancelButton: 'btn btn-sehat-ghost mx-1',
              popup: 'sehat-swal-popup',
            },
            buttonsStyling: false,
          }).then(function (result) {
            if (!result.isConfirmed) {
              return;
            }
            if (el.tagName === 'A' && el.getAttribute('href')) {
              window.location.href = el.getAttribute('href');
              return;
            }
            var form = el.closest('form');
            if (form) {
              if (el.getAttribute('type') === 'submit' || el.tagName === 'BUTTON') {
                if (typeof form.requestSubmit === 'function') {
                  form.requestSubmit(el);
                } else {
                  form.submit();
                }
              } else {
                form.submit();
              }
            }
          });
        } else if (!window.confirm(message)) {
          e.preventDefault();
        }
      });
    });

    document.querySelectorAll('form[data-sehat-confirm-delete]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (form.getAttribute('data-sehat-confirmed') === '1') {
          form.removeAttribute('data-sehat-confirmed');
          return;
        }
        e.preventDefault();
        var message = form.getAttribute('data-sehat-confirm-delete') ||
          'Are you sure you want to delete this record?';
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Are you sure?',
            text: message,
            showCancelButton: true,
            confirmButtonText: 'Yes, delete',
            cancelButtonText: 'Cancel',
            customClass: {
              confirmButton: 'btn btn-sehat-primary mx-1',
              cancelButton: 'btn btn-sehat-ghost mx-1',
              popup: 'sehat-swal-popup',
            },
            buttonsStyling: false,
          }).then(function (result) {
            if (result.isConfirmed) {
              form.setAttribute('data-sehat-confirmed', '1');
              form.submit();
            }
          });
        } else if (window.confirm(message)) {
          form.setAttribute('data-sehat-confirmed', '1');
          form.submit();
        }
      });
    });
  }

  function initLogoutConfirm() {
    document.querySelectorAll('form[data-sehat-confirm-logout]').forEach(function (form) {
      if (form.getAttribute('data-sehat-logout-bound') === '1') {
        return;
      }
      form.setAttribute('data-sehat-logout-bound', '1');

      form.addEventListener('submit', function (e) {
        if (form.getAttribute('data-sehat-confirmed') === '1') {
          form.removeAttribute('data-sehat-confirmed');
          return;
        }

        e.preventDefault();
        e.stopPropagation();

        var message = form.getAttribute('data-sehat-confirm-logout') ||
          'Are you sure you want to logout?';
        if (message === 'data-sehat-confirm-logout' || message === '') {
          message = 'Are you sure you want to logout?';
        }

        var proceed = function () {
          form.setAttribute('data-sehat-confirmed', '1');
          form.submit();
        };

        if (typeof Swal === 'undefined') {
          if (window.confirm(message)) {
            proceed();
          }
          return;
        }

        Swal.fire({
          icon: 'question',
          title: 'Logout',
          text: message,
          showCancelButton: true,
          focusCancel: true,
          confirmButtonText: 'Yes, Logout',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          customClass: {
            confirmButton: 'btn btn-sehat-primary mx-1',
            cancelButton: 'btn btn-sehat-outline mx-1',
            popup: 'sehat-swal-popup',
          },
          buttonsStyling: false,
        }).then(function (result) {
          if (result.isConfirmed) {
            proceed();
          }
        });
      });
    });
  }

  function initOtpInputs() {
    var groups = document.querySelectorAll('[data-sehat-otp]');
    groups.forEach(function (group) {
      var inputs = group.querySelectorAll('.sehat-otp-input');
      var hidden = document.querySelector(group.getAttribute('data-sehat-otp-target') || '#otp');

      function syncHidden() {
        if (!hidden) return;
        var code = '';
        inputs.forEach(function (inp) {
          code += inp.value;
        });
        hidden.value = code;
      }

      inputs.forEach(function (input, index) {
        input.addEventListener('input', function () {
          input.value = input.value.replace(/\D/g, '').slice(0, 1);
          syncHidden();
          if (input.value && index < inputs.length - 1) {
            inputs[index + 1].focus();
          }
        });

        input.addEventListener('keydown', function (e) {
          if (e.key === 'Backspace' && !input.value && index > 0) {
            inputs[index - 1].focus();
          }
          if (e.key === 'ArrowLeft' && index > 0) {
            inputs[index - 1].focus();
          }
          if (e.key === 'ArrowRight' && index < inputs.length - 1) {
            inputs[index + 1].focus();
          }
        });

        input.addEventListener('paste', function (e) {
          e.preventDefault();
          var pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, inputs.length);
          pasted.split('').forEach(function (ch, i) {
            if (inputs[i]) {
              inputs[i].value = ch;
            }
          });
          syncHidden();
          var focusIndex = Math.min(pasted.length, inputs.length - 1);
          inputs[focusIndex].focus();
        });
      });
    });

    var countdownEl = document.querySelector('[data-sehat-otp-countdown]');
    if (countdownEl) {
      var seconds = parseInt(countdownEl.getAttribute('data-seconds') || '60', 10);
      var resendBtn = document.querySelector('[data-sehat-otp-resend]');

      function tick() {
        if (seconds <= 0) {
          countdownEl.textContent = 'You can resend the code now.';
          if (resendBtn) {
            resendBtn.classList.remove('disabled');
            resendBtn.removeAttribute('aria-disabled');
          }
          return;
        }
        countdownEl.textContent = 'Resend available in ' + seconds + 's';
        seconds--;
        setTimeout(tick, 1000);
      }
      tick();
    }
  }

  function initSidebarToggle() {
    var toggle = document.querySelector('[data-sehat-sidebar-toggle]');
    var sidebar = document.querySelector('.sehat-sidebar');
    if (toggle && sidebar) {
      toggle.addEventListener('click', function () {
        sidebar.classList.toggle('show');
      });
    }
  }

  function disableHtmlValidation(root) {
    var $scope = root ? $(root) : $(document);

    $scope.filter('form').add($scope.find('form')).attr('novalidate', 'novalidate');

    // Strip any leftover native required attrs (prefer data-sehat-required).
    $scope.find('[required]').addBack('[required]').each(function () {
      var el = this;
      if (!el || !el.removeAttribute) {
        return;
      }
      el.removeAttribute('required');
      if (!el.hasAttribute('data-sehat-required')) {
        el.setAttribute('data-sehat-required', 'data-sehat-required');
      }
    });
  }

  var _init = SehatUI.init;
  SehatUI.init = function (root) {
    disableHtmlValidation(root || document);
    return _init.call(SehatUI, root);
  };

  $(function () {
    SehatUI.init(document);
    initLegacyLoadingButtons();
    initLegacyConfirms();
    initLogoutConfirm();
    initOtpInputs();
    initSidebarToggle();
  });
})(window, document, window.jQuery);
