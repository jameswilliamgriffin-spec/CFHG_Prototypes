<?php
/**
 * The information pages: Who we are, Join the group, Contact, Stories, and
 * the Photography and Privacy notices.
 *
 * Their words live in inc/pages-content.json: a title, an opening line, an
 * optional photograph, and sections of a heading, some text and any live
 * shortcodes. Appearance > CFHG Setup builds them in Elementor (so every
 * word can be edited there) or, without Elementor, as ordinary pages.
 *
 * {email} in the text becomes the group's address as a mailto link.
 *
 * @package CFHG
 */

defined( 'ABSPATH' ) || exit;

/**
 * All the pages, by slug.
 *
 * @return array<string, array<string, mixed>>
 */
function cfhg_pages_content() {
	static $pages = null;
	if ( null === $pages ) {
		$file  = CFHG_DIR . '/inc/pages-content.json';
		$pages = file_exists( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local theme file.
		$pages = is_array( $pages ) ? $pages : array();
	}
	return $pages;
}

/**
 * Put the group's email address into a section's text.
 *
 * @param string $html Text with {email} in it.
 * @return string
 */
function cfhg_pages_text( $html ) {
	$email = sanitize_email( cfhg_mod( 'contact_email' ) );
	$link  = $email ? '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>' : '';
	return str_replace( array( '{email}', '{theme}' ), array( $link, CFHG_URI ), $html );
}

/**
 * A page's sections as plain markup, for a site without Elementor.
 *
 * @param array $page Page.
 * @return string
 */
function cfhg_pages_plain_html( $page ) {
	$html = '';
	foreach ( $page['sections'] as $s ) {
		$html .= $s['heading'] ? '<h2>' . esc_html( $s['heading'] ) . '</h2>' : '';
		$html .= cfhg_pages_text( $s['html'] );
		$html .= empty( $s['aside_html'] ) ? '' : cfhg_pages_text( $s['aside_html'] );
		foreach ( isset( $s['buttons'] ) ? $s['buttons'] : array() as $button ) {
			$url   = '{mailto}' === $button[1] ? cfhg_mailto() : cfhg_url( $button[1] );
			$html .= $url ? '<p><a href="' . esc_url( $url ) . '">' . esc_html( $button[0] ) . '</a></p>' : '';
		}
		foreach ( isset( $s['shortcodes'] ) ? $s['shortcodes'] : array() as $code ) {
			$html .= $code;
		}
	}
	return $html;
}

/**
 * The Elementor widgets for one page.
 *
 * @param string $slug     Page slug.
 * @param int    $image_id Media Library ID of the photograph, if imported.
 * @return array
 */
function cfhg_elementor_content_page_data( $slug, $image_id = 0 ) {
	$pages = cfhg_pages_content();
	$page  = $pages[ $slug ];
	$mail  = cfhg_mailto();

	/* Opening: the title, the opening line and, if there is one, a postcard. */
	$copy = array(
		cfhg_el_heading( esc_html( $page['title'] ), 'h1', 'cfhg-h1' ),
		cfhg_el_text( '<p>' . esc_html( $page['lead'] ) . '</p>', 'cfhg-lead cfhg-el-narrow' ),
	);
	/* Optional: a second, plainer paragraph under the opening line ("intro"). */
	if ( ! empty( $page['intro'] ) ) {
		$copy[] = cfhg_el_text( '<p>' . esc_html( $page['intro'] ) . '</p>', 'cfhg-body cfhg-el-narrow cfhg-page-hero__intro' );
	}
	/* Optional: quick links under the opening line ("hero_links": [[label, url], …]). */
	if ( ! empty( $page['hero_links'] ) ) {
		$links = '<ul>';
		foreach ( $page['hero_links'] as $link ) {
			$links .= '<li><a href="' . esc_url( cfhg_url( $link[1] ) ) . '">' . esc_html( $link[0] ) . '</a></li>';
		}
		$copy[] = cfhg_el_text( $links . '</ul>', 'cfhg-jump cfhg-jump--hero' );
	}
	/* Optional: one button and one text link ("hero_buttons": [[label, url], [label, url]]). */
	if ( ! empty( $page['hero_buttons'] ) ) {
		$buttons = array();
		foreach ( $page['hero_buttons'] as $i => $button ) {
			$buttons[] = cfhg_el_button( $button[0], $button[1], 0 === $i ? 'mark' : 'text' );
		}
		$copy[] = cfhg_el_row(
			$buttons,
			array(
				'flex_direction_tablet' => 'row',
				'flex_wrap'             => 'wrap',
				'flex_align_items'      => 'center',
				'flex_gap'              => cfhg_el_gap( 20 ),
			)
		);
	}
	$hero = array( cfhg_el_column( $page['image'] ? 52 : 100, $copy, array( 'flex_gap' => cfhg_el_gap( 24 ) ) ) );
	if ( $page['image'] ) {
		$manifest = cfhg_image_manifest();
		$tone     = in_array( $page['tone'], array( 'sea', 'gold' ), true ) ? ' cfhg-postcard--' . $page['tone'] : '';
		$hero[]   = cfhg_el_column(
			empty( $page['image_width'] ) ? 44 : (int) $page['image_width'],
			array(
				cfhg_el_widget(
					'image',
					array(
						'image'        => array(
							'url'    => $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : cfhg_theme_image_url( $page['image'] ),
							'id'     => $image_id ? $image_id : '',
							'alt'    => isset( $manifest[ $page['image'] ] ) ? $manifest[ $page['image'] ]['alt'] : '',
							'source' => 'library',
						),
						'image_size'   => 'full',
						'_css_classes' => 'cfhg-el-img cfhg-postcard' . $tone,
					)
				),
			)
		);
	}
	$sections   = array();
	$sections[] = cfhg_el_section(
		'cfhg-el-page-hero',
		array(
			cfhg_el_row(
				$hero,
				array(
					'flex_align_items'     => 'center',
					'flex_justify_content' => 'space-between',
				)
			),
		),
		array(
			/* The page already starts below the header: just a little air. */
			'padding'        => cfhg_el_box( 'px', 48, 32, 0, 32 ),
			'padding_mobile' => cfhg_el_box( 'px', 32, 18, 0, 18 ),
		)
	);

	foreach ( $page['sections'] as $s ) {
		$items = array();
		if ( $s['heading'] ) {
			$items[] = cfhg_el_heading( esc_html( $s['heading'] ), 'h2', 'cfhg-h2' );
		}
		if ( $s['html'] ) {
			/* Prose keeps to a readable width; "wide" HTML (cards, a timeline) uses the full width. */
			$items[] = cfhg_el_text( cfhg_pages_text( $s['html'] ), empty( $s['wide'] ) ? 'cfhg-body cfhg-el-prose' : 'cfhg-body cfhg-el-wide' );
		}
		foreach ( isset( $s['buttons'] ) ? $s['buttons'] : array() as $i => $button ) {
			$url = '{mailto}' === $button[1] ? cfhg_mailto() : $button[1];
			if ( $url ) {
				$items[] = cfhg_el_button( $button[0], $url, 0 === $i ? 'mark' : 'text' );
			}
		}
		foreach ( isset( $s['shortcodes'] ) ? $s['shortcodes'] : array() as $code ) {
			$items[] = cfhg_el_shortcode( $code );
		}
		/* Split: the words on the left, and a card (a form, say) on the right. */
		if ( ! empty( $s['style'] ) && 'split' === $s['style'] ) {
			$aside = array();
			if ( ! empty( $s['aside_html'] ) ) {
				$aside[] = cfhg_el_text( cfhg_pages_text( $s['aside_html'] ), 'cfhg-body cfhg-el-wide' );
			}
			foreach ( isset( $s['aside'] ) ? $s['aside'] : array() as $code ) {
				$aside[] = cfhg_el_shortcode( $code );
			}
			/* "aside_plain": the right-hand side sits on the page, not on a white card. */
			$right = empty( $s['aside_plain'] )
				? cfhg_el_card( $aside, array( 'css_classes' => 'cfhg-page__aside', 'width' => cfhg_el_size( 50, '%' ), 'width_tablet' => cfhg_el_size( 100, '%' ) ) )
				: cfhg_el_column( 54, $aside, array( 'css_classes' => 'cfhg-page__aside-plain' ) );
			$sections[] = cfhg_el_section(
				'cfhg-el-page-section cfhg-page__section cfhg-page__split',
				array(
					cfhg_el_row(
						array(
							cfhg_el_column( empty( $s['aside_plain'] ) ? 44 : 38, $items, array( 'flex_gap' => cfhg_el_gap( 20 ) ) ),
							$right,
						),
						array(
							'flex_align_items'     => 'flex-start',
							'flex_justify_content' => 'space-between',
						)
					),
				),
				array_merge( cfhg_el_page_rhythm(), array( '_element_id' => 'cfhg-page-' . $s['id'] ) )
			);
			continue;
		}

		/* A band: full width, on a photograph darkened to ink, with big words. */
		if ( ! empty( $s['style'] ) && 'band' === $s['style'] ) {
			$image_id = ! empty( $s['image'] ) ? cfhg_import_theme_image( $s['image'] ) : 0;
			$url      = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : ( empty( $s['image'] ) ? '' : cfhg_theme_image_url( $s['image'] ) );
			$sections[] = cfhg_el_section(
				'cfhg-el-page-section cfhg-band',
				$items,
				array(
					'_element_id'                  => 'cfhg-page-' . $s['id'],
					'flex_gap'                     => cfhg_el_gap( 24 ),
					'margin'                       => cfhg_el_box( 'px', 104, 0, 0, 0 ),
					'margin_tablet'                => cfhg_el_box( 'px', 84, 0, 0, 0 ),
					'margin_mobile'                => cfhg_el_box( 'px', 60, 0, 0, 0 ),
					'padding'                      => cfhg_el_box( 'px', 140, 32, 140, 32 ),
					'padding_tablet'               => cfhg_el_box( 'px', 110, 24, 110, 24 ),
					'padding_mobile'               => cfhg_el_box( 'px', 80, 18, 80, 18 ),
					'background_background'        => 'classic',
					'background_color'             => '#10213B',
					'background_image'             => array(
						'url' => $url,
						'id'  => $image_id ? $image_id : '',
					),
					'background_position'          => 'center center',
					'background_size'              => 'cover',
					'background_overlay_background' => 'classic',
					'background_overlay_color'     => '#10213B',
					'background_overlay_opacity'   => array(
						'unit' => 'px',
						'size' => 0.72,
					),
				)
			);
			continue;
		}
		$sections[] = cfhg_el_section(
			'cfhg-el-page-section cfhg-page__section',
			$items,
			array_merge( cfhg_el_page_rhythm(), array( 'flex_gap' => cfhg_el_gap( 20 ), '_element_id' => 'cfhg-page-' . $s['id'] ) )
		);
	}

	if ( ! empty( $page['cta'] ) ) {
		$sections[] = cfhg_el_section(
			'cfhg-guide__cta',
			array(
				cfhg_el_card(
					array(
						cfhg_el_heading( esc_html__( 'Come to a meeting', 'cfhg' ), 'h2', 'cfhg-h2' ),
						cfhg_el_text( '<p>' . esc_html__( 'Bring what you know and what you’re stuck on. Your first visit is free.', 'cfhg' ) . '</p>', 'cfhg-lead' ),
						cfhg_el_shortcode( '[cfhg_next_meeting style="inline"]' ),
						cfhg_el_row(
							array_values(
								array_filter(
									array(
										cfhg_el_button( cfhg_mod( 'meeting_cta_label' ), '/#next-meeting', 'mark', 'cfhg-el-btn--big' ),
										$mail ? cfhg_el_button( cfhg_mod( 'meeting_secondary_label' ), $mail, 'text' ) : null,
									)
								)
							),
							array(
								'flex_direction_tablet' => 'row',
								'flex_wrap'             => 'wrap',
								'flex_align_items'      => 'center',
								'flex_gap'              => cfhg_el_gap( 20 ),
							)
						),
					),
					array( 'css_classes' => 'cfhg-guide__cta-card' )
				),
			),
			cfhg_el_page_rhythm()
		);
	}
	return cfhg_el_strip_nulls( $sections );
}

/**
 * Create (or rebuild) one information page.
 *
 * @param string $slug Page slug.
 * @return int|WP_Error Page ID.
 */
function cfhg_create_content_page( $slug ) {
	$pages = cfhg_pages_content();
	if ( empty( $pages[ $slug ] ) ) {
		return new WP_Error( 'cfhg_no_page', __( 'There is no page with that name.', 'cfhg' ) );
	}
	$page     = $pages[ $slug ];
	$existing = get_page_by_path( $slug );
	$args     = array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $page['title'],
		'post_name'    => $slug,
		'post_excerpt' => $page['lead'],
	);
	$page_id  = $existing ? (int) $existing->ID : wp_insert_post( $args, true );
	if ( is_wp_error( $page_id ) ) {
		return $page_id;
	}

	if ( cfhg_elementor_is_active() ) {
		$image_id = $page['image'] ? cfhg_import_theme_image( $page['image'] ) : 0;
		update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
		update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
		update_post_meta( $page_id, '_wp_page_template', 'elementor_header_footer' );
		if ( defined( 'ELEMENTOR_VERSION' ) ) {
			update_post_meta( $page_id, '_elementor_version', ELEMENTOR_VERSION );
		}
		update_post_meta( $page_id, '_elementor_data', wp_slash( wp_json_encode( cfhg_elementor_content_page_data( $slug, $image_id ) ) ) );
		if ( isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	} else {
		delete_post_meta( $page_id, '_elementor_edit_mode' );
		wp_update_post(
			array(
				'ID'           => $page_id,
				'post_content' => cfhg_pages_plain_html( $page ),
			)
		);
	}
	return (int) $page_id;
}

/**
 * Create all of them.
 *
 * @return array<string, int|WP_Error> Page IDs by slug.
 */
function cfhg_create_content_pages() {
	$ids = array();
	foreach ( cfhg_pages_content() as $slug => $page ) {
		/* A page marked "preview" is for the client copy only: build it with cfhg_create_content_page(). */
		if ( ! empty( $page['preview'] ) ) {
			continue;
		}
		$ids[ $slug ] = cfhg_create_content_page( $slug );
	}
	return $ids;
}

/**
 * [cfhg_story_grid count="12" island="" category=""]: the stories as a grid
 * of cards, newest first. With island="jamaica" only that island's stories;
 * with category="events" that category's posts. Either way, nothing if none.
 */
add_shortcode(
	'cfhg_story_grid',
	static function ( $atts ) {
		$atts  = shortcode_atts(
			array(
				'count'    => 12,
				'island'   => '',
				'category' => '',
			),
			$atts,
			'cfhg_story_grid'
		);
		$cards = array();
		if ( $atts['category'] ) {
			/* Another category's posts (events on What's On): real posts only, or nothing. */
			foreach ( get_posts(
				array(
					'post_type'      => 'post',
					'posts_per_page' => max( 1, (int) $atts['count'] ),
					'category_name'  => sanitize_title( $atts['category'] ),
				)
			) as $post ) {
				$cards[] = array(
					'meta'  => get_the_date( '', $post ),
					'title' => get_the_title( $post ),
					'text'  => wp_strip_all_tags( get_the_excerpt( $post ) ),
					'url'   => get_permalink( $post ),
					'image' => has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, 'cfhg-card', array( 'sizes' => '(min-width: 1024px) 34vw, 90vw' ) ) : '',
				);
			}
			if ( ! $cards ) {
				return '';
			}
		} elseif ( $atts['island'] ) {
			/* One island's stories: real posts only, and nothing at all if there are none. */
			$posts = get_posts(
				array(
					'post_type'      => 'post',
					'posts_per_page' => max( 1, (int) $atts['count'] ),
					'category_name'  => sanitize_title( cfhg_mod( 'stories_category' ) ),
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
						array(
							'taxonomy' => 'cfhg_island',
							'field'    => 'slug',
							'terms'    => array( sanitize_title( $atts['island'] ) ),
						),
					),
				)
			);
			foreach ( $posts as $post ) {
				$cards[] = array(
					'meta'  => get_the_date( '', $post ),
					'title' => get_the_title( $post ),
					'text'  => wp_strip_all_tags( get_the_excerpt( $post ) ),
					'url'   => get_permalink( $post ),
					'image' => has_post_thumbnail( $post ) ? get_the_post_thumbnail( $post, 'cfhg-card', array( 'sizes' => '(min-width: 1024px) 34vw, 90vw' ) ) : '',
				);
			}
			if ( ! $cards ) {
				return '';
			}
		} else {
			$cards = cfhg_story_cards( (int) $atts['count'] );
		}
		$html = '<ul class="cfhg-story-grid">';
		foreach ( $cards as $card ) {
			$html .= '<li class="cfhg-story-card">'
				. ( $card['image'] ? '<a class="cfhg-story-card__media" href="' . esc_url( cfhg_url( $card['url'] ) ) . '" tabindex="-1" aria-hidden="true">' . $card['image'] . '</a>' : '' )
				. '<div class="cfhg-story-card__body">'
				. ( $card['meta'] ? '<p class="cfhg-story-card__meta">' . esc_html( $card['meta'] ) . '</p>' : '' )
				. '<h3 class="cfhg-story-card__title"><a href="' . esc_url( cfhg_url( $card['url'] ) ) . '">' . esc_html( $card['title'] ) . '</a></h3>'
				. ( $card['text'] ? '<p class="cfhg-story-card__text">' . esc_html( $card['text'] ) . '</p>' : '' )
				. '</div></li>';
		}
		return $html . '</ul>';
	}
);

