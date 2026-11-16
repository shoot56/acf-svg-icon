<?php
// If this file is called directly, abort.
if (!defined('WPINC')) {
    die('Something went wrong.');
}


if (!class_exists('swp_acf_field_svg_icon')) {
    class swp_acf_field_svg_icon extends acf_field
    {
        /**
         * Plugin URL, path, and version passed from the bootstrap class.
         *
         * @var array
         */
        public $settings = array();

        /**
         * __construct
         *
         * This function will setup the field type data
         *
         * @type   function
         * @date   5/03/2014
         * @param void
         * @return void
         * @since  5.0.0
         *
         */
        function __construct($settings)
        {
            // vars
            $this->name = 'svg_icon';
            $this->label = __('SVG Icon', 'swp-acf-si');
            $this->category = 'choice';
            $this->defaults = array(
                'multiple' => 0,
                'allow_null' => 0,
                'choices' => array(),
                'default_value' => '',
                'ui' => 1,
                'ajax' => 0,
                'placeholder' => '',
                'return_format' => 'value',
                'default_path' => 'images',
                'svg_files' => 'images/icons.svg',


            );
            $this->l10n = array(
                'matches_1' => _x('One result is available, press enter to select it.', 'Select2 JS matches_1', 'acf'),
                'matches_n' => _x('%d results are available, use up and down arrow keys to navigate.', 'Select2 JS matches_n', 'acf'),
                'matches_0' => _x('No matches found', 'Select2 JS matches_0', 'acf'),
                'input_too_short_1' => _x('Please enter 1 or more characters', 'Select2 JS input_too_short_1', 'acf'),
                'input_too_short_n' => _x('Please enter %d or more characters', 'Select2 JS input_too_short_n', 'acf'),
                'input_too_long_1' => _x('Please delete 1 character', 'Select2 JS input_too_long_1', 'acf'),
                'input_too_long_n' => _x('Please delete %d characters', 'Select2 JS input_too_long_n', 'acf'),
                'selection_too_long_1' => _x('You can only select 1 item', 'Select2 JS selection_too_long_1', 'acf'),
                'selection_too_long_n' => _x('You can only select %d items', 'Select2 JS selection_too_long_n', 'acf'),
                'load_more' => _x('Loading more results&hellip;', 'Select2 JS load_more', 'acf'),
                'searching' => _x('Searching&hellip;', 'Select2 JS searching', 'acf'),
                'load_fail' => _x('Loading failed', 'Select2 JS load_fail', 'acf'),
            );
            $this->settings = $settings;

            // do not delete!
            parent::__construct();
        }

        /**
         * render_field_settings()
         *
         * Create extra settings for your field. These are visible when editing a field
         *
         * @type   action
         * @param array $field The $field being edited
         * @return void
         * @since  3.6
         * @date   23/01/13
         *
         */
        function render_field_settings($field)
        {
            // encode defaut_value (convert from array)
            $field['default_value'] = acf_encode_choices($field['default_value'], false);
            $icons_list = $this->svg_files_as_choices($field) ?? [];

            // default_value
            acf_render_field_setting($field, array(
                'label' => __('Default Value', 'swp-acf-si'),
                'instructions' => __('Enter each default SVG Symbol ID on a new line', 'swp-acf-si'),
                'name' => 'default_value',
                'type' => 'textarea',
                'placeholder' => ''
            ));

            // allow_null
            acf_render_field_setting($field, array(
                'label' => __('Allow Null?', 'swp-acf-si'),
                'instructions' => '',
                'name' => 'allow_null',
                'type' => 'true_false',
                'ui' => 1,
            ));

            // multiple
            acf_render_field_setting($field, array(
                'label' => __('Select multiple values?', 'swp-acf-si'),
                'instructions' => '',
                'name' => 'multiple',
                'type' => 'true_false',
                'ui' => 1,
            ));

            // Default path in theme
            acf_render_field_setting($field, array(
                'label' => __('Default Path', 'swp-acf-si'),
                'instructions' => __('Enter the path for icons in theme', 'swp-acf-si'),
                'name' => 'default_path',
                'type' => 'text',
                'placeholder' => 'images',
                'default_value' => 'images'
            ));

            // Select icon lib
            acf_render_field_setting($field, array(
                'label' => 'SVG Icon Pack',
                'instructions' => __('Select an SVG file from the theme folder', 'swp-acf-si'),
                'type' => 'select',
                'name' => 'svg_files',
                'choices' => $icons_list,
                'default_value' => !empty($icons_list)
                    ? $icons_list[array_key_first($icons_list)]
                    : null
            ));
        }

        /**
         * translate_field()
         *
         * This function will translate field settings
         *
         * @type   function
         * @date   8/03/2016
         * @param array $field The field array holding all the field options
         * @return array $field
         * @since  5.3.2
         *
         */
        function translate_field($field)
        {
            // translate
            $field['choices'] = acf_translate($field['choices']);

            return $field;
        }

        /**
         * format_value()
         *
         * This filter is applied to the $value after it is loaded from the db and before it is returned to the template
         *
         * @type   filter
         * @param mixed $value The value which was loaded from the database
         * @param mixed $post_id The $post_id from which the value was loaded
         * @param array $field The field array holding all the field options
         * @return array $value   The modified value
         * @since  3.6
         * @date   23/01/13
         *
         */
        function format_value($value, $post_id, $field)
        {
            if (acf_is_array($value)) {
                foreach ($value as $i => $v) {
                    $value[$i] = isset($field['choices'][$v]) ? $field['choices'][$v] : array();

                    if (!empty($value[$i])) {
                        $value[$i]['_file_url'] = $this->sprite_file_uri($field);
                    }
                }
            } else {
                if (is_string($value)) {
                    $value = $field['choices'][$value] ?? array();
                }

                if (!empty($value)) {
                    $value['_file_url'] = $this->sprite_file_uri($field);
                }
            }

            return $value;
        }

        /**
         * update_value()
         *
         * This filter is applied to the $value before it is updated in the db
         *
         * @type   filter
         * @param mixed $value The value which will be saved in the database
         * @param int $post_id The $post_id of which the value will be saved
         * @param array $field The field array holding all the field options
         *
         * @return mixed $value (mixed) the modified value
         * @since  3.6
         * @date   23/01/13
         *
         */
        function update_value($value, $post_id, $field)
        {
            if (empty($value)) {
                return $value;
            }

            if (is_array($value)) {
                $value = array_map(
                    static function ($item) {
                        return sanitize_text_field((string) $item);
                    },
                    $value
                );
            } elseif (is_scalar($value)) {
                $value = sanitize_text_field((string) $value);
            }

            return $value;
        }

        /**
         * load_field()
         *
         * This filter is applied to the $field after it is loaded from the database
         *
         * @type   filter
         * @date   23/01/2013
         * @param array $field The field array holding all the field options
         * @return array $field
         * @since  3.6.0
         *
         */
        function load_field($field)
        {

            $field['file'] = array();

            $field['file']['path'] = array_key_exists('default_path', $field)
                ? $field['svg_files']
                : '/images/icons.svg';

            $field['file']['path'] = apply_filters("acf/fields/svg_icon/file_path/name={$field['_name']}", $field['file']['path'], $field);
            $field['file']['path'] = apply_filters("acf/fields/svg_icon/file_path/key={$field['key']}", $field['file']['path'], $field);

            $field['choices'] = $this->parse_svg_sprite($field['file']['path']);

            $field['choices'] = apply_filters("acf/fields/svg_icon/symbols", $field['choices'], $field);
            $field['choices'] = apply_filters("acf/fields/svg_icon/symbols/name={$field['_name']}", $field['choices'], $field);
            $field['choices'] = apply_filters("acf/fields/svg_icon/symbols/key={$field['key']}", $field['choices'], $field);

            return $field;
        }

        /**
         * update_field()
         *
         * This filter is applied to the $field before it is saved to the database
         *
         * @type   filter
         * @date   23/01/2013
         * @param array $field The field array holding all the field options
         * @return array $field
         * @since  3.6.0
         *
         */
        function update_field($field)
        {
            $field['default_value'] = acf_decode_choices($field['default_value'], true);

            return $field;
        }

        /**
         * render_field()
         *
         * Create the HTML interface for your field
         *
         * @param  $field (array) the $field being rendered
         *
         * @type   action
         * @param array $field The $field being edited
         * @return void
         * @since  3.6
         * @date   23/01/13
         *
         */
        function render_field($field)
        {
            // convert to array
            $value = acf_get_array($field['value'], false);

            // placeholder
            if (empty($field['placeholder'])) {
                $field['placeholder'] = _n('Select icon', 'Select icons', ($field['multiple'] ? 7 : 1), 'swp-acf-si');
            }

            // add empty value (allows '' to be selected)
            if (empty($value)) {
                $value = array('');
            }

            if (empty($field['choices'])) {
                $v = $value;
                $v = $field['multiple'] ? implode('||', $v) : acf_maybe_get($v, 0, '');

                acf_hidden_input(array(
                    'id' => $field['id'] . '-input',
                    'name' => $field['name'],
                    'value' => $v
                ));

                echo '<div class="acf-error-message -empty-choices"><div>' . wp_kses(
                    __('You must choose an SVG sprite via the hook <pre><code>acf/fields/svg_icon/file_path</code></pre> to use this field correctly.', 'swp-acf-si'),
                    array(
                        'pre' => array(),
                        'code' => array(),
                    )
                ) . '</div></div>';

                return;
            }

            // allow null
            if ($field['allow_null'] && !$field['multiple']) {
                $prepend = array('' => array('title' => '- ' . $field['placeholder'] . ' -'));
                $field['choices'] = $prepend + $field['choices'];
            }

            $sprite_path = isset($field['file']['path']) ? swp_acf_svg_icon_resolve_file($field['file']['path']) : '';
            $sprite_uri = $this->sprite_file_uri($field);
            $sprite_version = ('' !== $sprite_path && is_readable($sprite_path)) ? (string) filemtime($sprite_path) : SWP_ACF_SVG_ICON_VERSION;
            $atts = array(
                'id' => $field['id'],
                'class' => $field['class'],
                'name' => $field['name'],
                'data-file_url' => '' !== $sprite_uri ? $sprite_uri . '?ver=' . rawurlencode($sprite_version) : '',
                'data-ui' => $field['ui'],
                'data-ajax' => $field['ajax'],
                'data-multiple' => $field['multiple'],
                'data-placeholder' => $field['placeholder'],
                'data-allow_null' => $field['allow_null']
            );

            // multiple
            if ($field['multiple']) {
                $atts['multiple'] = 'multiple';
                $atts['size'] = 5;
                $atts['name'] .= '[]';
            }

            // special atts
            foreach (array('readonly', 'disabled') as $att) {
                if (!empty($field[$att])) {
                    $atts[$att] = $att;
                }
            }

            if (!empty($field['ajax_action'])) {
                $atts['data-ajax_action'] = $field['ajax_action'];
            }

            // hidden input
            $v = $value;
            $v = $field['multiple'] ? implode('||', $v) : acf_maybe_get($v, 0, '');

            acf_hidden_input(array(
                'id' => $field['id'] . '-input',
                'name' => $field['name'],
                'value' => $v
            ));

            echo '<select ' . acf_esc_attr($atts) . '>';
            if (!empty($field['choices'])) {
                foreach ($field['choices'] as $k => $v) {
                    $pos = array_search((string) $k, array_map('strval', (array) $value), true);
                    $label = (is_array($v) && isset($v['title']) && is_scalar($v['title'])) ? (string) $v['title'] : '';

                    // Sprites usually store only the symbol id. Select2 searches and announces that text.
                    if ('' === $label && is_scalar($k) && '' !== (string) $k) {
                        $label = (string) $k;
                    }
                    $atts = array('value' => $k);

                    if (is_array($v)) {
                        foreach ($v as $dk => $dv) {
                            if ('title' === $dk || !is_scalar($dv)) {
                                continue;
                            }

                            $dk = sanitize_key((string) $dk);

                            if ('' === $dk) {
                                continue;
                            }

                            $atts['data-' . $dk] = (string) $dv;
                        }
                    }

                    if ($pos !== false) {
                        $atts['selected'] = 'selected';
                        $atts['data-i'] = $pos;
                    }

                    echo '<option ' . acf_esc_attr($atts) . '>' . esc_html($label) . '</option>';
                }
            }
            echo '</select>';
        }

        /**
         * input_admin_enqueue_scripts()
         *
         * This action is called in the admin_enqueue_scripts action on the edit screen where your field is created.
         * Use this action to add CSS + JavaScript to assist your render_field() action.
         *
         * @type   action (admin_enqueue_scripts)
         * @param void
         * @return void
         * @since  3.6
         * @date   23/01/13
         *
         */
        function input_admin_enqueue_scripts()
        {
            global $wp_scripts;

            // bail ealry if the library can't be no enqueue
            if (!acf_get_setting('enqueue_select2')) {
                return;
            }

            $url = $this->settings['url'];
            $version = $this->settings['version'];
            $min = defined('SCRIPT_DEBUG') && SCRIPT_DEBUG ? '' : '.min';

            $select2_major_version = acf_get_setting('select2_version');
            $select2_version = '';
            $select2_script = '';
            $select2_style = '';

            // attempt to find 3rd party Select2 version
            // - avoid including v3 CSS when v4 JS is already enququed
            if (isset($wp_scripts->registered['select2'])) {
                $select2_major_version = (int)$wp_scripts->registered['select2']->ver;
            }

            // v4
            if ($select2_major_version == 4) {
                $select2_version = '4.0';
                $select2_script = acf_get_dir("assets/inc/select2/4/select2.full{$min}.js");
                $select2_style = acf_get_dir("assets/inc/select2/4/select2{$min}.css");
                // v3
            } else {
                $select2_version = '3.5.2';
                $select2_script = acf_get_dir("assets/inc/select2/3/select2{$min}.js");
                $select2_style = acf_get_dir("assets/inc/select2/3/select2.css");
            }

            wp_enqueue_script('select2', $select2_script, array('jquery'), $select2_version);
            wp_enqueue_style('select2', $select2_style, '', $select2_version);

            wp_enqueue_style('swp-acf-si', "{$url}assets/css/input{$min}.css", array('select2', 'acf-input'), $version);

            $script_path = $this->settings['path'] . 'assets/js/input.js';
            $script_version = is_readable($script_path) ? $version . '.' . filemtime($script_path) : $version;

            wp_enqueue_script('swp-acf-si', "{$url}assets/js/input.js", array('select2', 'acf-input'), $script_version, true);
        }

        /**
         * parse_svg_sprite()
         *
         * Extract icons from svg file.
         *
         * @type   function
         * @param string $file_path Full path to the SVG sprite
         * @return array  $icons
         * @since  1.0.0
         * @date   30/05/18
         *
         */
        public function parse_svg_sprite($file_path = '')
        {
            $file_path = swp_acf_svg_icon_resolve_file($file_path);

            if ('' === $file_path || !is_readable($file_path)) {
                return array();
            }

            $content = file_get_contents($file_path);

            if (!is_string($content)) {
                return array();
            }


            // Remove all HTML comments except the plugin' ones (`<!-- swp-acf-si: -->`)
            $content = preg_replace('/<!--\s*((?!swp-acf-si:).|\n)*\s*-->/', '', $content);
            // Strip all unneeded HTML tags (thanks: )
            $content = wp_kses($content, array('symbol' => array('id' => array())));

            // Get all symbols and prepare them
            $symbols = array();
            preg_match_all('/id="(\S+)"/', $content, $matches);
            foreach ($matches[1] as $match) {
                if (preg_match('/[<>"\'&]/', $match)) {
                    continue;
                }

                $symbols[$match] = array('ID' => $match);
            }

            // Get all symbols' data

            $data = array();
            preg_match_all('/<!--\s*swp-acf-si:(.*?)\s*(\{.*?\}){1}\s*-->/', $content, $_comments);

            foreach ($_comments[0] as $index => $_comment) {
                $key = $_comments[1][$index];

                $data[$key] = json_decode($_comments[2][$index], true);


                if ($data[$key] === null) {
                    unset($data[$key]);
                }
            }

            $icons = array();
            // Merge data into symbols
            $icons = array_merge_recursive($symbols, $data);
            // Cache the result until the file is modified
//            set_transient($cachekey_time, time(), YEAR_IN_SECONDS);
//            set_transient($cachekey, $icons, YEAR_IN_SECONDS);

            return $icons;
        }

        /**
         * svg_files_as_choices()
         *
         * This function retrieves all SVG files in the /svg directory and adds them as choices to the given field.
         *
         * @param array $field The field array holding all the field options
         * @return array $field The updated field array with SVG files as choices
         */
        function svg_files_as_choices($field)
        {

            $svg_files = array();
            $relative_dir = isset($field['default_path']) && is_string($field['default_path']) && '' !== $field['default_path']
                ? $field['default_path']
                : 'images';
            $relative_dir = swp_acf_svg_icon_normalize_relative($relative_dir);

            if ('' === $relative_dir) {
                return $svg_files;
            }

            foreach (swp_acf_svg_icon_locate_directories($relative_dir) as $dir) {
                $files = scandir($dir);

                if (!is_array($files)) {
                    continue;
                }

                foreach ($files as $file) {
                    if ('svg' !== strtolower((string) pathinfo($file, PATHINFO_EXTENSION))) {
                        continue;
                    }

                    $choice = $relative_dir . '/' . $file;

                    if (isset($svg_files[$choice])) {
                        continue;
                    }

                    $svg_files[$choice] = str_replace('.svg', '', $file);
                }
            }

            return $svg_files;
        }

        /**
         * Public URL of the field sprite, when it stays inside the theme.
         *
         * @param array $field Field settings.
         * @return string
         */
        private function sprite_file_uri($field)
        {
            if (!isset($field['file']['path']) || !is_string($field['file']['path'])) {
                return '';
            }

            return swp_acf_svg_icon_file_uri($field['file']['path']);
        }

    }

    acf_register_field_type( new swp_acf_field_svg_icon( $this->settings ) );
}
