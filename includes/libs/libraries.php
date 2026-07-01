<?php
defined( 'ABSPATH' ) || exit;

/**
** Library Registry — define all third-party libraries here.
**
** To add a new library:
**   1. Drop its assets into assets/libs/<key>/
**   2. Add an entry below using the same <key>.
**
** Structure per entry:
**   '<key>' => [
**       'handle' => 'exphero-<key>',   // wp_enqueue handle prefix
**       'css'    => [ 'assets/libs/<key>/file.css', ... ],
**       'js'     => [ 'assets/libs/<key>/file.js',  ... ],
**   ]
**/
return [

	'swiper' => [
		'handle' => 'exphero-swiper',
		'css'    => [
			'assets/libs/swiper/swiper.css',
		],
		'js'     => [
			'assets/libs/swiper/swiper.js',
		],
	],

];