/**
 * [cfhg_island_cards]: a card for each island guide, with its illustration
 * and opening sentence, then one for the other islands. The guides come
 * from the CFHG Site plugin; an island's page is at /{slug}/.
 */
add_shortcode(
	'cfhg_island_cards',
	static function () {
		$cards = array();
		if ( function_exists( 'cfhg_site_island_slugs' ) ) {
			$order = array( 'jamaica', 'barbados', 'st-kitts-and-nevis', 'trinidad-and-tobago' );
			$slugs = cfhg_site_island_slugs();
			usort(
				$slugs,
				static function ( $a, $b ) use ( $order ) {
					$x = array_search( $a, $order, true );
					$y = array_search( $b, $order, true );
					return ( false === $x ? 99 : $x ) <=> ( false === $y ? 99 : $y );
				}
			);
			foreach ( $slugs as $slug ) {
				$guide = cfhg_site_island( $slug );
				if ( ! $guide || ! get_page_by_path( $slug ) ) {
					continue;
				}
				$first   = preg_split( '/(?<=[.!?])\s+/', trim( $guide['intro'] ) )[0];
				$cards[] = array( $guide['name'], '/' . $slug . '/', $guide['illustration'], $first );
			}
		}
		if ( get_page_by_path( 'other-islands' ) ) {
			$cards[] = array( __( 'Other Caribbean islands', 'cfhg' ), '/other-islands/', 'marking-a-caribbean-map', __( 'From Anguilla to Guyana: the records that cover every island, and the surnames members are researching.', 'cfhg' ) );
		}
		if ( ! $cards ) {
			return cfhg_component_islands();
		}
		$html = '<ul class="cfhg-island-cards">';
		foreach ( $cards as $card ) {
			list( $name, $url, $image, $text ) = $card;
			$html .= '<li class="cfhg-island-card"><a class="cfhg-island-card__link" href="' . esc_url( cfhg_url( $url ) ) . '">'
				. '<span class="cfhg-island-card__media">' . cfhg_theme_image( $image, array( 'sizes' => '(min-width: 1100px) 30vw, (min-width: 700px) 46vw, 92vw', 'alt' => '' ) ) . '</span>'
				. '<span class="cfhg-island-card__body"><span class="cfhg-island-card__name">' . esc_html( $name ) . '</span>'
				. '<span class="cfhg-island-card__text">' . esc_html( $text ) . '</span></span></a></li>';
		}
		return $html . '</ul>';
	}
);

