(function ($) {
    /**
     * Select2 major version bundled with the current ACF build.
     *
     * @return {number}
     */
    function get_acf_select2_version() {
        if (acf.isset(window, 'jQuery', 'fn', 'select2', 'amd')) {
            return 4;
        }

        if (acf.isset(window, 'Select2')) {
            return 3;
        }

        return 4;
    }

    /**
     * Escape text that is interpolated into the icon markup.
     *
     * @param {*} value
     * @return {string}
     */
    function escape_html(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    /**
     * Icon row used by both the closed selection and the dropdown.
     *
     * @param {string} fileUrl
     * @param {string} id
     * @param {string} text
     * @return {string}
     */
    function render_icon(fileUrl, id, text) {
        var safe_id = escape_html(id);
        var safe_text = escape_html(text);
        var safe_url = escape_html(fileUrl || '');
        var label = safe_text !== '' ? safe_text : safe_id;

        return '<span class="select2-swp-acf-si">' +
            '<svg class="select2-swp-acf-si__icon" aria-hidden="true" role="img">' +
            '<use href="' + safe_url + '#' + safe_id + '" xlink:href="' + safe_url + '#' + safe_id + '"></use>' +
            '</svg>' +
            '<span class="select2-swp-acf-si__name">' + label + '</span>' +
            '</span>';
    }

    /**
     * Legacy acf.get_fields({ type: 'svg_icon' }) builds `.acf-field-svg-icon`.
     * ACF keeps the underscore in the wrapper class (`acf-field-svg_icon`), so that
     * lookup never matches and Select2 stays uninitialized. Register the field type
     * instead: ACF creates it from [data-type="svg_icon"] on ready, append, and block forms.
     */
    var SvgIconField = acf.Field.extend({
        type: 'svg_icon',
        select2: false,
        wait: 'load',
        events: {
            removeField: 'onRemove',
            duplicateField: 'onDuplicate'
        },

        $input: function () {
            return this.$('select');
        },

        initialize: function () {
            var $select = this.$input();

            if (!$select.length || $select.hasClass('select2-hidden-accessible')) {
                return;
            }

            this.inherit($select);

            if (!this.get('ui')) {
                return;
            }

            this.select2 = acf.newSelect2($select, {
                field: this,
                ajax: this.get('ajax'),
                multiple: this.get('multiple'),
                placeholder: this.get('placeholder'),
                allowNull: this.get('allow_null')
            });
        },

        onRemove: function () {
            if (this.select2) {
                this.select2.destroy();
            }
        },

        onDuplicate: function (event, $el, $duplicate) {
            if (!this.select2 || !$duplicate) {
                return;
            }

            $duplicate.find('.select2-container').remove();
            $duplicate.find('select').removeClass('select2-hidden-accessible');
        }
    });

    acf.registerFieldType(SvgIconField);

    acf.addFilter('select2_args', function (select2_args, $select, args, field) {
        if (!field || typeof field.get !== 'function' || field.get('type') !== 'svg_icon') {
            return select2_args;
        }

        var fileUrl = $select.data('file_url') || '';
        var select2_version = get_acf_select2_version();

        if (select2_version === 4) {
            // Return DOM nodes so Select2 does not run the markup through escapeMarkup.
            select2_args.templateResult = function (state) {
                if (!state.id) {
                    return $('<span class="select2-swp-acf-si__name"></span>').text(state.text || '');
                }

                return $(render_icon(fileUrl, state.id, state.text));
            };
            select2_args.templateSelection = function (state) {
                if (!state.id) {
                    return $('<span class="select2-swp-acf-si__name"></span>').text(state.text || '');
                }

                return $(render_icon(fileUrl, state.id, state.text));
            };
        } else {
            select2_args.formatResult = function (result) {
                if (!result.id) {
                    return escape_html(result.text);
                }

                return render_icon(fileUrl, result.id, result.text);
            };
            select2_args.formatSelection = function (object) {
                if (!object.id) {
                    return escape_html(object.text);
                }

                return render_icon(fileUrl, object.id, object.text);
            };

            // Select2 v3 string templates are escaped again unless this returns the markup unchanged.
            select2_args.escapeMarkup = function (markup) {
                return markup;
            };
        }

        return select2_args;
    });
})(jQuery);
