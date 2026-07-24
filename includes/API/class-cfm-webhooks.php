<?php
/**
 * Outbound webhooks for fee events.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Webhooks
 */
class CFM_Webhooks {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'cfm_fee_applied', array( $this, 'on_fee_applied' ), 10, 2 );
		add_action( 'cfm_rule_matched', array( $this, 'on_rule_matched' ), 10, 3 );
		add_action( 'cfm_rule_created', array( $this, 'on_rule_changed' ), 10, 2 );
		add_action( 'cfm_rule_updated', array( $this, 'on_rule_changed' ), 10, 2 );
		add_action( 'cfm_rule_deleted', array( $this, 'on_rule_deleted' ), 10, 1 );
	}

	/**
	 * Fee applied to order.
	 *
	 * @param int   $order_id Order ID.
	 * @param array $fees     Fees.
	 */
	public function on_fee_applied( $order_id, $fees ) {
		$this->dispatch(
			'fee.applied',
			array(
				'order_id' => $order_id,
				'fees'     => $fees,
			)
		);
	}

	/**
	 * Rule matched (high volume — only if debug or filter allows).
	 *
	 * @param CFM_Rule    $rule    Rule.
	 * @param CFM_Context $context Context.
	 * @param array       $result  Result.
	 */
	public function on_rule_matched( $rule, $context, $result ) {
		/**
		 * Whether to fire fee.rule_matched webhooks (off by default — high volume).
		 *
		 * @param bool $send Send.
		 */
		if ( ! apply_filters( 'cfm_webhook_rule_matched', false ) ) {
			return;
		}
		$this->dispatch(
			'fee.rule_matched',
			array(
				'rule_id' => $rule->id,
				'name'    => $rule->name,
			)
		);
	}

	/**
	 * Rule create/update.
	 *
	 * @param int      $id   ID.
	 * @param CFM_Rule $rule Rule.
	 */
	public function on_rule_changed( $id, $rule ) {
		$this->dispatch(
			'fee.rule_saved',
			array(
				'rule_id' => $id,
				'name'    => is_object( $rule ) ? $rule->name : '',
			)
		);
	}

	/**
	 * Rule deleted.
	 *
	 * @param int $id ID.
	 */
	public function on_rule_deleted( $id ) {
		$this->dispatch(
			'fee.removed',
			array(
				'rule_id' => $id,
			)
		);
	}

	/**
	 * Dispatch webhook HTTP POST.
	 *
	 * @param string $event Event name.
	 * @param array  $payload Payload.
	 */
	private function dispatch( $event, array $payload ) {
		$url = cfm()->get_setting( 'webhook_url', '' );
		if ( ! $url ) {
			return;
		}

		// Only allow http(s) destinations; block obvious local/private SSRF targets by default.
		$validated = esc_url_raw( $url, array( 'http', 'https' ) );
		if ( ! $validated || ! $this->is_safe_webhook_url( $validated ) ) {
			return;
		}
		$url = $validated;

		$body = array(
			'event'     => $event,
			'timestamp' => time(),
			'data'      => $payload,
		);

		$secret = cfm()->get_setting( 'webhook_secret', '' );
		$json   = wp_json_encode( $body );
		$headers = array(
			'Content-Type' => 'application/json',
			'X-CFM-Event'  => $event,
		);
		if ( $secret ) {
			$headers['X-CFM-Signature'] = hash_hmac( 'sha256', $json, $secret );
		}

		/**
		 * Filter webhook request args.
		 *
		 * @param array  $args  Args.
		 * @param string $event Event.
		 * @param array  $body  Body.
		 */
		$args = apply_filters(
			'cfm_webhook_request_args',
			array(
				'timeout'   => 8,
				'headers'   => $headers,
				'body'      => $json,
				'blocking'  => false,
				'sslverify' => true,
			),
			$event,
			$body
		);

		wp_remote_post( $url, $args );
	}

	/**
	 * Basic SSRF guard for webhook destinations.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	private function is_safe_webhook_url( $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! $host ) {
			return false;
		}
		$host = strtolower( $host );
		if ( in_array( $host, array( 'localhost', '127.0.0.1', '::1', '0.0.0.0' ), true ) ) {
			return false;
		}
		// Block private / link-local IP literals.
		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			if ( ! filter_var( $host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return false;
			}
		}
		/**
		 * Filter whether a webhook URL is allowed.
		 *
		 * @param bool   $allowed Allowed.
		 * @param string $url     URL.
		 */
		return (bool) apply_filters( 'cfm_webhook_url_is_safe', true, $url );
	}
}
