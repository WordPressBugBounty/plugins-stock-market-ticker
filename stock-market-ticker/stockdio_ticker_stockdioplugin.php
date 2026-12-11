<?php
/*
	Plugin Name: Stock Market Ticker
	Plugin URI: http://www.stockdio.com
	Description: Easy to use and versatile stock market ticker, with support of over 65 world exchanges, commodities, indices and currencies.
	Author: Stockdio
	Version: 1.9.30
	Author URI: http://www.stockdio.com
*/
//set up the admin area options page 
define('stockdio_ticker_version','1.9.29');
define( 'stockdio_ticker__PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
class StockdioTickerSettingsPage
{
		public static function get_page_url( $page = 'config' ) {
		$args = array( 'page' => 'stockdio-ticker-settings-config' );
		$url = add_query_arg( $args, class_exists( 'Jetpack' ) ? admin_url( 'admin.php' ) : admin_url( 'options-general.php' ) );
		return $url;
	}
	public static function view( $name) {
		$file = stockdio_ticker__PLUGIN_DIR . $name . '.php';
		include( $file );
	}
	
	public static function display_admin_alert() {
		self::view( 'stockdio_ticker_activate_plugin_admin' );
	}
	public static function display_settings_alert() {
		self::view( 'stockdio_ticker_activate_plugin_settings' );
	}
	
	public static function stockdio_ticker_display_notice() {
		global $hook_suffix;
		$stockdio_ticker_options = get_option( 'stockdio_ticker_options' );
		$api_key = $stockdio_ticker_options['api_key'];
		/*print $hook_suffix;*/
		if (($hook_suffix == 'plugins.php' || in_array( $hook_suffix, array( 'jetpack_page_stockdio-ticker-key-config', 'settings_page_stockdio-ticker-key-config', 'settings_page_stockdio-ticker-settings-config', 'jetpack_page_stockdio-ticker-settings-config' ))) && empty($api_key))
		{
			if ($hook_suffix == 'plugins.php')
				self::display_admin_alert();
			else
				self::display_settings_alert();
		}
		
	}
    /**
     * Holds the values to be used in the fields callbacks
     */
    private $stockdio_ticker_options;

    /**
     * Start up
     */
    public function __construct()
    {
		
        add_action( 'admin_menu', array( $this, 'stockdio_ticker_add_plugin_page' ) );
        add_action( 'admin_init', array( $this, 'stockdio_ticker_page_init' ) );
		add_action( 'admin_notices', array( $this, 'stockdio_ticker_display_notice' ) );
		//add_action('admin_head', 'stockdio_ticker_stockdio_js');
		//add_action('admin_head', 'stockdio_ticker_charts_button');

		add_action('admin_enqueue_scripts', array($this, 'stockdio_ticker_admin_enqueue_scoped'));
    }
	
	public function stockdio_ticker_admin_enqueue_scoped($hook) {

    // 0) Bloqueo duro: NO cargar nada en Fluent* (FluentCRM/FluentForms)
    if (function_exists('get_current_screen')) {
        $screen = get_current_screen();
        if ($screen && !empty($screen->id)) {
            $id = strtolower($screen->id);
            if (strpos($id, 'fluent') !== false) {
                return;
            }
        }
    }

    // 1) Solo cargar en TU página de settings (Ticker)
    $is_settings_page =
        ($hook === 'settings_page_stockdio-ticker-settings-config')
        || ($hook === 'jetpack_page_stockdio-ticker-settings-config')
        || ($hook === 'settings_page_stockdio-ticker-key-config')
        || ($hook === 'jetpack_page_stockdio-ticker-key-config');

    // 2) (Opcional) TinyMCE botón solo en editor core
    $is_editor = in_array($hook, array('post.php', 'post-new.php'), true);

    if (!$is_settings_page && !$is_editor) {
        return; // clave: no tocar el resto del admin
    }

    if (!function_exists('get_plugin_data')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $plugin_data = get_plugin_data(__FILE__);
    $plugin_version = $plugin_data['Version'];
    $version = stockdio_ticker_version;

    // CSS admin
    wp_enqueue_style(
        'stockdio-ticker-admin-css',
        plugin_dir_url(__FILE__) . 'assets/stockdio-ticker-wp.css',
        array(),
        $plugin_version
    );

    // CSS botón (solo si se usa en editor)
    if ($is_editor) {
        wp_enqueue_style(
            'stockdio-ticker-tinymce-css',
            plugin_dir_url(__FILE__) . 'assets/stockdio-tinymce-button.css',
            array(),
            $plugin_version
        );
    }

    wp_enqueue_script('jquery');

    wp_enqueue_script(
        'stockdio-ticker-sortable',
        plugin_dir_url(__FILE__) . 'assets/Sortable.min.js',
        array(),
        $version,
        true
    );

    wp_enqueue_script(
        'stockdio-ticker-wp-js',
        plugin_dir_url(__FILE__) . 'assets/stockdio-wp.js',
        array('jquery'),
        $version,
        true
    );

    // Search assets: SOLO settings page
    // ⚠️ MUY IMPORTANTE: sin deps Gutenberg aquí (igual que el parche que funcionó)
    if ($is_settings_page) {

        wp_enqueue_style(
            'stockdio-ticker-search-css',
            plugin_dir_url(__FILE__) . 'assets/stockdio_search.css',
            array(),
            $version
        );

        wp_enqueue_style(
            'stockdio-ticker-search-old-css',
            plugin_dir_url(__FILE__) . 'assets/stockdio_search_old_version.css',
            array(),
            $version
        );

        wp_enqueue_script(
            'stockdio-ticker-search-js',
            plugin_dir_url(__FILE__) . 'assets/stockdio_search.js',
            array(), // <- sin wp-api/wp-components/wp-element
            $version,
            true
        );

        // Inline vars SOLO settings page (reemplaza stockdio_ticker_stockdio_js)
        $opts = get_option('stockdio_ticker_options');
        if (!is_array($opts)) $opts = array();
        $root = plugins_url('assets', __FILE__);

        wp_add_inline_script(
            'stockdio-ticker-wp-js',
            'window.stockdio_root_folder = ' . wp_json_encode($root) . ';' .
            'window.stockdio_ticker_settings = ' . wp_json_encode($opts) . ';' .
            'window.stockdio_marker_ticker = 1;',
            'before'
        );
    }

    // TinyMCE botón SOLO editor core
    if ($is_editor) {
        $this->stockdio_ticker_charts_button_safe();
    }
}

private function stockdio_ticker_charts_button_safe() {
    if (current_user_can('edit_posts') && current_user_can('edit_pages')) {
        add_filter('mce_external_plugins', 'stockdio_ticker_add_plugin');
        add_filter('mce_buttons', 'stockdio_ticker_register_button');
    }
}


    /**
     * Add options page
     */
    public function stockdio_ticker_add_plugin_page()
    {
        // This page will be under "Settings"
        add_options_page(
            'Stock Market Ticker Settings', 
            'Stock Market Ticker', 
            'manage_options', 
            'stockdio-ticker-settings-config', 
            array( $this, 'stockdio_ticker_create_admin_page' )
        );
    }

    /**
     * Options page callback
     */
    public function stockdio_ticker_create_admin_page()
    {
        // Set class property
        $this->options = get_option( 'stockdio_ticker_options' );
        ?>
</link>

<div class="wrap">
  <h2>Stock Market Ticker Settings</h2>
  <div class="stockdio_ticker_form">
    <form method="post" action="options.php">
      <?php
					// This prints out all hidden setting fields
					settings_fields( 'stockdio_ticker_option_group' );   
					do_settings_sections( 'stockdio-ticker-settings-config' );
					submit_button(); 
				?>
    </form>
  </div>
</div>
<?php
    }


    /**
     * Register and add settings
     */
    public function stockdio_ticker_page_init()
    {        
		$stockdio_ticker_options = get_option( 'stockdio_ticker_options' );
		$api_key = $stockdio_ticker_options['api_key'];
		//delete_option( 'stockdio_ticker_options'  );
		register_setting(
			'stockdio_ticker_option_group', // Option group
			'stockdio_ticker_options', // Option name
			array( $this, 'stockdio_ticker_sanitize' ) // stockdio_ticker_sanitize
		);
		
		if (empty($api_key)) {
			add_settings_section(
				'setting_section_id', // ID
				'', // Title
				array( $this, 'stockdio_ticker_print_section_empty_app_key_info' ), // Callback
				'stockdio-ticker-settings-config' // Page
			);  

			add_settings_field(
				'api_key', // ID
				'App-Key', // Title 
				array( $this, 'stockdio_ticker_api_key_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section        
			);  
		}
		else {
			add_settings_section(
				'setting_section_id', // ID
				'', // Title
				array( $this, 'stockdio_ticker_print_section_info' ), // Callback
				'stockdio-ticker-settings-config' // Page
			);  

			add_settings_field(
				'api_key', // ID
				'Api Key', // Title 
				array( $this, 'stockdio_ticker_api_key_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section        
			);  

			add_settings_field(
				'default_exchange', // ID
				'Exchange', // Title 
				array( $this, 'stockdio_ticker_exchange_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);
			
			add_settings_field(
				'default_symbols', // ID
				'Symbols', // Title 
				array( $this, 'stockdio_ticker_symbols_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);

			add_settings_field(
				'default_scroll', // ID
				'Scroll', // Title 
				array( $this, 'stockdio_ticker_scroll_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);
			
			add_settings_field(
				'default_speed', // ID
				'Speed', // Title 
				array( $this, 'stockdio_ticker_speed_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);	
			
			add_settings_field(
				'default_layoutType', // ID
				'Layout Type', // Title 
				array( $this, 'stockdio_ticker_layoutType_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);  			
			
			add_settings_field(
				'default_width', // ID
				'Width', // Title 
				array( $this, 'stockdio_ticker_width_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);		
			
			add_settings_field(
				'default_height', // ID
				'Height', // Title 
				array( $this, 'stockdio_ticker_height_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);		
			
			add_settings_field(
				'default_culture', // ID
				'Culture', // Title 
				array( $this, 'stockdio_ticker_culture_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);				
					
			add_settings_field(
				'default_motif', // ID
				'Motif', // Title 
				array( $this, 'stockdio_ticker_motif_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);
			
			add_settings_field(
				'default_palette', // ID
				'Palette', // Title 
				array( $this, 'stockdio_ticker_palette_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);		
			
			add_settings_field(
				'default_font', // ID
				'Font', // Title 
				array( $this, 'stockdio_ticker_font_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);	


			
			add_settings_field(
				'default_transparentBackground', // ID
				'Transparent Background', // Title 
				array( $this, 'stockdio_ticker_transparentBackground_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);	

			add_settings_field(
				'default_backgroundColor', // ID
				'Background Color', // Title 
				array( $this, 'stockdio_ticker_backgroundColor_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);	

			add_settings_field(
				'default_labelsColor', // ID
				'Labels Color', // Title 
				array( $this, 'stockdio_ticker_labelsColor_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);				

			add_settings_field(
				'default_positiveColor', // ID
				'Positive Color', // Title 
				array( $this, 'stockdio_ticker_positiveColor_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);				

			add_settings_field(
				'default_negativeColor', // ID
				'Negative Color', // Title 
				array( $this, 'stockdio_ticker_negativeColor_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);	

			
			add_settings_field(
				'booleanIniCheck', // ID
				'booleanIniCheck', // Title 
				array( $this, 'stockdio_ticker_booleanIniCheck_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			);	

			add_settings_field(
				'default_loadDataWhenVisible', // ID
				'Load Data When Visible', // Title 
				array( $this, 'stockdio_ticker_loadDataWhenVisible_callback' ), // Callback
				'stockdio-ticker-settings-config', // Page
				'setting_section_id' // Section           
			); 					

			
		}
		
		
		
    }

	public function stockdio_ticker_sanitize( $input )
    {
        $new_input = array();

        if( isset( $input['api_key'] ) )
            $new_input['api_key'] =  esc_attr(sanitize_text_field($input['api_key'] ));
        if( isset( $input['default_symbols'] ) )
            $new_input['default_symbols'] =  $input['default_symbols'];
		if( isset( $input['default_exchange'] ) )
            $new_input['default_exchange'] =  esc_attr(sanitize_text_field($input['default_exchange'] ));
		if( isset( $input['default_scroll'] ) )
            $new_input['default_scroll'] =  esc_attr(sanitize_text_field($input['default_scroll'] ));
		if( isset( $input['default_layoutType'] ) )
            $new_input['default_layoutType'] =  esc_attr(sanitize_text_field($input['default_layoutType'] ));
		
		if( isset( $input['default_loadDataWhenVisible'] ) )
            $new_input['default_loadDataWhenVisible'] =  esc_attr(sanitize_text_field($input['default_loadDataWhenVisible'] ));
		
		if( isset( $input['default_culture'] ) )
            $new_input['default_culture'] =  esc_attr(sanitize_text_field($input['default_culture'] ));
		if( isset( $input['default_speed'] ) )
            $new_input['default_speed'] =  esc_attr(sanitize_text_field($input['default_speed'] ));
		if( isset( $input['default_width'] ) )
            $new_input['default_width'] =  esc_attr(sanitize_text_field($input['default_width'] ));
		if( isset( $input['default_height'] ) )
            $new_input['default_height'] =  esc_attr(sanitize_text_field($input['default_height'] ));		
		if( isset( $input['default_font'] ) )
            $new_input['default_font'] =  esc_attr(sanitize_text_field($input['default_font'] ));				
		
		if( isset( $input['default_transparentBackground'] ) )
            $new_input['default_transparentBackground'] =  esc_attr(sanitize_text_field($input['default_transparentBackground'] ));	
		if( isset( $input['default_backgroundColor'] ) )
            $new_input['default_backgroundColor'] =  esc_attr(sanitize_text_field($input['default_backgroundColor'] ));	
		if( isset( $input['default_labelsColor'] ) )
            $new_input['default_labelsColor'] =  esc_attr(sanitize_text_field($input['default_labelsColor'] ));	
		if( isset( $input['default_positiveColor'] ) )
            $new_input['default_positiveColor'] =  esc_attr(sanitize_text_field($input['default_positiveColor'] ));	
		if( isset( $input['default_negativeColor'] ) )
            $new_input['default_negativeColor'] =  esc_attr(sanitize_text_field($input['default_negativeColor'] ));	
		
		if( isset( $input['default_motif'] ) )
            $new_input['default_motif'] =  esc_attr(sanitize_text_field($input['default_motif'] ));
		if( isset( $input['default_palette'] ) )
            $new_input['default_palette'] =  esc_attr(sanitize_text_field($input['default_palette'] ));		
		if( isset( $input['booleanIniCheck'] ) )
            $new_input['booleanIniCheck'] =  esc_attr(sanitize_text_field($input['booleanIniCheck'] ));

        return $new_input;
    }
	

	/**	
     * Print the Section text when app key is empty
     */
    public function stockdio_ticker_print_section_empty_app_key_info()
    {
        print '<br>
		Enter your app-key here. For more information go to <a href="http://www.stockdio.com/wordpress?wp=1" target="_blank">http://www.stockdio.com/wordpress</a>.
		</p>';
    }
	
    /** 
     * Print the Section text
     */
    public function stockdio_ticker_print_section_info()
    {
        print '<br/><i>For more information on this plugin, please visit <a href="http://www.stockdio.com/wordpress?wp=1" target="_blank">http://www.stockdio.com/wordpress</a>.</i>';
    }

    /** 
     * Get the settings option array and print one of its values
     */
     public function stockdio_ticker_api_key_callback()
    {
        printf(
            '<input type="text" id="api_key" name="stockdio_ticker_options[api_key]" value="%s" />',
            isset( $this->options['api_key'] ) ? esc_attr( $this->options['api_key']) : ''
        );

    }

	public function stockdio_ticker_symbols_callback()
    {
    	if( empty( $this->options['default_symbols'] ) )
            $this->options['default_symbols'] = '' ;
        printf(
			'<label id="default_symbols_label" style="max-width: 1000px;display: block;overflow: hidden;overflow-wrap: break-word;font-weight:bold;margin-bottom: 10px">'.(isset( $this->options['default_symbols'] ) ? esc_attr( $this->options['default_symbols']) : '').'</label>
			<input style="display:none" type="text" id="default_symbols" name="stockdio_ticker_options[default_symbols]" value="%s"  />		
			<a href="#" onclick="stockdio_open_search_modal(this)" value="Search">Click here to set the list of ticker symbols</a>		
			<p class="description" id="tagline-description" style="margin-top:10px">A list of companies stock symbols, market index tickers, currency pairs or commodities ticker, separated by semi-colon (;) (e.g. AAPL;MSFT;GOOG;HPQ;^SPX;^DJI). Please note that indices must have the ^ prefix. For a list of available market indices please visit <a href="www.stockdio.com/indices" target="_blank">http://www.stockdio.com/indices</a>. For available currencies please visit <a href="www.stockdio.com/currencies" target="_blank">http://www.stockdio.com/currencies</a> and for available commodities, please go to <a href="www.stockdio.com/commodities" target="_blank">http://www.stockdio.com/commodities</a>. Please review the FAQ section for additional details on how to specify custom names, combine data from different exchanges, etc.</p>
			',
            isset( $this->options['default_symbols'] ) ? esc_attr( $this->options['default_symbols']) : ''
        );
    }

	
	public function stockdio_ticker_exchange_callback()
        {
		if( empty( $this->options['default_exchange'] ) )
            $this->options['default_exchange'] = '' ;
        printf(
			'<label id="default_exchange_label" style="font-weight:bold"></label>
			<a href="#" onclick="stockdio_open_exchange_modal(this)" value="Search">Click here to select your exchange</a>	
			<select style="display:none" name="stockdio_ticker_options[default_exchange]" id="default_exchange">		
			    <option value="" selected="selected">None</option> 
				<option value="Forex">Currencies Trading</option>
				<option value="Commodities">Commodities Trading</option>
				<option value="CRYPTO">Cryptocurrencies</option>
				<option value="FUTURES">Futures Trading</option>
				<option value="BONDS">Bonds Trading</option>
				<option value="USA">USA Equities and ETFs</option>
				<option value="OTCMKTS" >USA OTC Markets</option>
				<option value="OTCBB" >USA OTC Bulletin Board</option>
				<option value="LSE" >London Stock Exchange</option>
				<option value="TSE" >Tokyo Stock Exchange</option>
				<option value="HKSE">Hong Kong Stock Exchange</option>
				<option value="SSE">Shanghai Stock Exchange</option>
				<option value="SZSE">Shenzhen Stock Exchange</option>
				<option value="FWB">Deutsche Börse Frankfurt</option>
				<option value="XETRA">XETRA</option>
				<option value="AEX">Euronext Amsterdam</option>
				<option value="BEX">Euronext Brussels</option>
				<option value="PEX">Euronext Paris</option>
				<option value="LEX">Euronext Lisbon</option>
				<option value="CHIX">Australia Chi-X</option>
				<option value="TSX">Toronto Stock Exchange</option>
				<option value="TSXV">TSX Venture Exchange</option>
				<option value="CSE">Canadian Securities Exchange</option>
				<option value="NEO">NEO Exchange</option>
				<option value="SIX">SIX Swiss Exchange</option>
				<option value="KRX">Korean Stock Exchange</option>
				<option value="Kosdaq">Kosdaq Stock Exchange</option>
				<option value="OMXS">NASDAQ OMX Stockholm</option>
				<option value="OMXC">NASDAQ OMX Copenhagen</option>
				<option value="OMXH">NASDAQ OMX Helsinky</option>
				<option value="OMXI">NASDAQ OMX Iceland</option>
				<option value="BSE">Bombay Stock Exchange</option>
				<option value="NSE">India NSE</option>
				<option value="BME">Bolsa de Madrid</option>
				<option value="JSE">Johannesburg Stock Exchange</option>	
				<option value="TWSE">Taiwan Stock Exchange</option>
				<option value="BIT">Borsa Italiana</option>
				<option value="MOEX">Moscow Exchange</option>
				<option value="Bovespa">Bovespa Sao Paulo Stock Exchange</option>
				<option value="NZX">New Zealand Exchange</option>	
				<option value="ISE">Irish Stock Exchange</option>
				<option value="SGX">Singapore Exchange</option>	
				<option value="TADAWUL">Tadawul Saudi Stock Exchange</option>	
				<option value="WSE">Warsaw Stock Exchange</option>	
				<option value="TASE">Tel Aviv Stock Exchange</option>			
				<option value="KLSE">Bursa Malaysia</option>	
				<option value="IDX">Indonesia Stock Exchange</option>		
				<option value="BMV">Bolsa Mexicana de Valores</option>
				<option value="OSE">Oslo Stock Exchange</option>		
				<option value="BCBA">Bolsa de Comercio de Buenos Aires</option>			
				<option value="SET">Stock Exchange of Thailand</option>		
				<option value="VSE">Vienna Stock Exchange</option>		
				<option value="BCS">Bolsa de Comercio de Santigo</option>		
				<option value="BIST">Borsa Istanbul</option>	
				<option value="OMXT">NASDAQ OMX Tallinn</option>	
				<option value="OMXR">NASDAQ OMX Riga</option>	
				<option value="OMXV">NASDAQ OMX Vilnius</option>	
				<option value="PSE">Philippine Stock Exchange</option>
				<option value="ADX">Abu Dhabi Securities Exchange</option>
				<option value="DFM">Dubai Financial Market</option>
				<option value="BVC">Bolsa de Valores de Colombia</option>
				<option value="NGSE">Nigerian Stock Exchange</option>				
				<option value="QSE">Qatar Stock Exchange</option>	
				<option value="TPEX">Taipei Exchange</option>	
				<option value="BVL">Bolsa de Valores de Lima</option>	
				<option value="EGX">The Egyptian Exchange</option>	
				<option value="ASE">Athens Stock Exchange</option>	
				<option value="NASE">Nairobi Securities Exchange</option>	
				<option value="HNX">Hanoi Stock Exchange</option>	
				<option value="HOSE">Hochiminh Stock Exchange</option>	
				<option value="BCPP">Prague Stock Exchange</option>					
				<option value="AMSE">Amman Stock Exchange</option>		
             </select>
			 <p class="description" id="tagline-description">The exchange market the symbol belongs to (optional). If not specified, USA Equities will be used by default. For a list of available exchanges please visit <a href="http://www.stockdio.com/exchanges?wp=1" target="_blank">http://www.stockdio.com/exchanges.</a></p>
			 <script>document.getElementById("default_exchange").value = "'.$this->options['default_exchange'].'";
			 jQuery("#default_exchange_label").text(jQuery("#default_exchange option:selected").text() + " (Exchange code: " + jQuery("#default_exchange").val() +  ")" );
			 </script>
			 ',
    		'default_exchange'
    		);
    }

	
		public function stockdio_ticker_scroll_callback_old()
        {
		if( empty( $this->options['default_scroll'] ) )
            $this->options['default_scroll'] = 'auto' ;
        printf(
            '<select name="stockdio_ticker_options[default_scroll]" id="default_scroll">		
				<option value="auto" selected="selected">Auto</option>
				<option value="no">No</option>	
             </select>
			 <p class="description" id="tagline-description">Allows to set the ticker\'s scrolling behavior. By default, items will automatically scroll. Select No if you want a static ticker.</p>
			 <script>document.getElementById("default_scroll").value = "'.$this->options['default_scroll'].'";</script>
			 ',
    		'default_scroll'
    		);
    }
	
			public function stockdio_ticker_scroll_callback()
        {
		if( empty( $this->options['default_scroll'] ) )
            $this->options['default_scroll'] = 'auto' ;
        printf('<span>Auto</span> <input type="radio" id="default_scroll" name="stockdio_ticker_options[default_scroll]" value="auto" '. checked( isset($this->options['default_scroll'])?$this->options['default_scroll']:'no','auto', false ) .' />
			 <span>No</span> <input type="radio" id="default_scroll" name="stockdio_ticker_options[default_scroll]" value="no" '. checked( isset($this->options['default_scroll'])?$this->options['default_scroll']:'no','no',false ) .'/>
			<p class="description" id="tagline-description">Allows to set the ticker\'s scrolling behavior. By default, items will automatically scroll. Select No if you want a static ticker.</p>
			',
            isset( $this->options['default_scroll'] ) ? esc_attr( $this->options['default_scroll']) : ''
        );
    }

	
	public function stockdio_ticker_layoutType_callback()
        {
			//plugin_dir_url( __FILE__ )."assets/
		if( empty( $this->options['default_layoutType'] ) )
            $this->options['default_layoutType'] = '1' ;
        printf(
            '<select name="stockdio_ticker_options[default_layoutType]" id="default_layoutType">		
			    <option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker1-400.png" data-img-class="first" data-img-alt="Ticker 1" value="1" selected="selected">Ticker 1</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker2-400.png" data-img-class="first" data-img-alt="Ticker 2" value="2" selected="selected">Ticker 2</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker3-400.png" data-img-class="first" data-img-alt="Ticker 3" value="3" selected="selected">Ticker 3</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker4-400.png" data-img-class="first" data-img-alt="Ticker 4" value="4" selected="selected">Ticker 4</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker5-400.png" data-img-class="first" data-img-alt="Ticker 5" value="5" selected="selected">Ticker 5</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker6-400.png" data-img-class="first" data-img-alt="Ticker 6" value="6" selected="selected">Ticker 6</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker7-400.png" data-img-class="first" data-img-alt="Ticker 7" value="7" selected="selected">Ticker 7</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker8-400.png" data-img-class="first" data-img-alt="Ticker 8" value="8" selected="selected">Ticker 8</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker9-400.png" data-img-class="first" data-img-alt="Ticker 9" value="9" selected="selected">Ticker 9</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker10-400.png" data-img-class="first" data-img-alt="Ticker 10" value="10" selected="selected">Ticker 10</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker11-400.png" data-img-class="first" data-img-alt="Ticker 11" value="11" selected="selected">Ticker 11</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker12-400.png" data-img-class="first" data-img-alt="Ticker 12" value="12" selected="selected">Ticker 12</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker13-400.png" data-img-class="first" data-img-alt="Ticker 13" value="13" selected="selected">Ticker 13</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker14-400.png" data-img-class="first" data-img-alt="Ticker 14" value="14" selected="selected">Ticker 14</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker15-400.png" data-img-class="first" data-img-alt="Ticker 15" value="15" selected="selected">Ticker 15</option>
				<option data-img-src="'.plugin_dir_url( __FILE__ ).'assets/layout/ticker16-400.png" data-img-class="first" data-img-alt="Ticker 16" value="16" selected="selected">Ticker 16</option>
             </select>
			 <p class="description" id="tagline-description">Select your preferred ticker layout from the many options available. If you need a layout option not available in the list, please contact <a href="mailto:info@stockdio.com">info@stockdio.com</a></p>
			 <script>document.getElementById("default_layoutType").value = "'.$this->options['default_layoutType'].'";</script>
			 ',
    		'default_layoutType'
    		);
    }

		public function stockdio_ticker_speed_callback()
        {
			if( empty( $this->options['default_speed'] ) )
				$this->options['default_speed'] = '' ;
			printf(
				'<select name="stockdio_ticker_options[default_speed]" id="default_speed">		
				<option value="slowest" selected="selected">Slowest</option>
				<option value="slower" selected="selected">Slower</option>
				<option value="slow" selected="selected">Slow</option>
				<option value="normal" selected="selected">Normal</option>					
				<option value="fast" selected="selected">Fast</option>
				<option value="faster" selected="selected">Faster</option>
				 </select>
				 <p class="description" id="tagline-description">Allows to change the ticker\'s scrolling speed. Supported values are: slowest, slower, slow, normal, fast and faster.</p>
				 <script>document.getElementById("default_speed").value = "'.$this->options['default_speed'].'";</script>
				 ',
				'default_speed'
				);
		}
	
	public function stockdio_ticker_culture_callback()
        {
		if( empty( $this->options['default_culture'] ) )
            $this->options['default_culture'] = '' ;
        printf(
            '<select name="stockdio_ticker_options[default_culture]" id="default_culture">		
			    <option value="" selected="selected">None</option> 
				<option value="English-US">English-US</option> 
				<option value="English-UK">English-UK</option> 
				<option value="English-Canada">English-Canada</option> 
				<option value="English-Australia">English-Australia</option> 
				<option value="Spanish-Spain">Spanish-Spain</option> 
				<option value="Spanish-Mexico">Spanish-Mexico</option> 
				<option value="Spanish-LatinAmerica">Spanish-LatinAmerica</option> 
				<option value="French-France">French-France</option> 
				<option value="French-Canada">French-Canada</option> 
				<option value="French-Belgium">French-Belgium</option> 
				<option value="French-Switzerland">French-Switzerland</option> 
				<option value="Italian-Italy">Italian-Italy</option> 
				<option value="Italian-Switzerland">Italian-Switzerland</option> 
				<option value="German-Germany">German-Germany</option> 
				<option value="German-Switzerland">German-Switzerland</option> 
				<option value="Portuguese-Brasil">Portuguese-Brasil</option> 
				<option value="Portuguese-Portugal">Portuguese-Portugal</option> 
				<option value="Dutch-Netherlands">Dutch-Netherlands</option> 
				<option value="Dutch-Belgium">Dutch-Belgium</option> 
				<option value="SimplifiedChinese-China">SimplifiedChinese-China</option> 
				<option value="SimplifiedChinese-HongKong">SimplifiedChinese-HongKong</option> 	
				<option value="TraditionalChinese-HongKong">TraditionalChinese-HongKong</option>				
				<option value="Japanese">Japanese</option> 
				<option value="Korean">Korean</option> 
				<option value="Russian">Russian</option> 	
				<option value="Polish">Polish</option>				
				<option value="Turkish">Turkish</option>		
				<option value="Arabic">Arabic</option>		
				<option value="Hebrew">Hebrew</option>	
				<option value="Swedish">Swedish</option>	
				<option value="Danish">Danish</option>	
				<option value="Finnish">Finnish</option>	
				<option value="Norwegian">Norwegian</option>	
				<option value="Icelandic">Icelandic</option>	
				<option value="Greek">Greek</option>	
				<option value="Czech">Czech</option>	
				<option value="Thai">Thai</option>	
				<option value="Vietnamese">Vietnamese</option>	
				<option value="Hindi">Hindi</option>	
				<option value="Indonesian">Indonesian</option>					
             </select>
			 <p class="description" id="tagline-description">Allows to specify a combination of language and country settings, used to display texts and to format numbers and dates (e.g. Spanish-Spain). For a list of available culture combinations please visit <a href="http://www.stockdio.com/cultures?wp=1" target="_blank">http://www.stockdio.com/cultures.</p>
			 <script>document.getElementById("default_culture").value = "'.$this->options['default_culture'].'";</script>
			 ',
    		'default_culture'
    		);
    }
	
	public function stockdio_ticker_loadDataWhenVisible_callback()
    {	
        printf(
            '<input type="checkbox" id="default_loadDataWhenVisible" name="stockdio_ticker_options[default_loadDataWhenVisible]" value="%s" '. checked( isset($this->options['default_loadDataWhenVisible'])? $this->options['default_loadDataWhenVisible']: 0 ,1, false ) .' />			
			<p class="description" id="tagline-description">Allows to fetch the data and display the visualization only when it becomes visible on the page, in order to avoid using calls (requests) when they are not needed. This is particularly useful when the visualization is not visible on the page by default, but it becomes visible as result of a user interaction (e.g. clicking on an element, etc.). It is also useful when using the same visualization multiple times on a page for different devices (e.g. using one instance of the plugin for mobile and another one for desktop). We recommend not using this by default but only on scenarios as those described above, as it may provide the end user with a small delay to display the visualization.</p>
			',
            isset( $this->options['default_loadDataWhenVisible'] ) && $this->options['default_loadDataWhenVisible'] != 0 ? $this->options['default_loadDataWhenVisible'] : 1
        );	
    }
	
	public function stockdio_ticker_width_callback()
    {
    	if( empty( $this->options['default_width'] ) )
            $this->options['default_width'] = '' ;
        printf(
            '<input type="text" id="default_width" name="stockdio_ticker_options[default_width]" value="%s" />
			<p class="description" id="tagline-description">Width of the ticker in either px or %% (default: 100%%).</p>
			',
            isset( $this->options['default_width'] ) ? esc_attr( $this->options['default_width']) : ''
        );
    }
	
	    public function stockdio_ticker_height_callback()
    {
    	if( empty( $this->options['default_height'] ) )
            $this->options['default_height'] = '' ;
        printf(
            '<input type="text" id="default_height" name="stockdio_ticker_options[default_height]" value="%s" />
			<p class="description" id="tagline-description">Height of ticker in px(optional, default: none). Normally, the ticker height is set automatically by the plugin, so in most cases this will not be necessary. However, certain plugins cause conflict and do not allow to set the height automatically; in those cases, you should set the ticker height manually.</p>
			',
            isset( $this->options['default_height'] ) ? esc_attr( $this->options['default_height']) : ''
        );
    }	
		
		
	public function stockdio_ticker_booleanIniCheck_callback()
    {
		 printf('<input style="display:none" type="text" id="booleanIniCheck" name="stockdio_ticker_options[booleanIniCheck]" value="1" />');
		printf('<div class="stockdio_hidden_setting" style="display:none"></div><script>jQuery(function () {jQuery(".stockdio_hidden_setting").parent().parent().hide()});</script> ');
		$this->options['booleanIniCheck'] = "1";
    }
	
	public function stockdio_ticker_font_callback()
    {
    	if( empty( $this->options['default_font'] ) )
            $this->options['default_font'] = '' ;
        printf(
            '<input type="text" id="default_font" name="stockdio_ticker_options[default_font]" value="%s" />
			<p class="description" id="tagline-description">Allows to specify the font that will be used to render the chart. Multiple fonts may be specified separated by comma, e.g. Lato,Helvetica,Arial.</p>
			',
            isset( $this->options['default_font'] ) ? esc_attr( $this->options['default_font']) : ''
        );
    }
	
	
	public function stockdio_ticker_transparentBackground_callback()
    {	
        printf(
            '<input type="checkbox" id="default_transparentBackground" name="stockdio_ticker_options[default_transparentBackground]" value="%s" '. checked( isset($this->options['default_transparentBackground'])? $this->options['default_transparentBackground']: 0 ,1, false ) .' />			
			<p class="description" id="tagline-description">Allows to display the ticker with a transparent background, which is particularly useful when using image or gradient backgrounds on your page. By default, the ticker’s background color is inherited from the palette. Setting this to true overrides any background color. (optional).</p>
			',
            isset( $this->options['default_transparentBackground'] ) && $this->options['default_transparentBackground'] != 0 ? $this->options['default_transparentBackground'] : 1
        );	
    }
	
	public function stockdio_ticker_backgroundColor_callback()
    {
    	if( empty( $this->options['default_backgroundColor'] ) )
            $this->options['default_backgroundColor'] = '' ;
        printf(
            '<input type="text" id="default_backgroundColor" name="stockdio_ticker_options[default_backgroundColor]" value="%s" />
			<p class="description" id="tagline-description">Allows to specify a color for the ticker\'s background. Color must be specified in RGB Hex format, without the # sign, e.g. use 000000 for black. By default, the ticker’s background color is inherited from the palette. (optional).</p>
			',
            isset( $this->options['default_backgroundColor'] ) ? esc_attr( $this->options['default_backgroundColor']) : ''
        );
    }
	public function stockdio_ticker_labelsColor_callback()
    {
    	if( empty( $this->options['default_labelsColor'] ) )
            $this->options['default_labelsColor'] = '' ;
        printf(
            '<input type="text" id="default_labelsColor" name="stockdio_ticker_options[default_labelsColor]" value="%s" />
			<p class="description" id="tagline-description">Allows to specify a color for the ticker\'s labels, such as the symbol and company name. Color must be specified in RGB Hex format, without the # sign, e.g. use 0000FF for blue. By default, the labels color is inherited from the palette. Prices and percent of change are usually displayed using positive and negative colors, rather than the labels color. (optional).</p>
			',
            isset( $this->options['default_labelsColor'] ) ? esc_attr( $this->options['default_labelsColor']) : ''
        );
    }
	public function stockdio_ticker_positiveColor_callback()
    {
    	if( empty( $this->options['default_positiveColor'] ) )
            $this->options['default_positiveColor'] = '' ;
        printf(
            '<input type="text" id="default_positiveColor" name="stockdio_ticker_options[default_positiveColor]" value="%s" />
			<p class="description" id="tagline-description">Allows to specify a color to be used as "Positive" color, i.e. when close price is greater than previous close price. Color must be specified in Hex format, without the # sign, e.g. use 00FF00 for green. By default, the positive color is inherited from the palette. (optional).</p>
			',
            isset( $this->options['default_positiveColor'] ) ? esc_attr( $this->options['default_positiveColor']) : ''
        );
    }
	public function stockdio_ticker_negativeColor_callback()
    {
    	if( empty( $this->options['default_negativeColor'] ) )
            $this->options['default_negativeColor'] = '' ;
        printf(
            '<input type="text" id="default_negativeColor" name="stockdio_ticker_options[default_negativeColor]" value="%s" />
			<p class="description" id="tagline-description">Allows to specify a color to be used as "Negative" color, i.e. when close price is smaller than previous close price. Color must be specified in Hex format, without the # sign, e.g. use FF0000 for red. By default, the negative color is inherited from the palette. (optional).</p>
			',
            isset( $this->options['default_negativeColor'] ) ? esc_attr( $this->options['default_negativeColor']) : ''
        );
    }
	
	
	
	public function stockdio_ticker_palette_callback()
        {
		if( empty( $this->options['default_palette'] ) )
            $this->options['default_palette'] = '' ;
        printf(
            '<select name="stockdio_ticker_options[default_palette]" id="default_palette">
			    <option value="" selected="selected">None</option>
				<option value="Aurora">Aurora</option>
				<option value="Block">Block</option>
				<option value="Brown-Sugar">Brown-Sugar</option>
				<option value="Eggplant">Eggplant</option>
				<option value="Excite-Bike">Excite-Bike</option>
				<option value="Financial-Light" >Financial-Light</option>
				<option value="Healthy">Healthy</option>
				<option value="High-Contrast">High-Contrast</option>
				<option value="Humanity">Humanity</option>
				<option value="Lilacs-in-Mist">Lilacs-in-Mist</option>
				<option value="Mesa">Mesa</option>
				<option value="Modern-Business">Modern-Business</option>
				<option value="Mint-Choc">Mint-Choc</option>
				<option value="Pastels">Pastels</option>
				<option value="Relief">Relief</option>
				<option value="Whitespace">Whitespace</option>			 
             </select>
			 <p class="description" id="tagline-description">Includes a set of consistent colors used for the visualization. Most palette colors can be overridden with specific colors for several features such as border, background, labels, etc. For more info, please visit <a href="http://www.stockdio.com/palettes?wp=1" target="_blank">http://www.stockdio.com/palettes</a> </p>
			 <script>document.getElementById("default_palette").value = "'.$this->options['default_palette'].'";</script>
			 ',
    		'default_palette'
    		);
    }

	public function stockdio_ticker_motif_callback()
        {
		if( empty( $this->options['default_motif'] ) )
            $this->options['default_motif'] = '' ;			
        printf(
            '<select name="stockdio_ticker_options[default_motif]" id="default_motif">			
				<option value="" selected="selected">None</option>
				<option value="Aurora">Aurora</option>
				<option value="Blinds">Blinds</option>
				<option value="Block">Block</option>
				<option value="Face">Face</option>
				<option value="Financial" >Financial</option>
				<option value="Glow">Glow</option>
				<option value="Healthy">Healthy</option>
				<option value="Hook">Hook</option>
				<option value="Lizard">Lizard</option>
				<option value="Material">Material</option>
				<option value="Relief">Relief</option>
				<option value="Semantic">Semantic</option>
				<option value="Topbar">Topbar</option>
				<option value="Tree">Tree</option>
				<option value="Whitespace">Whitespace</option>
				<option value="Wireframe">Wireframe</option>
             </select>
			 <p class="description" id="tagline-description">Design used to display the visualization with a specific aesthetics, including borders and styles, among other elements. For more info, please visit <a href="http://www.stockdio.com/motifs?wp=1" target="_blank">http://www.stockdio.com/motifs</a></p>
			 <script>document.getElementById("default_motif").value = "'.$this->options['default_motif'].'";</script>			 
			 ',
    		'default_motif'
    		);
    }
						
}

if( is_admin() )
    $stockdio_ticker_settings_page = new StockdioTickerSettingsPage();

add_action('wp_print_scripts', 'enqueueTickerAssets');

//Add the shortcode
add_shortcode( 'stock-market-ticker', 'stockdio_ticker_func' );

//widget
require_once( dirname(__FILE__) . "/stockdio_ticker_widget.php"); 

/**
 * Block Initializer.
 */
if (function_exists( 'register_block_type')) {
	require_once(plugin_dir_path( __FILE__ ) . 'src/init.php');
}

remove_action( 'wp_head', 'stockdio_referrer_header_metadata', 0 );
add_action( 'wp_head', 'stockdio_referrer_header_metadata', 0 );
if ( ! function_exists( 'stockdio_referrer_header_metadata' ) ) {
	function stockdio_referrer_header_metadata() {	
	try {
		$useragent = isset($_SERVER['HTTP_USER_AGENT'])? $_SERVER['HTTP_USER_AGENT']: '';
		if (false || (!empty($useragent) && ( (strpos($useragent, "Safari") !== false && strpos($useragent, "Chrome") === false) ||strpos($useragent, "Opera Mini") !== false ))) {
	  ?>
		<meta name="referrer" content="no-referrer-when-downgrade">
	  <?php
	  
	}
		
	} catch (Exception $e) {
	}	
}
}

function enqueueTickerAssets()
{
	if ( function_exists( 'amp_is_request' ) && amp_is_request()) return;
	//$version = date_timestamp_get(date_create());
	$version = stockdio_ticker_version;
	$js_address=plugin_dir_url( __FILE__ )."assets/stockdio-wp.js";
	wp_register_script("customStockdioJs",$js_address, array(),$version, false );
	wp_enqueue_script('customStockdioJs');

}

//Execute the shortcode with $atts arguments
function stockdio_ticker_func( $atts ) {
	//make array of arguments and give these arguments to the shortcode
    $a = shortcode_atts( array(
        'symbols' => '',
		'stockexchange' => '',
		'exchange' => '',
		'scroll' => '',
		'layouttype'=>'',
		'culture' => 'normal',
		'loaddatawhenvisible'=>'',
		'speed' => '',
		'width'	=> '',	
		'height'	=> '',			
		'font'	=> '',	
		
		'transparentbackground'	=> '',	
		'backgroundcolor'	=> '',	
		'labelscolor'	=> '',	
		'positivecolor'	=> '',	
		'negativecolor'	=> '',	
		
		'motif'	=> '',
		'palette'	=> '',
    ), $atts );

	foreach ($a as $key => $value) {
		$a[$key] = esc_attr(sanitize_text_field($value));
	}
	
    //create variables from arguments array
    extract($a);

	
	$width = esc_attr(sanitize_text_field($width));
	$height = esc_attr(sanitize_text_field($height));

	if (!empty($exchange) && empty($stockexchange)){
		$stockexchange = $exchange;
	}
	//assign settings values to $stockdio_ticker_options
  	$stockdio_ticker_options = get_option( 'stockdio_ticker_options' );
  	if (!is_array($stockdio_ticker_options)) {
  	    $stockdio_ticker_options = array();
  	}
	
	 $api_key = '';
	if (isset($stockdio_ticker_options['api_key']))
		$api_key = $stockdio_ticker_options['api_key'];

	$extraSettings = '';
	$defaultSymbols = 'AAPL;MSFT;GOOG;HPQ;ORCL;FB;CSCO';
	stockdio_ticker_get_param_value('symbols', $symbols, 'string', $extraSettings, $stockdio_ticker_options, $defaultSymbols);
	if (strpos($extraSettings, $defaultSymbols) === false)
		stockdio_ticker_get_param_value('stockExchange', $stockexchange, 'string' , $extraSettings, $stockdio_ticker_options, '');
	stockdio_ticker_get_param_value('scroll', $scroll, 'string' , $extraSettings, $stockdio_ticker_options, '');
	stockdio_ticker_get_param_value('layoutType', $layouttype, 'string' , $extraSettings, $stockdio_ticker_options, '');
	stockdio_ticker_get_param_value('culture', $culture, 'string' , $extraSettings, $stockdio_ticker_options, '');
	stockdio_ticker_get_param_value('speed', $speed, 'string' , $extraSettings, $stockdio_ticker_options, 'normal');
	stockdio_ticker_get_param_value('font', $font, 'string' , $extraSettings, $stockdio_ticker_options, '');
		
	stockdio_ticker_get_param_value('labelsColor', $labelscolor, 'color' , $extraSettings, $stockdio_ticker_options, '');
	stockdio_ticker_get_param_value('positiveColor', $positivecolor, 'color' , $extraSettings, $stockdio_ticker_options, '');
	stockdio_ticker_get_param_value('negativeColor', $negativecolor, 'color' , $extraSettings, $stockdio_ticker_options, '');
	
	
	stockdio_ticker_get_param_value('palette', $palette, 'string' , $extraSettings, $stockdio_ticker_options, '');

	stockdio_ticker_get_param_value('motif', $motif, 'string' , $extraSettings, $stockdio_ticker_options, '');
	
	$showChart = true;
	
	//$default_includeChart ='';
	//$initCheck = $stockdio_ticker_options['booleanIniCheck'] == '1';
	//if (isset($stockdio_ticker_options['default_includeImage']))
	//	$default_includeImage = $stockdio_ticker_options['default_includeImage'];	
	//if (empty($includeimage))
	//	$includeimage=$default_includeImage;


	$default_transparentBackground = "true";
	if (!array_key_exists('default_transparentBackground',$stockdio_ticker_options) || (array_key_exists('default_transparentBackground',$stockdio_ticker_options) && $stockdio_ticker_options['default_transparentBackground'] == 0) )
			$default_transparentBackground = "false";	  
	 if (empty($transparentbackground))
		$transparentbackground=$default_transparentBackground;
	if ($transparentbackground == "1" || $transparentbackground == "true") {
		$extraSettings .="&backgroundColor=transparent";
	}
	else{
		stockdio_ticker_get_param_value('backgroundColor', $backgroundcolor, 'color' , $extraSettings, $stockdio_ticker_options, '');
	}	
	
	$link = 'https://api.stockdio.com/visualization/financial/charts/v1/ticker';
	
	$default_width = '';
	if (isset($stockdio_ticker_options['default_width']))
		$default_width = $stockdio_ticker_options['default_width'];
	
	if (empty($width))
		$width =$default_width;
	if (empty($width))
		$width ='100%';
	if (strpos($width, 'px') !== FALSE && strpos($width, '%') !== FALSE) 
		$width =$width.'px';
	$extraSettings .= '&width='.urlencode('100%');	
		
	$iframe_id= str_replace("{","",strtolower(getTickerGUID()));
	$iframe_id= str_replace("}","",$iframe_id);
	$extraSettings .= '&onload='.$iframe_id;
	
	$default_height = '';
	if (isset($stockdio_ticker_options['default_height']))
		$default_height = $stockdio_ticker_options['default_height'];
	$iframeHeight = '';
	if (empty($height))
		$height =$default_height;
	if (strpos($height, 'px') !== FALSE && strpos($height, '%') !== FALSE) 
		$height =$height.'px';
	if (!empty($height)){
		$height = esc_attr($height);
		$extraSettings .= '&height='.urlencode($height);
		$iframeHeight=' height="'.$height.'" ';
	}
	
	
		  //make main html output  		  
	$default_loadDataWhenVisible = "true";
	if (!array_key_exists('default_loadDataWhenVisible',$stockdio_ticker_options) || (array_key_exists('default_loadDataWhenVisible',$stockdio_ticker_options) && $stockdio_ticker_options['default_loadDataWhenVisible'] == 0) )
			$default_loadDataWhenVisible = "false";
	  
	 if (empty($loaddatawhenvisible))
		$loaddatawhenvisible=$default_loadDataWhenVisible;
	

	  
	$src = 'src';
	if ($loaddatawhenvisible == "1" || $loaddatawhenvisible == "true") 
		$src = 'iframesrc';	
	
		$srcurl = $link.'?app-key='.$api_key.'&wp=1&addVolume=false'.$extraSettings;

		//Escaping the src url before output: 
		$srcurl = esc_url($srcurl);
	
		$width = esc_attr($width);
		$iframe_id = esc_attr($iframe_id);				

	$output = '<iframe referrerpolicy="no-referrer-when-downgrade" id="'.$iframe_id.'" frameBorder="0" class="stockdio_ticker" scrolling="no" width="'.$width.'" '.$iframeHeight.' '.$src.'="'.$srcurl.'"></iframe>';  		
	//$output = '<span> $labelscolor: '. $labelscolor.' </span><iframe referrerpolicy="no-referrer-when-downgrade" id="'.$iframe_id.'" frameBorder="0" class="stockdio_ticker" scrolling="no" width="'.$width.'" '.$iframeHeight.' '.$src.'="'.$link.'?app-key='.$api_key.'&wp=1&addVolume=false&showUserMenu=false'.$extraSettings.'"></iframe>';  		
  	//return completed string
  	return $output;

}	

	function getTickerGUID(){
		if (function_exists('com_create_guid')){
			return com_create_guid();
		}
		else {
			//mt_srand((double)microtime()*10000);//optional for php 4.2.0 and up.
			$charid = strtoupper(md5(uniqid(rand(), true)));
			$hyphen = chr(45);// "-"
			$uuid = chr(123)// "{"
				.substr($charid, 0, 8).$hyphen
				.substr($charid, 8, 4).$hyphen
				.substr($charid,12, 4).$hyphen
				.substr($charid,16, 4).$hyphen
				.substr($charid,20,12)
				.chr(125);// "}"
			return $uuid;
		}
	}

	function stockdio_ticker_get_param_value($varname, $var, $type, &$extraSettings, $stockdio_ticker_options, $defaultvalue){
		$default ='';
		$defaultName ='default_'.$varname;
		$initCheck = array_key_exists('booleanIniCheck',$stockdio_ticker_options)? $stockdio_ticker_options['booleanIniCheck'] == '1' : false;
		if ($varname=="stockExchange")
			$defaultName='default_exchange';			
		if (isset($stockdio_ticker_options[$defaultName]))
			$default = $stockdio_ticker_options[$defaultName];
		if ($type == "string" || $type == "color"){
			if (empty($var))
				$var=$default;
			if (empty($var) && $defaultvalue!="")
				$var=$defaultvalue;			
			if (empty($var) && $varname=="palette")
				$var='Financial-Light';				
			if (empty($var) && $varname=="motif")
				$var='Financial';		
			if (!empty($var))	{
				if ($varname=='logoMaxWidth' || $varname=='logoMaxHeight')
					$var =str_replace('px','',$var);
				$var = urlencode($var);		
				if ($type == "color"){
					$var =str_replace('#','',$var);	
					$var =str_replace('%23','',$var);	
					$var =str_replace(' ','',$var);	
					$var =str_replace('+','',$var);	
				}
				$extraSettings .= '&'.$varname.'='.$var;			
			}
		}
		else {
			if ($type == "bool"){
				if (empty($var))
					$var=$default;

				if (!$initCheck && empty($var) && $defaultvalue!="")
					$var=$defaultvalue;
					
				if ($var=="1"||$var=="true") 
					$extraSettings .= '&'.$varname.'=true';		
				else
					$extraSettings .= '&'.$varname.'=false';						
			}
		}
	}

    /** 
     * ShortCode editor button
     */
	function stockdio_ticker_register_button( $buttons ) {
		if (!array_key_exists("stockdio_charts_button", $buttons)) {
			array_push( $buttons, "|", "stockdio_charts_button" );	   
		}
		return $buttons;
	}	 
	function stockdio_ticker_add_plugin( $plugin_array ) {
		if (!array_key_exists("stockdio_charts_button", $plugin_array)) {
			$plugin_data = get_plugin_data( __FILE__ );
			$plugin_version = $plugin_data['Version'];
			$plugin_array['stockdio_charts_button'] = plugin_dir_url( __FILE__ ).'assets/stockdio-charts-shortcode.js?ver='.$plugin_version;
			add_filter( 'mce_buttons', 'stockdio_ticker_register_button' );	  			
		}
	   return $plugin_array;
	}	
	function stockdio_ticker_charts_button() {
	   if ( current_user_can('edit_posts') && current_user_can('edit_pages') ) {
		  add_filter( 'mce_external_plugins', 'stockdio_ticker_add_plugin' );		  		  
	   }
	}	
    /**
     * Intialize global variables
     */
    function stockdio_ticker_stockdio_js(){ 
	$stockdio_ticker_options = get_option( 'stockdio_ticker_options' );
	//$stockdio_root_folder = dirname( __FILE__ );
	$stockdio_root_folder = plugins_url('assets', __FILE__ );
	
	?>
		<script>
			var stockdio_root_folder = <?php echo json_encode( $stockdio_root_folder ); ?>;	
			var stockdio_ticker_settings = <?php echo json_encode( $stockdio_ticker_options ); ?>;	
			jQuery(function () {				
				setDefaultValue = function(o,n,v){
					if (typeof o == 'undefined' || o[n]==null || o[n]=='')
						o[n] = v;
				}				
				setDefaultValue(stockdio_ticker_settings,"default_height", '');
				setDefaultValue(stockdio_ticker_settings, "default_width", '');
				setDefaultValue(stockdio_ticker_settings, "default_includeImage", true);
				setDefaultValue(stockdio_ticker_settings, "default_includeDescription", true);
				
				if (pagenow == "settings_page_stockdio-ticker-settings-config") {
					jQuery("#a_show_appkey_input").click(function(e){ 
						e.preventDefault();
						jQuery(".stockdio_register_mode").hide();
						jQuery(".stockdio_ticker_form").show();
					});
					jQuery("#a_show_register_form").click(function(e){ 
						e.preventDefault();
						jQuery(".stockdio_register_mode").show();
						jQuery(".stockdio_ticker_form").hide();
					});				
					var eventMethod = window.addEventListener ? "addEventListener" : "attachEvent";
					var eventer = window[eventMethod];
					var messageEvent = eventMethod == "attachEvent" ? "onmessage" : "message";


					if (jQuery("#api_key").val()== ""){					
						if (typeof stockdio_historical_charts_settings != 'undefined' && typeof stockdio_historical_charts_settings.api_key != 'undefined' && stockdio_historical_charts_settings.api_key != "") {
							jQuery("#api_key").val(stockdio_historical_charts_settings.api_key);
							jQuery("#a_show_appkey_input").click();
						}
						else{
							if (typeof stockdio_quotes_board_settings  != 'undefined' && typeof stockdio_quotes_board_settings.api_key != 'undefined' && stockdio_quotes_board_settings.api_key != "") {
								jQuery("#api_key").val(stockdio_quotes_board_settings.api_key);
								jQuery("#a_show_appkey_input").click();
							}
							else{
								if (typeof stockdio_news_board_settings != 'undefined' && typeof stockdio_news_board_settings.api_key != 'undefined' && stockdio_news_board_settings.api_key != "") {
									jQuery("#api_key").val(stockdio_news_board_settings.api_key);
									jQuery("#a_show_appkey_input").click();
								}
								else{
									if (typeof stockdio_market_overview_settings != 'undefined' && typeof stockdio_market_overview_settings.api_key != 'undefined' && stockdio_market_overview_settings.api_key != "") {
										jQuery("#api_key").val(stockdio_market_overview_settings.api_key);
										jQuery("#a_show_appkey_input").click();
									}
									else{
										
									}									
								}								
							}
						}
						if (jQuery("#default_exchange").length <= 0 && jQuery("#api_key").val()!= "" && jQuery("#api_key").val().length == 32) {
							jQuery("#submit").click();
						}
					}
					
					
				}
				
			});		
			var stockdio_marker_ticker=1;
			
		</script><?php
	}
	
	//register_activation_hook(__FILE__, 'stockdio_ticker_my_plugin_activate');
	//add_action('admin_init', 'stockdio_ticker_my_plugin_redirect');
	 
	function stockdio_ticker_my_plugin_activate() {
		add_option('stockdio_ticker_my_plugin_do_activation_redirect', true);
	}
	 
	function stockdio_ticker_my_plugin_redirect() {
		if (get_option('stockdio_ticker_my_plugin_do_activation_redirect', false)) {
			delete_option('stockdio_ticker_my_plugin_do_activation_redirect');
			if(!isset($_GET['activate-multi']))
			{
				wp_redirect("options-general.php?page=stockdio-ticker-settings-config");
			}
		}
	}
?>