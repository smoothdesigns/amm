<?php

add_action('admin_menu', 'amm_admin_settings_page');
function amm_admin_settings_page() {

	add_menu_page(
		'AMM Settings', // Page title
		'AMM Settings', // Menu title
		'manage_options', // Capability
		'amm-settings', // Menu slug
		'amm_settings_page_content', // Callback function
		'dashicons-admin-generic', // Icon
		20 // Position
	);
	// Add submenu pages for Entries and Export
	add_submenu_page(
		'amm-settings',
		'AMM Entries',
		'Entries',
		'manage_options',
		'amm-entries',
		'amm_display_meeting_entries_page'
	);
	add_submenu_page(
		'amm-settings',
		'AMM Export Entries',
		'Export Entries',
		'manage_options',
		'amm-export-entries',
		'amm_export_entries_page_content'
	);
}

add_action('admin_enqueue_scripts', 'amm_enqueue_settings_styles');
function amm_enqueue_settings_styles($hook) {

	// Check if we're on the AMM Settings page
	if('toplevel_page_amm-settings' === $hook) {
		// Construct the plugin's CSS directory URL
		$css_dir_url = plugin_dir_url(__FILE__) . 'css/imports/';
		// Enqueue each stylesheet
		wp_enqueue_style('entry', $css_dir_url . 'entry.css');
		wp_enqueue_style('common-css', $css_dir_url . 'common-css.css');
		wp_enqueue_style('common-js', $css_dir_url . 'common-js.css');
		wp_enqueue_style('fluent', $css_dir_url . 'fluent.css');
		wp_enqueue_style('FeatureOverviewBanner', $css_dir_url . 'FeatureOverviewBanner.css');
		wp_enqueue_style('FeatureOverview', $css_dir_url . 'FeatureOverview.css');
		wp_enqueue_style('FeatureTips', $css_dir_url . 'FeatureTips.css');
		wp_enqueue_style('PxCardGrid', $css_dir_url . 'PxCardGrid.css');
		wp_enqueue_style('CommonCard', $css_dir_url . 'CommonCard.css');
		wp_enqueue_style('PillarOverview', $css_dir_url . 'PillarOverview.css');
		wp_enqueue_style('MiniCardList', $css_dir_url . 'MiniCardList.css');
		wp_enqueue_style('CommonPager', $css_dir_url . 'CommonPager.css');
		wp_enqueue_style('PxAutoClamp', $css_dir_url . 'PxAutoClamp.css');
		wp_enqueue_style('PillarHighlights', $css_dir_url . 'PillarHighlights.css');
		wp_enqueue_style('_...teQlQEkz', $css_dir_url . '_...teQlQEkz.css');
		wp_enqueue_style('BannerDefault', $css_dir_url . 'BannerDefault.css');
		wp_enqueue_style('MediaItemVideo', $css_dir_url . 'MediaItemVideo.css');
		wp_enqueue_style('PillarFeatures', $css_dir_url . 'PillarFeatures.css');
		// Add more stylesheets as needed...
	}
}