/**
 * [cfhg_island_slider]: the island guides as a carousel of photographs, one
 * at a time, for the Research page. The guides themselves are for members,
 * so the slides are pictures, not links: the section's buttons do the asking.
 * It is a scroll-snap strip, so it swipes and scrolls without script;
 * assets/js/polish.js adds the arrows, the dots and the "1 of 5" count.
 */
add_shortcode(
	'cfhg_island_slider',
	static function () {
		$slides = array();
		if ( function_exists( 'cfhg_site_island' ) ) {
			foreach ( array( 'jamaica', 'barbados', 'st-kitts-and-nevis', 'trinidad-and-tobago' ) as $slug ) {
				$guide = cfhg_site_island( $slug );
				if ( $guide ) {
					$slides[] = array( $guide['name'], $guide['illustration'], preg_split( '/(?<=[.!?])\s+/', trim( $guide['intro'] ) )[0] );
				}
			}
		}
		$slides[] = array( __( 'Other Caribbean islands', 'cfhg' ), 'marking-a-caribbean-map', __( 'From Anguilla to Guyana: the records that cover every island, and the surnames members are researching.', 'cfhg' ) );

		$count = count( $slides );
		$html  = '<div class="cfhg-slider" role="region" aria-roledescription="' . esc_attr__( 'carousel', 'cfhg' ) . '" aria-label="' . esc_attr__( 'Our island guides', 'cfhg' ) . '">'
			. '<ul class="cfhg-slider__track" tabindex="0">';
		foreach ( $slides as $i => $slide ) {
			list( $name, $image, $text ) = $slide;
			$html .= '<li class="cfhg-slider__slide" aria-roledescription="' . esc_attr__( 'slide', 'cfhg' ) . '" aria-label="' . esc_attr( sprintf( /* translators: 1: slide number, 2: number of slides */ __( '%1$d of %2$d', 'cfhg' ), $i + 1, $count ) ) . '">'
				. '<figure class="cfhg-slider__figure"><span class="cfhg-slider__media">' . cfhg_theme_image( $image, array( 'sizes' => '(min-width: 1024px) 52vw, 92vw' ) )
				. '<span class="cfhg-slider__tag">' . esc_html__( 'Members’ guide', 'cfhg' ) . '</span></span>'
				. '<figcaption class="cfhg-slider__caption"><span class="cfhg-slider__name">' . esc_html( $name ) . '</span>'
				. '<span class="cfhg-slider__text">' . esc_html( $text ) . '</span></figcaption></figure></li>';
		}
		return $html . '</ul></div>';
	}
);

