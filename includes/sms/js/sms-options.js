/**
 * Text Message settings: confirms the mobile number with a texted code.
 *
 * @package Force_2FA
 */

/**
 * Number field, code field and their buttons.
 */
class Force2faSmsOptions {
	/**
	 * Store the elements.
	 *
	 * @param {HTMLElement} element Text Message settings.
	 */
	constructor( element ) {
		this.element = element;
		this.number  = element.querySelector( '[data-sms-number]' );
		this.step    = element.querySelector( '[data-sms-step]' );
		this.code    = element.querySelector( '[data-sms-code]' );
		this.message = element.querySelector( '[data-sms-message]' );
		this.enabled = document.getElementById( 'enabled-Force_2FA_Sms_Provider' );
	}

	/**
	 * Bind events.
	 */
	init() {
		this.element.querySelector( '[data-sms-send]' ).addEventListener( 'click', () => this.send() );
		this.element.querySelector( '[data-sms-verify]' ).addEventListener( 'click', () => this.verify() );
		this.onEnter( this.number, () => this.send() );
		this.onEnter( this.code, () => this.verify() );
	}

	/**
	 * Text a code to the typed number.
	 */
	async send() {
		if ( await this.request( 'code', { number: this.number.value } ) ) {
			this.step.hidden = false;
			this.code.focus();
		}
	}

	/**
	 * Save the number once the code is right, and tick the method.
	 */
	async verify() {
		if ( await this.request( 'number', { number: this.number.value, code: this.code.value } ) ) {
			this.step.hidden     = true;
			this.enabled.checked = true;
		}
	}

	/**
	 * Call a route and show its message.
	 *
	 * @param {string} route Route under the plugin's SMS path.
	 * @param {Object} data  Request fields.
	 * @return {Promise<boolean>} Whether it worked.
	 */
	async request( route, data ) {
		try {
			const response = await window.wp.apiFetch(
				{
					path: this.element.dataset.path + route,
					method: 'POST',
					data: { ...data, user_id: this.element.dataset.userId },
				}
			);

			this.message.textContent = response.message;

			return true;
		} catch ( error ) {
			this.message.textContent = error.message;

			return false;
		}
	}

	/**
	 * Run a callback on Enter in a field.
	 *
	 * @param {HTMLInputElement} field    Field.
	 * @param {Function}         callback Callback.
	 */
	onEnter( field, callback ) {
		field.addEventListener(
			'keydown',
			function ( event ) {
				if ( 'Enter' === event.key ) {
					event.preventDefault();
					callback();
				}
			}
		);
	}
}

document.querySelectorAll( '[data-force-2fa-sms]' ).forEach( ( element ) => new Force2faSmsOptions( element ).init() );
