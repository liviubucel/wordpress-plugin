<?php
/**
 * Coupon Pending Switch
 *
 * Coupons which have been added during switch by a customer have the coupon_pending_switch type. This class extends WC_Order_Item_Coupon to implement this coupon item type.
 *
 * @category Class
 * @package  ZebraByte Cloud Hosting Solution
 * @since    1.0.0
 */

class ZebraByte_HS_Subscription_Item_Coupon_Pending_Switch extends WC_Order_Item_Coupon {

	/**
	 * Get item type.
	 *
	 * @return string
	 * @since 1.0.0
	 */
	public function get_type() {
		return 'coupon_pending_switch';
	}
}