// Include the Entries page
require_once AMM_PLUGIN_DIR . 'amm-admin-entries.php';
// Include the Export Entries page
require_once AMM_PLUGIN_DIR . 'amm-admin-export-entries.php';
function amm_settings_page_content() {

	?>

	<div class="feature-tips" variant="default" variantbase="" variantdefault="" active="false" colorschemefallback="light" headinglevel="2" firstonpage="false" lastonpage="false" paddingdefault="6" spacingdefault="8" sectionid="feature-tips">

		<div class="common-background common-background--gray feature-tips__tips-background">

			<div></div>
		</div>

		<div class="feature-tips__tips-content">

			<div id="tips" class="scroll-id" aria-hidden="true">tips</div>

			<div class="common-heading common-heading--centered common-heading--gradients feature-tips__tips-heading">
				<h2 class="px-balanced-text common-heading__title h3" style="width:100%;" aria-level="2" role="heading">

					<div class="px-balanced-text__inner px-balanced-text__inner--html" style="display:inline-block;"><?php echo AMM_PLUGIN_NAME; ?></div>
				</h2>
			</div>

			<div class="tip-grid">

				<div class="px-card-grid tip-grid__grid">

					<div class="px-card-grid__grid" style="--gap: 30px; --aspect: 0.7857142857142857; --aspect-wide: 1.6500000000000001;">

						<div class="px-card-grid__row">

							<div class="px-card-grid__space px-card-grid__space--layout-default">

								<div class="px-card-grid__card">

									<div id="entries" class="px-card-grid__scroll-id">View and manage all meeting entries</div>

									<div class="tip-card tip-card--default tip-card--size-default tip-grid__card" data-bi-id="Card-Select-Collections-UseCollectionsToO">

										<div class="common-card tip-card__card">

											<div class="tip-card__content">
												<p class="px-balanced-text tip-card__title" style="width: 100%;">
													<span class="px-balanced-text__inner" style="display: inline-block;">View and manage all meeting entries</span>
												</p>

												<div class="tip-card__summary tip-card__summary--lines-5">
													<span class="tip-card__summary-description tip-card__summary-description--lines-5">Use this tab to view and manaage all aspects of an entry. View, update and Delete entries as necessary.&nbsp; </span>
												</div>
												<a href="<?php echo admin_url('admin.php?page=amm-entries'); ?>" class="button button-primary button-large" style="margin: auto auto 0">View Entries</a>
											</div>
										</div>
									</div>
								</div>
							</div>

							<div class="px-card-grid__space px-card-grid__space--layout-default">

								<div class="px-card-grid__card">

									<div id="export-entries" class="px-card-grid__scroll-id">Export meeting entries in CSV format</div>

									<div class="tip-card tip-card--default tip-card--size-default tip-grid__card" data-bi-id="Card-Select-Collections-DragMultipleItems">

										<div class="common-card tip-card__card">

											<div class="tip-card__content">
												<p class="px-balanced-text tip-card__title" style="width: 100%;"><span class="px-balanced-text__inner" style="display: inline-block;">Export meeting entries in CSV format</span></p>

												<div class="tip-card__summary tip-card__summary--lines-5"><span class="tip-card__summary-description tip-card__summary-description--lines-5">Use this tab to export entries in CSV format. The columns of the export file are preset.&nbsp; </span></div>
												<a href="<?php echo admin_url('admin.php?page=amm-export-entries'); ?>" class="button button-primary button-large" style="margin: auto auto 0">Export Entries</a>
											</div>
										</div>
									</div>
								</div>
							</div>

							<div class="px-card-grid__space px-card-grid__space--layout-default">

								<div class="px-card-grid__card">

									<div id="Collections - Add your notes to a Collection " class="px-card-grid__scroll-id">Enable Dashboard Widget </div>

									<div class="tip-card tip-card--default tip-card--size-default tip-grid__card" data-bi-id="Card-Select-Collections-AddYourNotesToA">

										<div class="common-card tip-card__card">

											<div class="tip-card__content">
												<p class="px-balanced-text tip-card__title" style="width: 100%;"><span class="px-balanced-text__inner" style="display: inline-block;">Enable Dashboard Widget</span></p>

												<div class="tip-card__summary tip-card__summary--lines-5"><span class="tip-card__summary-description tip-card__summary-description--lines-5">Use this tab to enable or disable the Meetings Entries dashboard widget. Simply toggle the On/Off switch and you'll be able to see the entries in your dashboard.&nbsp; </span></div>
												<form method="post" action="options.php" class="dashboard-widget"> <?php

												settings_fields('amm-settings-group');
												do_settings_sections('amm-settings-group');
												?> <label for="amm_dashboard_widget_enabled">
														<input type="checkbox" name="amm_dashboard_widget_enabled" id="amm_dashboard_widget_enabled" value="1" <?php checked(get_option('amm_dashboard_widget_enabled'), 1); ?> /> Enable Dashboard Widget </label>

													<div style="margin-top: auto; margin-bottom: 0;"><?php submit_button(); ?></div>
												</form>
												<style>
												form.dashboard-widget {
													height: 100%;
													display: flex;
													flex-direction: column;
													margin-bottom: 0;
													margin-top: 2em;
												}

												p.submit {
													text-align: center;
													max-width: 100%;
													margin-top: auto;
													padding-top: 0;
												}

												.submit {
													padding: 0;
													margin-bottom: 0;
													border-bottom-left-radius: 3px;
													border-bottom-right-radius: 3px;
													border: none;
												}
												</style>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div> <?php

}

// Register the setting
add_action('admin_init', 'amm_register_settings');
function amm_register_settings() {

	register_setting('amm-settings-group', 'amm_dashboard_widget_enabled');
}

?>
