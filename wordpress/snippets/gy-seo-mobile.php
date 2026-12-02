<?php
/**
 * gyosei-yosou.jp：SEO・スマホ最適化（Code Snippets に「gy-seo-mobile」として登録する）
 *
 * 1. サイトマップから noindex のタグ一覧・著者ページを外す（サーチコンソールの「noindex が送信された」対策）
 * 2. noindex のページで矛盾する robots / 壊れた canonical を出さない（/page/2/ が /2/ を指していた）
 * 3. トップページの <title>・description・OGP を、いまのコンセプトに合わせる
 * 4. 記事の <title> のサイト名部分を短くする（検索結果で記事名が切れないように）
 * 5. カテゴリ一覧に meta description を出す（カテゴリの説明文から）
 * 6. スマホでピンチ拡大を許可し、本文を読みやすい文字サイズにする
 * 7. 使わないページで Contact Form 7・comment-reply の読み込みを止める
 * 8. 表を画面幅に収める（.gy-scroll の横スクロール、ほかの表もスマホでは横スクロール）
 * 9. 記事の冒頭に「この記事の要点」（meta description と同じ文）を出す（AI検索・LLM が要約を拾いやすくする）
 * 10. 構造化データを直す（WebSite の古い名前・説明、Article の説明と画像）＋パンくずの BreadcrumbList を足す
 * 11. twitter:card を大きい画像に、article:modified_time・og:image の大きさを足す
 * 12. /llms.txt（LLM 向けのサイト案内）を出し、robots.txt に AI クローラーの許可と llms.txt の場所を書く
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

define( 'GY_HOME_TITLE', '資格試験をクイズ・ゲームとして楽しむ｜行政書士・司法書士の攻略記録' );
define( 'GY_HOME_DESC', '50代の受験生が、行政書士（5回目）と司法書士をクイズとゲームのつもりで攻略する記録。本試験・模試の得点、間違いノート、合格お祝い金・全額返金の比較を、良い数字も悪い数字もそのまま載せます。' );
define( 'GY_SHORT_BRAND', '資格はクイズで遊ぶ' );

// 0. カウントダウンの既定を、終わった行政書士試験から次の司法書士試験（筆記・予定）に変える。
//    サイドバーの「本試験まで」ウィジェットは [gy_countdown] を日付なしで使っているため、既定値で切り替える。
add_action(
	'init',
	function () {
		if ( ! function_exists( 'gy_countdown_shortcode' ) ) {
			return;
		}
		remove_shortcode( 'gy_countdown' );
		add_shortcode(
			'gy_countdown',
			function ( $atts ) {
				$atts = (array) $atts;
				if ( empty( $atts['date'] ) ) {
					// 日付なしの呼び出し（サイドバー等）は、名前だけ残っていても司法書士試験にそろえる
					unset( $atts['label'] );
				}
				$atts = shortcode_atts(
					array(
						'date'  => '2027-07-04',
						'label' => '令和9年度 司法書士試験 筆記（予定）',
					),
					(array) $atts
				);
				return gy_countdown_shortcode( $atts );
			}
		);
	},
	99
);
add_filter(
	'widget_title',
	function ( $title ) {
		return ( '本試験まで' === $title ) ? '司法書士試験まで' : $title;
	}
);

// 1. サイトマップ
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return ( 'users' === $name ) ? false : $provider;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_taxonomies',
	function ( $taxonomies ) {
		unset( $taxonomies['post_tag'] );
		return $taxonomies;
	}
);

// 4. 記事・固定ページの <title> のサイト名を短く
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_singular() && ! is_front_page() && isset( $parts['site'] ) ) {
			$parts['site'] = GY_SHORT_BRAND;
		}
		return $parts;
	},
	99
);

// 5. カテゴリ一覧の meta description
add_action(
	'wp_head',
	function () {
		if ( ! is_category() || is_paged() ) {
			return;
		}
		$desc = trim( wp_strip_all_tags( category_description() ) );
		if ( '' !== $desc ) {
			echo '<meta name="description" content="' . esc_attr( wp_html_excerpt( $desc, 120, '' ) ) . '">' . "\n";
		}
	},
	2
);

// 6. スマホの読みやすさ
add_action(
	'wp_head',
	function () {
		echo '<style id="gy-mobile">'
			. '@media (max-width:599px){'
			. '.st-post p,.st-post li{font-size:16px;line-height:1.85}'
			. '.st-post table{font-size:14px}'
			. '.st-post table th,.st-post table td{padding:6px 5px}'
			. '.st-post img{max-width:100%;height:auto}'
			. '.st-post table:not(.gy-score){display:block;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}'
			. '}'
			// 8. 表：.gy-scroll の中は横スクロール、1列目は固定して何の行か分かるようにする
			. '.gy-scroll{max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;margin:0 0 1.5em}'
			. '.gy-scroll table{margin-bottom:0}'
			. '@media (max-width:959px){'
			. '.gy-scroll table.gy-score th:first-child,.gy-scroll table.gy-score td:first-child{position:sticky;left:0;z-index:1;background:#fff}'
			. '.gy-scroll::after{content:"← 横にスクロールできます →";display:block;font-size:12px;color:#888;text-align:center;padding:4px 0}'
			. '}'
			. '.st-post p,.st-post li,.st-post td,.st-post th{overflow-wrap:anywhere}'
			. '.st-post iframe,.st-post video{max-width:100%}'
			// 9. この記事の要点
			. '.gy-summary{border:2px solid #1f2a44;border-radius:8px;padding:12px 16px;margin:0 0 1.5em;background:#f6f8fc}'
			. '.gy-summary p{margin:0}'
			. '.gy-summary .gy-summary-h{font-weight:bold;color:#1f2a44;margin-bottom:4px}'
			. '</style>' . "\n";
	},
	99
);

// 7. 使わないページでスクリプトを読まない
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_page( 'contact' ) ) {
			wp_dequeue_script( 'contact-form-7' );
			wp_dequeue_script( 'swv' );
			wp_dequeue_style( 'contact-form-7' );
		}
		if ( ! is_singular() || ! comments_open() ) {
			wp_dequeue_script( 'comment-reply' );
		}
	},
	100
);

// 9. 記事の冒頭に「この記事の要点」
function gy_post_desc( $post_id ) {
	return trim( wp_strip_all_tags( (string) get_post_meta( $post_id, 'st_description', true ) ) );
}
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$desc = gy_post_desc( get_the_ID() );
		if ( '' === $desc || false !== strpos( $content, 'class="gy-summary"' ) ) {
			return $content;
		}
		return '<div class="gy-summary" role="note"><p class="gy-summary-h">この記事の要点</p><p>' . esc_html( $desc ) . '</p></div>' . "\n" . $content;
	},
	5
);

// 10. パンくずの BreadcrumbList（テーマのパンくずはマイクロデータだけなので JSON-LD でも出す）
add_action(
	'wp_footer',
	function () {
		if ( ! is_singular() || is_front_page() ) {
			return;
		}
		$items = array( array( 'name' => 'ホーム', 'item' => home_url( '/' ) ) );
		if ( is_singular( 'post' ) ) {
			$cats = get_the_category();
			if ( $cats ) {
				$items[] = array( 'name' => $cats[0]->name, 'item' => get_category_link( $cats[0]->term_id ) );
			}
		}
		$items[] = array( 'name' => wp_strip_all_tags( get_the_title() ), 'item' => get_permalink() );
		$list    = array();
		foreach ( $items as $i => $it ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['name'], 'item' => $it['item'] );
		}
		$data = array( '@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list );
		echo '<script type="application/ld+json">' . gy_json( $data ) . '</script>' . "\n";
	},
	20
);

function gy_json( $data ) {
	return str_replace( '</', '<\/', wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
}

// 10. テーマが出す JSON-LD を直す（WebSite の名前・説明が古い、Article の説明が HTML 入り、画像が no-img）
function gy_fix_jsonld_node( $o ) {
	if ( ! is_array( $o ) || empty( $o['@type'] ) ) {
		return $o;
	}
	$noimg = function ( $v ) {
		return is_string( $v ) && false !== strpos( $v, 'no-img' );
	};
	if ( 'WebSite' === $o['@type'] ) {
		$o['name']        = get_bloginfo( 'name' );
		$o['description'] = GY_HOME_DESC;
		$o['url']         = home_url( '/' );
		$o['inLanguage']  = 'ja';
		if ( isset( $o['thumbnailUrl'] ) && $noimg( $o['thumbnailUrl'] ) ) {
			unset( $o['thumbnailUrl'] );
		}
		if ( isset( $o['image'] ) && $noimg( wp_json_encode( $o['image'] ) ) ) {
			unset( $o['image'] );
		}
	}
	if ( in_array( $o['@type'], array( 'Article', 'BlogPosting', 'NewsArticle' ), true ) && is_singular() ) {
		$id   = get_queried_object_id();
		$desc = gy_post_desc( $id );
		if ( '' === $desc ) {
			$desc = wp_html_excerpt( trim( wp_strip_all_tags( get_post_field( 'post_content', $id ) ) ), 120, '…' );
		}
		$o['description'] = $desc;
		$o['inLanguage']  = 'ja';
		$thumb            = get_post_thumbnail_id( $id );
		if ( $thumb ) {
			$src = wp_get_attachment_image_src( $thumb, 'full' );
			if ( $src ) {
				$o['image'] = array( '@type' => 'ImageObject', 'url' => $src[0], 'width' => (int) $src[1], 'height' => (int) $src[2] );
			}
		} elseif ( isset( $o['image'] ) && $noimg( wp_json_encode( $o['image'] ) ) ) {
			unset( $o['image'] );
		}
		if ( isset( $o['thumbnailUrl'] ) && $noimg( $o['thumbnailUrl'] ) ) {
			unset( $o['thumbnailUrl'] );
		}
	}
	return $o;
}

function gy_fix_jsonld( $html ) {
	return preg_replace_callback(
		'#<script type="application/ld\+json">(.*?)</script>#s',
		function ( $m ) {
			$data = json_decode( $m[1], true );
			if ( ! is_array( $data ) ) {
				return $m[0];
			}
			if ( isset( $data['@type'] ) ) {
				$data = gy_fix_jsonld_node( $data );
			} else {
				$data = array_map( 'gy_fix_jsonld_node', $data );
			}
			return '<script type="application/ld+json">' . gy_json( $data ) . '</script>';
		},
		$html
	);
}

// 12. /llms.txt：LLM 向けのサイト案内（固定ページと記事の一覧を、説明文つきで出す）
add_action(
	'init',
	function () {
		$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
		if ( '/llms.txt' !== $path ) {
			return;
		}
		$line = function ( $p ) {
			$desc = gy_post_desc( $p->ID );
			return '- [' . wp_strip_all_tags( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ')'
				. ( 'post' === $p->post_type ? '（' . get_the_date( 'Y-m-d', $p ) . '）' : '' )
				. ( '' !== $desc ? ': ' . $desc : '' );
		};
		$out   = array();
		$out[] = '# ' . get_bloginfo( 'name' );
		$out[] = '';
		$out[] = '> ' . GY_HOME_DESC;
		$out[] = '';
		$out[] = '50代の受験生本人が運営する個人サイトです。行政書士試験・司法書士試験の本試験・模試の得点、成績表、学習記録を、良い数字も悪い数字もそのまま載せています。点数は各社の成績表・採点サービスからの転記で、公式の正解・合否ではない場合は記事内に明記しています。予備校の講座・模試の比較記事にはアフィリエイトリンクを含むことがあります。';
		$out[] = '';
		$out[] = '## 主なページ';
		foreach ( get_pages( array( 'sort_column' => 'menu_order,post_title', 'post_status' => 'publish' ) ) as $p ) {
			if ( in_array( $p->post_name, array( 'contact', 'privacy-policy', 'privacy' ), true ) ) {
				continue;
			}
			$out[] = $line( $p );
		}
		$out[] = '';
		$out[] = '## 記事（新しい順）';
		foreach ( get_posts( array( 'numberposts' => 200, 'post_status' => 'publish' ) ) as $p ) {
			$out[] = $line( $p );
		}
		$out[] = '';
		$out[] = '## その他';
		$out[] = '- [サイトマップ](' . home_url( '/wp-sitemap.xml' ) . ')';
		$out[] = '- [RSS](' . home_url( '/feed/' ) . ')';
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Cache-Control: public, max-age=3600' );
		echo implode( "\n", $out ) . "\n";
		exit;
	},
	0
);

// 12. robots.txt：AI 検索・LLM のクローラーを明示して許可し、llms.txt の場所を書く
add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}
		$output .= "\n# AI検索・LLM のクローラー（記事の引用・要約を許可）\n";
		foreach ( array( 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Google-Extended', 'Applebot-Extended' ) as $bot ) {
			$output .= "User-agent: {$bot}\nAllow: /\nDisallow: /wp-admin/\n\n";
		}
		$output .= '# LLM 向けのサイト案内: ' . home_url( '/llms.txt' ) . "\n";
		return $output;
	},
	20,
	2
);

// 2・3・6. 出力された HTML の <head> を直す（テーマが直接出しているタグ）
add_action(
	'template_redirect',
	function () {
		if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		ob_start( 'gy_seo_filter_html' );
	},
	0
);

function gy_seo_filter_html( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<head' ) ) {
		return $html;
	}
	$parts = preg_split( '/(<\/head>)/i', $html, 2, PREG_SPLIT_DELIM_CAPTURE );
	if ( count( $parts ) < 3 ) {
		return $html;
	}
	$head = $parts[0];

	// 6. ピンチ拡大を許可
	$head = preg_replace(
		'/(<meta\s+name="viewport"\s+content=")[^"]*(")/i',
		'${1}width=device-width,initial-scale=1,viewport-fit=cover${2}',
		$head
	);

	// 2. noindex のページは index の robots と canonical を出さない
	if ( preg_match( '/<meta\s+name="robots"\s+content="[^"]*noindex/i', $head ) ) {
		$head = preg_replace( '/<meta\s+name="robots"\s+content="\s*index\s*,\s*follow\s*"\s*\/?>\s*/i', '', $head );
		$head = preg_replace( '/<link\s+rel="canonical"\s+href="[^"]*"\s*\/?>\s*/i', '', $head );
	}

	// 4. 記事・固定ページの <title> のサイト名を短く（テーマが title を直接組み立てるため、ここで置き換える）
	if ( is_singular() && ! is_front_page() ) {
		$site = esc_html( get_bloginfo( 'name' ) );
		$head = str_replace( ' - ' . $site . '</title>', ' - ' . esc_html( GY_SHORT_BRAND ) . '</title>', $head );
	}

	// 3. トップページ
	if ( is_front_page() && ! is_paged() ) {
		$title = esc_html( GY_HOME_TITLE );
		$desc  = esc_attr( GY_HOME_DESC );
		$head  = preg_replace( '/<title>.*?<\/title>/is', '<title>' . $title . '</title>', $head, 1 );
		$head  = preg_replace( '/(<meta\s+name="description"\s+content=")[^"]*(")/i', '${1}' . $desc . '${2}', $head, 1 );
		$head  = preg_replace( '/(<meta\s+property="og:title"\s+content=")[^"]*(")/i', '${1}' . $title . '${2}', $head, 1 );
		$head  = preg_replace( '/(<meta\s+property="og:description"\s+content=")[^"]*(")/i', '${1}' . $desc . '${2}', $head, 1 );
		$head  = preg_replace( '/(<meta\s+name="twitter:title"\s+content=")[^"]*(")/i', '${1}' . $title . '${2}', $head, 1 );
		$head  = preg_replace( '/(<meta\s+name="twitter:description"\s+content=")[^"]*(")/i', '${1}' . $desc . '${2}', $head, 1 );
	}

	// 11. SNS カードを大きい画像に。記事は更新日時と画像の大きさも出す
	$head = preg_replace( '/(<meta\s+name="twitter:card"\s+content=")summary(")/i', '${1}summary_large_image${2}', $head, 1 );
	if ( is_singular() && ! is_front_page() ) {
		$id  = get_queried_object_id();
		$add = '';
		if ( false === stripos( $head, 'article:modified_time' ) ) {
			$add .= '<meta property="article:modified_time" content="' . esc_attr( get_post_modified_time( 'c', false, $id ) ) . '" />' . "\n";
		}
		$thumb = get_post_thumbnail_id( $id );
		if ( $thumb && false === stripos( $head, 'og:image:width' ) ) {
			$src = wp_get_attachment_image_src( $thumb, 'full' );
			if ( $src ) {
				$add .= '<meta property="og:image:width" content="' . (int) $src[1] . '" />' . "\n"
					. '<meta property="og:image:height" content="' . (int) $src[2] . '" />' . "\n";
			}
		}
		$head .= $add;
	}

	// 10. 本文側の JSON-LD（テーマはフッター付近に出す）
	$rest = gy_fix_jsonld( $parts[2] );

	return $head . $parts[1] . $rest;
}