/**
 * Addresses that lead to a page which lives somewhere else. The Jamaica page
 * is at /jamaica/ until the Research section exists to hold it.
 *
 * @return array<string, string>
 */
function cfhg_page_redirects() {
	return apply_filters(
		'cfhg_page_redirects',
		array(
			'/research/jamaica/'             => '/jamaica/',
			'/research/barbados/'            => '/barbados/',
			'/research/st-kitts-and-nevis/'  => '/st-kitts-and-nevis/',
			'/research/trinidad-and-tobago/' => '/trinidad-and-tobago/',
			'/research/other-islands/'       => '/other-islands/',
			'/research/get-help/'            => '/contact/',
		)
	);
}

/**
 * WordPress guesses at a missing address and sends people to the nearest
 * match, so /research/ would land on a story about researching Trinidad.
 * Say "not found" instead, apart from the addresses listed above.
 */
add_filter( 'do_redirect_guess_404_permalink', '__return_false' );

add_action(
	'template_redirect',
	static function () {
		if ( ! is_404() ) {
			return;
		}
		$path = '/' . trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ), '/' ) . '/';
		$map  = cfhg_page_redirects();
		if ( isset( $map[ $path ] ) ) {
			wp_safe_redirect( home_url( $map[ $path ] ), 301 );
			exit;
		}
	}
);

