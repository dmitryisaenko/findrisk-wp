<?php
/**
 * Hides a login before it leaves the website.
 *
 * @package Idvworks_Site_Risk_Check
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "dmytro" becomes "d***o": enough for the owner to recognise, not enough to sign in with.
 */
final class Idvworks_Site_Risk_Check_Mask {

	/**
	 * The first and the last character with three stars between them, whatever the length: the mask must not give the
	 * length away. A login shorter than four characters would be shown almost whole, so only its first one is left.
	 *
	 * @param string $login The login.
	 * @return string
	 */
	public static function login( $login ) {
		// Without the u flag a login in another alphabet would be cut in the middle of a character.
		if ( ! preg_match_all( '/./us', (string) $login, $found ) ) {
			return '***';
		}
		$characters = $found[0];
		$count      = count( $characters );
		if ( $count < 4 ) {
			return $characters[0] . '***';
		}

		return $characters[0] . '***' . $characters[ $count - 1 ];
	}
}
