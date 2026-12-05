<?php
/**
 * Inline SVG icons used instead of emoji, which render differently on every
 * operating system and as two letters or empty boxes on some.
 *
 * Line icons are drawn on a 24 x 24 grid with a 2px round stroke in
 * currentColor, so they take the text color and size (1em) of where they sit.
 * The shapes follow Lucide (https://lucide.dev, ISC License).
 *
 * PHP: WMFC_Icons::svg( 'check' ). JavaScript (plugin screens, see
 * WMFC_Icons::script()): wmfcIcon( 'check' ), wmfcIconText( 'check', 'Saved' ),
 * wmfcSetText( el, 'alert', msg ).
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

final class WMFC_Icons {

	/** Inner markup of each icon, keyed by name. */
	private const ICONS = [
		'circle-check' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
		'info'         => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
		'undo'         => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 5.5 5.5a5.5 5.5 0 0 1-5.5 5.5H11"/>',
		'refresh'      => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
		'check'        => '<path d="M20 6 9 17l-5-5"/>',
		'x'            => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
		'alert'        => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
		'shield'       => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
		'lock'         => '<rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
		'clipboard'    => '<rect width="8" height="4" x="8" y="2" rx="1" ry="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4"/><path d="M12 16h4"/><path d="M8 11h.01"/><path d="M8 16h.01"/>',
		'users'        => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
		'user'         => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
		'pencil'       => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
		'file-text'    => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
		'eye'          => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/>',
	];

	/** Larger, lighter icons for the About screen (stroke 1.8). */
	private const ABOUT = [
		'shield'   => '<path d="M12 3l7 3v5c0 4.5-3 8.5-7 10-4-1.5-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
		'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3c2.5 2.7 3.8 5.7 3.8 9s-1.3 6.3-3.8 9c-2.5-2.7-3.8-5.7-3.8-9S9.5 5.7 12 3z"/>',
		'unlock'   => '<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 017.6-1.8"/>',
		'star'     => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
		'list'     => '<path d="M9 6h12"/><path d="M9 12h12"/><path d="M9 18h12"/><path d="M4 6h.01"/><path d="M4 12h.01"/><path d="M4 18h.01"/>',
		'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
	];

	/**
	 * Region maps for the Rule 4 Quick Pick buttons: coarse coastlines framed
	 * tightly around each region (equirectangular), and the area whose land is
	 * the region. Drawn for this plugin from public coastline coordinates.
	 */
	private const REGION_MAPS = [
		'north-america' => [ 'w' => 331, 'h' => 243,
			'land' => 'M1 38l6 -14 11 -5 15 -4 20 3 25 4 17 1 20 -4 23 3 14 4 20 1 20 2 14 -3 6 -12 11 10 17 -2 6 11 -13 1 -4 9 -7 3 -10 10 -1 9 5 6 13 3 16 5 0 9 7 6 3 -13 5 -11 -1 -12 -1 -7 11 0 8 4 5 9 7 2 7 -7 7 11 4 8 10 7 4 6 -4 3 -8 5 -17 0 -8 4 -4 8 2 -2 8 -6 6 2 -2 3 2 4 3 3 6 2 4 -2 0 1 -3 3 -7 2 -7 4 0 -4 4 -2 -7 2 -9 4 -2 4 2 4 -4 1 -7 3 -1 6 -3 3 -2 6 2 7 -7 5 -4 3 -5 5 -1 6 2 8 2 8 -1 5 -2 0 -2 -4 -3 -7 -1 -5 -3 -3 -5 -2 -6 0 -4 1 1 4 -4 0 -9 -2 -4 2 -6 6 -1 7 -1 15 5 12 5 4 7 -2 3 -4 1 -6 10 -1 -1 12 -2 8 -2 3 8 -1 7 4 0 3 -24 0 -1 -1 -5 -6 -3 -1 -8 -1 -6 -1 -6 -5 -9 -8 -1 -3 1 -3 -3 -7 -5 -9 -4 -6 -4 -4 -6 -9 -5 -6 1 5 4 6 4 11 4 8 1 5 -5 -6 -2 -5 -5 -7 -1 -5 -4 -6 -4 -9 -3 -6 -7 -3 -3 -8 -2 -4 -4 -7 -1 -10 1 -17 -2 -9 -3 -2 -7 -7 1 -7 -6 -7 -3 -4 -6 -6 -6 -4 -7 -4 -7 -4 -11 -1 -7 -3 -5 3 -10 3 -1 -6 -6 6 0 6 -7 5 -8 5 -8 1 -7 2 10 -6 9 -6 3 -5 -15 0 -5 -5 -4 -6 2 -6 10 -6 -5 0 -10 -2zM331 0l0 40 -4 -6 -1 -12 -3 -6 -3 -10 -4 -6zM295 52l-19 -3 -7 -7 -11 0 12 -11 -21 -9 -23 -4 12 -8 14 -5 17 6 17 7 6 12 8 6 3 6zM124 12l14 -9 34 -1 23 4 6 13 -17 5 -20 1 -20 -3 -17 -4zM311 109l9 4 9 0 1 -4 -3 -7 -5 -9 -7 5zM238 212l2 -3 6 -2 6 1 7 4 5 3 5 4 -9 1 -2 -3 -8 -4 -4 -2zM268 226l4 -6 8 1 5 4 -5 2 -4 2 -8 -2zM288 226l5 0 0 2 -5 0zM256 226l7 1 -2 2 -4 -2z',
			'area' => 'M-14 263l0 -283 295 0 -1 8 23 24 12 24 22 32 8 39 0 43 -36 55 -54 -6 -6 5 -9 1 -7 7 -4 17 -8 0 -4 13 -6 21z' ],
		'latin-america' => [ 'w' => 326, 'h' => 356,
			'land' => 'M0 0l149 0 -6 4 -2 6 4 8 1 8 -1 5 -2 1 -3 -4 -4 -8 -1 -4 -5 -4 -7 -2 -7 0 -6 1 1 5 -5 -1 -13 -2 -5 2 -9 7 0 6 -1 15 6 12 6 4 10 -1 5 -5 1 -5 13 -2 -2 12 -2 8 -2 3 10 -1 11 4 -1 12 -1 4 3 4 6 4 8 -2 8 4 -2 5 -6 -7 -2 6 -11 -2 -11 -8 0 -4 -8 -9 -9 -1 -6 -2 -3 -2 -7 -6 -5 -1 -11 -1 -7 -1 -8 -5 -13 -8 -1 -2 1 -4 -5 -7 -6 -9 -6 -6 -6 -4 -7 -9 -7 -6 1 5 6 6 6 11 4 8 2 5 -7 -6 -2 -4 -8 -8 -1 -4 -5 -7 -6 -9 -1 -2zM127 44l3 -3 9 -2 8 1 10 4 7 3 6 4 -11 1 -3 -3 -11 -3 -6 -3zM169 58l6 -6 11 1 7 5 -7 1 -5 3 -12 -3zM197 58l6 0 0 2 -6 0zM153 58l9 2 -3 1 -5 -2zM157 98l7 -8 6 -3 7 -4 3 5 6 -2 1 -2 7 6 4 0 12 0 8 -1 3 5 4 4 7 7 12 3 11 4 6 4 3 9 0 7 6 6 17 4 11 2 12 3 12 7 2 6 -1 8 -8 8 -5 8 -2 12 -3 14 -3 3 -6 11 -5 0 -12 4 -9 8 0 10 -7 8 -7 6 -5 7 -6 5 -5 0 -5 5 0 7 -18 3 -1 7 -10 1 2 7 -2 10 -10 6 7 5 -8 6 -5 7 2 5 0 1 13 9 -8 3 0 2 -11 -4 -8 -4 -10 -5 -3 -11 0 -12 3 -8 3 -13 1 -9 2 -9 5 -17 1 -12 4 -12 1 -14 0 -14 0 -6 -4 -4 -15 -8 -4 -7 -4 -7 -7 -14 -9 -14 0 -3 5 -5 -4 -3 3 -9 5 -6 6 -10 0 -10 -2 -3zM220 337l14 1 -2 3 -11 -1z',
			'area' => 'M-10 0l12 2 8 0 15 5 11 0 7 -2 10 9 6 -1 8 7 5 6 7 2 29 4 23 5 12 -1 8 -5 74 6 20 35 98 60 0 240 -353 0z' ],
		'europe' => [ 'w' => 207, 'h' => 150,
			'land' => 'M0 0l7 0 0 6 -7 6zM46 144l-1 -3 -3 -2 -3 1 0 -6 -2 -1 2 -7 0 -6 -1 -4 3 -3 7 1 3 0 5 0 1 -5 0 -6 -2 -4 -6 -2 -1 -3 5 -1 3 0 0 -4 4 1 4 -6 2 0 2 -2 2 -2 1 -4 3 -2 3 0 3 0 1 -4 -2 -4 0 -5 6 -4 -1 5 2 2 4 1 -1 5 -3 2 4 -2 4 2 4 -1 6 -2 0 1 3 0 3 -2 0 -3 0 -5 1 -2 3 0 3 2 1 -6 -2 -2 3 -2 8 0 5 -2 -5 -2 -7 1 -7 1 -2 -4 0 -6 2 -4 8 -6 -3 -3 -6 1 -1 3 -6 5 -3 4 -1 6 4 3 -2 4 -3 5 -1 6 -4 2 -4 2 -1 -2 -2 -7 -1 -5 -2 -1 -2 1 -4 4 -6 -4 -1 -6 0 -6 7 -5 6 -5 5 -6 5 -6 3 -4 7 -4 10 -4 7 -2 6 0 6 3 5 4 7 1 12 5 0 5 -6 2 -10 -2 -4 -2 5 10 5 2 9 -2 7 -7 1 -9 12 3 10 -3 4 0 10 0 4 -6 2 1 0 141 -62 0 0 -4 1 -3 0 -1 -2 0 -3 1 -5 0 -3 -2 -4 1 -4 -2 -1 -6 -1 -4 0 -3 0 -1 -1 -1 -4 -1 -2 3 -1 -1 -1 2 1 3 0 4 2 2 -2 1 0 4 -2 0 -1 -1 -1 -4 1 -2 -2 -1 -2 -4 -2 -4 0 -5 -1 -2 -3 -3 -3 -2 -3 -3 -2 -4 -1 -1 -4 0 0 5 3 3 3 5 3 1 2 4 4 4 -3 -2 -1 3 1 3 -2 2 -2 2 2 -3 -2 -3 0 -2 -3 -3 -2 -2 -3 -2 -2 -3 -2 -2 -2 -4 -2 -2 -3 3 -1 0 -4 2 -3 -1 -3 2 0 4 -2 2 -3 2 -2 4 -1 2 1 3 -1 2 -1 3 -3 3 -6 0 -2 3zM127 122l2 1 5 1 5 -4 5 0 3 3 4 1 5 0 3 -2 1 -4 -4 -4 -5 -4 -4 -3 -3 1 -4 2 -2 -4 2 -2 -7 -2 -2 5 -3 5 -1 3zM174 105l3 -3 6 -2 4 0 0 7 -4 3 -1 6 4 4 1 8 2 6 0 4 0 2 -7 1 -5 -3 0 -4 1 -7 -2 -6 -3 -5 0 -6zM89 137l3 -2 5 0 -1 6 -2 -1 -4 -2zM80 132l-1 -8 3 -1 1 3 0 5 -2 1zM80 122l0 -4 2 -2 1 4 -1 2zM116 147l2 -1 5 1 0 1 -4 0 -3 0zM137 149l0 -1 2 -2 4 -1 -2 3 -2 2zM2 26l5 -4 10 1 7 0 4 4 -4 4 -7 3 -7 -1 -4 -1zM46 88l5 -1 12 -4 1 -5 -3 -2 -1 -5 -4 -5 -1 -6 1 -2 -3 -4 -5 0 -2 6 1 5 1 4 4 0 1 5 -4 0 0 6 -2 1 5 1 -2 1zM45 79l0 -5 1 -3 -1 -4 -4 0 -5 4 0 4 -1 5 2 2 4 -1zM46 145l1 -1 2 3 4 0 4 0 1 -2 5 -3 4 -1 5 0 6 -1 6 -1 0 2 2 -1 -1 5 1 4 -1 1 -41 0 1 -3z',
			'area' => 'M-12 -20l0 172 57 -8 10 -1 17 -5 7 -3 8 3 6 5 15 7 15 -1 0 -19 -1 -4 1 -5 4 -1 19 -4 10 -2 8 3 6 1 6 3 3 -9 -2 -8 2 -20 27 -2 -2 -102z' ],
		'asia' => [ 'w' => 447, 'h' => 268,
			'land' => 'M0 0l417 0 -3 3 15 7 1 -2 -3 18 -9 7 -11 12 -12 3 -5 3 -3 3 -7 6 6 10 -1 10 -10 2 0 -8 0 -4 -5 -2 -3 -8 -8 -2 -4 -2 -6 4 -7 4 2 3 4 4 5 -2 7 1 -8 6 -4 6 6 10 3 3 1 2 -1 4 -4 7 -4 8 -5 6 -6 5 -9 4 -12 3 -3 5 -2 -5 -5 0 -6 3 -3 7 3 6 6 6 3 9 1 6 -2 4 -7 3 -6 8 -2 -8 -5 0 -3 -7 -6 -2 -2 -3 -2 2 -3 11 4 7 1 6 7 3 4 7 3 12 -3 1 -8 -6 -4 -11 -7 -9 1 -9 0 -12 -4 -14 -8 3 -4 -1 1 -9 -6 -6 -2 -4 -2 -6 -5 1 -6 1 -3 1 -5 4 -5 3 -5 6 -7 7 -7 4 0 10 -2 8 -2 3 -4 5 -2 4 -5 -8 -2 -5 -4 -7 -3 -10 -4 -14 -1 -9 1 -4 -7 6 -7 -6 -2 -5 -6 -5 -11 -2 -9 0 -11 -1 -5 -1 -3 -5 -7 2 -9 -5 -7 -6 -5 -5 -1 2 -2 2 -1 2 3 4 4 4 2 3 1 3 1 3 2 -5 1 3 0 3 4 1 7 -1 3 -3 2 -3 2 -2 0 4 0 2 1 3 7 3 5 4 -4 8 -4 6 -4 4 -6 4 -11 5 -11 5 -12 4 -3 3 -6 0 -3 -11 0 -5 -6 -9 -6 -10 -4 -9 -5 -7 -6 -9 -2 -1 0 -6 -2 7 -3 -3 -4 -6 -1 -5 7 0 3 -5 1 -2 1 -4 1 -6 1 -3 1 -1 -5 0 -3 1 -8 0 -5 -2 -6 1 -6 -2 -1 -6 -3 -4 1 -3 -1 -1 -1 -1 -1 0zM8 54l4 1 7 1 8 -4 8 0 5 3 5 1 8 0 6 -2 0 -4 -6 -4 -8 -4 -5 -3 -6 1 -5 2 -4 -4 4 -2 -11 -2 -3 5 -4 5 -3 3zM82 37l4 -3 10 -2 5 0 0 7 -6 3 -1 6 6 4 1 8 4 6 0 4 0 2 -11 1 -8 -3 0 -4 2 -7 -3 -6 -4 -5 0 -6zM0 79l2 0 0 1 -2 0zM24 81l0 -1 3 -2 6 -1 -2 3 -4 2zM201 196l0 -10 2 -5 4 5 2 6 -5 4zM386 87l3 8 4 -1 2 -6 4 -2 5 1 5 -1 5 -4 7 0 4 -2 3 -3 -1 -5 2 -5 4 -5 -3 -8 -5 3 0 5 -2 6 -3 2 -5 2 -2 -1 -5 7 -7 0 -8 4 -2 2zM425 54l5 -1 7 -1 9 -5 -1 -4 -13 -5 -1 9 -5 2zM433 36l5 -14 -1 -19 -2 0 -2 13 -1 18zM351 128l3 4 4 -10 -2 -3 -4 5zM308 143l7 -3 2 2 -5 5zM351 146l8 0 -1 9 8 13 -5 -2 -4 -1 -4 -3 -2 -6zM358 178l8 -7 6 4 -5 5 -5 2zM358 192l6 -6 7 -5 4 10 -4 7 -5 -4 -8 -2zM310 213l2 11 2 8 16 3 8 -3 5 -15 4 -1 -2 -16 3 -2 -8 -6 -6 8 -8 3 -9 11zM259 198l8 1 11 12 12 13 9 8 -1 11 -5 1 -11 -10 -5 -11 -6 -10zM296 247l6 -3 6 2 9 0 7 2 7 4 -1 3 -13 -2 -11 -2 -9 -3zM348 242l4 0 0 -10 6 7 4 -3 -6 -10 7 -2 6 -10 -16 2 -4 4 -3 11zM366 260l5 -4 7 -2 -2 2 -9 5zM392 226l5 -4 7 2 4 9 9 -7 12 4 15 8 3 5 0 12 -3 -4 -6 5 -5 1 -10 -5 -5 2 -1 -12 -11 -4 -6 -2 -5 -4zM394 268l4 -2 8 2 26 0 2 -5 3 5zM0 268l0 -174 5 0 10 1 4 -1 5 1 1 5 0 3 5 8 6 13 5 8 2 10 5 6 3 10 8 8 6 4 -1 4 6 4 2 0 11 -3 12 -2 -1 5 -1 6 -4 6 -6 10 -6 9 -4 3 -11 10 -5 6 -5 8 -2 11 1 5 3 10 1 6z',
			'area' => 'M2 53l-1 5 1 4 0 19 21 -3 4 6 4 11 3 7 11 30 20 38 33 10 29 88 302 0 0 -44 33 -44 0 -140 -15 2 -15 -4 -37 13 -5 -1 2 -9 7 -15 7 0 -27 -19 -25 0 -14 15 -34 -2 -37 -7 -37 10 -30 -7 -15 -12 -26 -5 -28 5 -2 10 -22 4 -17 -4 4 18 -11 21 -10 -3 -9 -1 -13 -3 -15 2 -30 4z' ],
		'oceania' => [ 'w' => 240, 'h' => 179,
			'land' => 'M0 0l0 5 5 1 8 -3 1 -3zM0 20l6 3 -1 3 -5 -1zM23 13l3 0 1 -10 6 7 3 -3 -3 -7 -12 0 0 2zM40 31l5 -4 7 -3 -2 3 -9 5zM67 0l12 0 2 4 6 -4 11 0 4 1 14 8 4 6 6 1 0 7 4 4 7 6 -6 -1 -7 -1 -8 -9 -5 5 -6 1 -9 -5 -5 1 -1 -11 -10 -4 -6 -2 -5 -5zM2 78l4 0 7 -5 7 -1 9 -3 4 -6 5 -7 4 -4 5 -5 7 1 4 2 3 -4 4 -6 6 -3 11 3 5 0 -3 4 -2 6 7 5 7 5 5 0 3 -8 0 -11 3 -7 4 7 1 8 6 3 2 8 1 7 9 5 7 9 8 11 3 12 -3 11 -6 11 -4 8 -1 7 -8 1 -5 5 -5 -3 -5 2 -10 -3 -4 -3 -5 -6 1 -4 -4 3 -7 -3 -1 -7 -4 -2 -8 -4 -11 1 -11 2 -8 6 -9 0 -12 5 -9 -3 -1 0 2 -9 -1 -8 -3 -5 -4 -9 -1 -8zM115 154l13 0 0 6 -3 5 -5 0 -3 -5zM217 128l7 6 4 6 10 2 -2 6 -4 1 -2 7 -5 0 -1 -6 -3 -2 3 -9 -6 -6zM217 153l6 5 -2 3 -4 5 -5 2 -3 6 -5 3 -10 -2 2 -3 5 -5 9 -5 3 -4 2 -4z',
			'area' => 'M-11 199l0 -160 55 -3 18 -3 40 -6 0 -26 0 -21 142 0 0 219z' ],
		'mena' => [ 'w' => 275, 'h' => 112,
			'land' => 'M26 17l-2 -3 -4 -2 -5 1 0 -6 -3 -1 2 -6 261 0 0 60 -7 0 -12 -2 -4 0 -3 -6 -7 2 -9 -4 -6 -6 -5 -5 -1 2 -2 2 -1 2 3 4 3 4 3 3 1 3 1 3 2 -6 1 4 0 3 3 1 7 -1 3 -3 2 -3 2 -2 0 3 0 2 1 4 7 2 4 5 -4 8 -3 6 -4 3 -6 5 -10 5 -11 5 -11 4 -4 3 -5 0 -3 -11 -1 -5 -5 -9 -5 -10 -5 -9 -5 -7 -5 -9 -3 -2 1 -5 -3 7 -2 -3 -4 -6 -1 -5 7 0 3 -5 0 -3 2 -3 1 -6 1 -3 0 -2 -4 0 -3 2 -8 0 -5 -2 -5 0 -7 -1 -1 -6 -2 -4 1 -3 -14 0 0 1 1 3 0 4 4 2 -4 1 0 4 -2 0 -3 -1 -1 -4 2 -2 -3 -2 -3 -3 -2 -3 -5 0 1 0 -2 0 -4 0 -1 2 2 3 -2 2 -3 2 2 -3 -2 -3 0 -3 -1 0 -54 0 -1 1 -2 2 2 3 -2 2 -1 2 -5 4 -8 0 -4 2zM237 0l0 1 3 5 0 5 0 2 -10 1 -8 -4 0 -3 2 -7zM91 10l4 -2 8 0 -2 6 -3 -1 -6 -3zM77 5l-1 -5 6 0 -1 4 -2 1zM131 20l3 -1 7 1 0 1 -6 0 -4 -1zM162 22l0 -2 3 -1 6 -1 -2 3 -4 1zM25 18l3 -1 3 3 5 0 6 0 2 -2 8 -3 5 -1 8 0 10 -1 7 -1 1 2 3 -2 -1 6 0 4 -2 4 3 2 8 1 7 3 5 4 7 3 2 1 4 -4 -1 -4 6 -3 5 1 7 4 8 1 10 1 4 -2 4 2 1 5 0 3 5 8 6 13 5 8 1 9 5 7 3 9 8 8 6 5 0 1 -202 0 0 -62 5 -2 6 -6 1 -3 -1 -4 5 -7 3 -2 3 -1 2 -5z',
			'area' => 'M-18 17l43 0 14 0 15 -5 21 -2 6 0 6 0 3 3 10 7 36 4 25 -1 9 0 0 4 2 1 3 -11 3 -3 21 -2 6 -3 2 -7 15 5 18 5 11 -4 13 6 2 4 -1 17 3 4 6 13 -6 8 1 13 -7 40 -60 -3 -19 -17 -4 -20 -21 0 -22 0 0 8 -3 2 -29 -16 -9 2 -6 -2 -22 16 -5 1 -11 -6 -22 -17 -14 -11 -33 0z' ],
		'gcc' => [ 'w' => 95, 'h' => 69,
			'land' => 'M95 0l0 29 -7 -1 -4 0 -4 -6 -6 2 -9 -4 -6 -6 -6 -5 -1 2 -2 2 0 2 2 4 4 4 2 3 2 3 0 3 2 -6 1 4 0 3 4 1 6 -1 4 -3 2 -3 2 -2 -1 3 1 2 1 4 7 2 4 5 -3 8 -4 6 -4 3 -6 5 -11 5 -2 1 -32 0 -1 -5 -5 -9 -6 -10 -4 -9 -5 -7 -6 -9 -2 -2 1 -5 -3 7 0 -15 2 -4 1 -1zM0 69l0 -43 4 9 6 8 1 9 5 7 3 9 0 1z',
			'area' => 'M3 13l4 1 6 -5 4 -7 11 4 10 8 7 0 4 -4 3 2 4 5 9 7 9 3 5 -3 3 0 3 4 3 3 13 12 -7 28 -26 0 -3 -7 4 -9 9 -4 -13 4 -11 1 -10 6 -8 -1 -3 1 -2 3 -10 -2 -7 -20 -10 -22 -2 -4z' ],
		'africa' => [ 'w' => 279, 'h' => 292,
			'land' => 'M49 7l-3 -3 -4 -2 -6 1 0 -3 243 0 0 39 -6 -5 -6 -5 -1 2 -2 2 -1 2 3 4 4 4 3 3 1 3 1 3 2 -6 1 4 0 3 1 0 0 35 -11 5 -12 4 -4 3 -6 0 -3 -11 -1 -5 -5 -9 -7 -10 -5 -9 -5 -7 -7 -9 -2 -2 1 -5 -3 7 -3 -3 -4 -6 -1 -5 8 0 2 -5 1 -3 2 -3 1 -6 1 -3 1 -2 -5 0 -4 2 -8 0 -6 -2 -6 0 -7 -1 -1 -3 -12 0 -4 1 -1 4 -2 0 -2 -1 -2 -4 -88 0 -6 4 -9 0 -4 2zM279 0l0 4 -3 0 -8 -4zM122 0l12 0 -2 4 -3 -1 -7 -3zM166 10l4 -1 7 1 0 1 -6 0 -5 -1zM201 12l0 -2 3 -1 6 -1 -2 3 -4 1zM269 199l5 14 -3 6 -5 14 -6 17 -8 3 -5 -8 -2 -7 4 -8 0 -11 8 -5 6 -9zM48 8l3 -1 3 3 6 0 7 0 2 -2 9 -3 6 -1 8 0 11 -1 8 -1 2 2 3 -2 -2 6 1 4 -3 4 4 2 9 1 7 3 6 4 7 3 3 1 4 -4 0 -4 6 -3 6 1 8 4 9 1 10 1 5 -2 5 2 1 5 0 3 5 8 7 13 5 8 2 9 5 7 4 9 9 8 6 5 -1 3 6 5 2 0 12 -3 13 -2 -1 5 -1 6 -4 5 -7 11 -6 9 -5 3 -11 9 -6 7 -5 8 -2 11 1 5 3 10 1 16 -2 8 -13 5 -6 13 1 12 -11 7 0 7 -7 9 -4 6 -9 7 -9 4 -13 0 -9 3 -6 -2 -1 -2 -2 -4 -5 -17 -5 -8 -3 -15 -6 -11 -5 -11 2 -13 4 -12 0 -9 -4 -11 -2 -5 -10 -21 2 -14 -6 -2 -8 1 -5 -6 -7 -3 -8 1 -6 3 -7 3 -8 -2 -14 3 -9 -5 -4 -2 -10 -9 -6 -8 -3 -5 -5 -3 -3 -9 4 -6 2 -8 -2 -5 -2 -6 2 -10 2 -1 5 -9 6 -7 7 -2 7 -6 0 -3 0 -4 5 -7 3 -2 4 -1 2 -5z',
			'area' => 'M-20 7l69 0 15 -1 28 -5 22 -1 4 1 14 12 40 2 20 4 17 7 2 7 34 67 33 3 21 103 0 105 -319 0z' ],
	];

	/** True when an icon with this name exists. */
	public static function has( string $name ): bool {
		return isset( self::ICONS[ $name ] );
	}

	/**
	 * The icon as an inline <svg>, 1em square, in the current text color.
	 * Decorative (aria-hidden): the text next to it says what it means.
	 */
	public static function svg( string $name, string $class = '' ): string {
		if ( ! isset( self::ICONS[ $name ] ) ) return '';
		$cls = trim( 'wmfc-ic wmfc-ic-' . $name . ' ' . $class );
		return '<svg class="' . esc_attr( $cls ) . '" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
			. self::ICONS[ $name ] . '</svg>';
	}

	/** Icon, a space and escaped text. */
	public static function text( string $name, string $text ): string {
		return self::svg( $name ) . ' ' . esc_html( $text );
	}

	/** About screen icon at a fixed pixel size. */
	public static function about( string $name, int $size = 20 ): string {
		$inner = self::ABOUT[ $name ] ?? self::ABOUT['shield'];
		return '<svg class="wmfc-about-svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
			. $inner . '</svg>';
	}

	/**
	 * Silhouette of a Quick Pick region on a transparent background, in the
	 * highlight color (styled by .wmfc-rg-area). 15px tall; the width follows
	 * the region's shape.
	 */
	public static function region( string $region ): string {
		if ( ! isset( self::REGION_MAPS[ $region ] ) ) return '';
		$m  = self::REGION_MAPS[ $region ];
		$id = 'wmfc-rg-' . $region;
		$w  = round( 15 * $m['w'] / $m['h'], 1 );
		return '<svg class="wmfc-rg" width="' . $w . '" height="15" viewBox="0 0 ' . (int) $m['w'] . ' ' . (int) $m['h'] . '" aria-hidden="true" focusable="false">'
			. '<defs><clipPath id="' . esc_attr( $id ) . '"><path d="' . esc_attr( $m['area'] ) . '"/></clipPath></defs>'
			. '<path class="wmfc-rg-area" d="' . esc_attr( $m['land'] ) . '" fill="#FF6A00" fill-rule="evenodd" clip-path="url(#' . esc_attr( $id ) . ')"/>'
			. '</svg>';
	}

	/**
	 * SVG elements and attributes the icons use, for wp_kses(). Attribute
	 * names are lower case because wp_kses() compares them that way; browsers
	 * restore the SVG spelling (viewBox, clipPath) when they parse the page.
	 */
	public static function allowed_html(): array {
		return [
			'svg'      => [ 'class' => true, 'width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'aria-hidden' => true, 'focusable' => true ],
			'defs'     => [],
			'clippath' => [ 'id' => true ],
			'path'     => [ 'd' => true, 'class' => true, 'fill' => true, 'fill-rule' => true, 'clip-path' => true ],
			'circle'   => [ 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true ],
			'rect'     => [ 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true ],
		];
	}

	/** Prints an icon (see svg()). */
	public static function render( string $name, string $class = '' ): void {
		echo wp_kses( self::svg( $name, $class ), self::allowed_html() );
	}

	/** Prints an About screen icon (see about()). */
	public static function render_about( string $name, int $size = 20 ): void {
		echo wp_kses( self::about( $name, $size ), self::allowed_html() );
	}

	/** Prints a Quick Pick region map (see region()). */
	public static function render_region( string $region ): void {
		echo wp_kses( self::region( $region ), self::allowed_html() );
	}

	/**
	 * JavaScript helpers for the plugin's scripts. Added with
	 * wp_add_inline_script( ..., 'before' ) so they exist before the script runs.
	 */
	public static function script(): string {
		$helpers = <<<'JS'
function esc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
/* Inline SVG markup for an icon name ('' when unknown). */
window.wmfcIcon = function(name, cls){
	if (!I[name]) return '';
	return '<svg class="wmfc-ic wmfc-ic-' + name + (cls ? ' ' + cls : '') + '" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + I[name] + '</svg>';
};
/* Icon, a space and escaped text, as HTML. */
window.wmfcIconText = function(name, text){ var ic = window.wmfcIcon(name); return (ic ? ic + ' ' : '') + esc(text); };
/* Sets an element to an icon plus plain text (the text is escaped). */
window.wmfcSetText = function(el, name, text){ if (el) el.innerHTML = window.wmfcIconText(name, text); };
/* Toast body: a check for success, an X for errors, or the icon given. */
window.wmfcToastBody = function(msg, ok, icon){ return window.wmfcIconText(icon || (ok === false ? 'x' : 'check'), msg); };
window.wmfcEsc = esc;
JS;
		return "(function(){\nvar I = " . wp_json_encode( self::ICONS ) . ";\n" . $helpers . "\n})();";
	}
}