/**
 * The contact form (Contact Form 7). Made once, by name, with the group's
 * own fields and its email address as the recipient; edit it afterwards in
 * Contact > Contact Forms.
 *
 * @return int Form ID, or 0 without Contact Form 7.
 */
function cfhg_contact_form_id() {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return 0;
	}
	$title    = 'CFHG contact form';
	$existing = get_posts(
		array(
			'post_type'      => 'wpcf7_contact_form',
			'title'          => $title,
			'posts_per_page' => 1,
			'post_status'    => 'any',
		)
	);
	if ( $existing ) {
		return (int) $existing[0]->ID;
	}
	$form = WPCF7_ContactForm::get_template( array( 'title' => $title ) );
	$form->set_properties(
		array(
			'form' => implode(
				"\n",
				array(
					'<div class="cfhg-form">',
					'<p class="cfhg-form__field"><label for="cfhg-cf-name">Your name</label>[text* your-name id:cfhg-cf-name autocomplete:name]</p>',
					'<p class="cfhg-form__field"><label for="cfhg-cf-email">Your email</label>[email* your-email id:cfhg-cf-email autocomplete:email]</p>',
					'<p class="cfhg-form__field"><label for="cfhg-cf-about">What is it about?</label>[select your-subject id:cfhg-cf-about "A research question" "Coming to a meeting" "Joining the group" "Adding my surnames to the list" "Something else"]</p>',
					'<p class="cfhg-form__field"><label for="cfhg-cf-message">Your message</label>[textarea* your-message id:cfhg-cf-message x6]</p>',
					'<p class="cfhg-form__note">We only use your details to reply to you. Read our <a href="/privacy-and-cookies/">privacy notice</a>.</p>',
					'<p class="cfhg-form__go">[submit class:cfhg-form__send "Send your message"]</p>',
					'</div>',
				)
			),
			'mail' => array(
				'active'             => true,
				'subject'            => '[_site_title]: [your-subject] from [your-name]',
				'sender'             => '[_site_title] <wordpress@[_site_domain]>',
				'recipient'          => sanitize_email( cfhg_mod( 'contact_email' ) ) ? sanitize_email( cfhg_mod( 'contact_email' ) ) : '[_site_admin_email]',
				'body'               => "From: [your-name] <[your-email]>\nAbout: [your-subject]\n\n[your-message]\n\n-- \nSent from the contact form on [_site_title] ([_site_url])",
				'additional_headers' => 'Reply-To: [your-email]',
				'attachments'        => '',
				'use_html'           => false,
				'exclude_blank'      => false,
			),
		)
	);
	return (int) $form->save();
}

/**
 * [cfhg_contact_form]: the contact form, or the email address without
 * Contact Form 7.
 */
add_shortcode(
	'cfhg_contact_form',
	static function () {
		$id = cfhg_contact_form_id();
		if ( ! $id ) {
			return cfhg_pages_text( '<p>Email us: {email}</p>' );
		}
		return '<div class="cfhg-contact-form"><h2 class="cfhg-h3 cfhg-contact-form__title">' . esc_html__( 'Send us a message', 'cfhg' ) . '</h2>' . do_shortcode( '[contact-form-7 id="' . (int) $id . '" html_class="cfhg-cf7"]' ) . '</div>';
	}
);
