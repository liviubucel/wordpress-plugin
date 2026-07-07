<?php
/**
 * Subscription Fee Item Pending Switch
 *
 * Fee items which have been added during switch by a customer have the fee_pending_switch type. This class extends WC_Order_Item_Fee to implement this fee item type.
 *
 * @category Class
 * @package  ZebraByte Cloud Hosting Solution
 * @since    1.0.0
 */

class ZebraByte_HS_Subscription_Item_Fee_Pending_Switch extends WC_Order_Item_Fee {

	/**
	 * Get item type.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function get_type() {
		return 'fee_pending_switch';
	}
}
